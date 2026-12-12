<?php

namespace App\Models;

use App\Enums\OrganizerStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Komunitas / EO yang menyelenggarakan turnamen di venue mitra. */
#[Fillable([
    'user_id', 'name', 'phone', 'instagram', 'description', 'bank_name', 'bank_account_number', 'bank_account_name',
    'status', 'verified_at', 'verified_by', 'rejection_note',
])]
class Organizer extends Model
{
    protected function casts(): array
    {
        return [
            'status' => OrganizerStatus::class,
            'verified_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /** @return HasMany<Tournament, $this> */
    public function tournaments(): HasMany
    {
        return $this->hasMany(Tournament::class);
    }

    public function isVerified(): bool
    {
        return $this->status === OrganizerStatus::Verified;
    }
}
