<?php

namespace App\Enums;

enum BookingStatus: string
{
    case AwaitingPayment = 'awaiting_payment';
    case AwaitingVerification = 'awaiting_verification';
    case Paid = 'paid';
    case Rejected = 'rejected';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    /** Booking lunas yang uangnya dikembalikan ke pemain. Slot dilepas, tidak masuk settlement. */
    case Refunded = 'refunded';

    /** QRIS dibayar setelah slot dilepas dan sudah diambil orang lain: uang harus dikembalikan. */
    case NeedsRefund = 'needs_refund';

    /** Slot ditutup staf venue (perawatan, acara, dll.). Bukan booking pemain. */
    case Blocked = 'blocked';

    public function label(): string
    {
        return match ($this) {
            self::AwaitingPayment => 'Menunggu pembayaran',
            self::AwaitingVerification => 'Menunggu verifikasi',
            self::Paid => 'Lunas',
            self::Rejected => 'Ditolak',
            self::Expired => 'Kedaluwarsa',
            self::Cancelled => 'Dibatalkan',
            self::Blocked => 'Diblokir',
            self::Refunded => 'Refund',
            self::NeedsRefund => 'Perlu refund',
        };
    }

    /** Status yang masih memegang slot (slot tidak bisa dibooking orang lain). */
    public function holdsSlots(): bool
    {
        return in_array($this, [self::AwaitingPayment, self::AwaitingVerification, self::Paid, self::Blocked], true);
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
