<?php

namespace App\Enums;

enum WaMessageType: string
{
    case BookingPaid = 'booking_paid';
    case PaymentRejected = 'payment_rejected';
    case VenueNewBooking = 'venue_new_booking';
    case AdminNewProof = 'admin_new_proof';

    public function label(): string
    {
        return match ($this) {
            self::BookingPaid => 'Pemain · booking lunas',
            self::PaymentRejected => 'Pemain · pembayaran ditolak',
            self::VenueNewBooking => 'Venue · booking baru',
            self::AdminNewProof => 'Admin · bukti transfer baru',
        };
    }
}
