<?php

namespace App\Providers;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Pulse\Facades\Pulse;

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

        Pulse::user(fn (Authenticatable $user): array => ['name' => 'Usuario']);

        Gate::define('manage-platform', fn (User $user) => $user->isSuperAdmin());
        Gate::define('viewPulse', fn (?User $user): bool => $user?->isSuperAdmin() ?? false);
        Gate::define('manage-catalog', fn (User $user) => $user->isAdmin());
        Gate::define('manage-tenant', fn (User $user) => $user->isAdmin());
        Gate::define('view-reports', fn (User $user) => $user->isAdmin());
        Gate::define('manage-users', fn (User $user) => $user->isAdmin());
        Gate::define('view-customers', fn (User $user) => $user->isAdmin());
        Gate::define('manage-returns', fn (User $user) => $user->isCashier());
        Gate::define('operate-pos', fn (User $user) => $user->isCashier());
        Gate::define('operate-cash', fn (User $user) => $user->isCashier());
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
