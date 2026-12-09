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
php artisan migrate
composer run dev
```

Buka http://localhost:8000.

## Alur branch

- `main`: versi stabil, siap deploy.
- `dev`: tempat menggabungkan fitur sebelum masuk `main`.
- Fitur baru dibuat di branch sendiri lalu PR ke `dev`.

## Dokumen

- [PRD MVP](docs/PRD.md)
- [Tahapan pengerjaan](docs/tahapan.md)
- [Desain UI](docs/design/README.md)
