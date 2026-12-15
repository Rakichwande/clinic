<?php

use App\Http\Controllers\ChargeController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\QueueController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VisitController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::bind('user', fn (string $value): User => User::query()
    ->where('facility_id', auth()->user()?->facility_id)
    ->whereKey($value)
    ->firstOrFail());

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');

    Route::get('patients', [PatientController::class, 'index'])->name('patients.index');
    Route::post('patients', [PatientController::class, 'store'])->name('patients.store');
    Route::post('patients/{patient}/visits', [VisitController::class, 'store'])
        ->name('patients.visits.store');
    Route::get('queue', [QueueController::class, 'index'])->name('queue.index');
    Route::post('visits/{visit}/charges', [ChargeController::class, 'store'])
        ->name('visits.charges.store');

    Route::get('users', [UserController::class, 'index'])->name('users.index');
    Route::post('users', [UserController::class, 'store'])->name('users.store');
    Route::get('users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::patch('users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::post('users/{user}/password', [UserController::class, 'resetPassword'])
        ->name('users.password.reset');
});

require __DIR__.'/settings.php';
