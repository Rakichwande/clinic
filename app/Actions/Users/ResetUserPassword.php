<?php

namespace App\Actions\Users;

use App\Actions\Audit\RecordAuditEvent;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ResetUserPassword
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    public function handle(User $actor, User $user, string $password, Request $request): User
    {
        return DB::transaction(function () use ($actor, $user, $password, $request): User {
            $user->password = $password;
            $user->save();

            $this->recordAuditEvent->handle($actor, 'users.password_reset', $request, $user);

            return $user;
        });
    }
}
