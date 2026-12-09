# Suroboyo Sport

Aplikasi booking lapangan olahraga di Surabaya (futsal, badminton, mini soccer, padel).
Pemain booking lewat PWA, pemilik venue mengelola jadwal lewat dashboard mitra.

## Stack

- Laravel 13 (PHP 8.3+)
- Livewire 4 + Tailwind CSS (PWA untuk pemain)
- Filament 5 (dashboard mitra & admin, tema custom)
- MySQL

## Menjalankan di lokal

Kebutuhan: PHP 8.3+, Composer, Node.js 20+, MySQL.

```sh
git clone https://github.com/myahyazahid/SuroboyoSport.git
cd SuroboyoSport
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Buat database `suroboyo_sport` di MySQL, sesuaikan `DB_USERNAME` dan `DB_PASSWORD` di `.env`, lalu:

```sh
php artisan migrate --seed
composer run dev
```

| Alamat | Untuk |
| --- | --- |
| http://localhost:8000 | Aplikasi pemain (PWA) |
| http://localhost:8000/mitra | Dashboard mitra venue |
| http://localhost:8000/admin | Panel admin |

Akun dari `php artisan db:seed` (password `password`, login bisa pakai username atau email; seeder aman dijalankan berulang):

- `superadmin`: admin, bisa masuk `/admin` dan `/mitra`
- `vendor`: admin venue, hanya bisa masuk `/mitra`
- `admin@suroboyosport.test` / `mitra@suroboyosport.test`: akun contoh dengan peran yang sama

Jalankan tes dengan `php artisan test`.

## Struktur penting

- `resources/css/tokens.css`: token warna tema terang/gelap, dipakai PWA dan Filament. Sumber: [docs/token.md](docs/token.md).
- `resources/css/filament/theme.css`: tema custom kedua panel Filament.
- `resources/views/partials/theme-init.blade.php`: pilihan tema (default terang) disimpan di perangkat dengan key `ss-theme`, sinkron antara PWA dan dashboard.
- `app/Providers/Filament/`: konfigurasi panel `/admin` dan `/mitra`.
- `public/manifest.webmanifest`, `public/sw.js`, `public/offline.html`: PWA dasar.
- Font di-host sendiri lewat npm (`@fontsource`), tanpa CDN luar.

## Deploy ke server

Panduan deploy manual ke VPS (Nginx, PHP-FPM, MySQL, SSL, queue, cron, backup): [docs/deploy.md](docs/deploy.md).

## Alur branch

- `main`: versi stabil, siap deploy.
- `dev`: tempat menggabungkan fitur sebelum masuk `main`.
- Fitur baru dibuat di branch sendiri lalu PR ke `dev`.

## Dokumen

- [PRD MVP](docs/PRD.md)
- [Tahapan pengerjaan](docs/tahapan.md)
- [Desain UI](docs/design/README.md)
- [Design token](docs/token.md)
- [Persiapan pilot (Tahap 0)](docs/pilot/README.md)
