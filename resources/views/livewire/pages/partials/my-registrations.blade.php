{{-- Tab "Turnamen" di halaman Booking: semua pendaftaran turnamen milik akun pemain. --}}
<section class="flex flex-col gap-2 px-3.5 pb-6 pt-3.5">
    @forelse ($registrations as $r)
        @php
            $chipClass = match ($r->status->color()) { 'success' => 'bg-ok-bg text-ok', 'danger' => 'bg-danger-bg text-danger', 'warning' => 'bg-badge-promo text-[#1A1206]', default => 'bg-off text-muted' };
        @endphp
        <a href="{{ route('tournament-registrations.show', $r) }}" wire:navigate wire:key="reg-{{ $r->id }}" class="flex items-center gap-3 rounded-lg border border-line bg-surface p-3.5">
            <x-sport-icon :sport="$r->tournament->sport" :size="40" class="shrink-0" />
            <div class="min-w-0 flex-1">
                <p class="truncate text-[15px] font-semibold">{{ $r->tournament->title }}</p>
                <p class="truncate text-[13px] text-muted">{{ $r->team_name }} · {{ $r->tournament->dateLabel() }}</p>
            </div>
            <span class="shrink-0 rounded-xs px-[7px] py-[5px] font-mono text-[10.5px] font-bold uppercase leading-none {{ $chipClass }}">{{ $r->status->label() }}</span>
        </a>
    @empty
        <p class="rounded-lg border border-dashed border-line2 p-5 text-center text-sm text-muted">Belum ada pendaftaran turnamen.</p>
    @endforelse
</section>
