<?php

namespace App\Actions\Users;

use App\Actions\Audit\RecordAuditEvent;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CreateUser
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(User $actor, array $data, Request $request): User
    {
        return DB::transaction(function () use ($actor, $data, $request): User {
            $user = User::create([
                'facility_id' => $actor->facility_id,
                'role_id' => $data['role_id'],
                'username' => $data['username'],
                'name' => $data['name'],
                'email' => $data['email'] ?? null,
                'password' => $data['password'],
                'is_active' => $data['is_active'],
            ]);

            // A new user starts in the creator's branch; an administrator widens it on Branch access.
            $branchId = $request->session()->get('branch_id');

            if (is_string($branchId)) {
                $user->branches()->attach($branchId);
            }

            $this->recordAuditEvent->handle($actor, 'users.created', $request, $user);

            return $user;
        });
    }
}
