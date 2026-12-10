<div>
    <x-page-header eyebrow="Turnamen" title="Ayo tanding bareng" :back="route('home')">
        <p class="mt-1.5 text-[13px] text-white/90">Turnamen komunitas & venue di Surabaya. Daftar tim, bayar, langsung dapat konfirmasi WA.</p>
        <div class="mt-3.5 flex gap-1.5 rounded-[14px] bg-white/[0.14] p-1">
            @foreach (['buka' => 'Buka pendaftaran', 'berjalan' => 'Berlangsung', 'selesai' => 'Selesai'] as $key => $label)
                <button type="button" wire:click="setTab('{{ $key }}')" aria-pressed="{{ $tab === $key ? 'true' : 'false' }}" @class([
                    'h-9 flex-1 rounded-[10px] text-[13px] font-semibold transition',
                    'bg-white text-[#140E2E]' => $tab === $key,
                    'text-white/90 hover:bg-white/10' => $tab !== $key,
                ])>{{ $label }}@if ($key === 'buka' && $openCount) <span class="font-mono text-[11px]">({{ $openCount }})</span>@endif</button>
            @endforeach
        </div>
    </x-page-header>

    <nav aria-label="Filter olahraga" class="flex gap-2 overflow-x-auto px-3.5 pt-3.5 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
        <button type="button" wire:click="setSport('')" aria-pressed="{{ $sport === '' ? 'true' : 'false' }}" @class([
            'inline-flex h-[38px] shrink-0 items-center rounded-full border px-3.5 text-[13px] font-semibold transition',
            'border-brand bg-brand text-white' => $sport === '',
            'border-line bg-surface text-ink hover:border-brand-border' => $sport !== '',
        ])>Semua</button>
        @foreach ($sports as $s)
            <button type="button" wire:click="setSport('{{ $s->value }}')" wire:key="chip-{{ $s->value }}" aria-pressed="{{ $sport === $s->value ? 'true' : 'false' }}" @class([
                'inline-flex h-[38px] shrink-0 items-center gap-1.5 rounded-full border py-0 pl-1.5 pr-3 text-[13px] font-semibold transition',
                'border-brand bg-brand text-white' => $sport === $s->value,
                'border-line bg-surface text-ink hover:border-brand-border' => $sport !== $s->value,
            ])>
                <span class="flex size-[26px] items-center justify-center rounded-full bg-white"><x-sport-icon :sport="$s" :size="20" /></span>{{ $s->label() }}
            </button>
        @endforeach
    </nav>

    <section class="px-4 pb-6 pt-4">
        @if ($tournaments->isEmpty())
            <div class="rounded-[18px] border border-dashed border-line2 bg-surface px-5 py-8 text-center">
                <div class="mx-auto flex size-12 items-center justify-center"><x-menu-icon name="turnamen" /></div>
                <p class="mt-2 font-display text-base font-semibold">
                    {{ match ($tab) { 'berjalan' => 'Belum ada turnamen yang berlangsung', 'selesai' => 'Belum ada turnamen yang selesai', default => 'Belum ada turnamen yang buka pendaftaran' } }}
                </p>
                <p class="mx-auto mt-1 max-w-[280px] text-[13px] text-muted">Punya komunitas dan mau bikin turnamen? Daftar sebagai penyelenggara di <a href="{{ url('/penyelenggara/register') }}" class="font-semibold text-label underline">halaman penyelenggara</a>.</p>
            </div>
        @else
            <div class="flex flex-col gap-3">
                @foreach ($tournaments as $t)
                    <x-tournament-card :tournament="$t" wire:key="t-{{ $t->id }}" />
                @endforeach
            </div>
        @endif
    </section>
</div>
