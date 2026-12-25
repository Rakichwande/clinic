<?php

namespace App\Http\Controllers;

use App\Actions\Users\UpdateBranchAccess;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BranchAccessController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->isAdmin(), 403);
        $facilityId = $request->user()->facility_id;

        return Inertia::render('users/branch-access', [
            'branches' => Branch::query()->where('facility_id', $facilityId)->orderBy('name')->get(['id', 'name', 'code']),
            'users' => User::query()->where('facility_id', $facilityId)->with(['role', 'branches'])->orderBy('name')->get()
                ->map(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'username' => $user->username,
                    'role' => $user->role?->name ?? '—',
                    'is_active' => $user->is_active,
                    'all_branches' => $user->all_branches,
                    'branch_ids' => $user->branches->pluck('id'),
                ]),
            'history' => AuditLog::query()->where('facility_id', $facilityId)->where('event', 'users.branch_access_changed')
                ->with(['actor:id,name', 'subject'])->latest()->limit(10)->get()
                ->map(fn (AuditLog $log): array => [
                    'id' => $log->id,
                    'by' => $log->actor?->name,
                    'for' => $log->subject?->getAttribute('name'),
                    'at' => $log->created_at?->toIso8601String(),
                ]),
        ]);
    }

    public function update(Request $request, UpdateBranchAccess $action): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $data = $request->validate([
            'users' => ['required', 'array', 'min:1', 'max:500'],
            'users.*.id' => ['required', 'uuid'],
            'users.*.all_branches' => ['required', 'boolean'],
            'users.*.branch_ids' => ['sometimes', 'array'],
            'users.*.branch_ids.*' => ['uuid'],
        ]);
        $action->handle($request->user(), $data['users'], $request);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Branch access saved.']);

        return to_route('branch-access.index');
    }
}
