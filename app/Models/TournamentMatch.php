<?php

namespace App\Models;

use App\Enums\MatchStatus;
use App\Support\IndoDate;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tournament_id', 'stage', 'group_label', 'round', 'position', 'is_third_place',
    'home_registration_id', 'away_registration_id', 'home_score', 'away_score', 'winner_registration_id',
    'status', 'next_match_id', 'next_slot', 'loser_next_match_id', 'loser_next_slot',
    'court_id', 'scheduled_at', 'note', 'finished_at',
])]
class TournamentMatch extends Model
{
    public const STAGE_GROUP = 'group';

    public const STAGE_LEAGUE = 'league';

    public const STAGE_KNOCKOUT = 'knockout';

    protected function casts(): array
    {
        return [
            'status' => MatchStatus::class,
            'is_third_place' => 'boolean',
            'scheduled_at' => 'immutable_datetime',
            'finished_at' => 'immutable_datetime',
        ];
    }

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class);
    }

    public function home(): BelongsTo
    {
        return $this->belongsTo(TournamentRegistration::class, 'home_registration_id');
    }

    public function away(): BelongsTo
    {
        return $this->belongsTo(TournamentRegistration::class, 'away_registration_id');
    }

    public function winner(): BelongsTo
    {
        return $this->belongsTo(TournamentRegistration::class, 'winner_registration_id');
    }

    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    public function nextMatch(): BelongsTo
    {
        return $this->belongsTo(self::class, 'next_match_id');
    }

    public function isKnockout(): bool
    {
        return $this->stage === self::STAGE_KNOCKOUT;
    }

    public function isPlayable(): bool
    {
        return $this->status !== MatchStatus::Bye && $this->home_registration_id && $this->away_registration_id;
    }

    public function loserId(): ?int
    {
        if (! $this->winner_registration_id || $this->status === MatchStatus::Bye) {
            return null;
        }

        return $this->winner_registration_id === $this->home_registration_id ? $this->away_registration_id : $this->home_registration_id;
    }

    /** Nama babak, mis. "Final", "Semifinal", "Grup A · Putaran 2". */
    public function roundLabel(?int $totalRounds = null): string
    {
        if ($this->stage === self::STAGE_GROUP) {
            return "Grup {$this->group_label} · Putaran {$this->round}";
        }
        if ($this->stage === self::STAGE_LEAGUE) {
            return "Putaran {$this->round}";
        }
        if ($this->is_third_place) {
            return 'Perebutan juara 3';
        }

        return self::knockoutRoundName($this->round, $totalRounds ?? $this->round);
    }

    public static function knockoutRoundName(int $round, int $totalRounds): string
    {
        return match ($totalRounds - $round) {
            0 => 'Final',
            1 => 'Semifinal',
            2 => 'Perempat final',
            3 => '16 besar',
            4 => '32 besar',
            default => "Babak {$round}",
        };
    }

    public function sideName(string $side): string
    {
        $reg = $side === 'home' ? $this->home : $this->away;
        if ($reg) {
            return $reg->team_name;
        }

        return $this->status === MatchStatus::Bye ? '—' : 'Menunggu';
    }

    public function scheduleLabel(): ?string
    {
        if (! $this->scheduled_at) {
            return null;
        }

        return IndoDate::short($this->scheduled_at).' '.$this->scheduled_at->format('H:i').($this->court ? ' · '.$this->court->name : '');
    }

    public function scoreLabel(): ?string
    {
        return $this->status === MatchStatus::Finished ? "{$this->home_score} – {$this->away_score}" : null;
    }
}
