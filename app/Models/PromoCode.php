<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Kode promo komunitas (dibuat admin, potongan ditanggung platform). */
#[Fillable(['code', 'description', 'discount_type', 'discount_value', 'max_discount', 'quota', 'per_phone_limit', 'starts_on', 'ends_on', 'is_active', 'is_public'])]
class PromoCode extends Model
{
    use HasFactory;

    public const PERCENT = 'percent';

    public const FIXED = 'fixed';

    protected function casts(): array
    {
        return [
            'starts_on' => 'immutable_date',
            'ends_on' => 'immutable_date',
            'is_active' => 'boolean',
            'is_public' => 'boolean',
            'discount_value' => 'integer',
            'max_discount' => 'integer',
            'quota' => 'integer',
            'per_phone_limit' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(fn (PromoCode $code) => $code->code = strtoupper(trim($code->code)));
    }

    /** Kode yang boleh dipamerkan di halaman Promo pemain: publik, aktif, dan masih berlaku hari ini. */
    public function scopeShownToPlayers(Builder $query): void
    {
        $today = now()->toDateString();
        $query->where('is_public', true)->where('is_active', true)
            ->whereDate('starts_on', '<=', $today)
            ->where(fn (Builder $q) => $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', $today));
    }

    /** Kuota habis (booking aktif sudah sebanyak kuota). */
    public function isQuotaFull(): bool
    {
        return $this->quota !== null && $this->activeBookings()->count() >= $this->quota;
    }

    /** @return HasMany<Booking, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /** Booking yang sedang/berhasil memakai kode ini (yang kedaluwarsa/batal mengembalikan kuota). */
    public function activeBookings(): HasMany
    {
        return $this->bookings()->whereIn('status', [BookingStatus::AwaitingPayment, BookingStatus::AwaitingVerification, BookingStatus::Paid]);
    }

    /** Potongan rupiah untuk subtotal sewa (setelah promo jam sepi). */
    public function discountFor(int $subtotal): int
    {
        $amount = $this->discount_type === self::PERCENT
            ? (int) (round($subtotal * $this->discount_value / 100 / 100) * 100)
            : $this->discount_value;

        if ($this->discount_type === self::PERCENT && $this->max_discount) {
            $amount = min($amount, $this->max_discount);
        }

        return max(0, min($amount, $subtotal));
    }

    public function label(): string
    {
        return $this->discount_type === self::PERCENT
            ? "{$this->discount_value}%".($this->max_discount ? ' (maks '.Money::rupiah($this->max_discount).')' : '')
            : Money::rupiah($this->discount_value);
    }
}
