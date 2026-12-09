<?php

namespace App\Providers;

use App\Services\Payments\FakeGateway;
use App\Services\Payments\MidtransGateway;
use App\Services\Payments\QrisGateway;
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

        // Null kalau QRIS otomatis belum dikonfigurasi (PAYMENT_GATEWAY=none).
        $this->app->singleton(QrisGateway::class, fn () => match (config('payment.gateway')) {
            'midtrans' => new MidtransGateway(
                (string) config('payment.midtrans.server_key'),
                (bool) config('payment.midtrans.production'),
                (string) config('payment.midtrans.acquirer'),
                (int) config('payment.midtrans.timeout'),
            ),
            'fake' => new FakeGateway,
            default => null,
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
