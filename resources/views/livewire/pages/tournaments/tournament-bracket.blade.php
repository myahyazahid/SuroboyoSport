@php
    use App\Enums\MatchStatus;
    use App\Enums\TournamentStatus;
    use App\Models\TournamentMatch;
    use App\Support\IndoDate;
    $tabLabels = ['bagan' => 'Bagan', 'klasemen' => 'Klasemen', 'jadwal' => 'Jadwal & hasil'];
@endphp
<div class="pb-24">
    <x-page-header :eyebrow="$t->sport->label().' · '.$t->dateLabel()" :title="$t->title" :back="route('tournaments.show', $t)">
        <p class="mt-1.5 text-[13px] text-white/90">{{ $t->venue->name }} · {{ $t->formatLabel() }}</p>
        <div class="mt-3.5 flex gap-1.5 rounded-[14px] bg-white/[0.14] p-1">
            @foreach ($tabs as $key)
                <button type="button" wire:click="setTab('{{ $key }}')" aria-pressed="{{ $tab === $key ? 'true' : 'false' }}" @class([
                    'h-9 flex-1 rounded-[10px] text-[13px] font-semibold transition',
                    'bg-white text-[#140E2E]' => $tab === $key,
                    'text-white/90 hover:bg-white/10' => $tab !== $key,
                ])>{{ $tabLabels[$key] }}</button>
            @endforeach
        </div>
    </x-page-header>

    @if ($t->status === TournamentStatus::Finished && $t->champion)
        <section class="px-4 pt-4">
            <div class="flex items-center gap-3 rounded-[16px] border border-promo-line bg-promo-bg p-4">
                <x-menu-icon name="turnamen" />
                <div>
                    <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.08em] text-promo-text">Juara</p>
                    <p class="font-display text-lg font-bold text-ink">{{ $t->champion->team_name }}</p>
                </div>
            </div>
        </section>
    @endif

    @if (! $t->hasBracket())
        <section class="px-4 pt-6">
            <div class="rounded-[18px] border border-dashed border-line2 bg-surface px-5 py-8 text-center">
                <p class="font-display text-base font-semibold">Bagan belum diundi</p>
                <p class="mx-auto mt-1 max-w-[280px] text-[13px] text-muted">Panitia mengundi bagan setelah pendaftaran ditutup. Jadwal main dikirim ke WhatsApp kapten.</p>
            </div>
        </section>
    @elseif ($tab === 'bagan')
        <section class="pt-4">
            @if ($bracketRounds->isEmpty())
                <p class="mx-4 rounded-[14px] border border-dashed border-line2 bg-surface p-5 text-center text-[13px] text-muted">Babak gugur dibuat setelah fase grup selesai. {{ $advance }} teratas tiap grup lolos.</p>
            @else
                @php $firstCount = max(1, $bracketRounds->first()->count()); @endphp
                <div class="overflow-x-auto px-4 pb-2 [scrollbar-width:thin]">
                    <div class="flex gap-4" style="min-height: {{ $firstCount * 92 + 28 }}px">
                        @foreach ($bracketRounds as $round => $roundMatches)
                            <div class="flex shrink-0 flex-col">
                                <p class="mb-2 font-mono text-[11px] font-semibold uppercase tracking-[0.08em] text-label">{{ TournamentMatch::knockoutRoundName($round, $rounds) }}</p>
                                <div class="flex flex-1 flex-col justify-around gap-3">
                                    @foreach ($roundMatches as $m)
                                        <div wire:key="b-{{ $m->id }}">@include('livewire.pages.tournaments.partials.match-card', ['m' => $m])</div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                @if ($thirdPlace)
                    <div class="px-4 pt-4">
                        <p class="mb-2 font-mono text-[11px] font-semibold uppercase tracking-[0.08em] text-label">Perebutan juara 3</p>
                        @include('livewire.pages.tournaments.partials.match-card', ['m' => $thirdPlace])
                    </div>
                @endif
                <p class="px-4 pt-3 text-[12px] text-muted">Geser ke samping untuk melihat babak berikutnya.</p>
            @endif
        </section>
    @elseif ($tab === 'klasemen')
        <section class="space-y-4 px-4 pt-4">
            @foreach ($standings as $label => $rows)
                <div class="card overflow-hidden" wire:key="g-{{ $label }}">
                    @if ($label !== '')
                        <p class="border-b border-line px-4 py-2.5 font-display text-[15px] font-semibold">Grup {{ $label }}</p>
                    @endif
                    <table class="w-full text-[13px]">
                        <thead class="font-mono text-[10px] uppercase tracking-[0.06em] text-muted">
                            <tr class="border-b border-line">
                                <th class="py-2 pl-4 text-left font-medium">#</th>
                                <th class="py-2 text-left font-medium">Peserta</th>
                                <th class="w-7 py-2 text-center font-medium">M</th>
                                <th class="w-7 py-2 text-center font-medium">M-S-K</th>
                                <th class="w-9 py-2 text-center font-medium">SG</th>
                                <th class="w-10 py-2 pr-4 text-right font-medium">Poin</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $i => $row)
                                <tr @class(['border-b border-line last:border-0', 'bg-brand/5' => $mineId === $row['registration']->id])>
                                    <td class="py-2.5 pl-4">
                                        <span @class(['inline-flex size-5 items-center justify-center rounded-full font-mono text-[11px]', 'bg-brand text-white' => $i < $advance, 'text-muted' => $i >= $advance])>{{ $i + 1 }}</span>
                                    </td>
                                    <td class="max-w-0 truncate py-2.5 pr-2 font-semibold">{{ $row['registration']->team_name }}</td>
                                    <td class="py-2.5 text-center font-mono">{{ $row['played'] }}</td>
                                    <td class="whitespace-nowrap py-2.5 text-center font-mono text-muted">{{ $row['won'] }}-{{ $row['drawn'] }}-{{ $row['lost'] }}</td>
                                    <td class="py-2.5 text-center font-mono">{{ $row['diff'] > 0 ? '+' : '' }}{{ $row['diff'] }}</td>
                                    <td class="py-2.5 pr-4 text-right font-mono font-bold">{{ $row['points'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endforeach
            <p class="text-[12px] text-muted">M = main, M-S-K = menang-seri-kalah, SG = selisih gol. Menang 3 poin, seri 1. {{ $label !== '' ? "Nomor ungu lolos ke babak gugur." : '' }}</p>
        </section>
    @else
        <section class="space-y-5 px-4 pt-4">
            @foreach ($days as $date => $dayMatches)
                <div wire:key="d-{{ $date }}">
                    <h2 class="font-display text-[15px] font-semibold">{{ $date === 'tba' ? 'Belum dijadwalkan' : IndoDate::long(\Carbon\CarbonImmutable::parse($date)) }}</h2>
                    <ul class="card mt-2 divide-y divide-line">
                        @foreach ($dayMatches as $m)
                            @php $isMine = $mineId && in_array($mineId, [$m->home_registration_id, $m->away_registration_id], true); @endphp
                            <li @class(['flex items-center gap-3 px-3.5 py-3', 'bg-brand/5' => $isMine])>
                                <div class="w-12 shrink-0 text-center">
                                    <p class="font-mono text-[13px] font-semibold">{{ $m->scheduled_at?->format('H:i') ?? '--:--' }}</p>
                                    <p class="truncate text-[10px] text-muted">{{ $m->court?->name }}</p>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="font-mono text-[10px] uppercase tracking-[0.06em] text-label">{{ $m->roundLabel($rounds) }}</p>
                                    <p class="mt-0.5 truncate text-[13px]">
                                        <span @class(['font-semibold' => $m->winner_registration_id === $m->home_registration_id && $m->winner_registration_id])>{{ $m->sideName('home') }}</span>
                                        <span class="text-muted"> vs </span>
                                        <span @class(['font-semibold' => $m->winner_registration_id === $m->away_registration_id && $m->winner_registration_id])>{{ $m->sideName('away') }}</span>
                                    </p>
                                </div>
                                @if ($m->status === MatchStatus::Finished)
                                    <span class="shrink-0 rounded-[8px] bg-surface2 px-2 py-1 font-mono text-[13px] font-bold">{{ $m->home_score }}–{{ $m->away_score }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </section>
    @endif
</div>
