<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'booking_id', 'method', 'status', 'amount', 'unique_code', 'proof_path', 'submitted_at',
    'verified_by', 'verified_at', 'reject_reason', 'gateway_reference',
])]
class Payment extends Model
{
    /** Bukti transfer disimpan di disk privat; hanya admin yang bisa membukanya. */
    public const PROOF_DISK = 'local';

    protected function casts(): array
    {
        return [
            'method' => PaymentMethod::class,
            'status' => PaymentStatus::class,
            'submitted_at' => 'immutable_datetime',
            'verified_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** @return BelongsTo<User, $this> */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function proofUrl(): ?string
    {
        return $this->proof_path ? route('payments.proof', $this) : null;
    }
}
