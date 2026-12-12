@php
    use App\Enums\MatchStatus;
    $done = $m->status === MatchStatus::Finished;
@endphp
<div @class([
    'w-[184px] overflow-hidden rounded-[12px] border bg-surface text-[13px] shadow-[0_1px_0_rgba(20,14,46,0.04)]',
    'border-brand' => $mineId && in_array($mineId, [$m->home_registration_id, $m->away_registration_id], true),
    'border-line' => ! ($mineId && in_array($mineId, [$m->home_registration_id, $m->away_registration_id], true)),
])>
    @foreach (['home', 'away'] as $side)
        @php
            $id = $m->{$side.'_registration_id'};
            $won = $id && $m->winner_registration_id === $id;
            $lost = $done && $id && ! $won;
        @endphp
        <div @class(['flex items-center gap-2 px-2.5 py-[7px]', 'border-t border-line' => $side === 'away', 'bg-brand/5' => $won])>
            <span @class([
                'min-w-0 flex-1 truncate',
                'font-semibold text-ink' => $won,
                'text-muted' => $lost || ! $id,
                'italic' => ! $id,
            ])>{{ $m->sideName($side) }}</span>
            @if ($done)
                <span @class(['font-mono text-[13px]', 'font-bold text-label' => $won, 'text-muted' => ! $won])>{{ $m->{$side.'_score'} }}</span>
            @elseif ($m->status === MatchStatus::Bye && $won)
                <span class="font-mono text-[10px] uppercase text-label">lolos</span>
            @endif
        </div>
    @endforeach
    @if ($m->scheduled_at && ! $done)
        <p class="border-t border-line bg-surface2 px-2.5 py-1 font-mono text-[10px] text-muted">{{ \App\Support\IndoDate::short($m->scheduled_at) }} {{ $m->scheduled_at->format('H:i') }}{{ $m->court ? ' · '.$m->court->name : '' }}</p>
    @endif
</div>
