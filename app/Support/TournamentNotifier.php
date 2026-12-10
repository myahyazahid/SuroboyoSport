<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Filament\Admin\Resources\Organizers\OrganizerResource;
use App\Filament\Admin\Resources\Tournaments\TournamentResource as AdminTournaments;
use App\Filament\Mitra\Resources\Tournaments\TournamentResource as MitraTournaments;
use App\Filament\Organizer\Resources\Tournaments\TournamentResource as OrganizerTournaments;
use App\Models\Organizer;
use App\Models\Tournament;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;
use Throwable;

/**
 * Notifikasi lonceng di panel (admin, mitra, penyelenggara) untuk alur persetujuan turnamen.
 * Gagal kirim notifikasi tidak boleh menggagalkan aksi utamanya.
 */
class TournamentNotifier
{
    public function organizerRegistered(Organizer $organizer): void
    {
        $this->send($this->admins(), 'Penyelenggara baru mendaftar', "{$organizer->name} menunggu verifikasi.",
            fn () => OrganizerResource::getUrl('index', panel: 'admin'));
    }

    public function organizerVerified(Organizer $organizer): void
    {
        $this->send(collect([$organizer->user]), 'Akun penyelenggara terverifikasi', 'Sekarang kamu bisa mengajukan turnamen.',
            fn () => OrganizerTournaments::getUrl('create', panel: 'penyelenggara'), 'success');
    }

    public function organizerRejected(Organizer $organizer): void
    {
        $this->send(collect([$organizer->user]), 'Verifikasi penyelenggara ditolak', (string) $organizer->rejection_note, null, 'danger');
    }

    public function awaitingVenue(Tournament $tournament): void
    {
        $this->send($this->venueStaff($tournament), 'Permintaan turnamen baru',
            "{$tournament->organizerName()} ingin memakai lapangan untuk {$tournament->title} ({$tournament->dateLabel()}).",
            fn () => MitraTournaments::getUrl('view', ['record' => $tournament], panel: 'mitra'));
    }

    public function venueApproved(Tournament $tournament): void
    {
        $this->send($this->owners($tournament), 'Venue menyetujui turnamen',
            "{$tournament->venue->name} setuju. Sekarang menunggu admin menayangkan {$tournament->title}.",
            fn () => $this->ownerUrl($tournament), 'success');
    }

    public function awaitingAdmin(Tournament $tournament): void
    {
        $this->send($this->admins(), 'Turnamen menunggu persetujuan', "{$tournament->title} oleh {$tournament->organizerName()}.",
            fn () => AdminTournaments::getUrl('view', ['record' => $tournament], panel: 'admin'));
    }

    public function published(Tournament $tournament): void
    {
        $recipients = $this->owners($tournament);
        if (! $tournament->isVenueRun()) {
            $recipients = $recipients->merge($this->venueStaff($tournament));
        }

        $this->send($recipients, 'Turnamen sudah tayang', "{$tournament->title} sudah bisa dilihat pemain.",
            fn () => $this->ownerUrl($tournament), 'success');
    }

    public function rejected(Tournament $tournament): void
    {
        $this->send($this->owners($tournament), "{$tournament->title} ditolak", (string) $tournament->rejection_note,
            fn () => $this->ownerUrl($tournament), 'danger');
    }

    /** @return Collection<int, User> */
    private function admins(): Collection
    {
        return User::where('role', UserRole::Admin)->get();
    }

    /** @return Collection<int, User> */
    private function venueStaff(Tournament $tournament): Collection
    {
        return User::where('role', UserRole::Partner)->where('venue_id', $tournament->venue_id)->get();
    }

    /** @return Collection<int, User> */
    private function owners(Tournament $tournament): Collection
    {
        return $tournament->isVenueRun()
            ? $this->venueStaff($tournament)
            : collect([$tournament->organizer?->user])->filter();
    }

    private function ownerUrl(Tournament $tournament): string
    {
        return $tournament->isVenueRun()
            ? MitraTournaments::getUrl('view', ['record' => $tournament], panel: 'mitra')
            : OrganizerTournaments::getUrl('view', ['record' => $tournament], panel: 'penyelenggara');
    }

    /**
     * @param  Collection<int, User|null>  $users
     * @param  (callable(): string)|null  $url
     */
    private function send(Collection $users, string $title, string $body, ?callable $url, string $status = 'info'): void
    {
        $users = $users->filter();
        if ($users->isEmpty()) {
            return;
        }

        try {
            $notification = Notification::make()->title($title)->body($body)->status($status);
            if ($url) {
                $notification->actions([Action::make('open')->label('Buka')->url($url())->markAsRead()]);
            }
            // Langsung ditulis (tanpa antrean) supaya lonceng tetap jalan walau worker queue sedang mati.
            $users->each(fn (User $user) => $user->notifyNow($notification->toDatabase()));
        } catch (Throwable $e) {
            report($e);
        }
    }
}
