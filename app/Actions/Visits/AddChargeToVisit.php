<?php

namespace App\Actions\Visits;

use App\Actions\Audit\RecordAuditEvent;
use App\Models\Charge;
use App\Models\Price;
use App\Models\Service;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AddChargeToVisit
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    public function handle(
        User $actor,
        Visit $visit,
        string $serviceId,
        Request $request,
        int $quantity = 1,
    ): Charge {
        if ($quantity < 1 || $quantity > 10000) {
            throw ValidationException::withMessages([
                'quantity' => 'The charge quantity must be between 1 and 10,000.',
            ]);
        }

        return DB::transaction(function () use ($actor, $visit, $serviceId, $request, $quantity): Charge {
            $lockedVisit = Visit::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->whereKey($visit->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedVisit->status !== 'open') {
                throw ValidationException::withMessages([
                    'visit' => 'A charge can only be added to an open visit.',
                ]);
            }

            $alreadyCharged = Charge::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('charge_source_type', 'consultation')
                ->where('charge_source_id', $lockedVisit->getKey())
                ->exists();

            if ($alreadyCharged) {
                throw ValidationException::withMessages([
                    'service_id' => 'A consultation charge already exists for this visit.',
                ]);
            }

            $service = Service::query()
                ->where('facility_id', $actor->facility_id)
                ->where('is_active', true)
                ->whereKey($serviceId)
                ->firstOrFail();

            if ($service->category !== 'consultation') {
                throw ValidationException::withMessages([
                    'service_id' => 'Select an active consultation service.',
                ]);
            }

            $today = now()->toDateString();
            $activePrices = Price::query()
                ->where('facility_id', $actor->facility_id)
                ->where('service_id', $service->id)
                ->where(function ($query) use ($today): void {
                    $query->whereNull('effective_from')->orWhereDate('effective_from', '<=', $today);
                })
                ->where(function ($query) use ($today): void {
                    $query->whereNull('effective_to')->orWhereDate('effective_to', '>=', $today);
                });

            $price = $lockedVisit->payer_id === null
                ? null
                : (clone $activePrices)
                    ->where('payer_id', $lockedVisit->payer_id)
                    ->orderByDesc('effective_from')
                    ->orderByDesc('id')
                    ->lockForUpdate()
                    ->first();

            $price ??= $activePrices
                ->whereNull('payer_id')
                ->orderByDesc('effective_from')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if ($price === null) {
                throw ValidationException::withMessages([
                    'service_id' => 'No current price is configured for this service and payer.',
                ]);
            }

            [$wholeAmount, $fractionalAmount] = array_pad(explode('.', (string) $price->amount, 2), 2, '0');
            $unitPriceCents = ((int) $wholeAmount * 100) + (int) str_pad($fractionalAmount, 2, '0');
            $totalAmountCents = $unitPriceCents * $quantity;

            $charge = Charge::create([
                'facility_id' => $actor->facility_id,
                'visit_id' => $lockedVisit->id,
                'service_id' => $service->id,
                'payer_id' => $lockedVisit->payer_id,
                'charge_source_type' => 'consultation',
                'charge_source_id' => $lockedVisit->id,
                'currency' => $price->currency,
                'quantity' => $quantity,
                'unit_price' => $price->amount,
                'total_amount' => sprintf('%d.%02d', intdiv($totalAmountCents, 100), $totalAmountCents % 100),
                'status' => 'pending',
                'charged_at' => now(),
            ]);

            $this->recordAuditEvent->handle(
                $actor,
                'charges.added',
                $request,
                $charge,
                [
                    'visit_id' => $lockedVisit->id,
                    'service_id' => $service->id,
                    'quantity' => $quantity,
                    'currency' => $price->currency,
                    'total_amount' => $charge->total_amount,
                ],
            );

            return $charge;
        });
    }
}
