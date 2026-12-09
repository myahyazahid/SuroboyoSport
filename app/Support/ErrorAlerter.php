<?php

namespace App\Support;

use App\Services\BookingNotifier;
use App\Services\WhatsApp\WhatsAppException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Throwable;

/**
 * Monitoring error sederhana: setiap error yang tercatat di log juga dikirim lewat WA ke
 * WA_ADMIN_TARGET, paling sering sekali per 15 menit untuk error yang sama, supaya tidak banjir.
 */
class ErrorAlerter
{
    public const THROTTLE_SECONDS = 900;

    public static function report(Throwable $e): void
    {
        if (! app()->isProduction() && ! config('whatsapp.alert_errors_in_dev', false)) {
            return;
        }

        // Error WA sendiri tidak dikirim lewat WA (bisa berputar terus).
        if ($e instanceof WhatsAppException || blank(config('whatsapp.admin_target'))) {
            return;
        }

        try {
            $key = 'error-alert:'.md5($e::class.'|'.$e->getFile().'|'.$e->getLine());
            if (! Cache::add($key, true, self::THROTTLE_SECONDS)) {
                return;
            }

            $where = Str::after($e->getFile(), base_path().DIRECTORY_SEPARATOR).':'.$e->getLine();
            $url = app()->runningInConsole() ? 'console/queue' : request()->fullUrl();

            app(BookingNotifier::class)->errorAlert(implode("\n", [
                '*Error di '.config('app.name').'* ⚠️',
                '',
                class_basename($e).': '.Str::limit($e->getMessage(), 300),
                "Lokasi: {$where}",
                "URL: {$url}",
                'Waktu: '.now()->format('d M Y H:i:s'),
                '',
                'Detail lengkap ada di storage/logs. Error yang sama tidak dikirim lagi selama 15 menit.',
            ]));
        } catch (Throwable) {
            // Monitoring tidak boleh membuat error baru.
        }
    }
}
