<?php

namespace App\Models;

use App\Enums\WaMessageStatus;
use App\Enums\WaMessageType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['booking_id', 'tournament_registration_id', 'type', 'recipient', 'body', 'status', 'attempts', 'provider_message_id', 'error', 'sent_at'])]
class WaMessage extends Model
{
    protected function casts(): array
    {
        return [
            'type' => WaMessageType::class,
            'status' => WaMessageStatus::class,
            'sent_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
