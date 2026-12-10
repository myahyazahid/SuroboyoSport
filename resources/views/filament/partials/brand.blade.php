<div class="ss-brand">
    <x-logo-mark class="ss-brand-mark" />
    <div class="ss-brand-text">
        <span class="ss-brand-name">Suroboyo Sport</span>
        <span class="ss-brand-label">{{ match (filament()->getCurrentPanel()?->getId()) { 'admin' => 'ADMIN', 'penyelenggara' => 'PENYELENGGARA', default => 'MITRA' } }}</span>
    </div>
</div>
