<?php

namespace App\Providers;

use App\Models\Facility;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        Gate::before(function (User $user, string $ability, array $arguments): ?bool {
            if (! str_contains($ability, '.')) {
                return null;
            }

            foreach ($arguments as $argument) {
                if (! $argument instanceof Model) {
                    continue;
                }

                $facilityId = $argument instanceof Facility
                    ? $argument->getKey()
                    : $argument->getAttribute('facility_id');

                if ($facilityId !== $user->facility_id) {
                    return false;
                }
            }

            return $user->hasPermissionTo($ability);
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
