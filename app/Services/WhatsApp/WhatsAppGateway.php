<?php

namespace App\Services\WhatsApp;

interface WhatsAppGateway
{
    /**
     * Kirim pesan teks. $to berupa nomor 62xxx atau JID lengkap (…@s.whatsapp.net / …@g.us).
     *
     * @return string|null ID pesan dari gateway, kalau ada
     *
     * @throws WhatsAppException kalau gateway menolak atau tidak bisa dihubungi
     */
    public function send(string $to, string $message): ?string;
}
