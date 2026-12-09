<?php

namespace App\Console\Commands;

use App\Enums\Sport;
use App\Enums\UserRole;
use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Impor data venue pilot dari 3 file CSV (format: docs/pilot).
 * Aman dijalankan berulang: venue dicocokkan dari nama, lapangan dari nama per venue,
 * dan aturan harga lapangan yang ada di harga.csv diganti seluruhnya.
 */
class ImportPilotData extends Command
{
    protected $signature = 'pilot:import {dir : Folder berisi venue.csv, lapangan.csv, harga.csv}';

    protected $description = 'Impor data venue, lapangan, jam buka, dan harga dari CSV pilot';

    private const DAYS = ['senin' => 1, 'selasa' => 2, 'rabu' => 3, 'kamis' => 4, 'jumat' => 5, 'sabtu' => 6, 'minggu' => 7];

    public function handle(): int
    {
        $dir = rtrim($this->argument('dir'), '/');

        try {
            $venueRows = $this->readCsv("$dir/venue.csv");
            $courtRows = $this->readCsv("$dir/lapangan.csv");
            $priceRows = $this->readCsv("$dir/harga.csv");
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $passwords = [];

        DB::transaction(function () use ($venueRows, $courtRows, $priceRows, &$passwords): void {
            /** @var array<string, Venue> $venues kode_venue => Venue */
            $venues = [];

            foreach ($venueRows as $row) {
                if (Str::startsWith($row['nama_venue'] ?? '', 'CONTOH')) {
                    $this->warn("Lewati baris contoh: {$row['nama_venue']}");

                    continue;
                }

                $venue = Venue::firstOrNew(['name' => trim($row['nama_venue'])]);
                $venue->fill([
                    'address' => $row['alamat'] ?? '',
                    'district' => $row['kecamatan'] ?: null,
                    'latitude' => $row['latitude'] ?: null,
                    'longitude' => $row['longitude'] ?: null,
                    'whatsapp' => $row['no_wa_venue'] ?: null,
                    'instagram' => ltrim($row['instagram'] ?? '', '@') ?: null,
                    'bank_name' => $row['bank'] ?: null,
                    'bank_account_number' => $row['no_rekening'] ?: null,
                    'bank_account_name' => $row['atas_nama_rekening'] ?: null,
                ]);
                $venue->slug ??= Venue::uniqueSlug($venue->name);
                $venue->save();
                $venues[$row['kode_venue']] = $venue;

                if (filled($row['email_staf'] ?? null) && ! User::where('email', $row['email_staf'])->exists()) {
                    $password = Str::password(12, symbols: false);
                    User::create([
                        'name' => $row['nama_pemilik'] ?: 'Staf '.$venue->name,
                        'email' => $row['email_staf'],
                        'password' => $password,
                        'role' => UserRole::Partner,
                        'venue_id' => $venue->id,
                    ]);
                    $passwords[] = [$row['email_staf'], $password, $venue->name];
                }

                $this->info("Venue: {$venue->name}");
            }

            foreach ($courtRows as $i => $row) {
                $venue = $venues[$row['kode_venue']] ?? null;
                if (! $venue) {
                    continue;
                }

                $sport = Sport::tryFrom(Str::of($row['cabang_olahraga'])->lower()->replace(' ', '_')->toString())
                    ?? throw new RuntimeException('lapangan.csv baris '.($i + 2).": cabang olahraga '{$row['cabang_olahraga']}' tidak dikenal");

                $court = Court::firstOrNew(['venue_id' => $venue->id, 'name' => trim($row['nama_lapangan'])]);
                $court->fill([
                    'sport' => $sport,
                    'surface' => $row['jenis_lantai'] ?: null,
                    'is_indoor' => Str::lower($row['indoor'] ?? 'ya') !== 'tidak',
                ]);
                $court->base_price ??= 0;
                $court->save();

                $court->operatingHours()->delete();
                foreach (self::DAYS as $name => $day) {
                    $range = trim($row[$name] ?? '');
                    if ($range === '') {
                        continue;
                    }
                    [$open, $close] = $this->parseRange($range, "lapangan.csv baris ".($i + 2));
                    $court->operatingHours()->create(['day_of_week' => $day, 'open_hour' => $open, 'close_hour' => $close]);
                }
            }

            $rulesByCourt = collect($priceRows)->groupBy(fn ($row) => $row['kode_venue'].'|'.$row['nama_lapangan']);

            foreach ($rulesByCourt as $key => $rows) {
                [$code, $courtName] = explode('|', $key, 2);
                $venue = $venues[$code] ?? null;
                $court = $venue ? Court::where('venue_id', $venue->id)->where('name', trim($courtName))->first() : null;
                if (! $court) {
                    continue;
                }

                $court->priceRules()->delete();
                foreach ($rows as $row) {
                    $court->priceRules()->create([
                        'label' => $row['keterangan'] ?: null,
                        'days' => $this->parseDays($row['hari']),
                        'start_hour' => (int) substr($row['jam_mulai'], 0, 2),
                        'end_hour' => (int) substr($row['jam_selesai'], 0, 2),
                        'price' => (int) preg_replace('/\D/', '', $row['harga_per_jam']),
                    ]);
                }

                // Harga dasar = harga termurah, dipakai untuk jam yang tidak tercakup aturan.
                $court->update(['base_price' => $court->priceRules()->min('price')]);
            }
        });

        if ($passwords) {
            $this->newLine();
            $this->warn('Akun staf baru (kirim ke masing-masing venue, lalu minta ganti kata sandi):');
            $this->table(['Email', 'Kata sandi', 'Venue'], $passwords);
        }

        $this->info('Impor selesai.');

        return self::SUCCESS;
    }

    /** @return list<array<string, string>> */
    private function readCsv(string $path): array
    {
        if (! is_file($path)) {
            throw new RuntimeException("File tidak ditemukan: $path");
        }

        $handle = fopen($path, 'r');
        $header = array_map(fn ($h) => Str::of($h)->replace("\u{FEFF}", '')->trim()->lower()->toString(), fgetcsv($handle, escape: '\\') ?: []);
        $rows = [];

        while (($line = fgetcsv($handle, escape: '\\')) !== false) {
            if ($line === [null] || count(array_filter($line, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            $rows[] = array_combine($header, array_map('trim', array_pad($line, count($header), '')));
        }

        fclose($handle);

        return $rows;
    }

    /** @return array{0: int, 1: int} */
    private function parseRange(string $range, string $where): array
    {
        if (! preg_match('/^(\d{1,2}):\d{2}\s*-\s*(\d{1,2}):\d{2}$/', $range, $m) || (int) $m[2] <= (int) $m[1]) {
            throw new RuntimeException("$where: jam '$range' harus berformat HH:MM-HH:MM");
        }

        return [(int) $m[1], (int) $m[2]];
    }

    /** @return list<int> */
    private function parseDays(string $value): array
    {
        $value = Str::lower(trim($value));

        if (in_array($value, ['setiap hari', 'semua', 'senin-minggu'], true)) {
            return range(1, 7);
        }

        if (str_contains($value, '-')) {
            [$from, $to] = array_map('trim', explode('-', $value, 2));

            return range(self::DAYS[$from] ?? throw new RuntimeException("Hari '$from' tidak dikenal"), self::DAYS[$to] ?? throw new RuntimeException("Hari '$to' tidak dikenal"));
        }

        return collect(explode(',', $value))
            ->map(fn ($day) => self::DAYS[trim($day)] ?? throw new RuntimeException("Hari '$day' tidak dikenal"))
            ->values()->all();
    }
}
