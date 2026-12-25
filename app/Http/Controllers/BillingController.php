<?php

namespace App\Http\Controllers;

use App\Actions\Billing\BillingAmount;
use App\Actions\Billing\CloseCashShift;
use App\Actions\Billing\CreateInvoice;
use App\Actions\Billing\OpenCashShift;
use App\Actions\Billing\ReverseChargeSource;
use App\Actions\Billing\TakePayment;
use App\Actions\Billing\VoidCharge;
use App\Actions\Billing\VoidItem;
use App\Actions\Queue\PatientsInRoom;
use App\Actions\Queue\SignedInRoom;
use App\Http\Requests\CloseCashShiftRequest;
use App\Http\Requests\OpenCashShiftRequest;
use App\Http\Requests\StoreInvoiceRequest;
use App\Http\Requests\StorePaymentRequest;
use App\Http\Requests\VoidBillingRequest;
use App\Models\Branch;
use App\Models\CashShift;
use App\Models\Charge;
use App\Models\ExchangeRate;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\QueueEntry;
use App\Models\Visit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class BillingController extends Controller
{
    public function index(Request $request, SignedInRoom $signedInRoom, PatientsInRoom $patientsInRoom): Response
    {
        $this->authorize('billing.view');

        $branchId = $request->session()->get('branch_id');
        abort_unless(is_string($branchId), 403);

        $actor = $request->user();
        $facilityId = $actor->facility_id;
        $branch = Branch::query()
            ->where('facility_id', $facilityId)
            ->whereKey($branchId)
            ->firstOrFail();
        $conversionRates = $this->currentConversionRates($facilityId);
        $activeShift = CashShift::query()
            ->where('facility_id', $facilityId)
            ->where('branch_id', $branchId)
            ->where('status', 'open')
            ->with('openedBy:id,name')
            ->first();
        $recentShifts = CashShift::query()
            ->where('facility_id', $facilityId)
            ->where('branch_id', $branchId)
            ->where('status', 'closed')
            ->with(['openedBy:id,name', 'closedBy:id,name'])
            ->orderByDesc('closed_at')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        $room = $signedInRoom->ofType($request, 'billing');

        // Hide only patients queued at another cashier. Charges with no cashier queue stay visible.
        $elsewhere = QueueEntry::query()
            ->where('facility_id', $facilityId)
            ->where('branch_id', $branchId)
            ->whereHas('room', fn (Builder $query): Builder => $query
                ->where('type', 'billing')
                ->where('is_active', true)
                ->whereKeyNot($room?->id))
            ->select('visit_id');

        $pendingVisits = Visit::query()
            ->when($room === null, fn (Builder $query) => $query->whereRaw('1 = 0'))
            ->whereNotIn('id', clone $elsewhere)
            ->where('facility_id', $facilityId)
            ->where('branch_id', $branchId)
            ->whereHas(
                'charges',
                fn (Builder $query): Builder => $this->constrainUnbilledCharges($query, $facilityId),
            )
            ->with([
                'patient:id,facility_id,patient_number,name',
                'payer:id,facility_id,name,type',
                'charges' => fn (HasMany $query): Builder => $this->constrainUnbilledCharges(
                    $query->getQuery(),
                    $facilityId,
                )
                    ->with('service:id,facility_id,name')
                    ->orderBy('charged_at')
                    ->orderBy('id'),
            ])
            ->orderByDesc('started_at')
            ->orderByDesc('id')
            ->paginate(25, ['*'], 'pending_page')
            ->withQueryString()
            ->through(fn (Visit $visit): array => [
                'id' => $visit->id,
                'started_at' => $visit->started_at->toIso8601String(),
                'emergency' => $visit->emergency,
                'waiting_for_lab' => QueueEntry::query()
                    ->where('facility_id', $visit->facility_id)
                    ->where('visit_id', $visit->id)
                    ->whereNotNull('return_room_id')
                    ->whereHas('room', fn (Builder $query): Builder => $query->where('type', 'billing'))
                    ->exists(),
                'patient' => [
                    'name' => $visit->patient->name,
                    'patient_number' => $visit->patient->patient_number,
                ],
                'payer' => [
                    'name' => $visit->payer?->name ?? 'Cash',
                    'type' => $visit->payer?->type ?? 'cash',
                ],
                'charge_groups' => $visit->charges
                    ->groupBy(fn (Charge $charge): string => strtoupper($charge->currency))
                    ->map(fn ($charges, string $currency): array => [
                        'currency' => $currency,
                        'charges' => $charges
                            ->map(fn (Charge $charge): array => [
                                'id' => $charge->id,
                                'prescription_id' => $charge->charge_source_type === 'prescription' ? $charge->charge_source_id : null,
                                'service' => $charge->service->name,
                                'voidable' => in_array($charge->charge_source_type, ReverseChargeSource::VOIDABLE, true),
                                'quantity' => $charge->quantity,
                                'unit_price' => $charge->unit_price,
                                'total_amount' => $charge->total_amount,
                                'charged_at' => $charge->charged_at->toIso8601String(),
                            ])
                            ->values()
                            ->all(),
                    ])
                    ->values()
                    ->all(),
            ]);

        $invoices = Invoice::query()
            ->when($room === null, fn (Builder $query) => $query->whereRaw('1 = 0'))
            ->whereNotIn('visit_id', clone $elsewhere)
            ->where('facility_id', $facilityId)
            ->where('branch_id', $branchId)
            ->whereIn('status', ['open', 'partially_paid', 'paid'])
            ->with([
                'visit.patient:id,facility_id,patient_number,name',
                'payer:id,facility_id,name,type',
                'items.charge:id,facility_id,charge_source_type',
                'payments',
            ])
            ->orderByDesc('issued_at')
            ->orderByDesc('id')
            ->paginate(25, ['*'], 'invoice_page')
            ->withQueryString()
            ->through(function (Invoice $invoice) use ($conversionRates): array {
                $totalMinorUnits = BillingAmount::toMinorUnits((string) $invoice->total_amount);
                $paidMinorUnits = $this->paidMinorUnits($invoice);

                if ($paidMinorUnits > $totalMinorUnits) {
                    throw new RuntimeException('The invoice has payments exceeding its total.');
                }

                return [
                    'id' => $invoice->id,
                    'invoice_number' => $invoice->invoice_number,
                    'claim_id' => $invoice->claim_id,
                    'currency' => $invoice->currency,
                    'total_amount' => $invoice->total_amount,
                    'paid_amount' => BillingAmount::fromMinorUnits($paidMinorUnits),
                    'balance' => BillingAmount::fromMinorUnits($totalMinorUnits - $paidMinorUnits),
                    'status' => $invoice->status,
                    'issued_at' => $invoice->issued_at?->toIso8601String(),
                    'patient' => [
                        'name' => $invoice->visit->patient->name,
                        'patient_number' => $invoice->visit->patient->patient_number,
                    ],
                    'payer' => [
                        'name' => $invoice->payer?->name ?? 'Cash',
                        'type' => $invoice->payer?->type ?? 'cash',
                    ],
                    'items' => $invoice->items
                        ->map(fn (InvoiceItem $item): array => [
                            'id' => $item->id,
                            'description' => $item->description,
                            'quantity' => $item->quantity,
                            'unit_price' => $item->unit_price,
                            'total_amount' => $item->total_amount,
                            'status' => $item->status,
                            'voidable' => $item->status === 'active'
                                && in_array($item->charge?->charge_source_type, ReverseChargeSource::VOIDABLE, true),
                        ])
                        ->values()
                        ->all(),
                    'payments' => $invoice->payments
                        ->map(fn (Payment $payment): array => [
                            'id' => $payment->id,
                            'method' => $payment->method,
                            'currency' => $payment->currency,
                            'amount' => $payment->amount,
                            'invoice_amount' => $payment->invoice_amount,
                            'paid_at' => $payment->paid_at->toIso8601String(),
                            'receipt_url' => route('billing.payments.receipt', $payment),
                        ])
                        ->values()
                        ->all(),
                    'payment_currencies' => $this->paymentCurrencies(
                        $invoice->currency,
                        $conversionRates,
                    ),
                    'payment_exchange_rates' => $this->paymentExchangeRates(
                        $invoice->currency,
                        $conversionRates,
                    ),
                    'payment_idempotency_key' => Str::uuid()->toString(),
                ];
            });

        return Inertia::render('billing/index', [
            'branchName' => $branch->name,
            'isSignedInToBillingRoom' => $room !== null,
            'patients' => $patientsInRoom->handle($room),
            'pendingVisits' => $pendingVisits,
            'invoices' => $invoices,
            'canCreateInvoices' => $actor->can('billing.create_invoice'),
            'canTakePayments' => $actor->can('billing.take_payment'),
            'canVoid' => $actor->hasPermissionTo('billing.void_item'),
            'activeShift' => $activeShift === null ? null : $this->serializeCashShift($activeShift),
            'recentShifts' => $recentShifts
                ->map(fn (CashShift $shift): array => $this->serializeCashShift($shift))
                ->values()
                ->all(),
            'canOpenCashShift' => $actor->can('billing.shift.open'),
            'canCloseCashShift' => $actor->can('billing.shift.close'),
        ]);
    }

    public function createInvoice(
        StoreInvoiceRequest $request,
        Visit $visit,
        CreateInvoice $action,
    ): RedirectResponse {
        $action->handle(
            $request->user(),
            $visit,
            (string) $request->validated('currency'),
            $request,
            $request->validated('charge_ids'),
            $request->validated('claim_id'),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Invoice created.',
        ]);

        return to_route('billing.index');
    }

    public function openCashShift(
        OpenCashShiftRequest $request,
        OpenCashShift $action,
    ): RedirectResponse {
        $branchId = $request->session()->get('branch_id');
        abort_unless(is_string($branchId), 403);

        $action->handle(
            $request->user(),
            $branchId,
            $request->validated(),
            $request,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Cash shift opened.',
        ]);

        return to_route('billing.index');
    }

    public function closeCashShift(
        CloseCashShiftRequest $request,
        CashShift $shift,
        CloseCashShift $action,
    ): RedirectResponse {
        $action->handle(
            $request->user(),
            $shift,
            $request->validated(),
            $request,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Cash shift closed.',
        ]);

        return to_route('billing.index');
    }

    public function takePayment(
        StorePaymentRequest $request,
        Invoice $invoice,
        TakePayment $action,
    ): RedirectResponse {
        $validated = $request->validated();

        $action->handle(
            $request->user(),
            $invoice,
            [
                'method' => (string) $validated['method'],
                'currency' => (string) $validated['currency'],
                'amount' => (string) $validated['amount'],
                'idempotency_key' => (string) $validated['idempotency_key'],
                'reference' => is_string($validated['reference'] ?? null)
                    ? $validated['reference']
                    : null,
            ],
            $request,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Payment recorded.',
        ]);

        return to_route('billing.index');
    }

    public function receipt(Request $request, Payment $payment): Response
    {
        $this->authorize('billing.view', $payment);

        $branchId = $request->session()->get('branch_id');
        abort_unless(is_string($branchId), 403);

        $payment = Payment::query()
            ->where('facility_id', $request->user()->facility_id)
            ->whereKey($payment->getKey())
            ->whereHas(
                'invoice',
                fn (Builder $query): Builder => $query->where('branch_id', $branchId),
            )
            ->with([
                'receivedBy:id,name',
                'invoice.visit.patient:id,facility_id,patient_number,name',
                'invoice.payer:id,facility_id,name,type',
                'invoice.items',
                'invoice.payments',
            ])
            ->firstOrFail();

        $invoice = $payment->invoice;
        $branch = Branch::query()
            ->where('facility_id', $request->user()->facility_id)
            ->whereKey($invoice->branch_id)
            ->firstOrFail();
        $paidMinorUnits = $this->paidMinorUnits($invoice);
        $totalMinorUnits = BillingAmount::toMinorUnits((string) $invoice->total_amount);

        if ($paidMinorUnits > $totalMinorUnits) {
            throw new RuntimeException('The invoice has payments exceeding its total.');
        }

        return Inertia::render('billing/receipt', [
            'facilityName' => $request->user()->facility->name,
            'branchName' => $branch->name,
            'patient' => [
                'name' => $invoice->visit->patient->name,
                'patient_number' => $invoice->visit->patient->patient_number,
            ],
            'invoice' => [
                'invoice_number' => $invoice->invoice_number,
                'currency' => $invoice->currency,
                'total_amount' => $invoice->total_amount,
                'payer' => $invoice->payer?->name ?? 'Cash',
                'status' => $invoice->status,
                'current_paid_amount' => BillingAmount::fromMinorUnits($paidMinorUnits),
                'current_balance' => BillingAmount::fromMinorUnits($totalMinorUnits - $paidMinorUnits),
                'items' => $invoice->items
                    ->map(fn (InvoiceItem $item): array => [
                        'description' => $item->description,
                        'quantity' => $item->quantity,
                        'total_amount' => $item->total_amount,
                        'status' => $item->status,
                    ])
                    ->values()
                    ->all(),
            ],
            'payment' => [
                'receipt_number' => 'PAY-'.$payment->id,
                'amount' => $payment->amount,
                'currency' => $payment->currency,
                'exchange_rate' => $payment->exchange_rate,
                'invoice_amount' => $payment->invoice_amount,
                'method' => $payment->method,
                'reference' => $payment->reference,
                'paid_at' => $payment->paid_at->toIso8601String(),
                'received_by' => $payment->receivedBy?->name,
            ],
        ]);
    }

    private function serializeCashShift(CashShift $shift): array
    {
        return [
            'id' => $shift->id,
            'status' => $shift->status,
            'opening_ssp' => $shift->opening_ssp,
            'opening_usd' => $shift->opening_usd,
            'expected_ssp' => $shift->expected_ssp,
            'expected_usd' => $shift->expected_usd,
            'counted_ssp' => $shift->counted_ssp,
            'counted_usd' => $shift->counted_usd,
            'variance_ssp' => $shift->variance_ssp,
            'variance_usd' => $shift->variance_usd,
            'opened_at' => $shift->opened_at->toIso8601String(),
            'closed_at' => $shift->closed_at?->toIso8601String(),
            'opened_by' => $shift->openedBy?->name,
            'closed_by' => $shift->closedBy?->name,
            'notes' => $shift->notes,
        ];
    }

    private function constrainUnbilledCharges(Builder $query, string $facilityId): Builder
    {
        return $query
            ->where('facility_id', $facilityId)
            ->where('status', 'pending')
            ->whereNotIn(
                'id',
                InvoiceItem::query()
                    ->where('facility_id', $facilityId)
                    ->select('charge_id'),
            );
    }

    /**
     * @return array<string, string>
     */
    private function currentConversionRates(string $facilityId): array
    {
        $rates = [];

        foreach ([['SSP', 'USD'], ['USD', 'SSP']] as [$fromCurrency, $toCurrency]) {
            $rate = ExchangeRate::query()
                ->where('facility_id', $facilityId)
                ->where('from_currency', $fromCurrency)
                ->where('to_currency', $toCurrency)
                ->where('effective_at', '<=', now())
                ->orderByDesc('effective_at')
                ->orderByDesc('id')
                ->first();

            if ($rate !== null && (float) $rate->rate > 0) {
                $rates[$fromCurrency.':'.$toCurrency] = (string) $rate->rate;
            }
        }

        return $rates;
    }

    /**
     * @param  array<string, string>  $conversionRates
     * @return array<int, string>
     */
    private function paymentCurrencies(string $invoiceCurrency, array $conversionRates): array
    {
        $invoiceCurrency = strtoupper($invoiceCurrency);
        $currencies = [$invoiceCurrency];
        $otherCurrency = $invoiceCurrency === 'SSP' ? 'USD' : 'SSP';

        if (isset($conversionRates[$otherCurrency.':'.$invoiceCurrency])) {
            $currencies[] = $otherCurrency;
        }

        return $currencies;
    }

    /**
     * @param  array<string, string>  $conversionRates
     * @return array<string, string>
     */
    private function paymentExchangeRates(string $invoiceCurrency, array $conversionRates): array
    {
        $invoiceCurrency = strtoupper($invoiceCurrency);
        $otherCurrency = $invoiceCurrency === 'SSP' ? 'USD' : 'SSP';
        $rate = $conversionRates[$otherCurrency.':'.$invoiceCurrency] ?? null;

        return is_string($rate) ? [$otherCurrency => $rate] : [];
    }

    private function paidMinorUnits(Invoice $invoice): int
    {
        $paidMinorUnits = 0;

        foreach ($invoice->payments as $payment) {
            $paymentMinorUnits = BillingAmount::toMinorUnits((string) $payment->invoice_amount);

            if ($paymentMinorUnits > BillingAmount::MAX_MINOR_UNITS - $paidMinorUnits) {
                throw new RuntimeException('Invoice payments exceed the supported total.');
            }

            $paidMinorUnits += $paymentMinorUnits;
        }

        return $paidMinorUnits;
    }

    public function voidCharge(VoidBillingRequest $request, Charge $charge, VoidCharge $action): RedirectResponse
    {
        abort_unless($charge->visit->branch_id === $request->session()->get('branch_id'), 404);
        $action->handle($request->user(), $charge, $request->validated('reason'), $request);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Charge voided.']);

        return to_route('billing.index');
    }

    public function voidItem(VoidBillingRequest $request, InvoiceItem $item, VoidItem $action): RedirectResponse
    {
        abort_unless($item->invoice->branch_id === $request->session()->get('branch_id'), 404);
        $action->handle($request->user(), $item, $request->validated('reason'), $request);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Invoice item voided.']);

        return to_route('billing.index');
    }
}
