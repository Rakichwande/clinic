<?php

use App\Http\Controllers\UserController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::bind('user', fn (string $value): User => User::query()
    ->where('facility_id', auth()->user()?->facility_id)
    ->whereKey($value)
    ->firstOrFail());

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');

    Route::get('users', [UserController::class, 'index'])->name('users.index');
    Route::post('users', [UserController::class, 'store'])->name('users.store');
    Route::get('users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::patch('users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::post('users/{user}/password', [UserController::class, 'resetPassword'])
        ->name('users.password.reset');
});

require __DIR__.'/settings.php';
