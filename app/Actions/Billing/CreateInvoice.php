<?php

namespace App\Actions\Billing;

use App\Actions\Audit\RecordAuditEvent;
use App\Actions\Pharmacy\StockAvailability;
use App\Models\Charge;
use App\Models\Facility;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payer;
use App\Models\Prescription;
use App\Models\Service;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class CreateInvoice
{
    public function __construct(private RecordAuditEvent $recordAuditEvent, private StockAvailability $stock) {}

    /** @param  array<int, string>|null  $chargeIds  Only these lines; null bills everything. */
    public function handle(User $actor, Visit $visit, string $currency, Request $request, ?array $chargeIds = null, ?string $claimId = null): Invoice
    {
        $currency = strtoupper(trim($currency));

        if (! in_array($currency, ['SSP', 'USD'], true)) {
            throw ValidationException::withMessages([
                'currency' => 'Select SSP or USD for the invoice.',
            ]);
        }

        return DB::transaction(function () use ($actor, $visit, $currency, $request, $chargeIds, $claimId): Invoice {
            Facility::query()
                ->whereKey($actor->facility_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedVisit = Visit::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->whereKey($visit->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $charges = Charge::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('visit_id', $lockedVisit->id)
                ->where('status', 'pending')
                ->when($chargeIds !== null, fn ($query) => $query->whereIn('id', $chargeIds))
                ->whereNotIn('id', InvoiceItem::withoutGlobalScopes()
                    ->where('facility_id', $actor->facility_id)
                    ->select('charge_id'))
                ->lockForUpdate()
                ->get()
                ->filter(fn (Charge $charge): bool => strtoupper($charge->currency) === $currency)
                ->values();

            if ($charges->isEmpty()) {
                throw ValidationException::withMessages([
                    'visit' => 'There are no unbilled charges for this visit.',
                ]);
            }

            // Billing a medicine holds its stock, so never bill more than is free.
            Prescription::withoutGlobalScopes()
                ->whereIn('id', $charges->where('charge_source_type', 'prescription')->pluck('charge_source_id'))
                ->with('product:id,name')
                ->get()
                ->groupBy('product_id')
                ->each(function ($lines) use ($actor): void {
                    if ($lines->sum(fn (Prescription $line): float => (float) $line->quantity)
                        > $this->stock->free($actor->facility_id, $lines->first()->product_id)) {
                        throw ValidationException::withMessages([
                            'charge_ids' => $lines->first()->product->name.' is out of stock. Untick it, or mark it to be bought outside.',
                            'visit' => $lines->first()->product->name.' does not have enough free stock.',
                        ]);
                    }
                });

            $serviceNames = Service::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->whereIn('id', $charges->pluck('service_id'))
                ->pluck('name', 'id');

            $totalMinorUnits = 0;

            foreach ($charges as $charge) {
                $chargeMinorUnits = BillingAmount::toMinorUnits((string) $charge->total_amount);

                if ($chargeMinorUnits < 1) {
                    throw ValidationException::withMessages([
                        'charges' => 'Only positive charges can be invoiced.',
                    ]);
                }

                if ($chargeMinorUnits > BillingAmount::MAX_MINOR_UNITS - $totalMinorUnits) {
                    throw ValidationException::withMessages([
                        'charges' => 'The invoice total exceeds the supported amount.',
                    ]);
                }

                $totalMinorUnits += $chargeMinorUnits;
            }

            $latestInvoiceNumber = Invoice::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('invoice_number', 'like', 'INV-%')
                ->orderByDesc('invoice_number')
                ->value('invoice_number');

            $nextInvoiceNumber = 1;

            if (is_string($latestInvoiceNumber)
                && preg_match('/(\d+)$/', $latestInvoiceNumber, $matches) === 1) {
                $nextInvoiceNumber = (int) $matches[1] + 1;
            }

            $insured = Payer::withoutGlobalScopes()->whereKey($lockedVisit->payer_id)->value('type') === 'sponsor';

            if ($insured && blank($claimId)) {
                throw ValidationException::withMessages([
                    'claim_id' => 'Enter the claim ID the insurer gave.',
                    'visit' => 'Enter the claim ID the insurer gave.',
                ]);
            }

            $invoice = Invoice::create([
                'claim_id' => $insured ? trim((string) $claimId) : null,
                'member_number' => $insured ? $lockedVisit->member_number : null,
                'facility_id' => $actor->facility_id,
                'branch_id' => $lockedVisit->branch_id,
                'visit_id' => $lockedVisit->id,
                'payer_id' => $lockedVisit->payer_id,
                'invoice_number' => sprintf('INV-%010d', $nextInvoiceNumber),
                'currency' => $currency,
                'total_amount' => BillingAmount::fromMinorUnits($totalMinorUnits),
                'status' => 'open',
                'issued_at' => now(),
            ]);

            foreach ($charges as $charge) {
                $description = $serviceNames->get($charge->service_id);

                if (! is_string($description)) {
                    throw new RuntimeException('An invoiced charge must reference a service in the same facility.');
                }

                InvoiceItem::create([
                    'facility_id' => $actor->facility_id,
                    'invoice_id' => $invoice->id,
                    'charge_id' => $charge->id,
                    'description' => $description,
                    'quantity' => $charge->quantity,
                    'unit_price' => $charge->unit_price,
                    'total_amount' => $charge->total_amount,
                    'status' => 'active',
                ]);
            }

            Charge::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->whereIn('id', $charges->modelKeys())
                ->update(['status' => 'invoiced']);

            $this->recordAuditEvent->handle(
                $actor,
                'billing.invoice_created',
                $request,
                $invoice,
                [
                    'visit_id' => $lockedVisit->id,
                    'currency' => $currency,
                    'total_amount' => $invoice->total_amount,
                    'item_count' => $charges->count(),
                ],
            );

            return $invoice;
        }, attempts: 3);
    }
}
