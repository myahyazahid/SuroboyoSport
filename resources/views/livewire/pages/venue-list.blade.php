<div>
    <header class="flex items-center gap-3 px-5 pt-5">
        <a href="{{ route('home') }}" wire:navigate aria-label="Kembali" class="flex size-11 items-center justify-center rounded-md border border-line bg-surface">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>
        </a>
        <div class="flex-1">
            <h1 class="font-display text-lg font-semibold">{{ $activeSport ? $activeSport->label().' di Surabaya' : 'Semua venue' }}</h1>
            <p class="mt-0.5 text-[13px] text-muted">{{ now()->translatedFormat('D, j M') }}</p>
        </div>
        <x-theme-toggle />
    </header>

    <div class="px-5 pt-4">
        <label class="flex h-12 items-center gap-2 rounded-md border border-line2 bg-surface px-3">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="text-muted" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Nama venue atau kecamatan" aria-label="Cari venue"
                   class="min-w-0 flex-1 border-0 bg-transparent text-sm outline-none placeholder:text-muted2">
        </label>
    </div>

    <div class="flex gap-2 overflow-x-auto px-5 pt-3 [scrollbar-width:none]">
        @foreach ($sports as $item)
            <button type="button" wire:click="setSport('{{ $item->value }}')" wire:key="chip-{{ $item->value }}"
                    @class([
                        'inline-flex h-9 shrink-0 items-center rounded-full px-3.5 text-[13px] font-medium',
                        'bg-ink text-bg' => $activeSport === $item,
                        'border border-line2 text-soft' => $activeSport !== $item,
                    ])>
                {{ $item->label() }}
            </button>
        @endforeach
    </div>

    <div class="mx-5 mt-4 flex items-center justify-between rounded-md border border-free-line bg-free-bg px-3.5 py-2.5">
        <span class="flex items-center gap-2 text-[13px] text-free">
            <span aria-hidden="true" class="size-2 animate-pulse rounded-full bg-cyan"></span>
            Pilih venue untuk lihat slot kosong
        </span>
        <span class="font-mono text-[11px] text-cyan">{{ $this->venues->count() }} venue</span>
    </div>

    <div class="flex flex-col gap-3.5 px-5 pt-3.5">
        @forelse ($this->venues as $venue)
            <x-venue-card :venue="$venue" :sport="$activeSport" wire:key="venue-{{ $venue->id }}" />
        @empty
            <div class="card p-5 text-center">
                <p class="font-display text-base font-semibold">Belum ada venue yang cocok</p>
                <p class="mt-1 text-[13px] text-muted">Coba ganti olahraga atau kata kunci pencarian.</p>
            </div>
        @endforelse
    </div>
</div>
