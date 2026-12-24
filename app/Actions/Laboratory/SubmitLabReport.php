<?php

namespace App\Actions\Laboratory;

use App\Models\LabResult;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Saves every filled row of a test at once. A partial report stays open;
 * a complete one is approved, which locks it and shows it to the doctor.
 */
class SubmitLabReport
{
    public function __construct(private EnterResult $enterResult, private ApproveResults $approveResults) {}

    /** @param  list<array{component_id: string, value?: string|null, interpretation?: string|null, is_anomalous?: bool}>  $rows */
    public function handle(User $actor, Order $order, string $branchId, array $rows, bool $partial, Request $request): void
    {
        DB::transaction(function () use ($actor, $order, $branchId, $rows, $partial, $request): void {
            foreach ($rows as $row) {
                $value = trim((string) ($row['value'] ?? ''));
                $interpretation = $row['interpretation'] ?? null;

                if ($value === '' && $interpretation === null) {
                    // A cleared row removes what was saved earlier, unless it is already approved.
                    LabResult::withoutGlobalScopes()
                        ->where('facility_id', $actor->facility_id)
                        ->where('order_id', $order->id)
                        ->where('test_component_id', $row['component_id'])
                        ->whereNull('approved_at')
                        ->delete();

                    continue;
                }

                $this->enterResult->handle($actor, $order, $branchId, [
                    'component_id' => $row['component_id'],
                    'result_value' => $value !== '' ? $value : (string) $interpretation,
                    'interpretation' => $interpretation,
                    'is_anomalous' => (bool) ($row['is_anomalous'] ?? false),
                ], $request);
            }

            if (! $partial) {
                $this->approveResults->handle($actor, $order, $branchId, $request);
            }
        });
    }
}
