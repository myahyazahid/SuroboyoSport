@props(['active' => false, 'count' => null])
{{-- Tab pil di dalam header ungu. --}}
<button type="button" @if ($active) aria-pressed="true" @else aria-pressed="false" @endif
    {{ $attributes->class(['inline-flex h-[34px] shrink-0 items-center rounded-full px-3.5 text-[13px] font-semibold transition', 'bg-white text-label' => $active, 'bg-white/[0.16] text-white hover:bg-white/25' => ! $active]) }}>
    {{ $slot }}
    @if ($count)
        <span @class(['ml-1.5 rounded-full px-[5px] py-[3px] font-mono text-[10px] font-bold leading-none', 'bg-surface2 text-label' => $active, 'bg-white/20 text-white' => ! $active])>{{ $count }}</span>
    @endif
</button>
