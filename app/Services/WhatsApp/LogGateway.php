<?php

namespace App\Services\WhatsApp;

use Illuminate\Support\Facades\Log;

/** Driver untuk lokal & testing: pesan tidak dikirim, hanya dicatat di log. */
class LogGateway implements WhatsAppGateway
{
    public function send(string $to, string $message): ?string
    {
        Log::info("[WA ke {$to}]\n{$message}");

        return null;
    }
}
