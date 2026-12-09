<?php

namespace App\Services\WhatsApp;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Kirim WA lewat go-whatsapp-web-multidevice (GOWA) yang di-host sendiri.
 * Endpoint: POST {url}/send/message dengan body {"phone": "62xxx@s.whatsapp.net", "message": "..."}.
 */
class GowaGateway implements WhatsAppGateway
{
    /** @param array{url: string, username: ?string, password: ?string, device_id: ?string, timeout: int} $config */
    public function __construct(private array $config) {}

    public function send(string $to, string $message): ?string
    {
        $request = Http::baseUrl($this->config['url'])
            ->acceptJson()
            ->timeout($this->config['timeout'] ?: 15);

        if (filled($this->config['username'])) {
            $request = $request->withBasicAuth((string) $this->config['username'], (string) $this->config['password']);
        }

        if (filled($this->config['device_id'])) {
            $request = $request->withHeaders(['X-Device-Id' => $this->config['device_id']]);
        }

        try {
            $response = $request->post('/send/message', [
                'phone' => self::jid($to),
                'message' => $message,
            ]);
        } catch (ConnectionException $e) {
            throw new WhatsAppException('GOWA tidak bisa dihubungi: '.$e->getMessage(), previous: $e);
        }

        if ($response->failed() || $response->json('code') !== 'SUCCESS') {
            $detail = $response->json('message') ?: mb_substr($response->body(), 0, 200);

            throw new WhatsAppException("GOWA menolak pesan (HTTP {$response->status()}): {$detail}");
        }

        return $response->json('results.message_id');
    }

    /** 6281234 → 6281234@s.whatsapp.net. JID grup/lengkap dibiarkan apa adanya. */
    public static function jid(string $to): string
    {
        return str_contains($to, '@') ? $to : preg_replace('/\D/', '', $to).'@s.whatsapp.net';
    }
}
