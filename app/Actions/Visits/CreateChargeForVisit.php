<?php

namespace App\Actions\Visits;

use App\Actions\Audit\RecordAuditEvent;
use App\Models\Charge;
use App\Models\Price;
use App\Models\Service;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CreateChargeForVisit
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    public function handle(
        User $actor,
        Visit $visit,
        Service $service,
        string $chargeSourceType,
        string $chargeSourceId,
        Request $request,
        int $quantity = 1,
    ): Charge {
        $price = $this->currentPrice($actor->facility_id, $visit, $service->id);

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
            'visit_id' => $visit->id,
            'service_id' => $service->id,
            'payer_id' => $visit->payer_id,
            'charge_source_type' => $chargeSourceType,
            'charge_source_id' => $chargeSourceId,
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
                'visit_id' => $visit->id,
                'service_id' => $service->id,
                'quantity' => $quantity,
                'currency' => $price->currency,
                'total_amount' => $charge->total_amount,
            ],
        );

        return $charge;
    }

    /** The price in force today: the visit payer's own, otherwise the default. */
    public function currentPrice(string $facilityId, Visit $visit, string $serviceId): ?Price
    {
        $today = now()->toDateString();
        $activePrices = Price::query()
            ->where('facility_id', $facilityId)
            ->where('service_id', $serviceId)
            ->where(function ($query) use ($today): void {
                $query->whereNull('effective_from')->orWhereDate('effective_from', '<=', $today);
            })
            ->where(function ($query) use ($today): void {
                $query->whereNull('effective_to')->orWhereDate('effective_to', '>=', $today);
            });

        $price = $visit->payer_id === null
            ? null
            : (clone $activePrices)
                ->where('payer_id', $visit->payer_id)
                ->orderByDesc('effective_from')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

        return $price ?? $activePrices
            ->whereNull('payer_id')
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->lockForUpdate()
            ->first();
    }
}
