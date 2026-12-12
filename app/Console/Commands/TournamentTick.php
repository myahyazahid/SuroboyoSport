<?php

namespace App\Console\Commands;

use App\Enums\TournamentStatus;
use App\Models\Tournament;
use App\Services\TournamentRegistrationService;
use Illuminate\Console\Command;

/** Pekerjaan rutin turnamen: lepas kuota yang tidak dibayar, tutup pendaftaran, tandai berlangsung. */
class TournamentTick extends Command
{
    protected $signature = 'tournaments:tick';

    protected $description = 'Lepas kuota pendaftaran yang kedaluwarsa dan perbarui status turnamen sesuai tanggal';

    public function handle(TournamentRegistrationService $registrations): int
    {
        $released = $registrations->releaseExpiredHolds();

        $closed = Tournament::where('status', TournamentStatus::Open)
            ->whereDate('registration_closes_on', '<', today())
            ->update(['status' => TournamentStatus::RegistrationClosed]);

        $started = Tournament::whereIn('status', [TournamentStatus::Open, TournamentStatus::RegistrationClosed])
            ->whereDate('starts_on', '<=', today())
            ->update(['status' => TournamentStatus::Ongoing]);

        $this->info("{$released} pendaftaran kedaluwarsa, {$closed} pendaftaran ditutup, {$started} turnamen berlangsung.");

        return self::SUCCESS;
    }
}
