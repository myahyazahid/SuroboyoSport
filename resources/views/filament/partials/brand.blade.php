<div class="ss-brand">
    <x-logo class="ss-brand-logo" line="var(--ss-logo-line)" />
    <span class="ss-brand-label">{{ match (filament()->getCurrentPanel()?->getId()) { 'admin' => 'ADMIN', 'penyelenggara' => 'PENYELENGGARA', default => 'MITRA' } }}</span>
</div>
