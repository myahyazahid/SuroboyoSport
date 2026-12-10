@php
    use App\Support\Money;
    use App\Support\PaymentMethods;
    use App\Support\PlatformPayment;
@endphp
{{-- Pilihan bayar (QRIS otomatis / transfer manual + unggah bukti). Dipakai halaman booking & pendaftaran turnamen.
     Komponen Livewire induk menyediakan: payWithQris, payManually, simulatePaid, submitProof, $proof, $error. --}}
@if ($qrActive)
    <div class="mt-3 overflow-hidden rounded-2xl border border-line bg-surface" wire:key="qr-{{ $payment->id }}" x-data="qrisCard('qris-{{ $code }}.png')">
        <div class="flex items-center justify-between gap-3 border-b border-line px-4 py-3">
            <span class="font-display text-lg font-bold tracking-[0.04em]">QRIS</span>
            <span class="text-right text-xs text-muted">QRIS otomatis · semua e-wallet & bank</span>
        </div>
        <div class="flex flex-col items-center p-4 text-center">
            <p class="text-sm font-semibold">{{ $merchant ?? 'Suroboyo Sport' }}</p>
            <div x-ref="qr" class="mt-2 w-full max-w-[232px] bg-white [&_svg]:block [&_svg]:h-auto [&_svg]:w-full">
                @if ($payment->qr_string)
                    {!! \App\Support\QrCode::svg($payment->qr_string) !!}
                @else
                    <img src="{{ $payment->qr_url }}" alt="Kode QRIS pembayaran {{ $code }}" class="w-full">
                @endif
            </div>
            <p class="mt-1 text-xs text-muted">Nominal <b class="text-ink">{{ Money::rupiah($payment->amount) }}</b> sudah terisi otomatis</p>
            <div class="mt-3 flex w-full max-w-[280px] gap-2">
                @if ($payment->qr_string)
                    <button type="button" x-on:click="download()" class="btn-secondary h-11 flex-1 px-3 text-[13px]">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3v12M7 10l5 5 5-5M5 21h14"/></svg>
                        Unduh QR
                    </button>
                    <button type="button" x-cloak x-show="canShare" x-on:click="share()" class="btn-secondary h-11 flex-1 px-3 text-[13px]">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="M8.6 13.5l6.8 4M15.4 6.5l-6.8 4"/></svg>
                        Bagikan
                    </button>
                @else
                    <a href="{{ $payment->qr_url }}" target="_blank" rel="noopener" class="btn-secondary h-11 flex-1 px-3 text-[13px]">Buka gambar QR</a>
                @endif
            </div>
            <p x-cloak x-show="failed" role="alert" class="mt-2 text-xs text-danger">Gambar belum bisa disimpan. Screenshot halaman ini sebagai gantinya.</p>
        </div>
        <p class="flex items-center justify-center gap-2 border-t border-line bg-free-bg px-3 py-2.5 text-xs text-free">
            <span class="relative flex size-2" aria-hidden="true"><span class="absolute inline-flex size-full animate-ping rounded-full bg-cyan opacity-60 motion-reduce:animate-none"></span><span class="relative inline-flex size-2 rounded-full bg-cyan"></span></span>
            Menunggu pembayaran, halaman ini update otomatis
        </p>
    </div>

    <div class="mt-5" x-data="{ tab: 'wallet' }">
        <h3 class="text-sm font-semibold">Cara pembayaran</h3>
        <div class="mt-1 grid grid-cols-2 border-b border-line" role="group" aria-label="Cara pembayaran">
            @foreach (['wallet' => 'E-wallet', 'bank' => 'M-banking'] as $key => $label)
                <button type="button" x-on:click="tab = '{{ $key }}'" x-bind:aria-pressed="tab === '{{ $key }}'"
                    class="-mb-px h-11 border-b-2 text-sm font-semibold" x-bind:class="tab === '{{ $key }}' ? 'border-brand-hover text-label' : 'border-transparent text-muted'">{{ $label }}</button>
            @endforeach
        </div>
        @foreach ([
            'wallet' => ['Buka GoPay, OVO, DANA, ShopeePay, atau LinkAja.', 'Pilih Bayar / Scan, lalu scan QR di atas.', 'Bayar dari HP ini? Unduh QR dulu, lalu pilih gambarnya dari galeri di aplikasi e-wallet.', 'Cek nominalnya, lalu konfirmasi.'],
            'bank' => ['Buka aplikasi m-banking dan pilih menu QRIS.', 'Scan QR di atas, atau unduh lalu pilih gambarnya dari galeri.', 'Cek nominalnya, lalu masukkan PIN.'],
        ] as $key => $steps)
            <ol x-show="tab === '{{ $key }}'" @if ($key !== 'wallet') x-cloak @endif class="mt-3 list-decimal space-y-1.5 pl-5 text-[13px] text-muted marker:font-semibold marker:text-label">
                @foreach ($steps as $step) <li>{{ $step }}</li> @endforeach
            </ol>
        @endforeach
    </div>

    @if (PaymentMethods::canSimulate())
        <button type="button" wire:click="simulatePaid" class="btn-secondary mt-4 h-11 w-full text-sm">Simulasikan bayar (mode uji)</button>
    @endif
    @if ($error) <p class="mt-2 text-xs text-danger">{{ $error }}</p> @endif
    @if (PaymentMethods::manualEnabled())
        <button type="button" wire:click="payManually" class="mt-3 h-11 w-full text-sm font-semibold text-brand underline">Bayar dengan transfer manual saja</button>
    @endif
@else
@if (PaymentMethods::qrisEnabled())
    <div class="card mt-3 flex items-center gap-3 p-4">
        <div class="min-w-0 flex-1">
            <p class="font-semibold">Bayar pakai QRIS otomatis</p>
            <p class="mt-0.5 text-xs text-muted">Lunas dalam hitungan detik, tanpa upload bukti.</p>
        </div>
        <button type="button" wire:click="payWithQris" class="btn-primary h-11 shrink-0 px-4 text-sm" wire:loading.attr="disabled" wire:target="payWithQris">
            <span wire:loading.remove wire:target="payWithQris">Tampilkan QRIS</span>
            <span wire:loading wire:target="payWithQris">Membuat…</span>
        </button>
    </div>
    @if ($error && ! PaymentMethods::manualEnabled()) <p class="mt-2 text-xs text-danger">{{ $error }}</p> @endif
@endif

@if (PaymentMethods::manualEnabled() && ! $payment->isGateway())
<div class="card mt-3 p-4" x-data="{ copied: null, copy(v, k) { navigator.clipboard?.writeText(v); this.copied = k; setTimeout(() => this.copied = null, 1500) } }">
    <p class="text-sm text-muted">Transfer <b class="text-ink">tepat</b> sebesar</p>
    <div class="mt-1 flex items-center justify-between gap-3">
        <p class="font-display text-[28px] font-semibold tracking-[-0.01em]">
            @php $fmt = Money::rupiah($payment->amount); @endphp
            {{ substr($fmt, 0, -3) }}<span class="rounded bg-promo-bg px-0.5 text-promo">{{ substr($fmt, -3) }}</span>
        </p>
        <button type="button" class="btn-secondary h-10 shrink-0 px-3 text-sm" x-on:click="copy('{{ $payment->amount }}', 'amount')">
            <span x-text="copied === 'amount' ? 'Tersalin' : 'Salin'">Salin</span>
        </button>
    </div>
    <p class="mt-1 text-xs text-muted">3 digit terakhir adalah kode unik supaya pembayaranmu cepat dikenali. Nominal berbeda bisa membuat verifikasi lebih lama.</p>

    @if (PlatformPayment::hasBank())
        <div class="mt-4 flex items-center justify-between gap-3 border-t border-line pt-4">
            <div class="min-w-0">
                <p class="eyebrow">Transfer bank · {{ PlatformPayment::bankName() }}</p>
                <p class="mt-1 font-mono text-lg">{{ PlatformPayment::accountNumber() }}</p>
                <p class="text-xs text-muted">a.n. {{ PlatformPayment::accountName() }}</p>
            </div>
            <button type="button" class="btn-secondary h-10 shrink-0 px-3 text-sm" x-on:click="copy('{{ preg_replace('/\D/', '', PlatformPayment::accountNumber()) }}', 'rek')">
                <span x-text="copied === 'rek' ? 'Tersalin' : 'Salin'">Salin</span>
            </button>
        </div>
    @endif

    @if (PlatformPayment::qrisUrl())
        <div class="mt-4 border-t border-line pt-4 text-center">
            <p class="eyebrow text-left">QRIS · semua e-wallet & m-banking</p>
            <img src="{{ PlatformPayment::qrisUrl() }}" alt="Kode QRIS pembayaran Suroboyo Sport" class="mx-auto mt-3 w-full max-w-[260px] rounded-lg bg-white p-2">
            <p class="mt-2 text-xs text-muted">Scan, lalu ketik nominal persis {{ Money::rupiah($payment->amount) }}.</p>
        </div>
    @endif

    @unless (PlatformPayment::isConfigured())
        <p class="mt-4 rounded-lg bg-promo-bg p-3 text-sm text-promo-text">Info rekening sedang disiapkan admin. Hubungi admin dengan kode {{ $code }}.</p>
    @endunless

    @if (PlatformPayment::note())
        <p class="mt-3 text-xs text-muted">{{ PlatformPayment::note() }}</p>
    @endif
</div>

<form wire:submit="submitProof" class="card mt-3 p-4">
    <label for="proof" class="font-semibold">Unggah bukti transfer</label>
    <p class="mt-0.5 text-xs text-muted">Screenshot dari m-banking atau e-wallet. JPG/PNG, maks 5 MB.</p>

    <label for="proof" class="mt-3 flex min-h-[120px] cursor-pointer flex-col items-center justify-center gap-1 rounded-xl border border-dashed border-line2 bg-bg p-3 text-center text-sm text-muted">
        @if ($proof && $proof->isPreviewable() && ! $errors->has('proof'))
            <img src="{{ $proof->temporaryUrl() }}" alt="Pratinjau bukti transfer" class="max-h-[220px] rounded-lg">
            <span class="text-xs">Ketuk untuk ganti gambar</span>
        @else
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 16V4M7 9l5-5 5 5M4 20h16"/></svg>
            <span wire:loading.remove wire:target="proof">Pilih gambar bukti transfer</span>
            <span wire:loading wire:target="proof">Mengunggah…</span>
        @endif
    </label>
    <input id="proof" type="file" accept="image/png,image/jpeg,image/webp" wire:model="proof" class="sr-only">
    @error('proof') <p class="mt-1.5 text-xs text-danger">{{ $message }}</p> @enderror
    @if ($error) <p class="mt-1.5 text-xs text-danger">{{ $error }}</p> @endif

    <button type="submit" class="btn-primary mt-3 h-12 w-full" @disabled(! $proof) wire:loading.attr="disabled" wire:target="proof,submitProof">
        <span wire:loading.remove wire:target="submitProof">Kirim bukti transfer</span>
        <span wire:loading wire:target="submitProof">Mengirim…</span>
    </button>
</form>
@elseif (PaymentMethods::manualEnabled())
    <button type="button" wire:click="payManually" class="mt-3 h-11 w-full text-sm font-semibold text-brand underline">Bayar dengan transfer manual</button>
@endif
@endif

