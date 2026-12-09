<?php

namespace App\Enums;

enum PaymentStatus: string
{
    /** Menunggu pemain membayar dan mengunggah bukti. */
    case Pending = 'pending';

    /** Bukti sudah diunggah, menunggu dicek admin. */
    case Submitted = 'submitted';

    case Approved = 'approved';
    case Rejected = 'rejected';

    /** Booking kedaluwarsa atau dibatalkan sebelum dibayar. */
    case Void = 'void';

    /** Uang masuk lewat gateway, tapi booking tidak bisa dipakai (slot diambil orang / bayar dobel). */
    case RefundDue = 'refund_due';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Belum dibayar',
            self::Submitted => 'Bukti masuk',
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak',
            self::Void => 'Batal',
            self::RefundDue => 'Perlu dikembalikan',
        };
    }
}
