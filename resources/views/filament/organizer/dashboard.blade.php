@php
    use App\Enums\OrganizerStatus;
    use App\Filament\Organizer\Pages\OrganizerProfile;
    use App\Filament\Organizer\Resources\Tournaments\TournamentResource;
@endphp
<div class="ss-dash">
    @if (! $organizer)
        <section class="ss-callout">
            <h2 class="ss-callout-title">Profil penyelenggara belum ada</h2>
            <p class="ss-callout-body">Hubungi admin Suroboyo Sport supaya akunmu dihubungkan ke profil komunitas.</p>
        </section>
    @else
        @if ($organizer->status === OrganizerStatus::Pending)
            <section class="ss-callout">
                <h2 class="ss-callout-title">Akun sedang diverifikasi admin</h2>
                <p class="ss-callout-body">Biasanya selesai dalam 1×24 jam. Sambil menunggu, kamu sudah bisa menyusun draf turnamen. Pastikan juga rekening pencairan sudah diisi di <a class="ss-link" href="{{ OrganizerProfile::getUrl() }}">Profil penyelenggara</a>.</p>
            </section>
        @elseif ($organizer->status === OrganizerStatus::Rejected)
            <section class="ss-callout ss-callout-danger">
                <h2 class="ss-callout-title">Verifikasi ditolak</h2>
                <p class="ss-callout-body">{{ $organizer->rejection_note }} Perbaiki data di <a class="ss-link" href="{{ OrganizerProfile::getUrl() }}">Profil penyelenggara</a>, lalu hubungi admin.</p>
            </section>
        @endif

        <section class="ss-kpi-grid">
            <div class="ss-kpi">
                <p class="ss-kpi-label">Turnamen aktif</p>
                <p class="ss-kpi-value">{{ $counts['active'] }}</p>
                <p class="ss-kpi-note">Tayang, pendaftaran, atau berlangsung</p>
            </div>
            <div class="ss-kpi">
                <p class="ss-kpi-label">Menunggu persetujuan</p>
                <p class="ss-kpi-value">{{ $counts['waiting'] }}</p>
                <p class="ss-kpi-note">Di venue atau admin</p>
            </div>
            <div class="ss-kpi">
                <p class="ss-kpi-label">Draf</p>
                <p class="ss-kpi-value">{{ $counts['draft'] }}</p>
                <p class="ss-kpi-note">Belum diajukan / perlu diperbaiki</p>
            </div>
        </section>

        <section class="ss-panel">
            <div class="ss-panel-head">
                <div>
                    <p class="ss-eyebrow">Terbaru</p>
                    <h2 class="ss-panel-title">Turnamen kamu</h2>
                </div>
                <x-filament::button tag="a" size="sm" icon="heroicon-o-plus" :href="TournamentResource::getUrl('create')">Buat turnamen</x-filament::button>
            </div>
            @if ($tournaments->isEmpty())
                <p class="ss-muted">Belum ada turnamen. Mulai dengan memilih venue mitra, lapangan, dan tanggal main.</p>
            @else
                <ul class="ss-list">
                    @foreach ($tournaments as $t)
                        <li>
                            <a class="ss-list-row" href="{{ TournamentResource::getUrl('view', ['record' => $t]) }}">
                                <span class="ss-list-time">{{ $t->dateLabel() }}</span>
                                <span class="ss-list-main">
                                    <span class="ss-list-name">{{ $t->title }}</span>
                                    <span class="ss-list-meta">{{ $t->venue->name }} · {{ $t->sport->label() }}</span>
                                </span>
                                <x-filament::badge :color="$t->status->color()">{{ $t->status->label() }}</x-filament::badge>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endif
</div>
