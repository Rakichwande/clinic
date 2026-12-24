<?php

namespace App\Actions\Billing;

use App\Actions\Audit\RecordAuditEvent;
use App\Actions\Laboratory\RouteLabPatient;
use App\Actions\Queue\ReleaseToTriage;
use App\Models\Charge;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class VoidItem
{
    public function __construct(
        private RecordAuditEvent $recordAuditEvent,
        private ReverseChargeSource $reverseSource,
        private RouteLabPatient $routeLabPatient,
        private ReleaseToTriage $releaseToTriage,
    ) {}

    public function handle(
        User $actor,
        InvoiceItem $item,
        string $reason,
        Request $request,
    ): InvoiceItem {
        $reason = trim($reason);

        if ($reason === '' || mb_strlen($reason) > 1000) {
            throw ValidationException::withMessages([
                'reason' => 'A reason of no more than 1,000 characters is required.',
            ]);
        }

        return DB::transaction(function () use ($actor, $item, $reason, $request): InvoiceItem {
            $candidateItem = InvoiceItem::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->whereKey($item->getKey())
                ->firstOrFail();

            $lockedInvoice = Invoice::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->whereKey($candidateItem->invoice_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedItem = InvoiceItem::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('invoice_id', $lockedInvoice->id)
                ->whereKey($candidateItem->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($lockedInvoice->status, ['open', 'partially_paid', 'paid'], true)) {
                throw ValidationException::withMessages([
                    'invoice' => 'Items cannot be voided on a void invoice.',
                ]);
            }

            if ($lockedItem->status !== 'active') {
                throw ValidationException::withMessages([
                    'item' => 'This invoice item has already been voided.',
                ]);
            }

            $activeItems = InvoiceItem::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('invoice_id', $lockedInvoice->id)
                ->where('status', 'active')
                ->lockForUpdate()
                ->get();

            $newTotalMinorUnits = 0;

            foreach ($activeItems as $activeItem) {
                if ($activeItem->id === $lockedItem->id) {
                    continue;
                }

                $itemMinorUnits = BillingAmount::toMinorUnits((string) $activeItem->total_amount);

                if ($itemMinorUnits > BillingAmount::MAX_MINOR_UNITS - $newTotalMinorUnits) {
                    throw new RuntimeException('The remaining invoice items exceed the supported total.');
                }

                $newTotalMinorUnits += $itemMinorUnits;
            }

            $paidAmount = Payment::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('invoice_id', $lockedInvoice->id)
                ->sum('invoice_amount');
            $paidMinorUnits = BillingAmount::toMinorUnits((string) $paidAmount);

            if ($paidMinorUnits > $newTotalMinorUnits) {
                throw ValidationException::withMessages([
                    'item' => 'This item cannot be voided because payments already exceed the remaining invoice total.',
                ]);
            }

            $this->reverseSource->handle(Charge::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->whereKey($lockedItem->charge_id)
                ->lockForUpdate()
                ->firstOrFail());

            $oldTotalAmount = $lockedInvoice->total_amount;
            $lockedItem->update([
                'status' => 'void',
                'voided_by' => $actor->id,
                'voided_at' => now(),
                'void_reason' => $reason,
            ]);

            $newTotalAmount = BillingAmount::fromMinorUnits($newTotalMinorUnits);
            $newStatus = match (true) {
                $newTotalMinorUnits === 0 => 'void',
                $paidMinorUnits === $newTotalMinorUnits => 'paid',
                $paidMinorUnits === 0 => 'open',
                default => 'partially_paid',
            };

            $lockedInvoice->update([
                'total_amount' => $newTotalAmount,
                'status' => $newStatus,
            ]);

            Charge::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->whereKey($lockedItem->charge_id)
                ->update(['status' => 'void']);

            // Voiding can settle what is left, so finish what a last payment would have done.
            if ($newStatus === 'paid') {
                Charge::withoutGlobalScopes()
                    ->where('facility_id', $actor->facility_id)
                    ->whereIn('id', $activeItems->where('id', '!=', $lockedItem->id)->pluck('charge_id'))
                    ->update(['status' => 'paid']);
            }

            $visit = Visit::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->whereKey($lockedInvoice->visit_id)
                ->firstOrFail();
            $this->routeLabPatient->handle($visit);
            $this->releaseToTriage->handle($visit);

            $this->recordAuditEvent->handle(
                $actor,
                'billing.invoice_item_voided',
                $request,
                $lockedItem,
                [
                    'invoice_id' => $lockedInvoice->id,
                    'charge_id' => $lockedItem->charge_id,
                    'reason' => $reason,
                    'previous_invoice_total' => $oldTotalAmount,
                    'new_invoice_total' => $newTotalAmount,
                ],
            );

            return $lockedItem;
        }, attempts: 3);
    }
}
