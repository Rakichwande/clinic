<?php

namespace App\Actions\Users;

use App\Actions\Audit\RecordAuditEvent;
use App\Models\Branch;
use App\Models\Facility;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateBranchAccess
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    /** @param  array<int, array{id: string, all_branches: bool, branch_ids?: array<int, string>}>  $changes */
    public function handle(User $actor, array $changes, Request $request): void
    {
        DB::transaction(function () use ($actor, $changes, $request): void {
            Facility::query()->whereKey($actor->facility_id)->lockForUpdate()->firstOrFail();
            $valid = Branch::withoutGlobalScope('facility')->where('facility_id', $actor->facility_id)->pluck('id')->all();

            foreach ($changes as $change) {
                $user = User::query()->where('facility_id', $actor->facility_id)->whereKey($change['id'])->firstOrFail();
                $all = (bool) $change['all_branches'];
                $ids = array_values(array_intersect($change['branch_ids'] ?? [], $valid));

                if (! $all && $ids === [] && $user->is_active) {
                    throw ValidationException::withMessages(['users' => "{$user->name} needs at least one branch."]);
                }

                $before = ['all' => $user->all_branches, 'branches' => $user->branches()->withoutGlobalScope('facility')->pluck('branches.id')->all()];
                $user->update(['all_branches' => $all]);
                $user->branches()->sync($all ? [] : $ids);
                $this->recordAuditEvent->handle($actor, 'users.branch_access_changed', $request, $user, [
                    'before' => $before,
                    'after' => ['all' => $all, 'branches' => $all ? [] : $ids],
                ]);
            }

            if (! User::query()->findOrFail($actor->id)->canAccessBranch((string) $request->session()->get('branch_id'))) {
                throw ValidationException::withMessages(['users' => 'You cannot remove your own access to the branch you are in.']);
            }

            // Someone must always be able to manage every branch.
            if (! User::query()->where('facility_id', $actor->facility_id)->where('is_active', true)->where('all_branches', true)
                ->whereHas('role', fn ($query) => $query->where('name', Role::ADMIN))->exists()) {
                throw ValidationException::withMessages(['users' => 'Keep at least one active administrator with all branches.']);
            }
        });
    }
}
