<?php

namespace App\Http\Middleware;

use App\Models\Room;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $rooms = collect();
        $currentRoom = null;
        $user = $request->user();
        $branchId = $request->session()->get('branch_id');

        if ($user !== null && is_string($branchId)) {
            $rooms = Room::query()
                ->where('facility_id', $user->facility_id)
                ->where('branch_id', $branchId)
                ->where('is_active', true)
                ->orderBy('name')
                ->orderBy('id')
                ->get(['id', 'name', 'type']);

            $currentRoomId = $request->session()->get('room_id');
            $selectedRoom = is_string($currentRoomId)
                ? $rooms->firstWhere('id', $currentRoomId)
                : null;

            if (is_string($currentRoomId) && $selectedRoom === null) {
                $request->session()->forget('room_id');
            }

            // With only one suitable room there is nothing to choose.
            foreach ([
                'triage.index' => ['triage', 'triage.record'],
                'laboratory.index' => ['laboratory', 'laboratory.view'],
                'billing.index' => ['billing', 'billing.view'],
                'pharmacy.index' => ['pharmacy', 'pharmacy.view'],
            ] as $route => [$type, $permission]) {
                $suitable = $rooms->where('type', $type);

                if ($request->routeIs($route)
                    && $selectedRoom?->type !== $type
                    && $user->can($permission)
                    && $suitable->count() === 1) {
                    $selectedRoom = $suitable->first();
                    $request->session()->put('room_id', $selectedRoom->id);
                }
            }

            $currentRoom = $selectedRoom === null ? null : [
                'id' => $selectedRoom->id,
                'name' => $selectedRoom->name,
                'type' => $selectedRoom->type,
            ];
        }

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
                'canRegisterPatients' => $request->user()?->can('patients.create') ?? false,
                'canStartVisits' => ($request->user()?->can('visits.create') ?? false)
                    && ($request->user()?->can('queue.send') ?? false),
                'canAddCharges' => $request->user()?->can('charges.create') ?? false,
                'canViewPatients' => $request->user()?->can('patients.view') ?? false,
                'canViewQueue' => $request->user()?->can('queue.view') ?? false,
                'canViewTriage' => $request->user()?->can('triage.view') ?? false,
                'canViewConsultations' => $request->user()?->can('consultations.view') ?? false,
                'isAdmin' => $request->user()?->isAdmin() ?? false,
                'canViewUsers' => $request->user()?->can('users.view') ?? false,
                'canViewLaboratory' => $request->user()?->can('laboratory.view') ?? false,
                'canViewBilling' => $request->user()?->can('billing.view') ?? false,
                'canViewPharmacy' => $request->user()?->can('pharmacy.view') ?? false,
            ],
            'rooms' => $rooms->map(fn (Room $room): array => [
                'id' => $room->id,
                'name' => $room->name,
                'type' => $room->type,
            ])->all(),
            'currentRoom' => $currentRoom,
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
