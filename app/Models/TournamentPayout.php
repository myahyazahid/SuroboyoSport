<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pencairan dana turnamen ke venue (sewa lapangan) atau penyelenggara (sisa biaya daftar). */
#[Fillable([
    'tournament_id', 'recipient', 'venue_id', 'organizer_id', 'amount',
    'bank_name', 'bank_account_number', 'bank_account_name',
    'status', 'transferred_at', 'transferred_by', 'proof_path', 'note',
])]
class TournamentPayout extends Model
{
    public const PROOF_DISK = 'local';

    public const PENDING = 'pending';

    public const TRANSFERRED = 'transferred';

    public const TO_VENUE = 'venue';

    public const TO_ORGANIZER = 'organizer';

    protected function casts(): array
    {
        return ['transferred_at' => 'immutable_datetime'];
    }

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class);
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    public function organizer(): BelongsTo
    {
        return $this->belongsTo(Organizer::class);
    }

    public function transferrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'transferred_by');
    }

    public function isTransferred(): bool
    {
        return $this->status === self::TRANSFERRED;
    }

    public function recipientName(): string
    {
        return $this->recipient === self::TO_VENUE ? ($this->venue?->name ?? 'Venue') : ($this->organizer?->name ?? 'Penyelenggara');
    }

    public function recipientLabel(): string
    {
        return $this->recipient === self::TO_VENUE ? 'Venue' : 'Penyelenggara';
    }

    public function bankLabel(): ?string
    {
        return $this->bank_account_number ? trim("{$this->bank_name} {$this->bank_account_number} a.n. {$this->bank_account_name}") : null;
    }

    public function proofUrl(): ?string
    {
        return $this->proof_path ? route('tournament-payouts.proof', $this) : null;
    }
}
