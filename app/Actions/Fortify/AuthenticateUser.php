<?php

namespace App\Actions\Fortify;

use App\Actions\Audit\RecordAuditEvent;
use App\Models\Branch;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthenticateUser
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    public function __invoke(Request $request): ?User
    {
        $validated = $request->validate([
            'facility_code' => ['required', 'string', 'max:64'],
            'branch_code' => ['required', 'string', 'max:64'],
        ]);

        $facility = Facility::query()
            ->where('code', Str::of($validated['facility_code'])->trim()->upper()->toString())
            ->first();

        if ($facility === null) {
            return null;
        }

        $branch = Branch::withoutGlobalScope('facility')
            ->where('facility_id', $facility->getKey())
            ->where('code', Str::of($validated['branch_code'])->trim()->upper()->toString())
            ->first();

        if ($branch === null) {
            return null;
        }

        $user = User::query()
            ->where('facility_id', $facility->getKey())
            ->where('username', Str::lower($request->string('username')->trim()->toString()))
            ->where('is_active', true)
            ->first();

        if (
            $user === null ||
            ! Hash::check($request->string('password')->toString(), $user->password)
        ) {
            return null;
        }

        $request->session()->put([
            'facility_id' => $facility->getKey(),
            'branch_id' => $branch->getKey(),
        ]);

        $this->recordAuditEvent->handle($user, 'auth.login', $request);

        return $user;
    }
}
