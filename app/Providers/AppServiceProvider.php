<?php

namespace App\Providers;

use App\Contracts\LogisticsProvider;
use App\Services\ShipbubbleProvider;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(LogisticsProvider::class, function (): LogisticsProvider {
            return match (config('logistics.provider')) {
                'shipbubble' => $this->app->make(ShipbubbleProvider::class),
                default => throw new \RuntimeException('The configured logistics provider is not supported.'),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
