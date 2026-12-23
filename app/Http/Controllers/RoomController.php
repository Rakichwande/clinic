<?php

namespace App\Http\Controllers;

use App\Http\Requests\SignInToRoomRequest;
use Illuminate\Http\RedirectResponse;

class RoomController extends Controller
{
    public function store(SignInToRoomRequest $request): RedirectResponse
    {
        $request->session()->put('room_id', $request->validated()['room_id']);

        return back();
    }
}
