<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'booking_id', 'tournament_registration_id', 'method', 'status', 'amount', 'unique_code', 'proof_path', 'submitted_at',
    'verified_by', 'verified_at', 'reject_reason', 'gateway_reference', 'gateway', 'qr_string', 'qr_url',
    'gateway_expires_at', 'paid_at',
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
            'gateway_expires_at' => 'immutable_datetime',
            'paid_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** Pendaftaran turnamen yang dibayar (null = pembayaran booking lapangan). @return BelongsTo<TournamentRegistration, $this> */
    public function registration(): BelongsTo
    {
        return $this->belongsTo(TournamentRegistration::class, 'tournament_registration_id');
    }

    public function isForRegistration(): bool
    {
        return $this->tournament_registration_id !== null;
    }

    /** @return BelongsTo<User, $this> */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function isGateway(): bool
    {
        return $this->method === PaymentMethod::Gateway;
    }

    /** QR dinamis masih bisa dibayar. */
    public function hasActiveQr(): bool
    {
        return $this->isGateway() && $this->status === PaymentStatus::Pending
            && filled($this->qr_string ?? $this->qr_url) && $this->gateway_expires_at?->isFuture();
    }

    public function proofUrl(): ?string
    {
        return $this->proof_path ? route('payments.proof', $this) : null;
    }
}
