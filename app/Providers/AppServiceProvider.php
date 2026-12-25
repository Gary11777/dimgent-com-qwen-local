<?php

namespace App\Providers;

use App\Boost\Agents\Vibe;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Boost\BoostManager;
use Laravel\Fortify\Fortify;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // The auth surface is stripped (plan section 1.1). The vendor Fortify
        // provider registers auth + passkeys routes during its boot(); calling
        // ignoreRoutes() here — the register phase runs before any boot phase —
        // stops that registration while the package stays installed but unused.
        Fortify::ignoreRoutes();
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->registerBoostAgents();
    }

    /**
     * Register the Mistral Vibe agent with Laravel Boost. Boost only binds its
     * manager on local environments, so there is nothing to do when it is off.
     */
    protected function registerBoostAgents(): void
    {
        if (! $this->app->bound(BoostManager::class)) {
            return;
        }

        $manager = $this->app->make(BoostManager::class);

        if (! array_key_exists('vibe', $manager->getAgents())) {
            $manager->registerAgent('vibe', Vibe::class);
        }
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
