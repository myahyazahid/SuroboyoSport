@props(['venue', 'sport' => null, 'size' => 72])
@php
    $sport ??= $venue->activeCourts->first()?->sport;
    $color = $sport?->color() ?? '#5B3FA8';
@endphp
<div aria-hidden="true" {{ $attributes->merge(['class' => 'relative shrink-0 overflow-hidden rounded-md']) }}
     style="width: {{ $size }}px; height: {{ $size }}px; background: {{ $color }}">
    @if ($venue->photoUrl())
        <img src="{{ $venue->photoUrl() }}" alt="" class="size-full object-cover">
    @else
        <div class="absolute inset-2.5 rounded-[3px] border-2 border-white/50"></div>
        <div class="absolute bottom-2.5 left-1/2 top-2.5 border-l-2 border-white/50"></div>
    @endif
</div>
