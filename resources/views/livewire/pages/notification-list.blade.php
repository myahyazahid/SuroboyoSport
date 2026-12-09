@php
    // Ikon + warna latar per jenis notifikasi.
    $icons = [
        'paid' => ['ticket', 'bg-[#DCFCE7]'],
        'reminder' => ['stopwatch', 'bg-promo-bg'],
        'created' => ['calendar', 'bg-surface2'],
        'submitted' => ['bell', 'bg-surface2'],
        'rejected' => ['warning', 'bg-danger-bg'],
        'booking' => ['warning', 'bg-danger-bg'],
        'expired' => ['cancel', 'bg-off'],
        'cancelled' => ['cancel', 'bg-off'],
        'refund' => ['refund', 'bg-promo-bg'],
        'refunded' => ['refund', 'bg-promo-bg'],
    ];
    $tabs = ['semua' => 'Semua', 'booking' => 'Booking', 'pengingat' => 'Pengingat'];
@endphp
<div>
    <x-page-header eyebrow="Notifikasi" title="Kabar booking kamu" :back="route('home')">
        <div class="mt-3.5 flex items-center gap-2">
            @foreach ($tabs as $key => $label)
                <x-header-tab wire:click="setTab('{{ $key }}')" :active="$tab === $key" :count="$key === 'semua' ? $unreadCount : null">{{ $label }}</x-header-tab>
            @endforeach
            @if ($unreadCount)
                <button type="button" wire:click="markRead" class="ml-auto text-right text-xs font-semibold leading-tight text-white/90 hover:text-white">Tandai dibaca</button>
            @endif
        </div>
    </x-page-header>

    @if ($total === 0)
        <section class="px-[26px] pt-9 text-center">
            <div aria-hidden="true" class="relative mx-auto h-[170px] w-[190px]">
                <div class="absolute left-[25px] top-[15px] size-[140px] rounded-full bg-surface2"></div>
                <div class="absolute left-[47px] top-[30px]"><x-color-icon name="bell" :size="96" /></div>
                <div class="absolute left-2 top-10 size-3 rotate-[20deg] rounded-[3px] bg-badge-promo"></div>
                <div class="absolute right-3 top-[22px] size-2.5 rounded-full bg-[#22B8DC]"></div>
                <div class="absolute right-1 top-[110px] h-1.5 w-3.5 -rotate-[30deg] rounded-[3px] bg-brand"></div>
                <div class="absolute bottom-3.5 left-5 size-2 rounded-full bg-[#F472B6]"></div>
                <div class="absolute left-[118px] top-32 flex h-[22px] w-[58px] items-center justify-center gap-1 rounded-[11px] border border-line bg-surface">
                    <span class="size-1.5 rounded-full bg-line2"></span><span class="size-1.5 rounded-full bg-line2"></span><span class="size-1.5 rounded-full bg-line2"></span>
                </div>
            </div>
            <h2 class="mt-[18px] font-display text-[21px] font-bold leading-tight">Belum ada kabar</h2>
            <p class="mx-auto mt-2 max-w-[290px] text-sm leading-normal text-muted">Begitu kamu booking, status pembayaran, e-tiket, dan pengingat main bakal muncul di sini.</p>
            <a href="{{ route('venues.index') }}" wire:navigate class="mt-[18px] inline-flex h-[46px] items-center rounded-md bg-brand px-6 text-sm font-bold text-white transition hover:bg-brand-hover">Cari lapangan</a>
        </section>
        <div class="mx-4 mb-6 mt-7 flex items-center gap-3 rounded-lg border border-line bg-surface p-3.5">
            <x-color-icon name="whatsapp" :size="36" class="shrink-0" />
            <p class="text-[13px] leading-[1.45] text-muted"><b class="text-ink">Kabar penting juga dikirim ke WhatsApp</b><br>Konfirmasi lunas dan e-tiket langsung masuk ke nomor yang kamu isi saat booking.</p>
        </div>
    @else
        <section class="flex flex-col gap-2 px-3.5 pb-6 pt-3">
            @forelse ($groups as $label => $items)
                <p class="mx-0.5 mt-1.5 text-xs font-bold text-muted">{{ $label }}</p>
                @foreach ($items as $n)
                    @php [$icon, $iconBg] = $icons[$n['kind']] ?? ['bell', 'bg-surface2']; @endphp
                    <a href="{{ $n['url'] }}" wire:key="n-{{ $n['key'] }}" @class([
                        'flex gap-3 rounded-lg border p-3 transition hover:border-brand-border',
                        'border-[#D9D1FD] bg-[#FBFAFF]' => $n['unread'],
                        'border-line bg-surface' => ! $n['unread'],
                    ])>
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-[14px] {{ $iconBg }}"><x-color-icon :name="$icon" /></span>
                        <div class="min-w-0 flex-1">
                            <div class="flex justify-between gap-2">
                                <p class="text-sm font-bold leading-[1.3]">{{ $n['title'] }}</p>
                                @if ($n['unread'])
                                    <span class="mt-1.5 size-2 shrink-0 rounded-full bg-brand" aria-label="Belum dibaca"></span>
                                @endif
                            </div>
                            <p class="mt-[3px] text-[12.5px] leading-[1.4] text-muted">{{ $n['body'] }}</p>
                            @if ($n['ticket'])
                                <div class="mt-2 flex items-center gap-2.5 rounded-sm bg-ok-bg px-2.5 py-2 text-xs text-ok">
                                    <span class="font-mono font-bold">{{ $n['ticket']['code'] }}</span>
                                    <span class="min-w-0 flex-1 truncate">{{ $n['ticket']['when'] }}</span>
                                    <span class="shrink-0 font-bold">E-tiket ›</span>
                                </div>
                            @endif
                            <p class="mt-1.5 font-mono text-[11px] font-medium leading-none text-muted">
                                @if ($label === 'Hari ini')
                                    {{ $n['at']->locale('id')->diffForHumans() }}
                                @elseif ($label === 'Kemarin')
                                    Kemarin {{ $n['at']->format('H.i') }}
                                @else
                                    {{ $n['at']->format('H.i') }}
                                @endif
                            </p>
                        </div>
                    </a>
                @endforeach
            @empty
                <div class="mt-6 text-center">
                    <p class="font-display text-base font-bold">{{ $tab === 'pengingat' ? 'Belum ada pengingat main' : 'Belum ada kabar booking' }}</p>
                    <p class="mx-auto mt-1 max-w-[280px] text-[13px] text-muted">{{ $tab === 'pengingat' ? 'Pengingat muncul H-1 sebelum jadwal main yang sudah lunas.' : 'Status booking dan pembayaran kamu akan muncul di sini.' }}</p>
                </div>
            @endforelse
        </section>
    @endif
</div>
