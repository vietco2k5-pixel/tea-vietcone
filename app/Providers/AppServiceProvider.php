<?php

namespace App\Providers;

use App\Domain\Account\Address;
use App\Domain\Account\AddressPolicy;
use App\Domain\Advisor\Llm\LlmClient;
use App\Domain\Advisor\Llm\OrcaRouterClient;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(LlmClient::class, OrcaRouterClient::class);
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Address::class, AddressPolicy::class);
    }
}
