<?php

namespace App\Models;

use App\Enums\Sport;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['venue_id', 'name', 'sport', 'surface', 'is_indoor', 'base_price', 'sort', 'is_active'])]
class Court extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'sport' => Sport::class,
            'is_indoor' => 'boolean',
            'is_active' => 'boolean',
            'base_price' => 'integer',
        ];
    }

    /** @return BelongsTo<Venue, $this> */
    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    /** @return HasMany<OperatingHour, $this> */
    public function operatingHours(): HasMany
    {
        return $this->hasMany(OperatingHour::class)->orderBy('day_of_week');
    }

    /** @return HasMany<PriceRule, $this> */
    public function priceRules(): HasMany
    {
        return $this->hasMany(PriceRule::class);
    }

    /**
     * Jam buka lapangan di tanggal tertentu, atau null kalau tutup.
     *
     * @return array{0: int, 1: int}|null [jam buka, jam tutup]
     */
    public function hoursOn(CarbonInterface $date): ?array
    {
        $hours = $this->operatingHours->firstWhere('day_of_week', $date->isoWeekday());

        return $hours && $hours->close_hour > $hours->open_hour ? [$hours->open_hour, $hours->close_hour] : null;
    }

    /**
     * Daftar jam mulai slot di tanggal tertentu, contoh [8, 9, ..., 22].
     *
     * @return list<int>
     */
    public function slotHoursOn(CarbonInterface $date): array
    {
        $hours = $this->hoursOn($date);

        return $hours ? range($hours[0], $hours[1] - 1) : [];
    }

    /**
     * Harga per jam untuk slot yang mulai di jam tertentu.
     * Kalau beberapa aturan cocok, aturan dengan rentang jam paling sempit yang dipakai
     * (lalu yang paling akhir dibuat). Kalau tidak ada yang cocok, pakai harga dasar.
     */
    public function priceAt(CarbonInterface $date, int $hour): int
    {
        $day = $date->isoWeekday();

        $rule = $this->priceRules
            ->filter(fn (PriceRule $rule) => $rule->appliesTo($day, $hour))
            ->sortBy([
                fn (PriceRule $a, PriceRule $b) => ($a->end_hour - $a->start_hour) <=> ($b->end_hour - $b->start_hour),
                fn (PriceRule $a, PriceRule $b) => $b->id <=> $a->id,
            ])
            ->first();

        return $rule?->price ?? $this->base_price;
    }
}
