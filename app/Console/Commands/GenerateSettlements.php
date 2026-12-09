<?php

namespace App\Console\Commands;

use App\Services\SettlementService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class GenerateSettlements extends Command
{
    protected $signature = 'settlements:generate {--week= : Tanggal mana saja di minggu yang ingin dibuat (default: minggu lalu)}';

    protected $description = 'Buat laporan settlement mingguan per venue (Senin–Minggu, berdasarkan tanggal main)';

    public function handle(SettlementService $service): int
    {
        $day = $this->option('week') ? CarbonImmutable::parse($this->option('week')) : CarbonImmutable::today()->subWeek();
        $count = $service->generate($day);
        $start = $day->startOfWeek(CarbonImmutable::MONDAY);

        $this->info("Settlement {$start->format('d M')} – {$start->addDays(6)->format('d M Y')}: {$count} venue.");

        return self::SUCCESS;
    }
}
