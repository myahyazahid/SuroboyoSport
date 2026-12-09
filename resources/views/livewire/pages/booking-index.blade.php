@php use App\Support\IndoDate; use App\Support\Money; @endphp
<div>
    <header class="flex items-center justify-between px-5 pt-5">
        <div>
            <p class="eyebrow">Booking</p>
            <h1 class="mt-1 font-display text-2xl font-semibold">Booking saya</h1>
        </div>
        <x-theme-toggle />
    </header>

    <section class="flex flex-col gap-2.5 px-5 pb-6 pt-5">
        @if (! $player && $googleEnabled && ! auth()->check())
            <div class="card flex flex-col gap-3 p-4">
                <div>
                    <p class="font-semibold">Biar riwayat nggak hilang</p>
                    <p class="mt-0.5 text-sm text-muted">Masuk pakai Google supaya booking tersimpan di akun, bisa dibuka dari HP mana pun.</p>
                </div>
                <x-google-button :back="route('bookings.index', absolute: false)" />
            </div>
        @endif

        @forelse ($bookings as $b)
            <a href="{{ route('bookings.show', $b) }}" wire:navigate wire:key="b-{{ $b->id }}" class="card block p-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="truncate font-semibold">{{ $b->venue->name }}</p>
                        <p class="mt-0.5 text-xs text-muted">{{ $b->court->name }} · {{ IndoDate::short($b->day()) }} · {{ $b->timeLabel() }}</p>
                    </div>
                    <x-booking-status :status="$b->status" class="shrink-0" />
                </div>
                <p class="mt-2 flex justify-between text-sm"><span class="font-mono text-label">{{ $b->code }}</span><b class="font-display">{{ Money::rupiah($b->total) }}</b></p>
            </a>
        @empty
            <div class="card p-5 text-center">
                <p class="font-semibold">Belum ada booking</p>
                <p class="mt-1 text-sm text-muted">{{ $player ? 'Booking yang kamu buat akan muncul di sini.' : 'Booking yang kamu buat dari perangkat ini akan muncul di sini.' }}</p>
                <a href="{{ route('venues.index') }}" wire:navigate class="btn-primary mt-4 h-11 px-5">Cari lapangan</a>
            </div>
        @endforelse
    </section>
</div>
