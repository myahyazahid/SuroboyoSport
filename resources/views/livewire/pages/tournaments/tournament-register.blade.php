@php
    use App\Enums\ParticipantType;
    use App\Support\Money;
    use App\Support\Phone;
    $type = $t->participant_type;
@endphp
<div class="pb-8">
    <x-page-header eyebrow="Daftar turnamen" :title="$t->title" :back="route('tournaments.show', $t)">
        <p class="mt-1.5 text-[13px] text-white/90">{{ $t->venue->name }} · {{ $t->dateLabel() }}</p>
    </x-page-header>

    @if (! $player)
        <section class="px-4 pt-5">
            <div class="card p-5 text-center">
                <p class="font-display text-lg font-semibold">Masuk dulu untuk mendaftar</p>
                <p class="mx-auto mt-1 max-w-[300px] text-sm text-muted">Pendaftaran turnamen butuh akun supaya kapten bisa memantau status tim dan jadwal pertandingan.</p>
                @if ($googleEnabled)
                    <x-google-button :back="route('tournaments.register', $t, false)" class="mt-4" />
                @else
                    <a href="{{ route('account') }}" wire:navigate class="btn-primary mt-4 flex h-12 items-center justify-center">Ke halaman Saya</a>
                @endif
            </div>
        </section>
    @elseif (! $player->hasVerifiedPhone())
        <section class="px-4 pt-5">
            <div class="card p-5 text-center">
                <p class="font-display text-lg font-semibold">Verifikasi nomor WhatsApp dulu</p>
                <p class="mx-auto mt-1 max-w-[300px] text-sm text-muted">Konfirmasi pendaftaran dan jadwal pertandingan dikirim ke WhatsApp kapten. Verifikasi cukup sekali di halaman Saya.</p>
                <a href="{{ route('account') }}" wire:navigate class="btn-primary mt-4 flex h-12 items-center justify-center">Verifikasi sekarang</a>
            </div>
        </section>
    @elseif (! $t->acceptsRegistrations() || $remaining < 1)
        <section class="px-4 pt-5">
            <p class="rounded-[16px] border border-line bg-surface p-5 text-center text-sm text-muted">{{ $t->acceptsRegistrations() ? 'Kuota peserta sudah penuh.' : 'Pendaftaran turnamen ini sudah ditutup.' }}</p>
        </section>
    @else
        <form wire:submit="submit" class="px-4 pt-5">
            @if ($type !== ParticipantType::Single)
                <label for="teamName" class="text-sm font-semibold">{{ $type === ParticipantType::Team ? 'Nama tim' : 'Nama pasangan' }}</label>
                <input id="teamName" type="text" wire:model="teamName" maxlength="60" required
                    placeholder="{{ $type === ParticipantType::Team ? 'Contoh: Arek Rungkut FC' : 'Contoh: Duo Gubeng' }}"
                    class="mt-1.5 h-12 w-full rounded-xl border border-line2 bg-surface px-3.5 text-[15px] outline-none focus:border-brand">
            @endif

            <div @class(['mt-5' => $type !== ParticipantType::Single])>
                <div class="flex items-baseline justify-between">
                    <p class="text-sm font-semibold">{{ $type === ParticipantType::Single ? 'Nama peserta' : 'Daftar pemain' }}</p>
                    @if ($type === ParticipantType::Team)
                        <p class="font-mono text-xs text-muted">{{ count($members) }}/{{ $t->max_members }} · min {{ $t->min_members }}</p>
                    @endif
                </div>
                <ol class="mt-1.5 space-y-2">
                    @foreach ($members as $i => $member)
                        <li class="flex items-center gap-2" wire:key="member-{{ $i }}">
                            <span class="w-6 text-center font-mono text-xs text-muted">{{ $i + 1 }}</span>
                            <input type="text" wire:model="members.{{ $i }}" maxlength="60" aria-label="Nama pemain {{ $i + 1 }}"
                                placeholder="{{ $i === 0 ? 'Nama kamu (kapten)' : 'Nama pemain '.($i + 1) }}"
                                class="h-11 min-w-0 flex-1 rounded-xl border border-line2 bg-surface px-3.5 text-[15px] outline-none focus:border-brand">
                            @if ($type === ParticipantType::Team && $i > 0 && count($members) > $t->min_members)
                                <button type="button" wire:click="removeMember({{ $i }})" aria-label="Hapus pemain {{ $i + 1 }}" class="flex size-11 items-center justify-center rounded-xl text-muted hover:text-danger">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                                </button>
                            @endif
                        </li>
                    @endforeach
                </ol>
                @if ($type === ParticipantType::Team && count($members) < $t->max_members)
                    <button type="button" wire:click="addMember" class="mt-2 h-10 w-full rounded-xl border border-dashed border-line2 text-sm font-semibold text-label">+ Tambah pemain</button>
                @endif
            </div>

            <label for="note" class="mt-5 block text-sm font-semibold">Catatan untuk panitia <span class="font-normal text-muted">(opsional)</span></label>
            <textarea id="note" wire:model="note" rows="2" maxlength="250" placeholder="Contoh: warna jersey biru"
                class="mt-1.5 w-full rounded-xl border border-line2 bg-surface px-3.5 py-2.5 text-[15px] outline-none focus:border-brand"></textarea>

            <div class="card mt-5 p-4 text-sm">
                <p class="eyebrow">Kapten</p>
                <p class="mt-1 font-semibold">{{ $player->name }} · {{ Phone::display($player->phone) }}</p>
                <p class="text-xs text-muted">Konfirmasi dan jadwal pertandingan dikirim ke WhatsApp ini.</p>
            </div>

            <dl class="card mt-3 flex flex-col gap-2 p-4 text-sm">
                <div class="flex justify-between"><dt class="text-muted">Biaya pendaftaran</dt><dd>{{ $t->entry_fee ? Money::rupiah($t->entry_fee) : 'Gratis' }}</dd></div>
                @if ($serviceFee)
                    <div class="flex justify-between"><dt class="text-muted">Biaya layanan</dt><dd>{{ Money::rupiah($serviceFee) }}</dd></div>
                @endif
                <div class="mt-1 flex items-baseline justify-between border-t border-line pt-3">
                    <dt class="font-semibold">Total</dt>
                    <dd class="font-display text-xl font-semibold">{{ Money::rupiah($t->entry_fee + $serviceFee) }}</dd>
                </div>
            </dl>

            @if ($error)
                <p role="alert" class="mt-3 rounded-xl bg-danger-bg p-3 text-sm text-danger">{{ $error }}</p>
            @endif

            <button type="submit" class="btn-primary mt-4 h-12 w-full" wire:loading.attr="disabled" wire:target="submit">
                <span wire:loading.remove wire:target="submit">{{ $t->entry_fee ? 'Lanjut ke pembayaran' : 'Daftar sekarang' }}</span>
                <span wire:loading wire:target="submit">Memproses…</span>
            </button>
            @if ($t->entry_fee)
                <p class="mt-2 text-center text-xs text-muted">Slot dikunci {{ config('tournament.hold_minutes') }} menit untukmu selama membayar.</p>
            @endif
        </form>
    @endif
</div>
