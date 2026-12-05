<?php

namespace App\Providers;

use App\Services\Doran\DoranLoginPort;
use App\Services\Doran\SyntheticDoranLogin;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(DoranLoginPort::class, SyntheticDoranLogin::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
