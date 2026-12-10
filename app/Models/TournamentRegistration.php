<?php

namespace App\Models;

use App\Enums\RegistrationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

/** Satu peserta turnamen (tim, pasangan, atau perorangan) yang didaftarkan seorang kapten. */
#[Fillable([
    'code', 'tournament_id', 'user_id', 'team_name', 'captain_name', 'captain_phone', 'members', 'note', 'status',
    'entry_fee', 'service_fee', 'total', 'commission', 'expires_at', 'paid_at', 'approved_at', 'declined_at', 'decline_reason',
    'cancelled_at', 'refunded_at', 'refund_amount', 'refund_note', 'refunded_by',
])]
class TournamentRegistration extends Model
{
    protected function casts(): array
    {
        return [
            'status' => RegistrationStatus::class,
            'members' => 'array',
            'expires_at' => 'immutable_datetime',
            'paid_at' => 'immutable_datetime',
            'approved_at' => 'immutable_datetime',
            'declined_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
            'refunded_at' => 'immutable_datetime',
        ];
    }

    /** Kode pendek tanpa huruf mirip, diawali TR supaya beda dari kode booking. */
    public static function newCode(): string
    {
        do {
            $code = 'TR'.collect(range(1, 7))->map(fn () => Str::of('ABCDEFGHJKLMNPQRSTUVWXYZ23456789')->charAt(random_int(0, 31)))->implode('');
        } while (static::where('code', $code)->exists());

        return $code;
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    /** @return BelongsTo<Tournament, $this> */
    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function isHoldActive(): bool
    {
        return $this->status === RegistrationStatus::AwaitingPayment && $this->expires_at?->isFuture();
    }

    /** @return list<string> */
    public function memberNames(): array
    {
        return array_values(array_filter(array_map('trim', $this->members ?? [])));
    }

    /** Bagian biaya daftar yang masuk ke penyelenggara/venue (sebelum sewa lapangan). */
    public function organizerAmount(): int
    {
        return $this->entry_fee - $this->commission;
    }
}
