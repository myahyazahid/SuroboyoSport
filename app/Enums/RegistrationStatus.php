<?php

namespace App\Enums;

enum RegistrationStatus: string
{
    case AwaitingPayment = 'awaiting_payment';
    case AwaitingVerification = 'awaiting_verification';

    /** Sudah bayar, menunggu penyelenggara menyetujui (kalau turnamen pakai persetujuan manual). */
    case AwaitingApproval = 'awaiting_approval';

    /** Resmi jadi peserta. */
    case Confirmed = 'confirmed';

    /** Bukti transfer ditolak admin. Kuota dilepas. */
    case Rejected = 'rejected';

    /** Ditolak penyelenggara. Kalau sudah bayar, uang dikembalikan (lihat refunded_at). */
    case Declined = 'declined';

    case Expired = 'expired';
    case Cancelled = 'cancelled';

    /** QRIS dibayar setelah kuota penuh / pendaftaran ditutup: uang harus dikembalikan. */
    case NeedsRefund = 'needs_refund';

    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::AwaitingPayment => 'Menunggu pembayaran',
            self::AwaitingVerification => 'Menunggu verifikasi',
            self::AwaitingApproval => 'Menunggu persetujuan panitia',
            self::Confirmed => 'Terdaftar',
            self::Rejected => 'Pembayaran ditolak',
            self::Declined => 'Ditolak panitia',
            self::Expired => 'Kedaluwarsa',
            self::Cancelled => 'Dibatalkan',
            self::NeedsRefund => 'Perlu refund',
            self::Refunded => 'Refund',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::AwaitingPayment, self::AwaitingVerification, self::AwaitingApproval => 'warning',
            self::Confirmed => 'success',
            self::Rejected, self::Declined, self::NeedsRefund => 'danger',
            default => 'gray',
        };
    }

    /** Masih memakan kuota peserta. */
    public function holdsSpot(): bool
    {
        return in_array($this, [self::AwaitingPayment, self::AwaitingVerification, self::AwaitingApproval, self::Confirmed], true);
    }

    /** @return list<self> */
    public static function holding(): array
    {
        return array_values(array_filter(self::cases(), fn (self $s) => $s->holdsSpot()));
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
