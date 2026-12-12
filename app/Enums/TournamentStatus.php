<?php

namespace App\Enums;

enum TournamentStatus: string
{
    /** Masih disusun penyelenggara, belum diajukan. */
    case Draft = 'draft';

    /** Diajukan EO, menunggu venue setuju dan memasang harga sewa. */
    case AwaitingVenue = 'awaiting_venue';

    /** Lapangan sudah ditutup, menunggu admin menayangkan. */
    case AwaitingApproval = 'awaiting_approval';

    /** Tayang dan buka pendaftaran. */
    case Open = 'open';

    case RegistrationClosed = 'registration_closed';
    case Ongoing = 'ongoing';
    case Finished = 'finished';

    /** Ditolak venue atau admin. Penyelenggara bisa memperbaiki lalu mengajukan lagi. */
    case Rejected = 'rejected';

    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::AwaitingVenue => 'Menunggu venue',
            self::AwaitingApproval => 'Menunggu admin',
            self::Open => 'Buka pendaftaran',
            self::RegistrationClosed => 'Pendaftaran tutup',
            self::Ongoing => 'Berlangsung',
            self::Finished => 'Selesai',
            self::Rejected => 'Ditolak',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft, self::Cancelled => 'gray',
            self::AwaitingVenue, self::AwaitingApproval => 'warning',
            self::Open, self::RegistrationClosed, self::Ongoing => 'primary',
            self::Finished => 'success',
            self::Rejected => 'danger',
        };
    }

    /** Penyelenggara masih boleh mengubah isi turnamen. */
    public function isEditable(): bool
    {
        return in_array($this, [self::Draft, self::Rejected], true);
    }

    /** Lapangan sedang ditutup untuk turnamen ini. */
    public function holdsCourts(): bool
    {
        return in_array($this, [self::AwaitingApproval, self::Open, self::RegistrationClosed, self::Ongoing], true);
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
