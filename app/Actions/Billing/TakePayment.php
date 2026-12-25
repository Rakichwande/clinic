<?php

namespace App\Actions\Billing;

use App\Actions\Audit\RecordAuditEvent;
use App\Actions\Laboratory\RouteLabPatient;
use App\Actions\Queue\ReleaseToTriage;
use App\Models\CashShift;
use App\Models\Charge;
use App\Models\ExchangeRate;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class TakePayment
{
    public function __construct(
        private RecordAuditEvent $recordAuditEvent,
        private RouteLabPatient $routeLabPatient,
        private ReleaseToTriage $releaseToTriage,
    ) {}

    /**
     * @param  array{method: string, currency: string, amount: string, idempotency_key: string, reference?: string|null}  $data
     */
    public function handle(
        User $actor,
        Invoice $invoice,
        array $data,
        Request $request,
    ): Payment {
        $data['currency'] = strtoupper(trim($data['currency']));

        $validated = Validator::make($data, [
            'method' => ['required', 'string', 'in:cash,mobile_money'],
            'currency' => ['required', 'string', 'in:SSP,USD'],
            'amount' => ['required', 'string', 'regex:/\A\d{1,10}(?:\.\d{1,2})?\z/'],
            'idempotency_key' => ['required', 'uuid'],
            'reference' => ['nullable', 'string', 'max:255'],
        ])->validate();

        $method = (string) $validated['method'];
        $currency = (string) $validated['currency'];
        $amount = (string) $validated['amount'];
        $amountMinorUnits = BillingAmount::toMinorUnits($amount);
        $idempotencyKey = (string) $validated['idempotency_key'];
        $reference = is_string($validated['reference'] ?? null)
            ? trim($validated['reference'])
            : null;
        $reference = $reference === '' ? null : $reference;

        if ($amountMinorUnits < 1) {
            throw ValidationException::withMessages([
                'amount' => 'The payment amount must be greater than zero.',
            ]);
        }

        if ($method === 'mobile_money' && $reference === null) {
            throw ValidationException::withMessages([
                'reference' => 'A mobile money transaction reference is required.',
            ]);
        }

        return DB::transaction(function () use (
            $actor,
            $invoice,
            $idempotencyKey,
            $method,
            $currency,
            $amount,
            $amountMinorUnits,
            $reference,
            $request,
        ): Payment {
            $lockedInvoice = Invoice::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->whereKey($invoice->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedInvoice->payer?->type === 'sponsor') {
                throw ValidationException::withMessages([
                    'amount' => 'This is an insurer invoice. It is not paid at the cashier.',
                ]);
            }

            $existingPayment = Payment::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existingPayment !== null) {
                $samePayment = $existingPayment->invoice_id === $lockedInvoice->id
                    && $existingPayment->method === $method
                    && $existingPayment->currency === $currency
                    && BillingAmount::toMinorUnits((string) $existingPayment->amount) === $amountMinorUnits
                    && $existingPayment->reference === $reference;

                if (! $samePayment) {
                    throw ValidationException::withMessages([
                        'idempotency_key' => 'This payment request key has already been used for a different payment.',
                    ]);
                }

                return $existingPayment;
            }

            if (! in_array($lockedInvoice->status, ['open', 'partially_paid'], true)) {
                throw ValidationException::withMessages([
                    'invoice' => 'Only open invoices can receive payments.',
                ]);
            }

            $cashShiftId = null;

            if ($method === 'cash') {
                $cashShift = CashShift::withoutGlobalScopes()
                    ->where('facility_id', $actor->facility_id)
                    ->where('branch_id', $lockedInvoice->branch_id)
                    ->where('status', 'open')
                    ->lockForUpdate()
                    ->first();

                if ($cashShift === null) {
                    throw ValidationException::withMessages([
                        'method' => 'Open a cash shift before recording a cash payment.',
                    ]);
                }

                $cashShiftId = $cashShift->id;
            }

            $invoiceCurrency = strtoupper($lockedInvoice->currency);

            if (! in_array($invoiceCurrency, ['SSP', 'USD'], true)) {
                throw ValidationException::withMessages([
                    'invoice' => 'The invoice currency is not supported.',
                ]);
            }

            $exchangeRateId = null;
            $exchangeRate = '1.00000000';

            if ($currency !== $invoiceCurrency) {
                $rate = ExchangeRate::withoutGlobalScopes()
                    ->where('facility_id', $actor->facility_id)
                    ->where('from_currency', $currency)
                    ->where('to_currency', $invoiceCurrency)
                    ->where('effective_at', '<=', now())
                    ->orderByDesc('effective_at')
                    ->orderByDesc('id')
                    ->lockForUpdate()
                    ->first();

                if ($rate === null
                    || preg_match('/\A\d{1,10}(?:\.\d{1,8})?\z/', (string) $rate->rate) !== 1
                    || preg_match('/[1-9]/', (string) $rate->rate) !== 1) {
                    throw ValidationException::withMessages([
                        'currency' => 'No valid exchange rate is configured for this payment.',
                    ]);
                }

                $exchangeRateId = $rate->id;
                $exchangeRate = (string) $rate->rate;
            }

            $conversion = DB::selectOne(
                'SELECT CAST(ROUND(CAST(? AS DECIMAL(20, 8)) * CAST(? AS DECIMAL(20, 8)), 2) AS CHAR) AS invoice_amount',
                [$amount, $exchangeRate],
            );
            $convertedAmount = $conversion->invoice_amount ?? null;

            if (! is_string($convertedAmount)) {
                throw new RuntimeException('The payment amount could not be converted to the invoice currency.');
            }

            if (preg_match('/\A\d{1,10}(?:\.\d{1,2})?\z/', $convertedAmount) !== 1) {
                throw ValidationException::withMessages([
                    'amount' => 'The converted payment exceeds the supported invoice amount.',
                ]);
            }

            $invoiceAmountMinorUnits = BillingAmount::toMinorUnits($convertedAmount);

            if ($invoiceAmountMinorUnits < 1) {
                throw ValidationException::withMessages([
                    'amount' => 'The converted payment amount must be at least one minor currency unit.',
                ]);
            }

            $invoiceTotalMinorUnits = BillingAmount::toMinorUnits((string) $lockedInvoice->total_amount);
            $paidAmount = Payment::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('invoice_id', $lockedInvoice->id)
                ->sum('invoice_amount');
            $paidMinorUnits = BillingAmount::toMinorUnits((string) $paidAmount);

            if ($paidMinorUnits > $invoiceTotalMinorUnits) {
                throw new RuntimeException('The invoice already has payments exceeding its total.');
            }

            $remainingMinorUnits = $invoiceTotalMinorUnits - $paidMinorUnits;

            if ($invoiceAmountMinorUnits > $remainingMinorUnits) {
                throw ValidationException::withMessages([
                    'amount' => 'The payment exceeds the invoice balance.',
                ]);
            }

            $payment = Payment::create([
                'facility_id' => $actor->facility_id,
                'invoice_id' => $lockedInvoice->id,
                'exchange_rate_id' => $exchangeRateId,
                'cash_shift_id' => $cashShiftId,
                'method' => $method,
                'currency' => $currency,
                'amount' => BillingAmount::fromMinorUnits($amountMinorUnits),
                'exchange_rate' => $exchangeRate,
                'invoice_amount' => BillingAmount::fromMinorUnits($invoiceAmountMinorUnits),
                'reference' => $reference,
                'idempotency_key' => $idempotencyKey,
                'received_by' => $actor->id,
                'paid_at' => now(),
            ]);

            $newStatus = $invoiceAmountMinorUnits === $remainingMinorUnits
                ? 'paid'
                : 'partially_paid';

            $lockedInvoice->update(['status' => $newStatus]);

            if ($newStatus === 'paid') {
                $chargeIds = InvoiceItem::withoutGlobalScopes()
                    ->where('facility_id', $actor->facility_id)
                    ->where('invoice_id', $lockedInvoice->id)
                    ->where('status', 'active')
                    ->pluck('charge_id');

                Charge::withoutGlobalScopes()
                    ->where('facility_id', $actor->facility_id)
                    ->whereIn('id', $chargeIds)
                    ->update(['status' => 'paid']);

                // A cash patient waiting on lab tests goes back to the laboratory queue.
                $visit = Visit::withoutGlobalScopes()
                    ->where('facility_id', $actor->facility_id)
                    ->whereKey($lockedInvoice->visit_id)
                    ->firstOrFail();
                $this->routeLabPatient->handle($visit);
                $this->releaseToTriage->handle($visit);
            }

            $this->recordAuditEvent->handle(
                $actor,
                'billing.payment_received',
                $request,
                $payment,
                [
                    'invoice_id' => $lockedInvoice->id,
                    'method' => $method,
                    'currency' => $currency,
                    'amount' => $payment->amount,
                    'invoice_amount' => $payment->invoice_amount,
                    'exchange_rate' => $exchangeRate,
                ],
            );

            return $payment;
        }, attempts: 3);
    }
}
