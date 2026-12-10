<?php

namespace App\Services;

use App\Enums\MatchStatus;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Enums\TournamentFormat;
use App\Enums\TournamentStatus;
use App\Exceptions\TournamentException;
use App\Models\Payment;
use App\Models\Tournament;
use App\Models\TournamentMatch;
use App\Models\TournamentRegistration;
use App\Models\User;
use App\Support\IndoDate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Bagan, jadwal pertandingan, skor, klasemen, dan penutupan turnamen. */
class TournamentBracketService
{
    public function __construct(private RegistrationNotifier $notifier) {}

    /* ---------------- Pendaftaran & pembuatan bagan ---------------- */

    /** Tutup pendaftaran lebih awal (mis. kuota sudah cukup). Tagihan yang belum dibayar dibatalkan. */
    public function closeRegistration(User $actor, Tournament $t): void
    {
        $this->authorize($actor, $t);
        if ($t->status !== TournamentStatus::Open) {
            throw new TournamentException('Pendaftaran turnamen ini tidak sedang dibuka.');
        }

        DB::transaction(function () use ($t): void {
            $ids = $t->registrations()->where('status', RegistrationStatus::AwaitingPayment)->pluck('id');
            TournamentRegistration::whereIn('id', $ids)->update(['status' => RegistrationStatus::Expired, 'expires_at' => null, 'updated_at' => now()]);
            Payment::whereIn('tournament_registration_id', $ids)->where('status', PaymentStatus::Pending)
                ->update(['status' => PaymentStatus::Void, 'updated_at' => now()]);
            $t->update(['status' => TournamentStatus::RegistrationClosed]);
        });
    }

    public function generate(User $actor, Tournament $t): void
    {
        $this->authorize($actor, $t);
        if (! in_array($t->status, [TournamentStatus::RegistrationClosed, TournamentStatus::Ongoing], true)) {
            throw new TournamentException('Tutup pendaftaran dulu sebelum membuat bagan.');
        }
        if ($this->hasResults($t)) {
            throw new TournamentException('Sudah ada skor yang diinput. Bagan tidak bisa dibuat ulang.');
        }
        $waiting = $t->registrations()->whereIn('status', [RegistrationStatus::AwaitingApproval, RegistrationStatus::AwaitingVerification])->count();
        if ($waiting > 0) {
            throw new TournamentException("Masih ada {$waiting} pendaftar yang menunggu verifikasi atau persetujuan. Selesaikan dulu.");
        }

        $ids = $t->confirmedRegistrations()->pluck('id')->shuffle()->values()->all();
        if (count($ids) < 2) {
            throw new TournamentException('Minimal 2 peserta terkonfirmasi untuk membuat bagan.');
        }

        DB::transaction(function () use ($t, $ids): void {
            $t->matches()->delete();

            match ($t->format) {
                TournamentFormat::Knockout => $this->buildKnockout($t, $ids, (bool) ($t->format_settings['third_place'] ?? false)),
                TournamentFormat::RoundRobin => $this->buildRoundRobin($t, $ids, TournamentMatch::STAGE_LEAGUE),
                TournamentFormat::GroupKnockout => $this->buildGroups($t, $ids),
            };

            $t->update(['bracket_generated_at' => now()]);
        });
    }

    public function reset(User $actor, Tournament $t): void
    {
        $this->authorize($actor, $t);
        if ($this->hasResults($t)) {
            throw new TournamentException('Sudah ada skor yang diinput. Bagan tidak bisa dihapus.');
        }
        DB::transaction(function () use ($t): void {
            $t->matches()->delete();
            $t->update(['bracket_generated_at' => null]);
        });
    }

    /** Fase grup selesai: susun babak gugur dari peringkat tiap grup. */
    public function generateKnockoutFromGroups(User $actor, Tournament $t): void
    {
        $this->authorize($actor, $t);
        if ($t->format !== TournamentFormat::GroupKnockout) {
            throw new TournamentException('Turnamen ini tidak memakai fase grup.');
        }
        if ($t->matches()->where('stage', TournamentMatch::STAGE_KNOCKOUT)->exists()) {
            throw new TournamentException('Babak gugur sudah dibuat.');
        }
        $groupMatches = $t->matches()->where('stage', TournamentMatch::STAGE_GROUP)->get();
        if ($groupMatches->isEmpty()) {
            throw new TournamentException('Buat bagan fase grup dulu.');
        }
        if ($groupMatches->contains(fn (TournamentMatch $m) => $m->status === MatchStatus::Pending)) {
            throw new TournamentException('Masih ada pertandingan grup yang belum ada skornya.');
        }

        $advance = max(1, (int) ($t->format_settings['advance_per_group'] ?? 2));
        $byRank = [];
        $groupOf = [];
        foreach ($this->groupStandings($t) as $label => $rows) {
            foreach (array_slice($rows, 0, $advance) as $rank => $row) {
                $byRank[$rank][] = $row['registration']->id;
                $groupOf[$row['registration']->id] = $label;
            }
        }
        // Unggulan: semua juara grup dulu, lalu runner-up dengan urutan grup dibalik, dst.
        $seeds = [];
        foreach ($byRank as $rank => $ids) {
            $seeds = array_merge($seeds, $rank % 2 === 1 ? array_reverse($ids) : $ids);
        }
        if (count($seeds) < 2) {
            throw new TournamentException('Peserta yang lolos kurang dari 2.');
        }

        DB::transaction(function () use ($t, $seeds, $groupOf): void {
            $this->buildKnockout($t, $seeds, (bool) ($t->format_settings['third_place'] ?? false), $groupOf);
        });
    }

    /* ---------------- Skor & jadwal ---------------- */

    public function recordScore(User $actor, TournamentMatch $match, int $home, int $away, ?int $winnerId = null): void
    {
        $t = $match->tournament;
        $this->authorize($actor, $t);
        if (! in_array($t->status, [TournamentStatus::RegistrationClosed, TournamentStatus::Ongoing], true)) {
            throw new TournamentException('Skor hanya bisa diinput saat turnamen berjalan.');
        }
        if (! $match->isPlayable()) {
            throw new TournamentException('Pertandingan ini belum lengkap pesertanya.');
        }
        if ($home < 0 || $away < 0 || $home > 999 || $away > 999) {
            throw new TournamentException('Skor tidak valid.');
        }

        if ($home !== $away) {
            $winner = $home > $away ? $match->home_registration_id : $match->away_registration_id;
        } elseif ($match->isKnockout()) {
            if (! in_array($winnerId, [$match->home_registration_id, $match->away_registration_id], true)) {
                throw new TournamentException('Skor imbang di babak gugur: pilih pemenangnya (mis. hasil adu penalti).');
            }
            $winner = $winnerId;
        } else {
            $winner = null;
        }

        DB::transaction(function () use ($match, $home, $away, $winner, $t): void {
            $match = TournamentMatch::whereKey($match->id)->lockForUpdate()->first();
            $oldWinner = $match->winner_registration_id;
            $oldLoser = $match->loserId();

            if ($match->isKnockout() && $match->status === MatchStatus::Finished && $oldWinner !== $winner) {
                foreach ([$match->next_match_id, $match->loser_next_match_id] as $nextId) {
                    if ($nextId && TournamentMatch::whereKey($nextId)->where('status', MatchStatus::Finished)->exists()) {
                        throw new TournamentException('Pemenang tidak bisa diganti karena babak berikutnya sudah ada skornya.');
                    }
                }
            }

            $match->update([
                'home_score' => $home,
                'away_score' => $away,
                'winner_registration_id' => $winner,
                'status' => MatchStatus::Finished,
                'finished_at' => $match->finished_at ?? now(),
            ]);

            if ($match->isKnockout()) {
                $this->place($match->next_match_id, $match->next_slot, $winner);
                $this->place($match->loser_next_match_id, $match->loser_next_slot, $match->loserId());
            }

            if ($t->status === TournamentStatus::RegistrationClosed) {
                $t->update(['status' => TournamentStatus::Ongoing]);
            }
        });
    }

    public function clearScore(User $actor, TournamentMatch $match): void
    {
        $this->authorize($actor, $match->tournament);
        if ($match->status !== MatchStatus::Finished) {
            return;
        }
        foreach ([$match->next_match_id, $match->loser_next_match_id] as $nextId) {
            if ($nextId && TournamentMatch::whereKey($nextId)->where('status', MatchStatus::Finished)->exists()) {
                throw new TournamentException('Skor tidak bisa dihapus karena babak berikutnya sudah ada skornya.');
            }
        }

        DB::transaction(function () use ($match): void {
            if ($match->isKnockout()) {
                $this->place($match->next_match_id, $match->next_slot, null);
                $this->place($match->loser_next_match_id, $match->loser_next_slot, null);
            }
            $match->update(['home_score' => null, 'away_score' => null, 'winner_registration_id' => null, 'status' => MatchStatus::Pending, 'finished_at' => null]);
        });
    }

    public function schedule(User $actor, TournamentMatch $match, ?int $courtId, ?string $at): void
    {
        $t = $match->tournament;
        $this->authorize($actor, $t);
        if ($at === null) {
            $match->update(['court_id' => $courtId, 'scheduled_at' => null]);

            return;
        }

        $time = CarbonImmutable::parse($at);
        if ($courtId !== null && ! in_array($courtId, array_map('intval', $t->court_ids ?? []), true)) {
            throw new TournamentException('Lapangan ini tidak dipakai di turnamen.');
        }
        $fits = collect($t->scheduleRows())->contains(fn (array $row) => $row['date'] === $time->toDateString()
            && $time->hour >= $row['start_hour'] && $time->hour < $row['end_hour']);
        if (! $fits) {
            throw new TournamentException('Waktu di luar jadwal pemakaian lapangan turnamen ('.$t->scheduleLabel().').');
        }

        $match->update(['court_id' => $courtId, 'scheduled_at' => $time]);
    }

    /**
     * Isi jadwal otomatis: pertandingan diurutkan per babak, dibagi ke semua lapangan,
     * dan babak berikutnya baru dimulai setelah babak sebelumnya selesai.
     *
     * @return int jumlah pertandingan yang dijadwalkan
     */
    public function autoSchedule(User $actor, Tournament $t, int $minutes): int
    {
        $this->authorize($actor, $t);
        if ($minutes < 10 || $minutes > 240) {
            throw new TournamentException('Durasi per pertandingan 10–240 menit.');
        }

        $courts = array_values(array_map('intval', $t->court_ids ?? []));
        $slots = [];
        foreach ($t->scheduleRows() as $row) {
            $cursor = CarbonImmutable::parse($row['date'])->setTime($row['start_hour'], 0);
            $end = CarbonImmutable::parse($row['date'])->setTime($row['end_hour'], 0);
            while ($cursor->addMinutes($minutes)->lte($end)) {
                foreach ($courts as $court) {
                    $slots[] = ['at' => $cursor, 'court' => $court];
                }
                $cursor = $cursor->addMinutes($minutes);
            }
        }

        $pending = $t->matches()->where('status', MatchStatus::Pending)->whereNull('scheduled_at')->get();
        if ($pending->isEmpty()) {
            return 0;
        }

        $stageOrder = [TournamentMatch::STAGE_GROUP => 0, TournamentMatch::STAGE_LEAGUE => 0, TournamentMatch::STAGE_KNOCKOUT => 1];
        $rounds = $pending
            ->sortBy([fn ($a, $b) => $stageOrder[$a->stage] <=> $stageOrder[$b->stage], ['round', 'asc'], ['is_third_place', 'desc'], ['group_label', 'asc'], ['position', 'asc']])
            ->groupBy(fn (TournamentMatch $m) => $m->stage === TournamentMatch::STAGE_KNOCKOUT ? "k{$m->round}" : "g{$m->round}");

        $last = $t->matches()->whereNotNull('scheduled_at')->max('scheduled_at');
        $after = $last ? CarbonImmutable::parse($last) : null;
        $i = 0;
        $plan = [];
        foreach ($rounds as $matches) {
            // Mulai babak ini di slot pertama setelah babak sebelumnya.
            while ($i < count($slots) && $after && $slots[$i]['at']->lte($after)) {
                $i++;
            }
            foreach ($matches as $m) {
                if ($i >= count($slots)) {
                    throw new TournamentException('Jam lapangan tidak cukup untuk semua pertandingan. Perpendek durasi atau tambah jam pemakaian.');
                }
                $plan[$m->id] = $slots[$i];
                $after = $slots[$i]['at'];
                $i++;
            }
        }

        DB::transaction(function () use ($plan): void {
            foreach ($plan as $id => $slot) {
                TournamentMatch::whereKey($id)->update(['scheduled_at' => $slot['at'], 'court_id' => $slot['court']]);
            }
        });

        return count($plan);
    }

    /** Kirim jadwal pertandingan masing-masing peserta lewat WhatsApp. */
    public function broadcastSchedule(User $actor, Tournament $t): int
    {
        $this->authorize($actor, $t);
        $matches = $t->matches()->with(['home', 'away', 'court'])->where('status', MatchStatus::Pending)
            ->whereNotNull('scheduled_at')->orderBy('scheduled_at')->get();
        if ($matches->isEmpty()) {
            throw new TournamentException('Belum ada pertandingan yang terjadwal.');
        }
        $totalRounds = $this->knockoutRounds($t);

        $sent = 0;
        foreach ($t->confirmedRegistrations()->get() as $reg) {
            $mine = $matches->filter(fn (TournamentMatch $m) => in_array($reg->id, [$m->home_registration_id, $m->away_registration_id], true));
            if ($mine->isEmpty()) {
                continue;
            }
            $lines = $mine->map(function (TournamentMatch $m) use ($reg, $totalRounds) {
                $opponent = $m->home_registration_id === $reg->id ? $m->sideName('away') : $m->sideName('home');

                return "• {$m->roundLabel($totalRounds)}: vs {$opponent}\n  ".IndoDate::short($m->scheduled_at).', '.$m->scheduled_at->format('H:i').($m->court ? " · {$m->court->name}" : '');
            })->implode("\n");

            $this->notifier->broadcast($reg, "Halo {$reg->captain_name}, ini jadwal {$reg->team_name} di *{$t->title}* ({$t->venue->name}):\n\n{$lines}\n\nDatang 15 menit sebelum main ya. Bagan lengkap: ".route('tournaments.bracket', $t));
            $sent++;
        }

        return $sent;
    }

    /* ---------------- Penutupan ---------------- */

    public function finish(User $actor, Tournament $t): TournamentRegistration
    {
        $this->authorize($actor, $t);
        if (! in_array($t->status, [TournamentStatus::RegistrationClosed, TournamentStatus::Ongoing], true)) {
            throw new TournamentException('Turnamen ini tidak sedang berjalan.');
        }
        if (! $t->hasBracket()) {
            throw new TournamentException('Bagan belum dibuat.');
        }
        if ($t->format === TournamentFormat::GroupKnockout && ! $t->matches()->where('stage', TournamentMatch::STAGE_KNOCKOUT)->exists()) {
            throw new TournamentException('Babak gugur belum dibuat.');
        }
        if ($t->matches()->where('status', MatchStatus::Pending)->exists()) {
            throw new TournamentException('Masih ada pertandingan yang belum ada skornya.');
        }

        $champion = $this->champion($t);
        if (! $champion) {
            throw new TournamentException('Juara belum bisa ditentukan.');
        }

        $t->update(['status' => TournamentStatus::Finished, 'finished_at' => now(), 'champion_registration_id' => $champion->id]);
        app(TournamentPayoutService::class)->createPayouts($t);

        foreach ($t->confirmedRegistrations()->get() as $reg) {
            $this->notifier->broadcast($reg, "*{$t->title}* sudah selesai. Selamat untuk juara: *{$champion->team_name}*! Terima kasih sudah ikut bertanding. Hasil lengkap: ".route('tournaments.bracket', $t));
        }

        return $champion;
    }

    public function champion(Tournament $t): ?TournamentRegistration
    {
        if ($t->format === TournamentFormat::RoundRobin) {
            return $this->standings($t->matches()->with(['home', 'away'])->where('stage', TournamentMatch::STAGE_LEAGUE)->get())[0]['registration'] ?? null;
        }

        return $t->matches()->where('stage', TournamentMatch::STAGE_KNOCKOUT)->where('is_third_place', false)
            ->orderByDesc('round')->first()?->winner;
    }

    /* ---------------- Klasemen ---------------- */

    /** @return array<string, list<array<string, mixed>>> klasemen per grup, kunci = label grup */
    public function groupStandings(Tournament $t): array
    {
        return $t->matches()->with(['home', 'away'])->where('stage', TournamentMatch::STAGE_GROUP)->get()
            ->groupBy('group_label')->sortKeys()
            ->map(fn (Collection $matches) => $this->standings($matches))
            ->all();
    }

    /**
     * Poin: menang 3, seri 1, kalah 0. Urut poin, selisih gol, gol memasukkan, nama.
     *
     * @param  Collection<int, TournamentMatch>  $matches
     * @return list<array{registration: TournamentRegistration, played: int, won: int, drawn: int, lost: int, for: int, against: int, diff: int, points: int}>
     */
    public function standings(Collection $matches): array
    {
        $rows = [];
        $init = fn (TournamentRegistration $r) => ['registration' => $r, 'played' => 0, 'won' => 0, 'drawn' => 0, 'lost' => 0, 'for' => 0, 'against' => 0, 'diff' => 0, 'points' => 0];

        foreach ($matches as $m) {
            foreach (['home', 'away'] as $side) {
                $reg = $m->{$side};
                if ($reg && ! isset($rows[$reg->id])) {
                    $rows[$reg->id] = $init($reg);
                }
            }
            if ($m->status !== MatchStatus::Finished) {
                continue;
            }
            foreach ([[$m->home_registration_id, $m->home_score, $m->away_score], [$m->away_registration_id, $m->away_score, $m->home_score]] as [$id, $for, $against]) {
                $r = &$rows[$id];
                $r['played']++;
                $r['for'] += $for;
                $r['against'] += $against;
                $r['diff'] = $r['for'] - $r['against'];
                if ($for > $against) {
                    $r['won']++;
                    $r['points'] += 3;
                } elseif ($for === $against) {
                    $r['drawn']++;
                    $r['points'] += 1;
                } else {
                    $r['lost']++;
                }
                unset($r);
            }
        }

        $rows = array_values($rows);
        usort($rows, fn ($a, $b) => [$b['points'], $b['diff'], $b['for'], $a['registration']->team_name]
            <=> [$a['points'], $a['diff'], $a['for'], $b['registration']->team_name]);

        return $rows;
    }

    public function knockoutRounds(Tournament $t): int
    {
        return (int) $t->matches()->where('stage', TournamentMatch::STAGE_KNOCKOUT)->where('is_third_place', false)->max('round');
    }

    /* ---------------- Pembuat bagan ---------------- */

    /**
     * Sistem gugur. $ids sudah berurutan sesuai unggulan (unggulan 1 dulu); bye diberikan ke unggulan teratas.
     *
     * @param  list<int>  $ids
     * @param  array<int, string>  $groupOf  asal grup tiap peserta, supaya satu grup tidak bertemu di babak pertama
     */
    private function buildKnockout(Tournament $t, array $ids, bool $thirdPlace, array $groupOf = []): void
    {
        $n = count($ids);
        $size = 2 ** (int) ceil(log($n, 2));
        $rounds = (int) log($size, 2);

        $slots = array_map(fn (int $seed) => $ids[$seed - 1] ?? null, self::seedOrder($size));
        $pairs = array_chunk($slots, 2);
        if ($groupOf) {
            $pairs = $this->separateGroups($pairs, $groupOf);
        }

        /** @var array<int, array<int, TournamentMatch>> $byRound */
        $byRound = [];
        for ($r = 1; $r <= $rounds; $r++) {
            $count = $size / (2 ** $r);
            for ($p = 1; $p <= $count; $p++) {
                $byRound[$r][$p] = $t->matches()->create([
                    'stage' => TournamentMatch::STAGE_KNOCKOUT,
                    'round' => $r,
                    'position' => $p,
                    'home_registration_id' => $r === 1 ? $pairs[$p - 1][0] : null,
                    'away_registration_id' => $r === 1 ? $pairs[$p - 1][1] : null,
                    'status' => MatchStatus::Pending,
                ]);
            }
        }

        $third = null;
        if ($thirdPlace && $rounds >= 2 && $n >= 4) {
            $third = $t->matches()->create([
                'stage' => TournamentMatch::STAGE_KNOCKOUT, 'round' => $rounds, 'position' => 2,
                'is_third_place' => true, 'status' => MatchStatus::Pending,
            ]);
        }

        for ($r = 1; $r < $rounds; $r++) {
            foreach ($byRound[$r] as $p => $match) {
                $match->update([
                    'next_match_id' => $byRound[$r + 1][(int) ceil($p / 2)]->id,
                    'next_slot' => $p % 2 === 1 ? 'home' : 'away',
                    'loser_next_match_id' => $third && $r === $rounds - 1 ? $third->id : null,
                    'loser_next_slot' => $third && $r === $rounds - 1 ? ($p % 2 === 1 ? 'home' : 'away') : null,
                ]);
            }
        }

        // Bye: peserta tanpa lawan langsung lolos ke babak kedua.
        foreach ($byRound[1] as $match) {
            if ($match->home_registration_id && $match->away_registration_id) {
                continue;
            }
            $winner = $match->home_registration_id ?? $match->away_registration_id;
            $match->update(['status' => MatchStatus::Bye, 'winner_registration_id' => $winner]);
            $this->place($match->next_match_id, $match->next_slot, $winner);
        }
    }

    /**
     * Setengah kompetisi (metode lingkaran): semua bertemu sekali.
     *
     * @param  list<int>  $ids
     */
    private function buildRoundRobin(Tournament $t, array $ids, string $stage, ?string $group = null): void
    {
        if (count($ids) % 2 === 1) {
            $ids[] = null;
        }
        $n = count($ids);
        for ($r = 1; $r < $n; $r++) {
            $position = 0;
            for ($i = 0; $i < $n / 2; $i++) {
                [$a, $b] = [$ids[$i], $ids[$n - 1 - $i]];
                if ($a === null || $b === null) {
                    continue;
                }
                // Selang-seling kandang/tandang supaya adil.
                [$home, $away] = ($r + $i) % 2 === 0 ? [$a, $b] : [$b, $a];
                $t->matches()->create([
                    'stage' => $stage, 'group_label' => $group, 'round' => $r, 'position' => ++$position,
                    'home_registration_id' => $home, 'away_registration_id' => $away, 'status' => MatchStatus::Pending,
                ]);
            }
            // Putar: elemen pertama tetap, sisanya bergeser.
            $ids = array_merge([$ids[0]], [$ids[$n - 1]], array_slice($ids, 1, $n - 2));
        }
    }

    /** @param list<int> $ids */
    private function buildGroups(Tournament $t, array $ids): void
    {
        $count = max(2, min((int) ($t->format_settings['group_count'] ?? 2), intdiv(count($ids), 2)));
        $groups = [];
        foreach ($ids as $i => $id) {
            $groups[$i % $count][] = $id;
        }
        foreach ($groups as $i => $members) {
            $this->buildRoundRobin($t, $members, TournamentMatch::STAGE_GROUP, chr(65 + $i));
        }
    }

    /**
     * Urutan unggulan standar di bagan: 1 vs 8, 4 vs 5, 2 vs 7, 3 vs 6 untuk 8 peserta.
     *
     * @return list<int>
     */
    public static function seedOrder(int $size): array
    {
        $order = [1, 2];
        while (count($order) < $size) {
            $next = [];
            $sum = count($order) * 2 + 1;
            foreach ($order as $seed) {
                $next[] = $seed;
                $next[] = $sum - $seed;
            }
            $order = $next;
        }

        return array_slice($order, 0, $size);
    }

    /**
     * Tukar lawan supaya dua peserta dari grup yang sama tidak bertemu di babak pertama (kalau bisa).
     *
     * @param  list<array{0: ?int, 1: ?int}>  $pairs
     * @param  array<int, string>  $groupOf
     * @return list<array{0: ?int, 1: ?int}>
     */
    private function separateGroups(array $pairs, array $groupOf): array
    {
        $same = fn (?int $a, ?int $b) => $a && $b && ($groupOf[$a] ?? null) === ($groupOf[$b] ?? null);
        foreach ($pairs as $i => [$home, $away]) {
            if (! $same($home, $away)) {
                continue;
            }
            foreach ($pairs as $j => [$otherHome, $otherAway]) {
                if ($j !== $i && $otherAway !== null && ! $same($home, $otherAway) && ! $same($otherHome, $away)) {
                    $pairs[$i][1] = $otherAway;
                    $pairs[$j][1] = $away;
                    break;
                }
            }
        }

        return $pairs;
    }

    private function place(?int $matchId, ?string $slot, ?int $registrationId): void
    {
        if (! $matchId || ! $slot) {
            return;
        }
        TournamentMatch::whereKey($matchId)->update([$slot.'_registration_id' => $registrationId]);
    }

    private function hasResults(Tournament $t): bool
    {
        return $t->matches()->where('status', MatchStatus::Finished)->exists();
    }

    private function authorize(User $actor, Tournament $t): void
    {
        if (! $t->isManagedBy($actor)) {
            throw new TournamentException('Kamu tidak punya akses ke turnamen ini.');
        }
    }
}
