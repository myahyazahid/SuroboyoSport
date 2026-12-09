<div>
    <header class="flex items-center gap-3 px-5 pt-5">
        <a href="{{ route('home') }}" wire:navigate aria-label="Kembali ke beranda" class="flex size-11 items-center justify-center rounded-md border border-line bg-surface text-ink">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>
        </a>
        <div class="flex-1">
            <p class="eyebrow">Notifikasi</p>
            <h1 class="mt-0.5 font-display text-lg font-semibold">Kabar booking kamu</h1>
        </div>
    </header>

    <section class="flex flex-col gap-2 px-5 pb-6 pt-5">
        @forelse ($items as $n)
            @php
                $tone = [
                    'brand' => ['bg-surface2 text-label', '<rect x="4" y="5" width="16" height="16" rx="2"/><path d="M8 3v4M16 3v4M4 10h16"/>'],
                    'ok' => ['bg-ok-bg text-ok', '<path d="M5 12l4 4 10-10"/>'],
                    'danger' => ['bg-danger-bg text-danger', '<path d="M12 8v5M12 16.5v.5"/><circle cx="12" cy="12" r="9"/>'],
                    'promo' => ['bg-promo-bg text-promo', '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>'],
                    'muted' => ['bg-off text-muted', '<path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10 21a2 2 0 0 0 4 0"/>'],
                ][$n['tone']];
            @endphp
            <a href="{{ $n['url'] }}" wire:key="n-{{ $n['key'] }}" @class(['card flex gap-3 p-3.5', 'border-brand/40 bg-brand/[0.04]' => $n['unread']])>
                <span class="flex size-10 shrink-0 items-center justify-center rounded-full {{ $tone[0] }}">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $tone[1] !!}</svg>
                </span>
                <div class="min-w-0 flex-1">
                    <div class="flex items-start justify-between gap-2">
                        <p class="text-sm font-semibold">{{ $n['title'] }}</p>
                        @if ($n['unread'])
                            <span class="mt-1.5 size-2 shrink-0 rounded-full bg-brand" aria-label="Belum dibaca"></span>
                        @endif
                    </div>
                    <p class="mt-0.5 text-[13px] text-muted">{{ $n['body'] }}</p>
                    <p class="mt-1 font-mono text-[11px] text-muted">{{ $n['at']->locale('id')->diffForHumans() }}</p>
                </div>
            </a>
        @empty
            <div class="card p-5 text-center">
                <p class="font-semibold">Belum ada notifikasi</p>
                <p class="mt-1 text-sm text-muted">{{ $hasBookings ? 'Kabar terbaru booking kamu akan muncul di sini.' : 'Setelah kamu booking, status pembayaran dan pengingat main muncul di sini.' }}</p>
                <a href="{{ route('venues.index') }}" wire:navigate class="btn-primary mt-4 h-11 px-5">Cari lapangan</a>
            </div>
        @endforelse
    </section>
</div>
