@php
    use App\Support\Money;

    $steps = [
        ['calendar', 'bg-surface2', 'Pilih lapangan & jam', "Buka venue, pilih tanggal (sampai {$daysAhead} hari ke depan) lalu jam yang masih kosong. Maksimal {$maxHours} jam berurutan dalam satu booking."],
        ['phone', 'bg-surface2', 'Isi nama & nomor WhatsApp', 'Tanpa akun juga bisa. Kalau sudah masuk pakai Google, data terisi otomatis.'],
        ['tag', 'bg-[#FFF4E0]', 'Bayar sebelum waktu habis', "Slot dipegang {$holdMinutes} menit selama kamu bayar. Punya kode promo? Masukkan saat checkout."],
        ['whatsapp', 'bg-[#DCFCE7]', 'Terima e-tiket di WhatsApp', 'Setelah lunas, e-tiket berisi kode booking dikirim ke WA-mu dan bisa dibuka di tab Booking. Tunjukkan ke penjaga venue.'],
    ];
    $faqs = [
        ['Perlu bikin akun dulu?', 'Nggak wajib. Booking tanpa akun tetap bisa. Akun Google cuma biar riwayat booking dan e-tiket aman walau ganti HP.'],
        ['Kalau telat bayar gimana?', "Setelah {$holdMinutes} menit tanpa pembayaran, booking otomatis lewat dan slotnya dilepas lagi. Kamu bisa booking ulang kalau masih kosong."],
        ['Ada biaya tambahan?', 'Ada biaya layanan '.Money::rupiah($serviceFee).' per booking online. Totalnya selalu ditampilkan sebelum kamu bayar.'],
        ['Mau ganti jadwal atau batal?', 'Hubungi admin lewat WhatsApp dengan menyebut kode booking. Admin bantu cek sesuai aturan venue.'],
    ];
@endphp
<div>
    <x-page-header eyebrow="Bantuan" title="Cara booking & bayar" :back="route('account')" />

    <section class="mx-3.5 mt-3.5" aria-labelledby="langkah">
        <h2 id="langkah" class="sr-only">Langkah booking</h2>
        <ol class="rounded-[18px] border border-line bg-surface">
            @foreach ($steps as $i => [$icon, $bg, $title, $body])
                <li @class(['flex gap-3 px-3.5 py-3.5', 'border-b border-line' => ! $loop->last])>
                    <span class="relative shrink-0">
                        <span class="flex size-11 items-center justify-center rounded-xl {{ $bg }}"><x-color-icon :name="$icon" :size="28" /></span>
                        <span class="absolute -left-1.5 -top-1.5 flex size-5 items-center justify-center rounded-full bg-brand font-mono text-[10.5px] font-bold text-white">{{ $i + 1 }}</span>
                    </span>
                    <span class="min-w-0">
                        <span class="block text-[14.5px] font-bold">{{ $title }}</span>
                        <span class="mt-0.5 block text-[13px] leading-relaxed text-muted">{{ $body }}</span>
                    </span>
                </li>
            @endforeach
        </ol>
    </section>

    <h2 class="mx-[18px] mt-5 text-xs font-bold text-muted">Cara bayar</h2>
    <div class="mx-3.5 mt-2 flex flex-col gap-2">
        @if ($qris)
            <div class="rounded-[18px] border border-line bg-surface p-3.5">
                <p class="flex items-center gap-2 text-sm font-bold">QRIS otomatis <span class="rounded-xs bg-ok-bg px-1.5 py-[5px] font-mono text-[10px] font-bold leading-none text-ok">DISARANKAN</span></p>
                <p class="mt-1 text-[13px] leading-relaxed text-muted">Scan kode QR pakai m-banking atau e-wallet apa saja. Begitu terbayar, booking langsung lunas tanpa perlu kirim bukti.</p>
            </div>
        @endif
        @if ($manual)
            <div class="rounded-[18px] border border-line bg-surface p-3.5">
                <p class="text-sm font-bold">Transfer bank / QRIS statis</p>
                <p class="mt-1 text-[13px] leading-relaxed text-muted">Transfer sesuai nominal unik yang tertera (termasuk 3 angka terakhir), lalu unggah foto bukti transfer. Admin mengecek dalam sekitar {{ $verificationMinutes }} menit dan slotmu tetap aman selama dicek.</p>
            </div>
        @endif
    </div>

    <h2 class="mx-[18px] mt-5 text-xs font-bold text-muted">Pertanyaan yang sering muncul</h2>
    <div class="mx-3.5 mt-2 overflow-hidden rounded-[18px] border border-line bg-surface">
        @foreach ($faqs as [$q, $a])
            <details @class(['group', 'border-b border-line' => ! $loop->last])>
                <summary class="flex min-h-[52px] cursor-pointer list-none items-center justify-between gap-3 px-3.5 py-3 text-sm font-semibold [&::-webkit-details-marker]:hidden">
                    {{ $q }}
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 text-muted transition group-open:rotate-180" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                </summary>
                <p class="px-3.5 pb-3.5 text-[13px] leading-relaxed text-muted">{{ $a }}</p>
            </details>
        @endforeach
    </div>

    <div class="mx-3.5 mb-6 mt-4 flex flex-col gap-2">
        <a href="{{ route('venues.index') }}" wire:navigate class="btn-primary h-12 w-full">Cari lapangan sekarang</a>
        @if ($chatUrl)
            <a href="{{ $chatUrl }}" target="_blank" rel="noopener" class="btn-secondary h-12 w-full bg-surface">
                <x-color-icon name="whatsapp" :size="22" /> Masih bingung? Chat admin
            </a>
            <p class="text-center text-xs text-muted">Admin balas jam {{ $hours }}</p>
        @endif
    </div>
</div>
