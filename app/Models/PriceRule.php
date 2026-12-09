<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['court_id', 'label', 'days', 'start_hour', 'end_hour', 'price'])]
class PriceRule extends Model
{
    protected function casts(): array
    {
        return [
            'days' => 'array',
            'start_hour' => 'integer',
            'end_hour' => 'integer',
            'price' => 'integer',
        ];
    }

    /** @return BelongsTo<Court, $this> */
    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    public function appliesTo(int $dayOfWeek, int $hour): bool
    {
        return in_array($dayOfWeek, array_map('intval', $this->days ?? []), true)
            && $hour >= $this->start_hour
            && $hour < $this->end_hour;
    }
}
