@php use App\Support\Phone; @endphp
<div>
    <header class="flex items-center justify-between px-5 pt-5">
        <div>
            <p class="eyebrow">Saya</p>
            <h1 class="mt-1 font-display text-2xl font-semibold">Akun saya</h1>
        </div>
        <x-theme-toggle />
    </header>

    <section class="flex flex-col gap-3 px-5 pb-6 pt-5">
        @if (session('auth_error'))
            <div role="alert" class="rounded-xl border border-danger/30 bg-danger-bg px-3.5 py-2.5 text-sm text-danger">{{ session('auth_error') }}</div>
        @endif
        @if (session('account_notice'))
            <div role="status" class="rounded-xl border border-promo-line bg-promo-bg px-3.5 py-2.5 text-sm text-promo-text">{{ session('account_notice') }}</div>
        @endif
        @if ($notice)
            <div role="status" class="rounded-xl border border-promo-line bg-promo-bg px-3.5 py-2.5 text-sm text-promo-text">{{ $notice }}</div>
        @endif

        @if ($player)
            <div class="card flex items-center gap-3.5 p-4">
                @if ($player->avatar_url)
                    <img src="{{ $player->avatar_url }}" alt="" referrerpolicy="no-referrer" class="size-14 shrink-0 rounded-full object-cover">
                @else
                    <span class="flex size-14 shrink-0 items-center justify-center rounded-full bg-brand font-display text-xl font-bold text-on-brand">{{ mb_strtoupper(mb_substr($player->name, 0, 1)) }}</span>
                @endif
                <div class="min-w-0">
                    <p class="truncate font-display text-lg font-semibold">{{ $player->name }}</p>
                    <p class="truncate text-sm text-muted">{{ $player->email }}</p>
                </div>
            </div>

            {{-- Nomor WhatsApp --}}
            <div class="card p-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="font-semibold">Nomor WhatsApp</p>
                        @if ($player->hasVerifiedPhone() && ! $editingPhone && ! $pendingPhone)
                            <p class="mt-0.5 flex items-center gap-1.5 text-sm">
                                <span class="font-mono">{{ Phone::display($player->phone) }}</span>
                                <span class="rounded-full bg-promo-bg px-2 py-0.5 text-[11px] font-bold text-promo-text">Terverifikasi</span>
                            </p>
                        @else
                            <p class="mt-0.5 text-sm text-muted">Untuk konfirmasi booking dan menautkan booking lama yang pernah kamu buat dengan nomor ini.</p>
                        @endif
                    </div>
                    @if ($player->hasVerifiedPhone() && ! $editingPhone && ! $pendingPhone)
                        <button type="button" wire:click="editPhone" class="shrink-0 text-sm font-semibold text-brand">Ganti</button>
                    @endif
                </div>

                @if ($pendingPhone)
                    <form wire:submit="verifyOtp" class="mt-3.5">
                        <label for="otp" class="text-sm font-semibold">Kode dari WhatsApp</label>
                        <p class="text-xs text-muted">Kami kirim 6 angka ke <b>{{ Phone::display($pendingPhone) }}</b>. Berlaku 10 menit.</p>
                        <input id="otp" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" wire:model="otp" placeholder="••••••"
                               class="mt-2 h-12 w-full rounded-xl border border-line2 bg-surface px-3.5 text-center font-mono text-xl tracking-[0.4em] outline-none focus:border-brand">
                        @error('otp') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                        <button type="submit" class="btn-primary mt-3 h-12 w-full">Verifikasi</button>
                        <div class="mt-2.5 flex justify-between text-xs">
                            <button type="button" wire:click="cancelOtp" class="text-muted underline">Ganti nomor</button>
                            <button type="button" wire:click="sendOtp" class="font-semibold text-brand">Kirim ulang kode</button>
                        </div>
                    </form>
                @elseif (! $player->hasVerifiedPhone() || $editingPhone)
                    <form wire:submit="sendOtp" class="mt-3.5">
                        <label for="phone" class="sr-only">Nomor WhatsApp</label>
                        <input id="phone" type="tel" inputmode="tel" autocomplete="tel" wire:model="phone" placeholder="0812 3456 7890"
                               class="h-12 w-full rounded-xl border border-line2 bg-surface px-3.5 text-[15px] outline-none focus:border-brand">
                        @error('phone') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                        <button type="submit" class="btn-primary mt-3 h-12 w-full">Kirim kode via WhatsApp</button>
                    </form>
                @endif
            </div>

            <a href="{{ route('bookings.index') }}" wire:navigate class="card flex items-center justify-between p-4">
                <div>
                    <p class="font-semibold">Riwayat booking</p>
                    <p class="mt-0.5 text-sm text-muted">{{ $stats['total'] }} booking · {{ $stats['paid'] }} lunas</p>
                </div>
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="text-muted" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
            </a>

            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn-secondary h-12 w-full">Keluar</button>
            </form>
        @elseif ($staff)
            <div class="card p-5">
                <p class="font-semibold">Kamu sedang masuk sebagai {{ $staff->role->label() }}</p>
                <p class="mt-1 text-sm text-muted">Akun mitra/admin tidak dipakai untuk booking. Keluar dulu kalau mau masuk sebagai pemain.</p>
                <div class="mt-4 flex gap-2">
                    <a href="{{ $staff->isAdmin() ? url('/admin') : url('/mitra') }}" class="btn-primary h-11 flex-1">Buka dashboard</a>
                    <form method="post" action="{{ route('logout') }}" class="flex-1">
                        @csrf
                        <button type="submit" class="btn-secondary h-11 w-full">Keluar</button>
                    </form>
                </div>
            </div>
        @else
            <div class="card p-5">
                <p class="font-display text-lg font-semibold">Simpan semua bookingmu</p>
                <p class="mt-1 text-sm text-muted">Masuk sekali pakai Google, riwayat booking dan e-tiket tetap ada walau ganti HP. Booking tanpa akun tetap bisa.</p>
                <ul class="mt-3.5 flex flex-col gap-2 text-sm">
                    <li class="flex gap-2"><span class="text-brand">✓</span> Riwayat booking di semua perangkat</li>
                    <li class="flex gap-2"><span class="text-brand">✓</span> Nama & nomor WA terisi otomatis saat checkout</li>
                    <li class="flex gap-2"><span class="text-brand">✓</span> Booking lama dengan nomor WA-mu ikut tertaut</li>
                </ul>
                @if ($googleEnabled)
                    <x-google-button class="mt-4" />
                @else
                    <p class="mt-4 rounded-xl border border-line px-3.5 py-2.5 text-center text-sm text-muted">Login belum tersedia. Segera hadir.</p>
                @endif
            </div>
        @endif
    </section>
</div>
