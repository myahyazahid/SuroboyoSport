<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Laporan mingguan uang booking online yang harus ditransfer ke satu venue. */
#[Fillable(['venue_id', 'period_start', 'period_end', 'bookings_count', 'gross', 'discount', 'commission', 'net', 'status', 'transferred_at', 'transferred_by', 'proof_path', 'note'])]
class Settlement extends Model
{
    public const PENDING = 'pending';

    public const TRANSFERRED = 'transferred';

    public const PROOF_DISK = 'local';

    protected function casts(): array
    {
        return [
            'period_start' => 'immutable_date',
            'period_end' => 'immutable_date',
            'transferred_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Venue, $this> */
    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    /** @return HasMany<Booking, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class)->orderBy('date')->orderBy('start_hour');
    }

    /** @return BelongsTo<User, $this> */
    public function transferrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'transferred_by');
    }

    public function isTransferred(): bool
    {
        return $this->status === self::TRANSFERRED;
    }

    public function periodLabel(): string
    {
        return $this->period_start->translatedFormat('d M').' – '.$this->period_end->translatedFormat('d M Y');
    }

    public function statusLabel(): string
    {
        return $this->isTransferred() ? 'Sudah ditransfer' : 'Menunggu transfer';
    }

    public function proofUrl(): ?string
    {
        return $this->proof_path ? route('settlements.proof', $this) : null;
    }
}
