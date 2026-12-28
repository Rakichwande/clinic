<?php

namespace App\Actions\Setup;

use App\Actions\Audit\RecordAuditEvent;
use App\Models\QueueEntry;
use App\Models\Room;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** A room that patients have passed through stays on record; it can only be switched off. */
class DeleteRoom
{
    private const COLUMNS = ['room_id', 'from_room_id', 'return_room_id', 'destination_room_id', 'doctor_room_id'];

    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    public function handle(User $actor, Room $room, Request $request): void
    {
        DB::transaction(function () use ($actor, $room, $request): void {
            $locked = Room::withoutGlobalScopes()->whereKey($room->getKey())->lockForUpdate()->firstOrFail();

            $used = QueueEntry::withoutGlobalScopes()
                ->where(function ($query) use ($locked): void {
                    foreach (self::COLUMNS as $column) {
                        $query->orWhere($column, $locked->id);
                    }
                })
                ->exists();

            if ($used) {
                throw ValidationException::withMessages([
                    'room' => "{$locked->name} has patient records, so it cannot be deleted. Edit it and untick Active instead.",
                ]);
            }

            $this->recordAuditEvent->handle($actor, 'setup.room_deleted', $request, $locked, [
                'name' => $locked->name, 'type' => $locked->type, 'branch_id' => $locked->branch_id,
            ]);
            $locked->delete();
        });
    }
}
