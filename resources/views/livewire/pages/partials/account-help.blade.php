{{-- Bagian "Bantuan" di tab Saya (pemain & tamu). Butuh $chatUrl, $supportHours, $chevron, $rowCls, $iconBox. --}}
<p class="mx-[18px] mt-4 text-xs font-bold text-muted">Bantuan</p>
<div class="mx-3.5 mt-2 overflow-hidden rounded-[18px] border border-line bg-surface">
    @if ($chatUrl)
        <a href="{{ $chatUrl }}" target="_blank" rel="noopener" class="{{ $rowCls }} border-b border-line">
            <span class="{{ $iconBox }} bg-[#DCFCE7]"><x-color-icon name="whatsapp" :size="24" /></span>
            <span class="min-w-0 flex-1">
                <span class="block text-sm font-semibold">Chat admin di WhatsApp</span>
                <span class="mt-0.5 block text-xs text-muted">Balas jam {{ $supportHours }}</span>
            </span>
            {!! $chevron !!}
        </a>
    @endif
    <a href="{{ route('guide') }}" wire:navigate class="{{ $rowCls }}">
        <span class="{{ $iconBox }} bg-[#E0F2FE]"><x-color-icon name="help" :size="24" /></span>
        <span class="min-w-0 flex-1">
            <span class="block text-sm font-semibold">Cara booking &amp; bayar</span>
            <span class="mt-0.5 block text-xs text-muted">Dari pilih jadwal sampai e-tiket</span>
        </span>
        {!! $chevron !!}
    </a>
</div>
