<?php

namespace App\Actions\Laboratory;

use App\Actions\Orders\OrderTest;
use App\Models\Order;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Orders and bills the tests picked at the lab, then queues the patient (cashier or lab). */
class AddLabTests
{
    public function __construct(private OrderTest $orderTest, private RouteLabPatient $routeLabPatient) {}

    /** @param  list<string>  $serviceIds */
    public function handle(User $actor, Visit $visit, string $branchId, array $serviceIds, Request $request): ?string
    {
        return DB::transaction(function () use ($actor, $visit, $branchId, $serviceIds, $request): ?string {
            foreach ($serviceIds as $serviceId) {
                $alreadyRequested = Order::withoutGlobalScopes()
                    ->where('facility_id', $actor->facility_id)
                    ->where('visit_id', $visit->id)
                    ->where('service_id', $serviceId)
                    ->whereIn('status', ['ordered', 'sample_collected'])
                    ->lockForUpdate()
                    ->exists();

                if ($alreadyRequested) {
                    throw ValidationException::withMessages(['service_ids' => 'One of these tests is already requested.']);
                }

                $this->orderTest->handle($actor, $visit, $branchId, ['service_id' => $serviceId], $request);
            }

            return $this->routeLabPatient->handle($visit->refresh());
        });
    }
}
