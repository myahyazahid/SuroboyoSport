<?php

namespace App\Services;

use App\Enums\WaMessageStatus;
use App\Enums\WaMessageType;
use App\Jobs\SendWhatsAppMessage;
use App\Models\Booking;
use App\Models\Settlement;
use App\Models\WaMessage;
use App\Support\IndoDate;
use App\Support\Money;
use App\Support\Phone;

/**
 * Menyusun & mengantrekan WA untuk pemain, venue, dan admin.
 * Setiap pesan dicatat di wa_messages, lalu dikirim oleh queue worker setelah transaksi selesai.
 */
class BookingNotifier
{
    /** Pembayaran disetujui: WA e-tiket ke pemain + kabar booking baru ke venue. */
    public function bookingPaid(Booking $booking): void
    {
        $booking->loadMissing(['venue', 'court']);

        $this->queue($booking, WaMessageType::BookingPaid, $booking->customer_phone, $this->paidText($booking));

        if ($venuePhone = Phone::normalize($booking->venue->whatsapp)) {
            $this->queue($booking, WaMessageType::VenueNewBooking, $venuePhone, $this->venueText($booking));
        }
    }

    public function paymentRejected(Booking $booking): void
    {
        $booking->loadMissing(['venue', 'court', 'payment']);

        $this->queue($booking, WaMessageType::PaymentRejected, $booking->customer_phone, $this->rejectedText($booking));
    }

    /** Bukti transfer baru masuk: kabari nomor/grup admin kalau diatur di WA_ADMIN_TARGET. */
    public function proofSubmitted(Booking $booking): void
    {
        $target = $this->adminTarget();

        if ($target === null) {
            return;
        }

        $booking->loadMissing(['venue', 'payment']);
        $text = implode("\n", [
            '*Bukti transfer baru* 🔔',
            '',
            "Kode: *{$booking->code}*",
            "Venue: {$booking->venue->name}",
            'Nominal: *'.Money::rupiah($booking->payment->amount).'*',
            "Pemesan: {$booking->customer_name}",
            '',
            'Cek & approve: '.route('filament.admin.resources.bookings.view', $booking),
        ]);

        $this->queue($booking, WaMessageType::AdminNewProof, $target, $text);
    }

    /** QRIS dibayar setelah slot dilepas dan slotnya sudah diambil orang lain. */
    public function latePayment(Booking $booking): void
    {
        $booking->loadMissing(['venue', 'court']);

        $text = implode("\n", [
            "Halo {$booking->customer_name}, pembayaran QRIS untuk booking *{$booking->code}* sudah kami terima.",
            '',
            'Sayangnya pembayaran masuk setelah batas waktu, dan slot '.$this->schedule($booking)." di {$booking->venue->name} sudah tidak tersedia.",
            '',
            'Uangmu akan dikembalikan *penuh*. Admin Suroboyo Sport akan menghubungimu lewat WA ini untuk nomor rekening / e-wallet tujuan refund.',
            '',
            'Detail: '.route('bookings.show', $booking),
            '',
            '_Suroboyo Sport_',
        ]);

        $this->queue($booking, WaMessageType::LatePayment, $booking->customer_phone, $text);
    }

    /** Ada uang QRIS yang harus dikembalikan / dicek admin. */
    public function adminRefundDue(Booking $booking, string $reason): void
    {
        if (! $target = $this->adminTarget()) {
            return;
        }

        $booking->loadMissing('venue');
        $text = implode("\n", [
            '*Pembayaran QRIS perlu dicek* ⚠️',
            '',
            "Kode: *{$booking->code}*",
            "Venue: {$booking->venue->name}",
            "Pemesan: {$booking->customer_name} (".Phone::display($booking->customer_phone).')',
            "Catatan: {$reason}",
            '',
            'Detail: '.route('filament.admin.resources.bookings.view', $booking),
        ]);

        $this->queue($booking, WaMessageType::AdminRefundDue, $target, $text);
    }

    /** Settlement mingguan sudah ditransfer: kabari nomor WA venue. */
    public function settlementTransferred(Settlement $settlement): void
    {
        $settlement->loadMissing('venue');
        $phone = Phone::normalize($settlement->venue->whatsapp);

        if (! $phone) {
            return;
        }

        $text = implode("\n", array_filter([
            '*Settlement sudah ditransfer* 💸',
            '',
            "Venue: {$settlement->venue->name}",
            'Periode main: '.$settlement->periodLabel(),
            "Booking online: {$settlement->bookings_count}",
            'Jumlah transfer: *'.Money::rupiah($settlement->net).'*',
            $settlement->venue->bank_name ? "Ke: {$settlement->venue->bank_name} {$settlement->venue->bank_account_number}" : null,
            '',
            'Rincian & bukti transfer ada di menu Settlement dashboard mitra.',
        ], fn ($line) => $line !== null));

        $this->queueTo(null, WaMessageType::SettlementTransferred, $phone, $text);
    }

    /** Alert error aplikasi ke nomor/grup admin (dipanggil ErrorAlerter, sudah dibatasi frekuensinya). */
    public function errorAlert(string $text): void
    {
        if ($target = $this->adminTarget()) {
            $this->queueTo(null, WaMessageType::ErrorAlert, $target, $text);
        }
    }

    /** Kirim ulang pesan yang gagal (dipakai tombol di panel admin). */
    /** Kode OTP untuk membuktikan nomor WA milik pemain yang sedang login. */
    public function phoneOtp(string $phone, string $code, int $minutes): void
    {
        $this->queueTo(null, WaMessageType::PhoneOtp, $phone, "Kode verifikasi Suroboyo Sport: *{$code}*\n\nBerlaku {$minutes} menit. Jangan berikan kode ini ke siapa pun, termasuk yang mengaku dari Suroboyo Sport.");
    }

    /** Kirim WA bebas (dipakai notifikasi turnamen). */
    public function send(WaMessageType $type, string $to, string $body, ?int $registrationId = null): WaMessage
    {
        $message = WaMessage::create([
            'tournament_registration_id' => $registrationId,
            'type' => $type,
            'recipient' => $to,
            'body' => $body,
            'status' => WaMessageStatus::Queued,
        ]);

        SendWhatsAppMessage::dispatch($message);

        return $message;
    }

    /** Nomor / grup admin dari WA_ADMIN_TARGET (null kalau tidak diatur). */
    public function adminRecipient(): ?string
    {
        return $this->adminTarget();
    }

    public function retry(WaMessage $message): void
    {
        $message->update(['status' => WaMessageStatus::Queued, 'error' => null]);
        SendWhatsAppMessage::dispatch($message);
    }

    private function queue(Booking $booking, WaMessageType $type, string $to, string $body): WaMessage
    {
        return $this->queueTo($booking, $type, $to, $body);
    }

    private function queueTo(?Booking $booking, WaMessageType $type, string $to, string $body): WaMessage
    {
        $message = WaMessage::create([
            'booking_id' => $booking?->id,
            'type' => $type,
            'recipient' => $to,
            'body' => $body,
            'status' => WaMessageStatus::Queued,
        ]);

        SendWhatsAppMessage::dispatch($message);

        return $message;
    }

    private function adminTarget(): ?string
    {
        $target = trim((string) config('whatsapp.admin_target'));

        if ($target === '') {
            return null;
        }

        return str_contains($target, '@') ? $target : Phone::normalize($target);
    }

    private function schedule(Booking $booking): string
    {
        return IndoDate::long($booking->day()).', '.$booking->timeLabel().' WIB';
    }

    private function paidText(Booking $booking): string
    {
        return implode("\n", [
            "Halo {$booking->customer_name}, pembayaranmu sudah *lunas* ✅",
            '',
            "Kode booking: *{$booking->code}*",
            "Venue: {$booking->venue->name}",
            "Lapangan: {$booking->court->name}",
            'Jadwal: '.$this->schedule($booking),
            '',
            'E-tiket: '.$booking->ticketUrl(),
            '',
            'Tunjukkan e-tiket atau sebutkan kode booking ke penjaga venue saat datang. Sampai ketemu di lapangan!',
            '',
            '_Suroboyo Sport_',
        ]);
    }

    private function venueText(Booking $booking): string
    {
        return implode("\n", [
            '*Booking baru masuk* 📅',
            '',
            "Kode: *{$booking->code}*",
            "Lapangan: {$booking->court->name}",
            'Jadwal: '.$this->schedule($booking),
            "Pemesan: {$booking->customer_name} (".Phone::display($booking->customer_phone).')',
            'Sudah lunas dibayar lewat Suroboyo Sport.',
            '',
            'Cek tiket: '.$booking->ticketUrl(),
        ]);
    }

    private function rejectedText(Booking $booking): string
    {
        $reason = $booking->payment?->reject_reason ?: 'Pembayaran tidak dapat kami cocokkan.';

        return implode("\n", [
            "Halo {$booking->customer_name}, maaf, pembayaran booking *{$booking->code}* ditolak.",
            '',
            "Alasan: {$reason}",
            '',
            "Venue: {$booking->venue->name}",
            'Jadwal: '.$this->schedule($booking),
            '',
            'Slot sudah dilepas. Kalau kamu yakin sudah transfer, hubungi admin Suroboyo Sport dengan menyebut kode booking ini.',
            '',
            'Detail: '.route('bookings.show', $booking),
            '',
            '_Suroboyo Sport_',
        ]);
    }
}
