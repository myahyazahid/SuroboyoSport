<?php

namespace App\Services;

use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Enums\WaMessageType;
use App\Models\TournamentRegistration;
use App\Models\User;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;
use Throwable;

/** WA ke kapten tim + lonceng panel untuk pendaftaran turnamen. */
class RegistrationNotifier
{
    public function __construct(private BookingNotifier $wa) {}

    /** Lunas / gratis: kabari kapten (terdaftar atau menunggu persetujuan panitia). */
    public function paid(TournamentRegistration $reg): void
    {
        $reg->loadMissing('tournament.venue');
        $t = $reg->tournament;
        $confirmed = $reg->status === RegistrationStatus::Confirmed;

        $this->wa->send(WaMessageType::TournamentRegistered, $reg->captain_phone, implode("\n", [
            $confirmed
                ? "Halo {$reg->captain_name}, *{$reg->team_name}* resmi terdaftar di *{$t->title}* 🏆"
                : "Halo {$reg->captain_name}, pembayaran pendaftaran *{$reg->team_name}* untuk *{$t->title}* sudah kami terima ✅",
            '',
            "Kode pendaftaran: *{$reg->code}*",
            "Venue: {$t->venue->name}",
            'Tanggal: '.$t->dateLabel(),
            '',
            $confirmed
                ? 'Jadwal pertandingan dikirim lagi setelah pendaftaran ditutup.'
                : 'Panitia akan meninjau pendaftaranmu. Kami kabari lagi lewat WA ini.',
            '',
            'Detail: '.route('tournament-registrations.show', $reg),
            '',
            '_Suroboyo Sport_',
        ]), $reg->id);

        $this->bell($this->organizerUsers($reg), "Pendaftar baru: {$reg->team_name}", $t->title.($confirmed ? '' : ' · perlu disetujui'));
    }

    public function approved(TournamentRegistration $reg): void
    {
        $reg->loadMissing('tournament');

        $this->wa->send(WaMessageType::TournamentRegistered, $reg->captain_phone, implode("\n", [
            "Halo {$reg->captain_name}, *{$reg->team_name}* disetujui panitia dan resmi terdaftar di *{$reg->tournament->title}* 🏆",
            '',
            "Kode pendaftaran: *{$reg->code}*",
            'Detail: '.route('tournament-registrations.show', $reg),
            '',
            '_Suroboyo Sport_',
        ]), $reg->id);
    }

    public function declined(TournamentRegistration $reg): void
    {
        $reg->loadMissing('tournament');
        $paid = $reg->paid_at !== null && $reg->total > 0;

        $this->wa->send(WaMessageType::TournamentDeclined, $reg->captain_phone, implode("\n", array_filter([
            "Halo {$reg->captain_name}, maaf, pendaftaran *{$reg->team_name}* di *{$reg->tournament->title}* tidak disetujui panitia.",
            '',
            "Alasan: {$reg->decline_reason}",
            $paid ? '' : null,
            $paid ? 'Uang pendaftaran '.Money::rupiah($reg->total).' akan dikembalikan penuh. Admin akan menghubungimu untuk tujuan refund.' : null,
            '',
            '_Suroboyo Sport_',
        ], fn ($l) => $l !== null)), $reg->id);
    }

    public function paymentRejected(TournamentRegistration $reg): void
    {
        $reg->loadMissing(['tournament', 'payment']);

        $this->wa->send(WaMessageType::TournamentPaymentRejected, $reg->captain_phone, implode("\n", [
            "Halo {$reg->captain_name}, maaf, pembayaran pendaftaran *{$reg->code}* ({$reg->tournament->title}) ditolak.",
            '',
            'Alasan: '.($reg->payment?->reject_reason ?: 'Pembayaran tidak dapat kami cocokkan.'),
            '',
            'Kuota dilepas. Kalau kamu yakin sudah transfer, hubungi admin dengan menyebut kode ini.',
            '',
            '_Suroboyo Sport_',
        ]), $reg->id);
    }

    /** QRIS masuk setelah kuota habis / pendaftaran ditutup. */
    public function latePayment(TournamentRegistration $reg): void
    {
        $reg->loadMissing('tournament');

        $this->wa->send(WaMessageType::TournamentUpdate, $reg->captain_phone, implode("\n", [
            "Halo {$reg->captain_name}, pembayaran QRIS pendaftaran *{$reg->code}* sudah kami terima.",
            '',
            "Sayangnya pembayaran masuk setelah batas waktu dan kuota {$reg->tournament->title} sudah penuh / pendaftaran ditutup.",
            'Uangmu akan dikembalikan *penuh*. Admin akan menghubungimu lewat WA ini.',
            '',
            '_Suroboyo Sport_',
        ]), $reg->id);

        $this->bell($this->admins(), "Refund pendaftaran {$reg->code}", 'QRIS dibayar setelah kuota habis / pendaftaran tutup.');
    }

    public function proofSubmitted(TournamentRegistration $reg): void
    {
        $reg->loadMissing(['tournament', 'payment']);
        $url = route('filament.admin.resources.pendaftaran-turnamen.index');

        $this->bell($this->admins(), "Bukti transfer turnamen: {$reg->code}", $reg->tournament->title.' · '.Money::rupiah($reg->payment?->amount), $url);

        if ($target = $this->wa->adminRecipient()) {
            $this->wa->send(WaMessageType::AdminNewProof, $target, implode("\n", [
                '*Bukti transfer pendaftaran turnamen* 🔔',
                '',
                "Kode: *{$reg->code}*",
                "Turnamen: {$reg->tournament->title}",
                'Nominal: *'.Money::rupiah($reg->payment?->amount).'*',
                "Tim: {$reg->team_name}",
                '',
                'Cek & approve: '.$url,
            ]), $reg->id);
        }
    }

    /** Turnamen dibatalkan admin: kabari kapten, sebutkan refund kalau sudah bayar. */
    public function tournamentCancelled(TournamentRegistration $reg, bool $refund): void
    {
        $reg->loadMissing('tournament');
        $t = $reg->tournament;

        $this->wa->send(WaMessageType::TournamentUpdate, $reg->captain_phone, implode("\n", array_filter([
            "Halo {$reg->captain_name}, mohon maaf, *{$t->title}* dibatalkan.",
            $t->cancel_reason ? "Alasan: {$t->cancel_reason}" : null,
            '',
            $refund
                ? 'Uang pendaftaran *'.Money::rupiah($reg->refundableAmount()).'* dikembalikan penuh. Admin akan menghubungimu lewat WA ini untuk tujuan transfer.'
                : 'Tagihan pendaftaranmu sudah kami batalkan, tidak perlu dibayar.',
            '',
            '_Suroboyo Sport_',
        ], fn ($l) => $l !== null)), $reg->id);
    }

    public function refunded(TournamentRegistration $reg): void
    {
        $reg->loadMissing('tournament');

        $this->wa->send(WaMessageType::TournamentRefunded, $reg->captain_phone, implode("\n", array_filter([
            "Halo {$reg->captain_name}, refund pendaftaran *{$reg->code}* ({$reg->tournament->title}) sudah kami transfer 💸",
            '',
            'Jumlah: *'.Money::rupiah($reg->refund_amount).'*',
            $reg->refund_note ? "Catatan: {$reg->refund_note}" : null,
            '',
            '_Suroboyo Sport_',
        ], fn ($l) => $l !== null)), $reg->id);
    }

    /** Kabar bebas ke semua kapten peserta terdaftar (mis. jadwal pertandingan, batal). */
    public function broadcast(TournamentRegistration $reg, string $text): void
    {
        $this->wa->send(WaMessageType::TournamentUpdate, $reg->captain_phone, $text, $reg->id);
    }

    /** @return Collection<int, User> */
    private function admins()
    {
        return User::where('role', UserRole::Admin)->get();
    }

    /** @return Collection<int, User> */
    private function organizerUsers(TournamentRegistration $reg)
    {
        $t = $reg->tournament;

        return $t->isVenueRun()
            ? User::where('role', UserRole::Partner)->where('venue_id', $t->venue_id)->get()
            : collect([$t->organizer?->user])->filter();
    }

    /** @param Collection<int, User> $users */
    private function bell($users, string $title, string $body, ?string $url = null): void
    {
        try {
            $n = Notification::make()->title($title)->body($body)->info();
            if ($url) {
                $n->actions([Action::make('open')->label('Buka')->url($url)->markAsRead()]);
            }
            $users->each(fn (User $u) => $u->notifyNow($n->toDatabase()));
        } catch (Throwable $e) {
            report($e);
        }
    }
}
