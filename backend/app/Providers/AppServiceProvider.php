<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;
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
        // TLS terminates at Cloudflare; the ingress speaks plain HTTP to us.
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        // Strict mode for development
        Model::shouldBeStrict(! $this->app->isProduction());
        
        // Prevent lazy loading in development
        Model::preventLazyLoading(! $this->app->isProduction());
        
        // Prevent silently discarding attributes
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());
    }
}
