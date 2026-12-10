@php
    use App\Support\Money;
    use App\Support\PaymentMethods;
    use App\Support\PlatformPayment;
@endphp
{{-- Pilihan bayar (QRIS otomatis / transfer manual + unggah bukti). Dipakai halaman booking & pendaftaran turnamen.
     Komponen Livewire induk menyediakan: payWithQris, payManually, simulatePaid, submitProof, $proof, $error. --}}
@if ($qrActive)
    <div class="card mt-3 p-4 text-center" wire:key="qr-{{ $payment->id }}">
        <p class="eyebrow text-left">QRIS otomatis · semua e-wallet & m-banking</p>
        <div class="mx-auto mt-3 w-full max-w-[260px] rounded-xl bg-white p-2 [&_svg]:block [&_svg]:h-auto [&_svg]:w-full">
            @if ($payment->qr_string)
                {!! \App\Support\QrCode::svg($payment->qr_string) !!}
            @else
                <img src="{{ $payment->qr_url }}" alt="Kode QRIS pembayaran booking {{ $code }}" class="w-full">
            @endif
        </div>
        <p class="mt-3 text-sm text-muted">Total bayar</p>
        <p class="font-display text-[28px] font-semibold tracking-[-0.01em]">{{ Money::rupiah($payment->amount) }}</p>
        <ol class="mt-3 space-y-1 text-left text-sm text-muted">
            <li>1. Buka GoPay, OVO, DANA, ShopeePay, atau m-banking.</li>
            <li>2. Pilih bayar / scan QRIS, arahkan ke kode di atas. Bisa juga screenshot lalu unggah dari galeri.</li>
            <li>3. Bayar. Nominal sudah terisi otomatis.</li>
        </ol>
        <p class="mt-3 flex items-center justify-center gap-2 rounded-lg bg-surface2 px-3 py-2 text-sm">
            <span class="relative flex size-2.5" aria-hidden="true"><span class="absolute inline-flex size-full animate-ping rounded-full bg-brand opacity-60"></span><span class="relative inline-flex size-2.5 rounded-full bg-brand"></span></span>
            Menunggu pembayaran. Halaman ini berubah sendiri begitu lunas.
        </p>
        @if (PaymentMethods::canSimulate())
            <button type="button" wire:click="simulatePaid" class="btn-secondary mt-3 h-11 w-full text-sm">Simulasikan bayar (mode uji)</button>
        @endif
    </div>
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

