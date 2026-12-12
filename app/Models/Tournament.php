<?php

namespace App\Models;

use App\Enums\ParticipantType;
use App\Enums\RegistrationStatus;
use App\Enums\Sport;
use App\Enums\TournamentFormat;
use App\Enums\TournamentStatus;
use App\Support\IndoDate;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable([
    'slug', 'title', 'sport', 'venue_id', 'organizer_id', 'created_by', 'description', 'prize', 'rules', 'poster_path',
    'participant_type', 'min_members', 'max_members', 'max_participants', 'format', 'format_settings', 'manual_approval',
    'entry_fee', 'commission_percent', 'registration_closes_on', 'court_ids', 'schedule', 'starts_on', 'ends_on',
    'status', 'venue_rent', 'venue_note', 'venue_responded_at', 'venue_responded_by', 'rejection_note',
    'submitted_at', 'approved_at', 'approved_by', 'is_featured', 'cancelled_at', 'cancel_reason',
    'bracket_generated_at', 'finished_at', 'champion_registration_id',
])]
class Tournament extends Model
{
    protected function casts(): array
    {
        return [
            'sport' => Sport::class,
            'participant_type' => ParticipantType::class,
            'format' => TournamentFormat::class,
            'status' => TournamentStatus::class,
            'format_settings' => 'array',
            'court_ids' => 'array',
            'schedule' => 'array',
            'manual_approval' => 'boolean',
            'is_featured' => 'boolean',
            'registration_closes_on' => 'immutable_date',
            'starts_on' => 'immutable_date',
            'ends_on' => 'immutable_date',
            'venue_responded_at' => 'immutable_datetime',
            'submitted_at' => 'immutable_datetime',
            'approved_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
            'bracket_generated_at' => 'immutable_datetime',
            'finished_at' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Tournament $tournament): void {
            $tournament->slug = $tournament->slug ?: static::uniqueSlug($tournament->title);
            $tournament->status ??= TournamentStatus::Draft;
            $tournament->commission_percent ??= (int) config('tournament.commission_percent');
        });

        // Tanggal mulai/selesai selalu mengikuti jadwal pemakaian lapangan.
        static::saving(function (Tournament $tournament): void {
            $dates = collect($tournament->schedule ?? [])->pluck('date')->filter()->sort()->values();
            if ($dates->isNotEmpty()) {
                $tournament->starts_on = $dates->first();
                $tournament->ends_on = $dates->last();
            }
        });
    }

    public static function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'turnamen';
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

    /** @return BelongsTo<Venue, $this> */
    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    /** @return BelongsTo<Organizer, $this> */
    public function organizer(): BelongsTo
    {
        return $this->belongsTo(Organizer::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** Booking "blocked" yang menutup lapangan untuk turnamen ini. @return HasMany<Booking, $this> */
    public function courtBlocks(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /** @return HasMany<TournamentRegistration, $this> */
    public function registrations(): HasMany
    {
        return $this->hasMany(TournamentRegistration::class);
    }

    public function matches(): HasMany
    {
        return $this->hasMany(TournamentMatch::class);
    }

    public function payouts(): HasMany
    {
        return $this->hasMany(TournamentPayout::class);
    }

    public function champion(): BelongsTo
    {
        return $this->belongsTo(TournamentRegistration::class, 'champion_registration_id');
    }

    /** Peserta yang ikut bertanding (sudah lunas dan disetujui). */
    public function confirmedRegistrations(): HasMany
    {
        return $this->registrations()->where('status', RegistrationStatus::Confirmed);
    }

    public function hasBracket(): bool
    {
        return $this->bracket_generated_at !== null;
    }

    /** Pendaftar yang masih memakan kuota (termasuk yang sedang membayar). */
    public function takenSpots(): int
    {
        return $this->registrations()->whereIn('status', RegistrationStatus::holding())
            ->where(fn ($q) => $q->where('status', '!=', RegistrationStatus::AwaitingPayment)->orWhere('expires_at', '>', now()))
            ->count();
    }

    public function remainingSpots(): int
    {
        return max(0, $this->max_participants - $this->takenSpots());
    }

    /** Tayang di aplikasi pemain. */
    public function isPublic(): bool
    {
        return in_array($this->status, [TournamentStatus::Open, TournamentStatus::RegistrationClosed, TournamentStatus::Ongoing, TournamentStatus::Finished], true);
    }

    /** Pendaftaran masih dibuka (belum lewat tanggal tutup). Kuota dicek terpisah. */
    public function acceptsRegistrations(): bool
    {
        return $this->status === TournamentStatus::Open && today()->lte($this->registration_closes_on);
    }

    /** @param Builder<Tournament> $query */
    public function scopePublic(Builder $query): void
    {
        $query->whereIn('status', [TournamentStatus::Open, TournamentStatus::RegistrationClosed, TournamentStatus::Ongoing, TournamentStatus::Finished]);
    }

    /** Turnamen yang dibuat venue sendiri (bukan EO). */
    public function isVenueRun(): bool
    {
        return $this->organizer_id === null;
    }

    /** Panitia: admin, staf venue (turnamen venue), atau akun EO pemilik turnamen. */
    public function isManagedBy(User $user): bool
    {
        return $user->isAdmin()
            || ($this->isVenueRun() ? $user->isPartner() && $user->venue_id === $this->venue_id : $this->organizer?->user_id === $user->id);
    }

    public function organizerName(): string
    {
        return $this->organizer?->name ?? $this->venue?->name ?? '-';
    }

    /** @return Collection<int, Court> */
    public function courts(): Collection
    {
        return Court::whereIn('id', $this->court_ids ?? [])->orderBy('sort')->orderBy('id')->get();
    }

    /**
     * Baris jadwal yang sudah dirapikan: tanggal urut, jam berupa angka.
     *
     * @return list<array{date: string, start_hour: int, end_hour: int}>
     */
    public function scheduleRows(): array
    {
        return collect($this->schedule ?? [])
            ->map(fn (array $row) => [
                'date' => CarbonImmutable::parse($row['date'])->toDateString(),
                'start_hour' => (int) $row['start_hour'],
                'end_hour' => (int) $row['end_hour'],
            ])
            ->sortBy(['date', 'start_hour'])
            ->values()
            ->all();
    }

    public function scheduleLabel(): string
    {
        return collect($this->scheduleRows())
            ->map(fn (array $row) => IndoDate::short(CarbonImmutable::parse($row['date'])).' '.sprintf('%02d:00–%02d:00', $row['start_hour'], $row['end_hour']))
            ->implode(' · ');
    }

    public function dateLabel(): string
    {
        if (! $this->starts_on) {
            return '-';
        }

        return $this->starts_on->equalTo($this->ends_on)
            ? IndoDate::short($this->starts_on)
            : IndoDate::short($this->starts_on).' – '.IndoDate::short($this->ends_on);
    }

    public function participantLabel(): string
    {
        $type = $this->participant_type;
        if ($type === ParticipantType::Team) {
            return "Tim {$this->min_members}–{$this->max_members} pemain";
        }

        return $type?->label() ?? '-';
    }

    public function formatLabel(): string
    {
        $label = $this->format?->label() ?? '-';
        $settings = $this->format_settings ?? [];

        if ($this->format === TournamentFormat::GroupKnockout && ! empty($settings['group_count'])) {
            $label .= " ({$settings['group_count']} grup, lolos {$settings['advance_per_group']} per grup)";
        }

        if ($this->format !== TournamentFormat::RoundRobin && ! empty($settings['third_place'])) {
            $label .= ', ada perebutan juara 3';
        }

        return $label;
    }

    public function posterUrl(): ?string
    {
        return $this->poster_path ? Storage::disk('public')->url($this->poster_path) : null;
    }

    /** @param Builder<Tournament> $query */
    public function scopeForVenue(Builder $query, ?int $venueId): void
    {
        $query->where('venue_id', $venueId);
    }
}
