<?php

namespace App\Actions\Queue;

use App\Models\Room;
use Illuminate\Http\Request;

class SignedInRoom
{
    /** The active room of this type that the user is signed in to, in their branch. */
    public function ofType(Request $request, string $type): ?Room
    {
        $roomId = $request->session()->get('room_id');

        return is_string($roomId)
            ? Room::query()
                ->where('facility_id', $request->user()->facility_id)
                ->where('branch_id', $request->session()->get('branch_id'))
                ->where('type', $type)
                ->where('is_active', true)
                ->whereKey($roomId)
                ->first()
            : null;
    }
}
