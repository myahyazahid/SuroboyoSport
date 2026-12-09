@props(['sport', 'active' => false, 'href' => null])
@php
    $tag = $href ? 'a' : 'button';
@endphp
<{{ $tag }}
    @if ($href) href="{{ $href }}" @else type="button" aria-pressed="{{ $active ? 'true' : 'false' }}" @endif
    {{ $attributes->class([
        'group flex min-w-0 flex-col items-center gap-2 rounded-lg border px-1 pb-2.5 pt-3 text-center transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand',
        'border-brand bg-brand/10 shadow-[0_0_0_1px_var(--brand)]' => $active,
        'border-line bg-surface hover:border-line2 hover:bg-surface2/60' => ! $active,
    ]) }}>
    <span @class([
        'flex size-12 items-center justify-center rounded-md transition-colors',
        'bg-brand text-on-brand' => $active,
        'bg-surface2 text-label group-hover:text-brand' => ! $active,
    ])>
        <x-sport-icon :sport="$sport" :size="28" />
    </span>
    <span @class([
        'w-full truncate text-[12px] font-medium leading-tight',
        'text-ink font-semibold' => $active,
        'text-soft' => ! $active,
    ])>{{ $sport->label() }}</span>
</{{ $tag }}>
