<?php

namespace App\Http\Controllers;

use App\Actions\Users\CreateUser;
use App\Actions\Users\ResetUserPassword;
use App\Actions\Users\UpdateUser;
use App\Http\Requests\ResetUserPasswordRequest;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', User::class);

        return Inertia::render('users/index', [
            'users' => User::query()
                ->with('role')
                ->where('facility_id', $request->user()->facility_id)
                ->orderBy('name')
                ->orderBy('id')
                ->get()
                ->map(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'username' => $user->username,
                    'email' => $user->email,
                    'is_active' => $user->is_active,
                    'role' => [
                        'id' => $user->role?->id,
                        'name' => $user->role?->name,
                    ],
                ]),
            'roles' => Role::query()
                ->when(! $request->user()->isAdmin(), fn ($query) => $query->where('name', '!=', Role::ADMIN))
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    public function store(StoreUserRequest $request, CreateUser $action): RedirectResponse
    {
        $action->handle(
            $request->user(),
            $request->validated(),
            $request,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User created.')]);

        return to_route('users.index');
    }

    public function edit(Request $request, User $user): Response
    {
        $user = $this->facilityUser($request, $user);
        $this->authorize('update', $user);

        return Inertia::render('users/edit', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'role_id' => $user->role_id,
                'is_active' => $user->is_active,
            ],
            'roles' => Role::query()
                ->when(! $request->user()->isAdmin(), fn ($query) => $query->where('name', '!=', Role::ADMIN))
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    public function update(
        UpdateUserRequest $request,
        User $user,
        UpdateUser $action,
    ): RedirectResponse {
        $user = $this->facilityUser($request, $user);

        $action->handle(
            $request->user(),
            $user,
            $request->validated(),
            $request,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User updated.')]);

        return to_route('users.index');
    }

    public function resetPassword(
        ResetUserPasswordRequest $request,
        User $user,
        ResetUserPassword $action,
    ): RedirectResponse {
        $user = $this->facilityUser($request, $user);

        $action->handle(
            $request->user(),
            $user,
            $request->string('password')->toString(),
            $request,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Password reset.')]);

        return to_route('users.edit', $user);
    }

    private function facilityUser(Request $request, User $user): User
    {
        return User::query()
            ->whereKey($user->getKey())
            ->where('facility_id', $request->user()->facility_id)
            ->firstOrFail();
    }
}
