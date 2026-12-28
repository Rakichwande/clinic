<?php

namespace App\Actions\Setup;

use App\Actions\Audit\RecordAuditEvent;
use App\Models\Price;
use App\Models\QueueEntry;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveSetupRecord
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    /** @param  array<string, mixed>  $data */
    public function handle(User $actor, string $list, Model $record, array $data, Request $request): void
    {
        DB::transaction(function () use ($actor, $list, $record, $data, $request): void {
            if ($list === 'rooms' && $record->exists && ! $data['is_active'] && QueueEntry::withoutGlobalScopes()
                ->where('room_id', $record->getKey())->where('status', '!=', 'completed')->exists()) {
                throw ValidationException::withMessages(['is_active' => 'Move the patients out of this room first.']);
            }

            if ($list === 'prices') {
                $record = $this->price($actor, $data);
            } else {
                $record->forceFill(['facility_id' => $actor->facility_id, ...$data]);

                // A medicine is billed through a service of its own, which is what gets priced.
                if ($list === 'products' && $record->getAttribute('service_id') === null) {
                    $service = Service::withoutGlobalScopes()->firstOrCreate(
                        ['facility_id' => $actor->facility_id, 'code' => 'MED-'.$record->getAttribute('code')],
                        ['name' => trim($record->getAttribute('name').' '.$record->getAttribute('strength')), 'category' => 'medicine', 'is_active' => true],
                    );
                    $record->forceFill(['service_id' => $service->id]);
                }

                $record->save();
            }

            $this->recordAuditEvent->handle($actor, "setup.{$list}_saved", $request, $record, ['values' => $data]);
        });
    }

    /**
     * A new price takes over from its start date; earlier rows are closed, not rewritten.
     *
     * @param  array<string, mixed>  $data
     */
    private function price(User $actor, array $data): Price
    {
        $start = Carbon::parse($data['effective_from'])->startOfDay();
        $rows = Price::withoutGlobalScopes()
            ->where('facility_id', $actor->facility_id)
            ->where('service_id', $data['service_id'])
            ->where('payer_id', $data['payer_id'] ?? null)
            ->where('currency', $data['currency'])
            ->lockForUpdate()
            ->get();
        $price = $rows->first(fn (Price $row) => $row->effective_from !== null && Carbon::parse($row->effective_from)->isSameDay($start))
            ?? new Price;

        foreach ($rows as $row) {
            $from = $row->effective_from === null ? null : Carbon::parse($row->effective_from);

            if (($from === null || $from->lt($start)) && ($row->effective_to === null || Carbon::parse($row->effective_to)->gte($start))) {
                $row->forceFill(['effective_to' => $start->copy()->subDay()->toDateString()])->save();
            }
        }

        $next = $rows->filter(fn (Price $row) => $row->effective_from !== null && Carbon::parse($row->effective_from)->gt($start))
            ->sortBy('effective_from')->first();

        $price->forceFill([
            'facility_id' => $actor->facility_id,
            ...$data,
            'effective_to' => $next === null ? null : Carbon::parse($next->effective_from)->subDay()->toDateString(),
        ])->save();

        return $price;
    }
}
