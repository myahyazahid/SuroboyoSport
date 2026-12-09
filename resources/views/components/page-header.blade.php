@props(['eyebrow', 'title', 'back' => null])
{{-- Header ungu halaman pemain (Promo, Booking, Notifikasi): lingkaran dekoratif, eyebrow mono, judul, slot untuk tab/kartu. --}}
<header {{ $attributes->class(['relative overflow-hidden bg-brand px-[18px] pb-[18px] pt-5 text-white']) }}>
    <div aria-hidden="true" class="absolute -right-[30px] -top-10 size-40 rounded-full border-[22px] border-white/[0.09]"></div>
    <div aria-hidden="true" class="absolute right-[70px] top-[46px] size-[46px] rounded-full border-8 border-white/[0.08]"></div>
    <div class="relative">
        @if ($back)
            <a href="{{ $back }}" wire:navigate aria-label="Kembali" class="mb-3 flex size-[38px] items-center justify-center rounded-[12px] bg-white/[0.18] text-white transition hover:bg-white/25">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>
            </a>
        @endif
        <p class="font-mono text-[11px] font-semibold uppercase leading-none tracking-[0.08em] text-white/85">{{ $eyebrow }}</p>
        <h1 class="mt-1.5 font-display text-[25px] font-bold leading-[1.15]">{{ $title }}</h1>
        {{ $slot }}
    </div>
</header>
