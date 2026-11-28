<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\Inspection;
use App\Models\TireStandard;
use App\Models\User;
use App\Models\Vehicle;
use App\Policies\InspectionPolicy;
use App\Policies\TireStandardPolicy;
use App\Policies\UserPolicy;
use App\Policies\VehiclePolicy;
use Carbon\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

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
        Carbon::setLocale(config('app.locale', 'id'));

        Gate::policy(Vehicle::class, VehiclePolicy::class);
        Gate::policy(TireStandard::class, TireStandardPolicy::class);
        Gate::policy(Inspection::class, InspectionPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
    }
}
