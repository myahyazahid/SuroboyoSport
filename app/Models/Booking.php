<?php

namespace App\Models;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

#[Fillable([
    'code', 'ticket_token', 'venue_id', 'court_id', 'user_id', 'date', 'start_hour', 'end_hour', 'customer_name', 'customer_phone', 'note', 'created_by',
    'source', 'status', 'court_price', 'discount', 'promo_code_id', 'code_discount', 'service_fee', 'total', 'commission', 'settlement_id', 'tournament_id',
    'expires_at', 'paid_at', 'cancelled_at', 'checked_in_at', 'refunded_at', 'refund_amount', 'refund_note', 'refunded_by',
])]
class Booking extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'source' => BookingSource::class,
            'status' => BookingStatus::class,
            'expires_at' => 'immutable_datetime',
            'paid_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
            'checked_in_at' => 'immutable_datetime',
            'refunded_at' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Booking $booking): void {
            $booking->ticket_token = $booking->ticket_token ?: Str::random(32);
        });
    }

    /** Link e-tiket tanpa login yang dikirim lewat WA. */
    public function ticketUrl(): string
    {
        return route('tickets.show', $this->ticket_token);
    }

    /** Kode booking pendek yang gampang dibacakan, tanpa huruf mirip (0/O, 1/I). */
    public static function newCode(): string
    {
        do {
            $code = 'SS'.collect(range(1, 7))->map(fn () => Str::of('ABCDEFGHJKLMNPQRSTUVWXYZ23456789')->charAt(random_int(0, 31)))->implode('');
        } while (static::where('code', $code)->exists());

        return $code;
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    /** Akun pemain pemilik booking (null = booking tamu tanpa login). @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Venue, $this> */
    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    /** @return BelongsTo<Court, $this> */
    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    /** @return HasMany<BookingSlot, $this> */
    public function slots(): HasMany
    {
        return $this->hasMany(BookingSlot::class)->orderBy('start_hour');
    }

    /**
     * Tanggal main. Kolom `date` sengaja tidak di-cast supaya selalu tersimpan sebagai
     * Y-m-d (unique key booking_slots bergantung pada format ini di semua database).
     */
    public function day(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->date);
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** Pembayaran terbaru (satu booking bisa punya lebih dari satu kalau nanti ganti metode). */
    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    /** @return HasMany<WaMessage, $this> */
    public function waMessages(): HasMany
    {
        return $this->hasMany(WaMessage::class)->latest('id');
    }

    /** Verifikasi admin melewati batas waktu yang dijanjikan ke pemain. */
    public function isVerificationOverdue(): bool
    {
        return $this->status === BookingStatus::AwaitingVerification && $this->expires_at?->isPast();
    }

    public function hours(): int
    {
        return $this->end_hour - $this->start_hour;
    }

    public function timeLabel(): string
    {
        return sprintf('%02d:00–%02d:00', $this->start_hour, $this->end_hour);
    }

    /** Booking lunas yang bisa ditandai "sudah datang" oleh penjaga venue. */
    public function canCheckIn(): bool
    {
        return $this->status === BookingStatus::Paid && $this->checked_in_at === null;
    }

    public function isBlock(): bool
    {
        return $this->status === BookingStatus::Blocked;
    }

    /** @return BelongsTo<PromoCode, $this> */
    public function promoCode(): BelongsTo
    {
        return $this->belongsTo(PromoCode::class);
    }

    /** @return BelongsTo<Settlement, $this> */
    public function settlement(): BelongsTo
    {
        return $this->belongsTo(Settlement::class);
    }

    /** Bagian venue dari booking online: sewa - promo jam sepi - komisi. */
    public function venueAmount(): int
    {
        return $this->court_price - $this->discount - $this->commission;
    }

    /** Turnamen yang menutup slot ini (khusus booking "blocked" dari turnamen). @return BelongsTo<Tournament, $this> */
    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Ada uang QRIS yang masuk tapi harus dikembalikan (bayar telat / bayar dobel). */
    public function hasRefundDue(): bool
    {
        return $this->payments()->where('status', PaymentStatus::RefundDue)->exists();
    }

    public function isHoldActive(): bool
    {
        return $this->status === BookingStatus::AwaitingPayment && $this->expires_at?->isFuture();
    }
}
