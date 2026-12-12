@php
    use App\Support\IndoDate;
    use App\Support\Phone;

    $verified = $player?->hasVerifiedPhone();
    $chevron = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 text-muted" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>';
    $court = '<svg aria-hidden="true" width="200" height="150" viewBox="0 0 200 150" fill="none" class="pointer-events-none absolute -bottom-[30px] -right-10"><rect x="10" y="10" width="180" height="130" rx="6" stroke="rgba(131,110,249,.22)" stroke-width="3"/><path d="M100 10v130" stroke="rgba(131,110,249,.22)" stroke-width="3"/><circle cx="100" cy="75" r="26" stroke="rgba(131,110,249,.22)" stroke-width="3"/></svg>';
    $card = 'relative mx-3.5 -mt-20 overflow-hidden rounded-[22px] border-[1.5px] border-brand-border bg-surface2 p-[18px] shadow-[0_12px_30px_rgba(76,59,176,.18)]';
    $rowCls = 'flex min-h-[60px] w-full items-center gap-3 px-3.5 py-2.5 text-left';
    $iconBox = 'flex size-[38px] shrink-0 items-center justify-center rounded-[11px]';
@endphp
<div>
    {{-- Header ungu dengan ruang bawah untuk kartu lavender yang menimpa. --}}
    <header class="relative overflow-hidden bg-brand px-[18px] pb-24 pt-5 text-white">
        <div aria-hidden="true" class="absolute -right-[30px] -top-10 size-40 rounded-full border-[22px] border-white/[0.09]"></div>
        <div aria-hidden="true" class="absolute right-[70px] top-[46px] size-[46px] rounded-full border-8 border-white/[0.08]"></div>
        <div class="relative">
            <p class="font-mono text-[11px] font-semibold uppercase leading-none tracking-[0.08em] text-white/85">Saya</p>
            <h1 class="mt-1.5 font-display text-[25px] font-bold leading-[1.15]">Akun saya</h1>
        </div>
    </header>

    @if ($player)
        {{-- Kartu pemain --}}
        <section class="{{ $card }}" aria-label="Kartu pemain">
            {!! $court !!}
            <div class="relative flex items-center gap-3.5">
                @if ($player->avatar_url)
                    <img src="{{ $player->avatar_url }}" alt="" referrerpolicy="no-referrer" class="size-[54px] shrink-0 rounded-full object-cover">
                @else
                    <span class="flex size-[54px] shrink-0 items-center justify-center rounded-full bg-badge-promo font-display text-[22px] font-bold text-[#1A1206]">{{ mb_strtoupper(mb_substr($player->name, 0, 1)) }}</span>
                @endif
                <div class="min-w-0">
                    <p class="truncate font-display text-[19px] font-bold leading-tight">{{ $player->name }}</p>
                    <p class="mt-0.5 truncate text-[12.5px] text-muted">{{ $player->email }}</p>
                </div>
            </div>
            <div class="relative mt-4 grid grid-cols-2 gap-2.5 rounded-[14px] bg-white/75 p-3">
                <div class="min-w-0">
                    <p class="font-mono text-[10px] font-semibold uppercase leading-none tracking-[0.08em] text-label">WhatsApp</p>
                    @if ($verified)
                        <p class="mt-1.5 flex items-center gap-1.5 font-mono text-[13.5px] font-semibold">
                            {{ Phone::display($player->phone) }}
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 text-ok" aria-label="Terverifikasi" role="img"><path d="M5 12l4 4 10-10"/></svg>
                        </p>
                    @else
                        <button type="button" wire:click="openSheet" class="mt-1.5 text-[13px] font-semibold text-label">Sambungkan ›</button>
                    @endif
                </div>
                <div class="min-w-0">
                    <p class="font-mono text-[10px] font-semibold uppercase leading-none tracking-[0.08em] text-label">Pemain sejak</p>
                    <p class="mt-1.5 font-mono text-[13.5px] font-semibold">{{ IndoDate::month($player->created_at).' '.$player->created_at->year }}</p>
                </div>
            </div>
        </section>
    @elseif ($staff)
        <section class="{{ $card }}">
            {!! $court !!}
            <div class="relative">
                <p class="font-display text-[18px] font-bold">Kamu sedang masuk sebagai {{ $staff->role->label() }}</p>
                <p class="mt-1 text-[13px] text-muted">Akun mitra/admin tidak dipakai untuk booking. Keluar dulu kalau mau masuk sebagai pemain.</p>
                <div class="mt-4 flex gap-2">
                    <a href="{{ $staff->isAdmin() ? url('/admin') : url('/mitra') }}" class="btn-primary h-11 flex-1">Buka dashboard</a>
                    <form method="post" action="{{ route('logout') }}" class="flex-1">
                        @csrf
                        <button type="submit" class="btn-secondary h-11 w-full bg-surface">Keluar</button>
                    </form>
                </div>
            </div>
        </section>
    @else
        {{-- Kartu kosong untuk tamu --}}
        <section class="{{ $card }}" aria-label="Masuk">
            {!! $court !!}
            <div class="relative flex items-center gap-3.5">
                <span class="flex size-[54px] shrink-0 items-center justify-center rounded-full border-2 border-dashed border-label text-label">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c1-4 4-6 8-6s7 2 8 6"/></svg>
                </span>
                <div>
                    <p class="font-display text-[18px] font-bold leading-tight">Kartu pemainmu muncul di sini</p>
                    <p class="mt-1 text-[12.5px] text-muted">Booking tanpa akun tetap bisa kok.</p>
                </div>
            </div>
            <div class="relative mt-4">
                @if ($googleEnabled)
                    <x-google-button class="!border-0" />
                @else
                    <p class="rounded-xl bg-white/75 px-3.5 py-2.5 text-center text-sm text-muted">Login belum tersedia. Segera hadir.</p>
                @endif
            </div>
        </section>
    @endif

    <div class="flex flex-col pb-6">
        @foreach (array_filter([session('auth_error') ? ['danger', session('auth_error')] : null, session('account_notice') ? ['promo', session('account_notice')] : null, ($notice && ! $sheet) ? ['promo', $notice] : null]) as [$tone, $text])
            <div role="{{ $tone === 'danger' ? 'alert' : 'status' }}" @class(['mx-3.5 mt-3 rounded-xl border px-3.5 py-2.5 text-sm', 'border-danger/30 bg-danger-bg text-danger' => $tone === 'danger', 'border-promo-line bg-promo-bg text-promo-text' => $tone === 'promo'])>{{ $text }}</div>
        @endforeach

        @if ($player)
            {{-- Pintasan --}}
            <nav aria-label="Pintasan" class="mx-3.5 mt-3.5 grid grid-cols-3 rounded-[18px] border border-line bg-surface px-1.5 py-3">
                <a href="{{ route('bookings.index') }}" wire:navigate class="flex flex-col items-center gap-1.5 py-1 text-[11.5px] font-semibold"><x-color-icon name="ticket" :size="32" />Riwayat</a>
                <a href="{{ route('promos.index') }}" wire:navigate class="flex flex-col items-center gap-1.5 py-1 text-[11.5px] font-semibold"><x-color-icon name="tag" :size="32" />Promo</a>
                <a href="{{ route('venues.index') }}" wire:navigate class="flex flex-col items-center gap-1.5 py-1 text-[11.5px] font-semibold"><x-color-icon name="calendar" :size="32" />Cari lapangan</a>
            </nav>

            <p class="mx-[18px] mt-4 text-xs font-bold text-muted">Ringkasan</p>
            <div class="mx-3.5 mt-2 flex rounded-[18px] border border-line bg-surface px-1.5 py-3">
                <div class="flex-1 text-center">
                    <p class="font-display text-xl font-bold text-label">{{ $stats['total'] }}</p>
                    <p class="mt-0.5 text-[11.5px] text-muted">Booking</p>
                </div>
                <span aria-hidden="true" class="w-px self-stretch bg-line"></span>
                <div class="flex-1 text-center">
                    <p class="font-display text-xl font-bold text-label">{{ $stats['paid'] }}</p>
                    <p class="mt-0.5 text-[11.5px] text-muted">Lunas</p>
                </div>
            </div>

            <p class="mx-[18px] mt-4 text-xs font-bold text-muted">Akun</p>
            <div class="mx-3.5 mt-2 overflow-hidden rounded-[18px] border border-line bg-surface">
                <button type="button" wire:click="openSheet" class="{{ $rowCls }} border-b border-line">
                    <span class="{{ $iconBox }} bg-[#DCFCE7]"><x-color-icon name="whatsapp" :size="24" /></span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-semibold">Nomor WhatsApp</span>
                        <span class="mt-0.5 block text-xs text-muted">
                            @if ($pendingPhone)
                                Kode dikirim ke {{ Phone::display($pendingPhone) }}
                            @elseif ($verified)
                                Terverifikasi · ganti nomor
                            @else
                                Belum disambungkan
                            @endif
                        </span>
                    </span>
                    @if (! $verified || $pendingPhone)
                        <span class="shrink-0 rounded-xs bg-badge-promo px-1.5 py-[5px] font-mono text-[10px] font-bold leading-none text-[#1A1206]">{{ $pendingPhone ? 'KODE' : 'BARU' }}</span>
                    @endif
                    {!! $chevron !!}
                </button>
                <div class="{{ $rowCls }}">
                    <span class="{{ $iconBox }} bg-[#DBEAFE] text-[#2563EB]">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="M4 7l8 6 8-6"/></svg>
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-semibold">Email Google</span>
                        <span class="mt-0.5 block truncate text-xs text-muted">{{ $player->email }}</span>
                    </span>
                </div>
            </div>

            @include('livewire.pages.partials.account-help')

            <form method="post" action="{{ route('logout') }}" class="mx-3.5 mt-3.5">
                @csrf
                <button type="submit" class="h-[46px] w-full rounded-[14px] border border-[#F5C2CC] bg-surface text-sm font-semibold text-danger">Keluar</button>
            </form>
        @elseif (! $staff)
            <p class="mx-[18px] mt-4 text-xs font-bold text-muted">Kenapa perlu masuk</p>
            <ul class="mx-3.5 mt-2 rounded-[18px] border border-line bg-surface">
                @foreach ([['ticket', 'bg-surface2', 'Riwayat booking di semua HP', 'E-tiket tetap ada walau ganti HP'], ['phone', 'bg-surface2', 'Data terisi otomatis', 'Nama & nomor WA saat checkout'], ['stopwatch', 'bg-[#FFF4E0]', 'Booking lama ikut tertaut', 'Yang pernah pakai nomor WA-mu']] as [$icon, $bg, $title, $sub])
                    <li class="flex items-center gap-3 px-3.5 py-3">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl {{ $bg }}"><x-color-icon :name="$icon" :size="26" /></span>
                        <span>
                            <span class="block text-[13.5px] font-bold">{{ $title }}</span>
                            <span class="mt-0.5 block text-xs text-muted">{{ $sub }}</span>
                        </span>
                    </li>
                @endforeach
            </ul>

            <a href="{{ route('bookings.index') }}" wire:navigate class="mx-3.5 mt-2 flex items-center gap-3 rounded-[18px] border border-line bg-surface px-3.5 py-2.5">
                <span class="{{ $iconBox }} bg-surface2"><x-color-icon name="ticket" :size="24" /></span>
                <span class="min-w-0 flex-1">
                    <span class="block text-sm font-semibold">Booking di HP ini</span>
                    <span class="mt-0.5 block text-xs text-muted">{{ $deviceBookings > 0 ? $deviceBookings.' booking tamu tersimpan' : 'Belum ada booking' }}</span>
                </span>
                {!! $chevron !!}
            </a>

            @include('livewire.pages.partials.account-help')
        @endif
    </div>

    {{-- Lembar bawah: sambungkan nomor WhatsApp (nomor → kode → selesai). --}}
    @if ($player && $sheet)
        @php $step = $sheetDone ? 3 : ($pendingPhone ? 2 : 1); @endphp
        <div class="fixed inset-0 z-50 flex items-end justify-center" wire:keydown.escape.window="closeSheet">
            <button type="button" wire:click="closeSheet" class="absolute inset-0 cursor-default bg-[rgba(20,14,46,.45)]" aria-label="Tutup"></button>
            <div role="dialog" aria-modal="true" aria-labelledby="wa-sheet-title" class="relative w-full max-w-[480px] rounded-t-[26px] bg-surface px-5 pb-7 pt-2.5">
                <div aria-hidden="true" class="mx-auto mb-4 h-[5px] w-10 rounded-full bg-line2"></div>
                <div aria-hidden="true" class="mb-3.5 flex gap-1.5">
                    @foreach ([1, 2, 3] as $i)
                        <span @class(['h-1 flex-1 rounded-full', 'bg-brand' => $i <= $step, 'bg-line' => $i > $step])></span>
                    @endforeach
                </div>

                @if ($step === 1)
                    <form wire:submit="sendOtp">
                        <h2 id="wa-sheet-title" class="font-display text-[22px] font-bold leading-tight">Nomor WhatsApp kamu</h2>
                        <p class="mt-1.5 text-[13.5px] text-muted">Untuk konfirmasi booking. Booking lama yang pakai nomor ini ikut tertaut.</p>
                        <label for="phone" class="mt-4 block text-xs font-semibold text-muted">Nomor</label>
                        <input id="phone" type="tel" inputmode="tel" autocomplete="tel" wire:model="phone" placeholder="0812 3456 7890"
                               class="mt-1.5 h-[52px] w-full rounded-[14px] border-[1.5px] border-line2 bg-surface px-3.5 font-mono text-base font-semibold outline-none focus:border-brand">
                        @error('phone') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                        <button type="submit" class="btn-primary mt-4 h-[50px] w-full">Kirim kode via WhatsApp</button>
                        <p class="mt-2.5 text-center text-xs text-muted">Kode dikirim lewat chat WhatsApp, bukan SMS.</p>
                    </form>
                @elseif ($step === 2)
                    <form wire:submit="verifyOtp">
                        <h2 id="wa-sheet-title" class="font-display text-[22px] font-bold leading-tight">Masukkan 6 angka</h2>
                        <p class="mt-1.5 text-[13.5px] text-muted">Dikirim ke <b class="text-ink">{{ Phone::display($pendingPhone) }}</b>. Berlaku 10 menit.</p>
                        <label for="otp" class="sr-only">Kode dari WhatsApp</label>
                        <input id="otp" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" wire:model="otp" placeholder="••••••"
                               class="mt-4 h-14 w-full rounded-[14px] border-[1.5px] border-line2 bg-surface px-3.5 text-center font-mono text-2xl font-bold tracking-[0.5em] outline-none focus:border-brand">
                        @error('otp') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                        <button type="submit" class="btn-primary mt-4 h-[50px] w-full">Verifikasi</button>
                        <div class="mt-2 flex justify-between text-[13px]">
                            <button type="button" wire:click="cancelOtp" class="py-2 font-semibold text-muted">Ganti nomor</button>
                            <button type="button" wire:click="sendOtp" class="py-2 font-semibold text-label">Kirim ulang kode</button>
                        </div>
                    </form>
                @else
                    <div class="flex flex-col items-center text-center">
                        <span class="flex size-[72px] items-center justify-center rounded-full bg-[#DCFCE7] text-[#16A34A]">
                            <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l4 4 10-10"/></svg>
                        </span>
                        <h2 id="wa-sheet-title" class="mt-3.5 font-display text-[22px] font-bold leading-tight">WhatsApp tersambung</h2>
                        <p class="mt-1.5 text-[13.5px] text-muted">{{ $notice }}</p>
                    </div>
                    <button type="button" wire:click="closeSheet" class="btn-primary mt-4 h-[50px] w-full">Selesai</button>
                @endif
            </div>
        </div>
    @endif
</div>
