<?php

namespace App\Actions\Visits;

use App\Models\Charge;
use App\Models\Service;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AddChargeToVisit
{
    public function __construct(private CreateChargeForVisit $createChargeForVisit) {}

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

            return $this->createChargeForVisit->handle(
                $actor,
                $lockedVisit,
                $service,
                'consultation',
                $lockedVisit->id,
                $request,
                $quantity,
            );
        });
    }
}
