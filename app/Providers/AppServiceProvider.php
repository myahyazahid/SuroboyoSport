<?php

namespace App\Providers;

use App\Services\WhatsApp\GowaGateway;
use App\Services\WhatsApp\LogGateway;
use App\Services\WhatsApp\WhatsAppGateway;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(WhatsAppGateway::class, fn () => match (config('whatsapp.driver')) {
            'gowa' => new GowaGateway(config('whatsapp.gowa')),
            default => new LogGateway,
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
