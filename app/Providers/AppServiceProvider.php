<?php

namespace App\Providers;

use App\Services\AccountService;
use App\Services\CompanyDefaultService;
use App\Services\TransactionService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Register services as singletons for better performance
        $this->app->singleton(AccountService::class);
        $this->app->singleton(TransactionService::class);
        $this->app->singleton(CompanyDefaultService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
