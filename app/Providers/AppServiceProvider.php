<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {

    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
      \App\Models\Employee::observe(\App\Observers\CareerTimelineObserver::class);
      \App\Models\EmployeeRankHistory::observe(\App\Observers\CareerTimelineObserver::class);
      \App\Models\EmployeePositionHistory::observe(\App\Observers\CareerTimelineObserver::class);
      \App\Models\EmployeeEducation::observe(\App\Observers\CareerTimelineObserver::class);
    }
}
