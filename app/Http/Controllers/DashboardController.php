<?php

namespace App\Http\Controllers;

use App\Models\InvoiceItem;
use App\Models\Order;
use App\Models\QueueEntry;
use App\Models\Room;
use App\Models\Visit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        $branchId = $request->session()->get('branch_id');

        abort_unless(is_string($branchId), 403);

        $facilityId = $user->facility_id;
        $cards = [];
        $currentRoom = Room::query()
            ->where('facility_id', $facilityId)
            ->where('branch_id', $branchId)
            ->where('is_active', true)
            ->where('id', $request->session()->get('room_id'))
            ->first(['id', 'type']);
        $canViewStandaloneQueue = $user->can('queue.view')
            && ($user->can('patients.view')
                || (! $user->can('triage.view') && ! $user->can('consultations.view')));

        if ($user->can('patients.view')) {
            $cards[] = [
                'key' => 'reception',
                'label' => 'Reception',
                'count' => null,
                'href' => route('patients.index'),
            ];
        }

        if ($canViewStandaloneQueue) {
            $cards[] = [
                'key' => 'queue',
                'label' => 'Queue',
                'count' => QueueEntry::query()
                    ->where('facility_id', $facilityId)
                    ->where('branch_id', $branchId)
                    ->where('status', 'waiting')
                    ->count(),
                'href' => route('queue.index'),
            ];
        }

        if ($user->can('triage.view')) {
            $cards[] = [
                'key' => 'triage',
                'label' => 'Triage',
                'count' => $currentRoom !== null && $currentRoom->type === 'triage'
                    ? QueueEntry::query()
                        ->where('facility_id', $facilityId)
                        ->where('branch_id', $branchId)
                        ->where('room_id', $currentRoom->id)
                        ->whereIn('status', ['waiting', 'triaged'])
                        ->count()
                    : null,
                'href' => route('triage.index'),
            ];
        }

        if ($user->can('consultations.view')) {
            $cards[] = [
                'key' => 'consultations',
                'label' => 'Consultations',
                'count' => $currentRoom !== null && $currentRoom->type === 'consultation'
                    ? QueueEntry::query()
                        ->where('facility_id', $facilityId)
                        ->where('branch_id', $branchId)
                        ->where('room_id', $currentRoom->id)
                        ->where('status', 'triaged')
                        ->count()
                    : null,
                'href' => route('consultations.index'),
            ];
        }

        if ($user->can('laboratory.view')) {
            $cards[] = [
                'key' => 'laboratory',
                'label' => 'Laboratory',
                'count' => Order::query()
                    ->where('facility_id', $facilityId)
                    ->where('branch_id', $branchId)
                    ->whereIn('status', ['ordered', 'sample_collected'])
                    ->whereHas(
                        'service',
                        fn (Builder $query): Builder => $query
                            ->where('facility_id', $facilityId)
                            ->where('category', 'laboratory'),
                    )
                    ->count(),
                'href' => route('laboratory.index'),
            ];
        }

        if ($user->can('billing.view')) {
            $cards[] = [
                'key' => 'billing',
                'label' => 'Billing',
                'count' => Visit::query()
                    ->where('facility_id', $facilityId)
                    ->where('branch_id', $branchId)
                    ->whereHas(
                        'charges',
                        fn (Builder $query): Builder => $query
                            ->where('facility_id', $facilityId)
                            ->where('status', 'pending')
                            ->whereNotIn(
                                'id',
                                InvoiceItem::query()
                                    ->where('facility_id', $facilityId)
                                    ->select('charge_id'),
                            ),
                    )
                    ->count(),
                'href' => route('billing.index'),
            ];
        }

        if ($user->can('pharmacy.view')) {
            $cards[] = [
                'key' => 'pharmacy',
                'label' => 'Pharmacy',
                'count' => null,
                'href' => route('pharmacy.index'),
            ];
        }

        if ($user->can('users.view')) {
            $cards[] = [
                'key' => 'users',
                'label' => 'Users',
                'count' => null,
                'href' => route('users.index'),
            ];
        }

        if (count($cards) === 1) {
            return redirect()->to($cards[0]['href']);
        }

        return Inertia::render('dashboard', ['cards' => $cards]);
    }
}
