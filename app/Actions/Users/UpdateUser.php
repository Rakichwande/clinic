<?php

namespace App\Actions\Users;

use App\Actions\Audit\RecordAuditEvent;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UpdateUser
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(User $actor, User $user, array $data, Request $request): User
    {
        return DB::transaction(function () use ($actor, $user, $data, $request): User {
            $user->update([
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['email'] ?? null,
                'role_id' => $data['role_id'],
                'is_active' => $data['is_active'],
            ]);

            $this->recordAuditEvent->handle($actor, 'users.updated', $request, $user, [
                'changed_fields' => array_keys($user->getChanges()),
            ]);

            return $user;
        });
    }
}
