@php
    use App\Enums\ParticipantType;
    use App\Enums\TournamentStatus;
    use App\Support\IndoDate;
    use App\Support\Money;
    $open = $t->acceptsRegistrations();
    $taken = $t->max_participants - $remaining;
    $pct = $t->max_participants ? min(100, (int) round($taken / $t->max_participants * 100)) : 0;
@endphp
<div class="pb-28">
    <header class="relative h-[220px] overflow-hidden text-white" style="background: linear-gradient(135deg, #836EF9, {{ $t->sport->color() }})">
        @if ($t->posterUrl())
            <img src="{{ $t->posterUrl() }}" alt="Poster {{ $t->title }}" class="absolute inset-0 size-full object-cover">
        @else
            <div aria-hidden="true" class="absolute -right-10 -top-12 size-52 rounded-full border-[26px] border-white/10"></div>
            <div aria-hidden="true" class="absolute right-6 top-16 flex size-20 items-center justify-center rounded-full bg-white/90"><x-sport-icon :sport="$t->sport" :size="56" /></div>
        @endif
        <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-t from-[#140E2E]/80 via-[#140E2E]/10 to-transparent"></div>
        <a href="{{ route('tournaments.index') }}" wire:navigate aria-label="Kembali" class="absolute left-4 top-4 flex size-[38px] items-center justify-center rounded-[12px] bg-black/25 text-white backdrop-blur">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>
        </a>
        <div class="absolute inset-x-4 bottom-4">
            <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.08em] text-white/85">{{ $t->sport->label() }} · {{ $t->dateLabel() }}</p>
            <h1 class="mt-1 font-display text-[24px] font-bold leading-[1.15]">{{ $t->title }}</h1>
            <p class="mt-1 text-[13px] text-white/90">oleh {{ $t->organizerName() }}</p>
        </div>
    </header>

    @if ($mine)
        <section class="px-4 pt-4">
            <a href="{{ route('tournament-registrations.show', $mine) }}" wire:navigate class="flex items-center gap-3 rounded-[16px] border border-brand-border bg-brand/5 p-3.5">
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-semibold">{{ $mine->team_name }} · {{ $mine->status->label() }}</p>
                    <p class="text-xs text-muted">Kode {{ $mine->code }}. Ketuk untuk lihat detail{{ $mine->status->value === 'awaiting_payment' ? ' & bayar' : '' }}.</p>
                </div>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="text-label" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
            </a>
        </section>
    @endif

    <section class="px-4 pt-4">
        <div class="grid grid-cols-3 gap-2">
            <div class="rounded-[14px] border border-line bg-surface p-3">
                <p class="font-mono text-[10px] uppercase tracking-[0.06em] text-muted">Biaya</p>
                <p class="mt-1 font-display text-[15px] font-semibold">{{ $t->entry_fee ? Money::rupiah($t->entry_fee) : 'Gratis' }}</p>
                <p class="text-[11px] text-muted">per {{ $t->participant_type->unit() }}</p>
            </div>
            <div class="rounded-[14px] border border-line bg-surface p-3">
                <p class="font-mono text-[10px] uppercase tracking-[0.06em] text-muted">Peserta</p>
                <p class="mt-1 font-display text-[15px] font-semibold">{{ $t->max_participants }} {{ $t->participant_type->unit() }}</p>
                <p class="text-[11px] text-muted">{{ $t->participant_type === ParticipantType::Team ? $t->min_members.'–'.$t->max_members.' pemain' : $t->participant_type->label() }}</p>
            </div>
            <div class="rounded-[14px] border border-line bg-surface p-3">
                <p class="font-mono text-[10px] uppercase tracking-[0.06em] text-muted">Daftar s.d.</p>
                <p class="mt-1 font-display text-[15px] font-semibold">{{ $t->registration_closes_on->day }} {{ IndoDate::month($t->registration_closes_on) }}</p>
                <p class="text-[11px] text-muted">{{ IndoDate::dayLong($t->registration_closes_on) }}</p>
            </div>
        </div>

        @if ($t->status === TournamentStatus::Open)
            <div class="mt-3 rounded-[14px] border border-line bg-surface p-3">
                <div class="flex items-center justify-between text-[13px]">
                    <span class="font-semibold">{{ $taken }} dari {{ $t->max_participants }} {{ $t->participant_type->unit() }} terdaftar</span>
                    <span @class(['font-semibold', 'text-promo' => $remaining <= 3, 'text-label' => $remaining > 3])>{{ $remaining > 0 ? "Sisa {$remaining}" : 'Penuh' }}</span>
                </div>
                <div class="mt-2 h-2 overflow-hidden rounded-full bg-surface2"><div class="h-full rounded-full bg-brand" style="width: {{ $pct }}%"></div></div>
            </div>
        @endif
    </section>

    @if ($t->hasBracket())
        <section class="px-4 pt-4">
            <a href="{{ route('tournaments.bracket', $t) }}" wire:navigate class="flex items-center gap-3 rounded-[16px] border border-line bg-surface p-3.5">
                <x-menu-icon name="turnamen" />
                <div class="min-w-0 flex-1">
                    @if ($t->status === TournamentStatus::Finished && $t->champion)
                        <p class="text-sm font-semibold">Juara: {{ $t->champion->team_name }}</p>
                        <p class="text-xs text-muted">Lihat bagan dan semua hasil pertandingan.</p>
                    @else
                        <p class="text-sm font-semibold">Bagan & jadwal pertandingan</p>
                        <p class="text-xs text-muted">Cek lawan, jam main, dan skor terbaru.</p>
                    @endif
                </div>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="text-label" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
            </a>
        </section>
    @endif

    @if ($t->prize)
        <section class="px-4 pt-5">
            <h2 class="font-display text-[17px] font-semibold">Hadiah</h2>
            <div class="mt-2 rounded-[16px] border border-promo-line bg-promo-bg p-4 text-sm leading-relaxed text-promo-text">{!! nl2br(e($t->prize)) !!}</div>
        </section>
    @endif

    <section class="px-4 pt-5">
        <h2 class="font-display text-[17px] font-semibold">Jadwal & tempat</h2>
        <div class="card mt-2 p-4 text-sm">
            <p class="font-semibold">{{ $t->venue->name }}</p>
            <p class="text-[13px] text-muted">{{ $t->venue->address }}</p>
            <ul class="mt-3 space-y-1.5">
                @foreach ($t->scheduleRows() as $row)
                    <li class="flex justify-between gap-3"><span>{{ IndoDate::long(\Carbon\CarbonImmutable::parse($row['date'])) }}</span><span class="font-mono text-[13px]">{{ sprintf('%02d.00–%02d.00', $row['start_hour'], $row['end_hour']) }}</span></li>
                @endforeach
            </ul>
            <p class="mt-3 border-t border-line pt-3 text-[13px] text-muted">Format: <b class="text-ink">{{ $t->formatLabel() }}</b></p>
        </div>
    </section>

    @if ($t->description || $t->rules)
        <section class="px-4 pt-5">
            <h2 class="font-display text-[17px] font-semibold">Tentang turnamen</h2>
            <div class="card mt-2 space-y-3 p-4 text-sm leading-relaxed">
                @if ($t->description)<p>{!! nl2br(e($t->description)) !!}</p>@endif
                @if ($t->rules)
                    <div><p class="eyebrow">Aturan</p><p class="mt-1 text-muted">{!! nl2br(e($t->rules)) !!}</p></div>
                @endif
            </div>
        </section>
    @endif

    <section class="px-4 pt-5">
        <h2 class="font-display text-[17px] font-semibold">Peserta terdaftar <span class="font-mono text-sm text-muted">{{ $participants->count() }}</span></h2>
        @if ($participants->isEmpty())
            <p class="mt-2 rounded-[14px] border border-dashed border-line2 p-4 text-center text-[13px] text-muted">Belum ada peserta. Jadilah yang pertama!</p>
        @else
            <ol class="card mt-2 divide-y divide-line">
                @foreach ($participants as $i => $p)
                    <li class="flex items-center gap-3 px-4 py-2.5 text-sm">
                        <span class="w-5 font-mono text-xs text-muted">{{ $i + 1 }}</span>
                        <span class="flex-1 font-semibold">{{ $p->team_name }}</span>
                        @if ($t->participant_type !== ParticipantType::Single)
                            <span class="text-xs text-muted">{{ count($p->members ?? []) }} pemain</span>
                        @endif
                    </li>
                @endforeach
            </ol>
        @endif
    </section>

    <div class="fixed inset-x-0 bottom-[68px] z-20 mx-auto max-w-[480px] border-t border-line bg-surface/95 px-4 py-3 backdrop-blur">
        @if ($mine)
            <a href="{{ route('tournament-registrations.show', $mine) }}" wire:navigate class="btn-primary flex h-12 w-full items-center justify-center">Lihat pendaftaranku</a>
        @elseif ($open && $remaining > 0)
            <a href="{{ route('tournaments.register', $t) }}" wire:navigate class="btn-primary flex h-12 w-full items-center justify-center gap-2">
                Daftar sekarang <span class="font-normal opacity-90">· {{ $t->entry_fee ? Money::rupiah($t->entry_fee + $serviceFee) : 'Gratis' }}</span>
            </a>
        @elseif ($t->hasBracket())
            <a href="{{ route('tournaments.bracket', $t) }}" wire:navigate class="btn-primary flex h-12 w-full items-center justify-center">Lihat bagan & jadwal</a>
        @else
            <p class="flex h-12 items-center justify-center rounded-[14px] bg-surface2 text-sm font-semibold text-muted">
                {{ $open ? 'Kuota peserta sudah penuh' : ($t->status === TournamentStatus::Finished ? 'Turnamen sudah selesai' : 'Pendaftaran sudah ditutup') }}
            </p>
        @endif
    </div>
</div>
