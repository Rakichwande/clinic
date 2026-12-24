<?php

namespace App\Actions\Laboratory;

use App\Actions\Audit\RecordAuditEvent;
use App\Models\Order;
use App\Models\QueueEntry;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReturnToDoctor
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    public function handle(User $actor, Visit $visit, string $branchId, Request $request): void
    {
        DB::transaction(function () use ($actor, $visit, $branchId, $request): void {
            $queueEntry = QueueEntry::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('branch_id', $branchId)
                ->where('visit_id', $visit->id)
                ->whereNotNull('return_room_id')
                ->lockForUpdate()
                ->first();

            if ($queueEntry === null) {
                throw ValidationException::withMessages(['visit' => 'This patient was not sent from a consultation room.']);
            }

            $unfinished = Order::withoutGlobalScopes()
                ->where('facility_id', $actor->facility_id)
                ->where('visit_id', $visit->id)
                ->whereIn('status', ['ordered', 'sample_collected'])
                ->exists();

            if ($unfinished) {
                throw ValidationException::withMessages(['visit' => 'Submit or remove the remaining tests first.']);
            }

            $queueEntry->update([
                'from_room_id' => $queueEntry->room_id,
                'room_id' => $queueEntry->return_room_id,
                'return_room_id' => null,
                'arrived_at' => now(),
            ]);

            $this->recordAuditEvent->handle($actor, 'queue.returned_from_lab', $request, $queueEntry, [
                'visit_id' => $visit->id,
            ]);
        });
    }
}
