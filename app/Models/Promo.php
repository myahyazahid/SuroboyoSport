<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/** Promo jam sepi yang diatur venue: diskon persen untuk hari & jam tertentu. */
#[Fillable(['venue_id', 'name', 'days', 'start_hour', 'end_hour', 'discount_percent', 'court_ids', 'starts_on', 'ends_on', 'is_active'])]
class Promo extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'days' => 'array',
            'court_ids' => 'array',
            'starts_on' => 'immutable_date',
            'ends_on' => 'immutable_date',
            'is_active' => 'boolean',
            'discount_percent' => 'integer',
        ];
    }

    /** @return BelongsTo<Venue, $this> */
    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    /** Promo yang aktif dan masa berlakunya mencakup tanggal ini (hari & jam dicek di appliesTo). */
    public function scopeRunningOn(Builder $query, CarbonInterface $date): void
    {
        $query->where('is_active', true)
            ->whereDate('starts_on', '<=', $date->toDateString())
            ->where(fn (Builder $q) => $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', $date->toDateString()));
    }

    public function appliesTo(int $courtId, CarbonInterface $date, int $hour): bool
    {
        return $this->is_active
            && in_array($date->isoWeekday(), array_map('intval', $this->days ?? []), true)
            && $hour >= $this->start_hour && $hour < $this->end_hour
            && $this->starts_on->lte($date->copy()->startOfDay())
            && ($this->ends_on === null || $this->ends_on->gte($date->copy()->startOfDay()))
            && (empty($this->court_ids) || in_array($courtId, array_map('intval', $this->court_ids), true));
    }

    /**
     * Promo dengan diskon terbesar untuk satu slot, dari daftar promo venue.
     *
     * @param  Collection<int, Promo>  $promos
     */
    public static function bestFor(Collection $promos, int $courtId, CarbonInterface $date, int $hour): ?self
    {
        return $promos->filter(fn (self $p) => $p->appliesTo($courtId, $date, $hour))
            ->sortByDesc('discount_percent')->first();
    }

    /** Potongan rupiah untuk harga per jam, dibulatkan ke ratusan terdekat. */
    public function discountFor(int $price): int
    {
        return (int) (round($price * $this->discount_percent / 100 / 100) * 100);
    }

    public function hoursLabel(): string
    {
        return sprintf('%02d:00–%02d:00', $this->start_hour, $this->end_hour);
    }
}
