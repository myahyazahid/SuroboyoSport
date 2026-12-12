<?php

namespace App\Enums;

enum WaMessageType: string
{
    case BookingPaid = 'booking_paid';
    case PaymentRejected = 'payment_rejected';
    case VenueNewBooking = 'venue_new_booking';
    case AdminNewProof = 'admin_new_proof';
    case SettlementTransferred = 'settlement_transferred';
    case ErrorAlert = 'error_alert';
    case LatePayment = 'late_payment';
    case AdminRefundDue = 'admin_refund_due';
    case PhoneOtp = 'phone_otp';
    case TournamentRegistered = 'tournament_registered';
    case TournamentPaymentRejected = 'tournament_payment_rejected';
    case TournamentDeclined = 'tournament_declined';
    case TournamentUpdate = 'tournament_update';
    case TournamentRefunded = 'tournament_refunded';
    case TournamentPayout = 'tournament_payout';

    public function label(): string
    {
        return match ($this) {
            self::BookingPaid => 'Pemain · booking lunas',
            self::PaymentRejected => 'Pemain · pembayaran ditolak',
            self::VenueNewBooking => 'Venue · booking baru',
            self::AdminNewProof => 'Admin · bukti transfer baru',
            self::SettlementTransferred => 'Venue · settlement ditransfer',
            self::ErrorAlert => 'Admin · error aplikasi',
            self::LatePayment => 'Pemain · bayar telat, refund',
            self::AdminRefundDue => 'Admin · pembayaran perlu dikembalikan',
            self::PhoneOtp => 'Pemain · kode verifikasi nomor',
            self::TournamentRegistered => 'Pemain · terdaftar turnamen',
            self::TournamentPaymentRejected => 'Pemain · bayar turnamen ditolak',
            self::TournamentDeclined => 'Pemain · ditolak panitia turnamen',
            self::TournamentUpdate => 'Pemain · kabar turnamen',
            self::TournamentRefunded => 'Pemain · refund turnamen',
            self::TournamentPayout => 'Penyelenggara/venue · pencairan turnamen',
        };
    }
}
