<?php

namespace App\Actions\Laboratory;

use App\Actions\Orders\OrderTest;
use App\Models\Order;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderAndSendToLab
{
    public function __construct(private SendToLab $sendToLab, private OrderTest $orderTest, private RouteLabPatient $routeLabPatient) {}

    /** @param  array<int, string>  $serviceIds */
    public function handle(User $actor, Visit $visit, array $serviceIds, Request $request): void
    {
        $branchId = (string) $request->session()->get('branch_id');

        DB::transaction(function () use ($actor, $visit, $serviceIds, $branchId, $request): void {
            $this->sendToLab->handle($actor, $visit, $branchId, $request);
            $open = Order::withoutGlobalScopes()
                ->where('visit_id', $visit->id)
                ->whereIn('status', ['ordered', 'sample_collected'])
                ->pluck('service_id')
                ->all();

            foreach (array_diff($serviceIds, $open) as $serviceId) {
                $this->orderTest->handle($actor, $visit, $branchId, ['service_id' => $serviceId], $request);
            }

            // Ordering may leave a cash patient owing, so route again.
            $this->routeLabPatient->handle($visit);
        });
    }
}
