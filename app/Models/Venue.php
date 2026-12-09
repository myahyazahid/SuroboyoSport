<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable([
    'name', 'slug', 'address', 'district', 'latitude', 'longitude', 'whatsapp', 'instagram',
    'description', 'facilities', 'photo_path', 'bank_name', 'bank_account_number', 'bank_account_name', 'is_active',
])]
class Venue extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'facilities' => 'array',
            'is_active' => 'boolean',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Venue $venue): void {
            $venue->slug = $venue->slug ?: static::uniqueSlug($venue->name);
        });
    }

    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'venue';
        $slug = $base;
        $i = 2;

        while (static::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** @return HasMany<Court, $this> */
    public function courts(): HasMany
    {
        return $this->hasMany(Court::class)->orderBy('sort')->orderBy('id');
    }

    /** @return HasMany<Court, $this> */
    public function activeCourts(): HasMany
    {
        return $this->courts()->where('is_active', true);
    }

    /** @return HasMany<Promo, $this> */
    public function promos(): HasMany
    {
        return $this->hasMany(Promo::class);
    }

    /** @return HasMany<User, $this> */
    public function staff(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** @param Builder<Venue> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }

    /** Harga termurah per jam dari semua lapangan aktif (harga dasar dan aturan harga). */
    public function startingPrice(): ?int
    {
        $courts = $this->relationLoaded('activeCourts') ? $this->activeCourts : $this->activeCourts()->with('priceRules')->get();

        return $courts
            ->flatMap(fn (Court $court) => [$court->base_price, ...$court->priceRules->pluck('price')])
            ->filter()
            ->min();
    }

    /** Link khusus venue untuk ditempel di bio IG / QR meja kasir. Booking dari link ini dihitung pelanggan lama. */
    public function referralUrl(): string
    {
        return route('venues.referral', $this);
    }
}
