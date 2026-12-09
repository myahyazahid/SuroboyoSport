# Panduan Deploy Manual (VPS)

Panduan ini memasang Suroboyo Sport di satu VPS murah (RAM 1 sampai 2 GB) dengan Nginx, PHP-FPM, MySQL, SSL Let's Encrypt, queue worker, cron scheduler, dan backup harian. Semua perintah ditulis untuk **Ubuntu 24.04 LTS**.

Ganti nilai contoh berikut dengan milikmu sendiri:

| Contoh | Artinya |
| --- | --- |
| `203.0.113.10` | IP publik VPS |
| `suroboyosport.id` | domain aplikasi |
| `deploy` | user Linux yang menjalankan aplikasi |
| `/var/www/suroboyosport` | folder aplikasi |
| `PASSWORD_DB_KUAT` | password database |

## Daftar isi

1. [Gambaran arsitektur](#1-gambaran-arsitektur)
2. [Pilih dan siapkan VPS](#2-pilih-dan-siapkan-vps)
3. [Pasang PHP, Composer, Node.js, Nginx](#3-pasang-php-composer-nodejs-nginx)
4. [Pasang dan setel MySQL](#4-pasang-dan-setel-mysql)
5. [Ambil kode dan isi .env](#5-ambil-kode-dan-isi-env)
6. [Build, migrate, dan akun admin](#6-build-migrate-dan-akun-admin)
7. [PHP-FPM dan izin folder](#7-php-fpm-dan-izin-folder)
8. [Nginx](#8-nginx)
9. [Domain dan SSL](#9-domain-dan-ssl)
10. [Queue worker (Supervisor)](#10-queue-worker-supervisor)
11. [Cron scheduler](#11-cron-scheduler)
12. [Update / redeploy](#12-update--redeploy)
13. [Backup harian](#13-backup-harian)
14. [Troubleshooting](#14-troubleshooting)
15. [Checklist sebelum go-live](#15-checklist-sebelum-go-live)
16. [QRIS otomatis (Midtrans)](#16-qris-otomatis-midtrans)
17. [Login pemain dengan Google](#17-login-pemain-dengan-google)

---

## 1. Gambaran arsitektur

```
Pemain / mitra (HTTPS)
        │
      Nginx  ── file statis: /build, /icons, /storage, sw.js
        │
     PHP-FPM 8.3 (user deploy) ── Laravel 13 + Livewire 4 + Filament 5
        │
      MySQL 8  ── data, session, cache, antrean (queue: database)

Supervisor ── php artisan queue:work      (proses latar, mis. notifikasi)
Cron       ── php artisan schedule:run    (tiap menit, lepas slot hold yang tidak dibayar)
Cron       ── skrip backup                (tiap malam)
```

Kenapa semua ada di satu server: untuk tahap pilot, trafik masih kecil dan biaya harus di bawah Rp150rb/bulan. Session, cache, dan queue memakai MySQL (`database` driver), jadi tidak perlu Redis.

## 2. Pilih dan siapkan VPS

### Spesifikasi

- **Minimal:** 1 vCPU, 1 GB RAM, 20 GB SSD. Wajib pakai swap (langkah di bawah), karena `npm run build` dan MySQL bisa kehabisan RAM.
- **Disarankan:** 2 vCPU, 2 GB RAM. Lebih lega untuk MySQL dan build.
- Lokasi data center **Indonesia/Jakarta atau Singapura** supaya cepat dari Surabaya.
- OS: **Ubuntu 24.04 LTS** (sudah membawa PHP 8.3, sesuai kebutuhan Laravel 13).

Provider lokal seperti IDCloudHost, Biznet Gio, DomaiNesia, atau Hostinger punya paket VPS di kisaran budget ini. Harga sering berubah, jadi cek halaman harga mereka langsung sebelum beli.

### Login pertama dan user `deploy`

```sh
ssh root@203.0.113.10

apt update && apt upgrade -y
timedatectl set-timezone Asia/Jakarta

adduser deploy                 # isi password
usermod -aG sudo deploy

# salin SSH key root ke user deploy (kalau login pakai key)
rsync --archive --chown=deploy:deploy ~/.ssh /home/deploy
```

Coba login dari laptop dengan `ssh deploy@203.0.113.10`. Kalau berhasil, matikan login root dan password (opsional tapi disarankan):

```sh
sudo nano /etc/ssh/sshd_config
#   PermitRootLogin no
#   PasswordAuthentication no      (hanya kalau login pakai SSH key sudah jalan)
sudo systemctl restart ssh
```

### Firewall

```sh
sudo ufw allow OpenSSH
sudo ufw allow 'Nginx Full'    # jalankan lagi setelah Nginx terpasang kalau profil belum ada
sudo ufw enable
```

### Swap 2 GB

```sh
sudo fallocate -l 2G /swapfile
sudo chmod 600 /swapfile
sudo mkswap /swapfile
sudo swapon /swapfile
echo '/swapfile none swap sw 0 0' | sudo tee -a /etc/fstab
echo 'vm.swappiness=10' | sudo tee /etc/sysctl.d/99-swap.conf
sudo sysctl --system
free -h                        # pastikan Swap: 2.0Gi
```

## 3. Pasang PHP, Composer, Node.js, Nginx

### PHP 8.3 dan ekstensi

Ekstensi yang dibutuhkan Laravel 13 + Filament 5: `mbstring`, `xml`, `curl`, `zip`, `intl`, `gd` (upload foto venue), `bcmath`, `mysql`. `opcache` membuat PHP jauh lebih cepat.

```sh
sudo apt install -y nginx git unzip curl \
  php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml php8.3-curl \
  php8.3-zip php8.3-intl php8.3-gd php8.3-bcmath php8.3-opcache

php -v                         # harus 8.3.x
php -m | grep -Ei 'intl|gd|zip|pdo_mysql|mbstring'
```

Setel batas upload dan OPcache:

```sh
sudo nano /etc/php/8.3/fpm/conf.d/99-suroboyosport.ini
```

```ini
upload_max_filesize = 10M
post_max_size = 12M
memory_limit = 256M
expose_php = Off

opcache.enable = 1
opcache.memory_consumption = 128
opcache.max_accelerated_files = 20000
opcache.validate_timestamps = 1
opcache.revalidate_freq = 2
```

### Composer

```sh
cd ~
curl -sS https://getcomposer.org/installer -o composer-setup.php
sudo php composer-setup.php --install-dir=/usr/local/bin --filename=composer
rm composer-setup.php
composer --version
```

### Node.js 22 (untuk build aset Vite 8 / Tailwind 4)

Node bawaan Ubuntu terlalu lama untuk Vite 8, jadi pakai NodeSource:

```sh
curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash -
sudo apt install -y nodejs
node -v                        # v22.x
```

> Node hanya dipakai saat build. Aplikasi yang jalan tidak butuh Node.

## 4. Pasang dan setel MySQL

```sh
sudo apt install -y mysql-server
sudo mysql_secure_installation   # jawab Y untuk hapus user anonim, matikan root remote, hapus db test
```

Buat database dan user khusus aplikasi:

```sh
sudo mysql
```

```sql
CREATE DATABASE suroboyo_sport CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'suroboyo'@'localhost' IDENTIFIED BY 'PASSWORD_DB_KUAT';
GRANT ALL PRIVILEGES ON suroboyo_sport.* TO 'suroboyo'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

Hemat RAM untuk VPS 1 sampai 2 GB:

```sh
sudo nano /etc/mysql/mysql.conf.d/zz-hemat.cnf
```

```ini
[mysqld]
performance_schema = OFF
innodb_buffer_pool_size = 256M    # 128M kalau RAM 1 GB
max_connections = 50
bind-address = 127.0.0.1
```

```sh
sudo systemctl restart mysql
```

MySQL hanya mendengar di `127.0.0.1`, jadi tidak bisa diakses dari internet. Jangan buka port 3306 di firewall.

## 5. Ambil kode dan isi .env

```sh
sudo mkdir -p /var/www/suroboyosport
sudo chown deploy:deploy /var/www/suroboyosport
cd /var/www/suroboyosport

git clone https://github.com/myahyazahid/SuroboyoSport.git .
git checkout main                # main = versi stabil. Untuk server uji, pakai dev.
```

> Kalau repo dibuat private, buat **deploy key** dulu: `ssh-keygen -t ed25519 -C "vps-suroboyosport"`, tempel isi `~/.ssh/id_ed25519.pub` di GitHub → repo → Settings → Deploy keys (read-only), lalu clone pakai `git@github.com:myahyazahid/SuroboyoSport.git`.

Buat `.env` produksi:

```sh
cp .env.example .env
nano .env
```

Ubah bagian berikut (sisanya boleh tetap):

```dotenv
APP_NAME="Suroboyo Sport"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://suroboyosport.id

APP_LOCALE=id
APP_TIMEZONE=Asia/Jakarta

LOG_CHANNEL=stack
LOG_STACK=daily
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=suroboyo_sport
DB_USERNAME=suroboyo
DB_PASSWORD=PASSWORD_DB_KUAT

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=false   # ubah ke true setelah SSL jalan (langkah 9)
QUEUE_CONNECTION=database
CACHE_STORE=database

BOOKING_HOLD_MINUTES=15
```

Penting:

- `APP_DEBUG=false` wajib di produksi. Kalau `true`, pesan error menampilkan isi `.env` (termasuk password DB) ke pengunjung.
- `SESSION_SECURE_COOKIE` baru diubah ke `true` setelah SSL jalan (langkah 9). Kalau sudah `true` sementara situs masih `http://`, login akan gagal.
- Kunci payment gateway (QRIS) nanti ditambahkan di `.env` yang sama begitu fiturnya masuk. Jangan pernah commit `.env` ke git.
- WhatsApp memakai [GOWA (go-whatsapp-web-multidevice)](https://github.com/aldinokemal/go-whatsapp-web-multidevice) yang kamu jalankan sendiri, sebaiknya di server yang sama dan hanya mendengarkan `127.0.0.1:3000` (jangan buka port 3000 ke internet). Setelah GOWA jalan dan nomor khusus sudah login (scan QR di dashboard GOWA), isi:

  ```dotenv
  WA_DRIVER=gowa
  WA_GOWA_URL=http://127.0.0.1:3000
  WA_GOWA_USERNAME=        # isi kalau GOWA dijalankan dengan --basic-auth=user:pass
  WA_GOWA_PASSWORD=
  WA_GOWA_DEVICE_ID=       # wajib kalau GOWA punya lebih dari satu device
  WA_ADMIN_TARGET=         # nomor admin (0812...) atau ID grup (...@g.us), kosong = tidak dikabari
  ```

  Selama `WA_DRIVER=log`, pesan WA hanya ditulis ke `storage/logs/laravel.log`. WA dikirim lewat queue, jadi queue worker (bagian 10) wajib hidup. Riwayat dan error pengiriman terlihat di panel admin, halaman detail booking, bagian "Notifikasi WhatsApp".

```sh
chmod 600 .env
```

## 6. Build, migrate, dan akun admin

```sh
cd /var/www/suroboyosport

composer install --no-dev --optimize-autoloader
php artisan key:generate          # hanya sekali, saat pertama deploy

npm ci
npm run build                     # hasil ke public/build
rm -rf node_modules               # opsional, hemat ±300 MB disk

php artisan migrate --force
php artisan storage:link          # foto venue di storage/app/public bisa diakses via /storage
```

### Isi data awal (seeder)

Cukup `db:seed` biasa. Seeder tidak mengecek `APP_ENV`, jadi sama saja di local, staging, dan produksi, dan aman dijalankan berulang (tidak bikin data dobel, tidak error duplicate entry):

```sh
php artisan db:seed --force          # --force wajib kalau APP_ENV=production
```

Isinya: 4 venue demo fiktif (dilewati kalau nama venue-nya sudah ada), akun panel `superadmin` & `vendor`, dan akun contoh `admin@suroboyosport.test` & `mitra@suroboyosport.test`. Venue demo dan akun `*.test` bisa dihapus dari panel admin kalau venue asli sudah masuk.

> **Jangan pakai `migrate:fresh` di server yang sudah berisi data asli.** Perintah itu menghapus semua tabel. Untuk update cukup `php artisan migrate --force` lalu (kalau perlu) `php artisan db:seed --force`.

### Akun panel

Akun panel dibuat oleh `AccountSeeder` (dipanggil otomatis dari `db:seed`; bisa juga sendiri: `php artisan db:seed --class=AccountSeeder --force`).

Hasilnya dua akun:

| Username | Password | Role | Panel |
|---|---|---|---|
| `superadmin` | `password` | admin platform | `/admin` (juga bisa buka `/mitra`) |
| `vendor` | `password` | admin venue (partner) | `/mitra` |

- Login di form panel boleh pakai username (`superadmin`) atau email (`superadmin@suroboyosport.id`, `vendor@suroboyosport.id`).
- `vendor` otomatis dihubungkan ke venue pertama di database. Kalau belum ada venue, akunnya tetap dibuat tanpa venue; pasangkan venue dari panel admin setelah venue dibuat.
- Password `password` hanya dipasang saat akun pertama kali dibuat, jadi kalau password sudah diganti, menjalankan ulang seeder tidak menimpanya.
- Di produksi, ganti password kedua akun dari menu profil setelah login pertama.

Akun staf venue lainnya dibuat dari panel admin.

### Impor data venue pilot (opsional)

Kalau data venue pilot sudah dikumpulkan dalam CSV (format di `docs/pilot`):

```sh
php artisan pilot:import /path/ke/folder-csv
```

### Cache untuk produksi

```sh
php artisan optimize              # cache config, route, view, event
php artisan filament:optimize     # cache komponen dan ikon Filament
```

Setelah `optimize`, perubahan `.env` **tidak terbaca** sampai kamu menjalankan `php artisan optimize` lagi.

## 7. PHP-FPM dan izin folder

Supaya tidak repot urusan izin, PHP-FPM dijalankan sebagai user `deploy`, sama dengan pemilik file, queue worker, dan cron. Nginx (user `www-data`) cukup bisa membaca file statis.

```sh
sudo nano /etc/php/8.3/fpm/pool.d/www.conf
```

Ubah baris berikut:

```ini
user = deploy
group = deploy
listen = /run/php/php8.3-fpm.sock
listen.owner = www-data
listen.group = www-data

; hemat RAM untuk VPS kecil
pm = dynamic
pm.max_children = 8             ; 5 kalau RAM 1 GB
pm.start_servers = 2
pm.min_spare_servers = 1
pm.max_spare_servers = 3
pm.max_requests = 500
```

```sh
sudo systemctl restart php8.3-fpm

# izin folder
cd /var/www/suroboyosport
chmod -R u+rwX,go+rX,go-w .
chmod -R ug+rwX storage bootstrap/cache
```

## 8. Nginx

```sh
sudo nano /etc/nginx/sites-available/suroboyosport
```

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name suroboyosport.id www.suroboyosport.id;

    root /var/www/suroboyosport/public;
    index index.php;
    charset utf-8;

    client_max_body_size 12M;

    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    gzip on;
    gzip_types text/css application/javascript application/json image/svg+xml application/manifest+json;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # Service worker dan manifest jangan di-cache lama, supaya update PWA cepat sampai ke HP pemain.
    location = /sw.js {
        add_header Cache-Control "no-cache, no-store, must-revalidate";
        try_files $uri =404;
    }
    location = /manifest.webmanifest {
        add_header Cache-Control "no-cache";
        default_type application/manifest+json;
        try_files $uri =404;
    }

    # Aset hasil Vite sudah ber-hash, aman di-cache 1 tahun.
    location /build/ {
        expires 1y;
        add_header Cache-Control "public, immutable";
        access_log off;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ ^/index\.php(/|$) {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
        fastcgi_read_timeout 60;
    }

    # Tolak file tersembunyi (.env, .git) dan file PHP lain.
    location ~ /\.(?!well-known).* { deny all; }
    location ~ \.php$ { return 404; }
}
```

Aktifkan:

```sh
sudo ln -s /etc/nginx/sites-available/suroboyosport /etc/nginx/sites-enabled/
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t                     # harus "syntax is ok"
sudo systemctl reload nginx
```

## 9. Domain dan SSL

### Arahkan domain

Di panel DNS domain (registrar atau Cloudflare), buat:

| Tipe | Nama | Isi |
| --- | --- | --- |
| A | `@` | `203.0.113.10` |
| A | `www` | `203.0.113.10` |

Tunggu sampai `ping suroboyosport.id` menunjuk ke IP VPS (biasanya beberapa menit, kadang sampai beberapa jam).

> Kalau pakai Cloudflare, set proxy ke **DNS only (awan abu-abu)** dulu sampai sertifikat terbit. Setelah itu boleh dinyalakan dengan mode SSL **Full (strict)**.

### Pasang sertifikat Let's Encrypt

```sh
sudo apt install -y certbot python3-certbot-nginx
sudo certbot --nginx -d suroboyosport.id -d www.suroboyosport.id
# pilih redirect HTTP ke HTTPS kalau ditanya
```

Certbot menambahkan blok `listen 443 ssl` ke config Nginx dan memasang timer perpanjangan otomatis. Cek:

```sh
sudo certbot renew --dry-run
```

HTTPS **wajib** untuk PWA: service worker (`sw.js`) dan tombol "Tambahkan ke layar utama" tidak jalan di `http://`.

Setelah SSL jalan, pastikan `.env` berisi `APP_URL=https://...` dan `SESSION_SECURE_COOKIE=true`, lalu:

```sh
cd /var/www/suroboyosport && php artisan optimize
```

## 10. Queue worker (Supervisor)

Aplikasi memakai `QUEUE_CONNECTION=database`. Pekerjaan latar (misalnya notifikasi WhatsApp) diproses oleh `queue:work` yang harus selalu hidup. Supervisor menyalakan ulang worker kalau mati atau server reboot.

```sh
sudo apt install -y supervisor
sudo nano /etc/supervisor/conf.d/suroboyosport-worker.conf
```

```ini
[program:suroboyosport-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/suroboyosport/artisan queue:work database --sleep=3 --tries=3 --max-time=3600 --memory=128
user=deploy
numprocs=1
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
stopwaitsecs=60
redirect_stderr=true
stdout_logfile=/var/www/suroboyosport/storage/logs/worker.log
stdout_logfile_maxbytes=5MB
stdout_logfile_backups=3
```

```sh
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl status          # harus RUNNING
```

Satu proses cukup untuk pilot. Naikkan `numprocs` kalau antrean mulai menumpuk.

## 11. Cron scheduler

Scheduler wajib jalan, karena `bookings:release-expired` melepas slot yang di-hold tapi tidak dibayar dalam `BOOKING_HOLD_MINUTES` menit. Tanpa ini, slot akan terkunci terus dan tidak bisa dibooking orang lain.

```sh
crontab -e                         # sebagai user deploy, BUKAN root
```

Tambahkan:

```cron
* * * * * cd /var/www/suroboyosport && php artisan schedule:run >> /dev/null 2>&1
```

Cek:

```sh
php artisan schedule:list          # bookings:release-expired (tiap menit) dan settlements:generate (Senin 01.00)
```

`settlements:generate` membuat laporan settlement tiap Senin 01.00 untuk periode main Senin–Minggu sebelumnya. Kalau server sempat mati di Senin pagi, jalankan manual `php artisan settlements:generate` atau klik **Buat settlement minggu lalu** di panel admin. Aman diulang.

## 12. Update / redeploy

Buat skrip sekali saja:

```sh
nano ~/deploy.sh
```

```sh
#!/usr/bin/env bash
set -euo pipefail
cd /var/www/suroboyosport

BRANCH="${1:-main}"

# Kalau ada langkah yang gagal, skrip berhenti dan situs tetap mode maintenance.
# Perbaiki masalahnya, jalankan ulang skrip, atau `php artisan up` kalau yakin aman.
php artisan down --retry=15 --refresh=15 || true

git fetch origin "$BRANCH"
git checkout "$BRANCH"
git reset --hard "origin/$BRANCH"

composer install --no-dev --optimize-autoloader --no-interaction

npm ci
npm run build
rm -rf node_modules

php artisan migrate --force
php artisan optimize:clear
php artisan optimize
php artisan filament:optimize

php artisan queue:restart          # worker memuat kode baru setelah job berjalan selesai
sudo systemctl reload php8.3-fpm   # bersihkan OPcache

php artisan up
echo "Deploy $BRANCH selesai: $(git log --oneline -1)"
```

```sh
chmod +x ~/deploy.sh
```

Supaya `systemctl reload` di skrip tidak minta password:

```sh
echo 'deploy ALL=NOPASSWD: /usr/bin/systemctl reload php8.3-fpm' | sudo tee /etc/sudoers.d/deploy-fpm
sudo chmod 440 /etc/sudoers.d/deploy-fpm
```

Setiap ada perubahan yang sudah di-merge ke `main`:

```sh
ssh deploy@203.0.113.10
~/deploy.sh            # atau ~/deploy.sh dev untuk server uji
```

Catatan:

- `git reset --hard` membuang perubahan yang diedit langsung di server. Semua perubahan kode harus lewat git, jangan edit di VPS.
- `.env`, `storage/`, dan `public/storage` tidak tersentuh karena ada di `.gitignore`.
- Kalau ada perubahan di `public/sw.js`, naikkan `VERSION` di file itu supaya HP pemain membuang cache lama.
- Ingin `npm run build` tidak memakan RAM VPS? Alternatifnya build di laptop lalu kirim folder `public/build` dengan `rsync`. Untuk pilot, build di server sudah cukup asal swap aktif.

### Rollback cepat

```sh
cd /var/www/suroboyosport
git log --oneline -5                   # cari commit yang terakhir aman
git reset --hard <commit-aman>
composer install --no-dev --optimize-autoloader
npm ci && npm run build && rm -rf node_modules
php artisan optimize:clear && php artisan optimize && php artisan queue:restart
```

Kalau versi bermasalah membawa migration baru, jalankan `php artisan migrate:rollback --step=1` (per migration) **sebelum** reset kode, dan pastikan sudah ada backup database.

## 13. Backup harian

Yang di-backup: database dan foto yang diunggah (`storage/app/public`). Kode tidak perlu karena ada di GitHub. Simpan juga salinan `.env` di tempat aman (password manager), bukan di repo.

```sh
mkdir -p ~/backups
nano ~/.my.cnf
```

```ini
[mysqldump]
user=suroboyo
password=PASSWORD_DB_KUAT
```

```sh
chmod 600 ~/.my.cnf
nano ~/backup.sh
```

```sh
#!/usr/bin/env bash
set -euo pipefail
DIR="$HOME/backups"
TS=$(date +%Y%m%d-%H%M)

mysqldump --single-transaction --quick --no-tablespaces suroboyo_sport | gzip > "$DIR/db-$TS.sql.gz"
tar -czf "$DIR/storage-$TS.tar.gz" -C /var/www/suroboyosport/storage/app public

# simpan 14 hari terakhir
find "$DIR" -type f -mtime +14 -delete
```

```sh
chmod +x ~/backup.sh
~/backup.sh && ls -lh ~/backups    # tes sekali
crontab -e
```

```cron
30 2 * * * /home/deploy/backup.sh >> /home/deploy/backups/backup.log 2>&1
```

### Simpan salinan di luar VPS

Backup yang hanya ada di VPS ikut hilang kalau VPS rusak. Pilih salah satu:

- **Paling gampang:** tarik dari laptop secara berkala, `rsync -avz deploy@203.0.113.10:~/backups/ ./backup-suroboyo/`.
- **Otomatis:** pasang `rclone` (`sudo apt install rclone`, lalu `rclone config` ke Google Drive atau object storage), dan tambahkan baris `rclone copy "$DIR" remote:suroboyosport-backup --max-age 25h` di akhir `backup.sh`.
- Banyak provider VPS juga menjual snapshot otomatis mingguan dengan biaya kecil. Itu bagus sebagai lapisan tambahan.

### Restore

```sh
gunzip < ~/backups/db-20261209-0230.sql.gz | mysql -u suroboyo -p suroboyo_sport
tar -xzf ~/backups/storage-20261209-0230.tar.gz -C /var/www/suroboyosport/storage/app
```

Coba restore ke database kosong sesekali, supaya yakin backup-nya bisa dipakai.

### Monitoring error & server

- **Error aplikasi ke WA admin.** Di production, setiap error yang tercatat di log juga dikirim ke `WA_ADMIN_TARGET` (nomor atau grup), maksimal sekali per 15 menit untuk error yang sama. Isi `WA_ADMIN_TARGET` di `.env` dan pastikan queue worker jalan.
- **Log harian.** Set `LOG_STACK=daily` dan `LOG_DAILY_DAYS=14` di `.env` supaya file log tidak membengkak. Lihat log terbaru: `tail -f storage/logs/laravel-$(date +%F).log`.
- **Server mati.** Daftarkan `https://domain-kamu/up` ke layanan uptime monitor gratis (mis. UptimeRobot, cek tiap 5 menit, notifikasi ke email/Telegram). Endpoint ini mengembalikan 200 kalau aplikasi hidup.
- **Backup gagal.** Cek `~/backups/backup.log` seminggu sekali, atau tambahkan `|| curl -s "URL_NOTIFIKASI"` di baris cron backup.

## 14. Troubleshooting

Tempat pertama yang dilihat:

```sh
tail -n 100 /var/www/suroboyosport/storage/logs/laravel-$(date +%F).log
sudo tail -n 50 /var/log/nginx/error.log
sudo journalctl -u php8.3-fpm -n 50
sudo supervisorctl status
```

| Gejala | Penyebab umum | Solusi |
| --- | --- | --- |
| **500 Server Error** tanpa detail | Error PHP, `APP_DEBUG=false` menyembunyikannya | Baca log Laravel. Jangan nyalakan `APP_DEBUG` di produksi. |
| **502 Bad Gateway** | PHP-FPM mati atau path socket salah | `sudo systemctl status php8.3-fpm`, cocokkan `fastcgi_pass` dengan `listen` di `www.conf`. |
| **Permission denied** di `storage/` atau `bootstrap/cache` | File dibuat oleh user lain (mis. root menjalankan artisan) | Jangan jalankan artisan pakai `sudo`. Perbaiki: `sudo chown -R deploy:deploy /var/www/suroboyosport`. |
| Tampilan tanpa CSS / **Vite manifest not found** | Aset belum di-build | `npm ci && npm run build`. |
| Perubahan `.env` tidak berpengaruh | Config masih di-cache | `php artisan optimize`. |
| **419 Page Expired** atau login terus mental | `SESSION_SECURE_COOKIE=true` tapi diakses lewat http, atau `APP_URL` salah | Akses lewat https, cek `APP_URL`, lalu `php artisan optimize`. |
| Halaman Livewire tidak merespons / aset Livewire 404 | Config Nginx tidak meneruskan ke `index.php` | Pastikan blok `location /` memakai `try_files ... /index.php?$query_string`. |
| Foto venue tidak muncul | `public/storage` belum di-link | `php artisan storage:link`, cek `APP_URL`. |
| Upload foto gagal (413) | Batas ukuran upload | Naikkan `client_max_body_size` (Nginx) dan `upload_max_filesize`/`post_max_size` (PHP), lalu restart keduanya. |
| **Slot tetap terkunci** setelah waktu hold habis | Cron scheduler tidak jalan | `crontab -l` sebagai deploy, `php artisan schedule:list`, coba manual `php artisan bookings:release-expired`. |
| Job antre tapi tidak diproses | Worker mati atau belum restart setelah deploy | `sudo supervisorctl status`, `sudo supervisorctl restart suroboyosport-worker:*`, lihat `storage/logs/worker.log`. |
| `npm run build` berhenti dengan **Killed** | RAM habis | Pastikan swap aktif (`free -h`), atau build di laptop lalu `rsync` folder `public/build`. |
| MySQL mati sendiri | Kehabisan RAM (OOM) | `sudo dmesg \| grep -i oom`. Kecilkan `innodb_buffer_pool_size` dan `pm.max_children`, pastikan swap aktif. |
| PWA tidak bisa di-install / sw.js tidak terdaftar | Belum HTTPS atau sertifikat tidak valid | Cek `https://domain/sw.js` terbuka tanpa peringatan. Lihat DevTools → Application → Service Workers. |
| Pemain masih lihat tampilan lama setelah deploy | Cache service worker | Naikkan `VERSION` di `public/sw.js` lalu deploy ulang. |
| Sertifikat kedaluwarsa | Timer certbot gagal | `sudo certbot renew`, cek `systemctl list-timers \| grep certbot`. |
| Jam booking selisih 7 jam | Zona waktu salah | `APP_TIMEZONE=Asia/Jakarta` di `.env`, `timedatectl` server juga Asia/Jakarta. |

Cek cepat aplikasi hidup: `curl -I https://suroboyosport.id/up` harus `200`.

## 15. Checklist sebelum go-live

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` pakai `https://`
- [ ] `APP_KEY` terisi dan sudah disimpan di tempat aman (hilang = semua session dan data terenkripsi tidak bisa dibuka)
- [ ] `php artisan db:seed --force` sudah dijalankan dan password `superadmin` & `vendor` sudah diganti dari `password`
- [ ] Venue demo fiktif dan akun `*@suroboyosport.test` sudah dihapus (atau dinonaktifkan) sebelum dibuka ke publik
- [ ] SSL aktif, `http://` redirect ke `https://`, `certbot renew --dry-run` lulus
- [ ] `supervisorctl status` menunjukkan worker RUNNING
- [ ] `WA_ADMIN_TARGET` terisi dan WA tes masuk (mis. upload bukti transfer dari booking percobaan)
- [ ] `/up` sudah dipantau uptime monitor
- [ ] `php artisan schedule:list` menampilkan `bookings:release-expired` dan `settlements:generate`, dan slot hold benar-benar lepas setelah 15 menit (tes booking tanpa bayar)
- [ ] Backup jalan malam ini, dan ada salinan di luar VPS
- [ ] Firewall hanya membuka 22, 80, 443
- [ ] PWA bisa di-install dari HP Android dan iPhone
- [ ] `/admin` dan `/mitra` bisa login, upload foto venue berhasil
- [ ] Kalau QRIS otomatis dipakai: `PAYMENT_GATEWAY=midtrans`, **bukan** `fake`, dan langkah bagian 16 sudah dijalankan
- [ ] Login Google: OAuth consent screen sudah **In production** (bukan Testing), redirect URI persis sama dengan `GOOGLE_REDIRECT_URI` (bagian 17)

---

## 16. QRIS otomatis (Midtrans)

Opsi ke-2 di samping transfer manual. Pemain scan QRIS dinamis (nominal sudah terisi), Midtrans mengirim webhook, booking langsung lunas dan WA + e-tiket terkirim tanpa approve admin.

### Alur

1. Checkout: pemain memilih **QRIS otomatis** (disarankan) atau **Transfer manual**. Di halaman bayar pemain masih bisa pindah metode.
2. Aplikasi membuat tagihan `payment_type=qris` lewat Core API dengan masa berlaku = sisa waktu hold (maks 15 menit). Order ID = `KODEBOOKING-idpembayaran`.
3. Midtrans mengirim notifikasi ke `https://domain/webhooks/payment/midtrans`. Signature dicek (`sha512(order_id + status_code + gross_amount + server key)`), notifikasi ganda diabaikan.
4. Cadangan: halaman booking yang sedang terbuka menanyakan status ke Midtrans tiap ±10 detik, jadi pembayaran tetap terdeteksi walau webhook telat.
5. Bayar telat (slot sudah dilepas): kalau jamnya masih kosong, slot dipasang lagi dan booking lunas. Kalau sudah diambil orang lain, booking jadi **Perlu refund**, pemain dan admin dikabari lewat WA, dan admin mencatat refund dari panel (tab Refund).
6. Bayar dobel (mis. QR lama tetap dibayar setelah pemain pindah ke transfer manual dan sudah di-approve): booking tetap lunas, pembayaran kedua ditandai **Perlu dikembalikan**, admin klik "Kembalikan bayar dobel" setelah mentransfer balik.

### Langkah aktivasi

1. Daftar akun Midtrans, lengkapi KYC bisnis, dan pastikan metode **QRIS** aktif (acquirer GoPay, atau ShopeePay kalau itu yang disetujui).
2. Tanyakan ke Midtrans soal alur dana marketplace: dana pemain masuk ke rekening Suroboyo Sport lalu dibagi ke venue lewat settlement mingguan. Pastikan model ini boleh, atau apakah perlu fitur sub-akun / split payment.
3. **Sandbox dulu.** Di dashboard sandbox: *Settings → Access Keys*, salin Server Key (`SB-Mid-server-...`). Di *Settings → Payment → Notification URL* isi `https://domain/webhooks/payment/midtrans`.
4. Isi `.env`:

   ```
   PAYMENT_GATEWAY=midtrans
   MIDTRANS_SERVER_KEY=SB-Mid-server-xxxx
   MIDTRANS_PRODUCTION=false
   MIDTRANS_QRIS_ACQUIRER=gopay
   ```

   Lalu `php artisan config:cache`.
5. Panel admin → **Pengaturan pembayaran** → nyalakan **QRIS otomatis**. Transfer manual boleh tetap hidup sebagai cadangan.
6. Tes di sandbox: booking, pilih QRIS, bayar pakai simulator QRIS Midtrans sandbox, pastikan booking lunas dan WA terkirim. Coba juga: biarkan QR kedaluwarsa, dan bayar setelah 15 menit.
7. **Go-live:** ganti ke Server Key produksi, `MIDTRANS_PRODUCTION=true`, isi Notification URL di dashboard produksi, `config:cache`, lalu tes dengan satu booking kecil sungguhan.

Untuk lokal tanpa akun Midtrans: `PAYMENT_GATEWAY=fake`. Halaman bayar menampilkan QR tiruan dan tombol "Simulasikan bayar". Jangan pernah dipakai di produksi (tombolnya otomatis hilang kalau `APP_ENV=production`).

Kalau Midtrans gangguan saat checkout, booking tetap dibuat dengan tagihan transfer manual dan pemain diberi tahu. Matikan QRIS otomatis dari panel admin kalau gangguannya lama.

---

## 17. Login pemain dengan Google

Pemain boleh tetap booking tanpa akun. Login Google bersifat opsional, gunanya supaya riwayat booking dan e-tiket tersimpan di akun dan tidak hilang kalau ganti HP. Akun pemain (`users.role = player`) **tidak bisa** masuk `/admin` maupun `/mitra`.

### Alur

1. Pemain buka tab **Saya** (`/akun`) atau banner di **Booking saya**, lalu klik **Masuk dengan Google** (`/auth/google` → Google → `/auth/google/callback`).
2. Login pertama membuat akun pemain dari nama, email, dan foto Google. Booking yang pernah dibuat dari browser itu langsung masuk ke akun.
3. Setelah login, pemain diminta nomor WhatsApp. Aplikasi mengirim **kode OTP 6 angka lewat WA** (GOWA, bagian 5). Nomor baru disimpan setelah kodenya benar, lalu semua booking lama dengan nomor itu ikut tertaut ke akun. OTP wajib supaya orang tidak bisa mengklaim booking orang lain hanya dengan mengetik nomornya.
4. Booking berikutnya otomatis terikat ke akun, nama dan nomor WA terisi sendiri di checkout.
5. Email yang sudah dipakai akun mitra/admin ditolak untuk login pemain (pakai akun Google lain untuk booking).

Batas OTP: berlaku 10 menit, maksimal 5 kali salah, maksimal 3 kali kirim per 15 menit per akun. OTP dikirim lewat queue, jadi queue worker (bagian 10) wajib hidup. Selama `WA_DRIVER=log`, kodenya hanya muncul di `storage/logs/laravel.log`.

### Bikin kredensial di Google Cloud Console

1. Buka <https://console.cloud.google.com/>, login pakai akun Google milik Suroboyo Sport (jangan akun pribadi kalau nanti dipegang tim).
2. Pojok kiri atas → **Select a project → New project**, beri nama mis. `Suroboyo Sport`, lalu **Create** dan pilih project itu.
3. Menu **APIs & Services → OAuth consent screen** (di konsol baru namanya **Google Auth Platform → Branding**). Klik **Get started**:
   - App name: `Suroboyo Sport`, user support email: email kamu.
   - Audience: **External**.
   - Contact information: email kamu, centang setuju, **Create**.
4. Masih di Google Auth Platform → **Branding**: isi logo (opsional), *Application home page* `https://sbysport.whitescaleapps.com`, dan *Authorized domains* tambahkan `whitescaleapps.com`. Simpan.
5. **Data Access → Add or remove scopes**: cukup `openid`, `.../auth/userinfo.email`, `.../auth/userinfo.profile` (scope dasar, tidak perlu verifikasi Google). Simpan.
6. **Clients → Create client** (konsol lama: *Credentials → Create credentials → OAuth client ID*):
   - Application type: **Web application**, name: `Suroboyo Sport Web`.
   - *Authorized JavaScript origins*: `https://sbysport.whitescaleapps.com`
   - *Authorized redirect URIs*: `https://sbysport.whitescaleapps.com/auth/google/callback`
   - Untuk tes lokal tambahkan juga `http://localhost:8000/auth/google/callback`.
   - **Create**, lalu salin **Client ID** dan **Client secret** (secret hanya tampil sekali, simpan di password manager).
7. **Audience → Publish app** supaya status jadi **In production**. Selama masih *Testing*, hanya akun yang dimasukkan di daftar *Test users* yang bisa login.

### Isi .env di server

```sh
cd /var/www/SuroboyoSport
nano .env
```

```dotenv
GOOGLE_CLIENT_ID=1234567890-xxxxxxxx.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=GOCSPX-xxxxxxxxxxxxxxxx
GOOGLE_REDIRECT_URI=https://sbysport.whitescaleapps.com/auth/google/callback
```

Lalu deploy seperti biasa (bagian 12). Rilis ini menambah paket `laravel/socialite` dan migrasi baru (`composer install --no-dev` dan `php artisan migrate --force` sudah ada di skrip deploy), setelah itu `php artisan config:cache`.

Selama `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_SECRET` kosong, tombol login disembunyikan dan `/auth/google` menjawab 404, jadi aman di-deploy sebelum kredensial siap.

### Kalau login gagal

- **Error 400: redirect_uri_mismatch**: URI di Google Console harus sama persis dengan `GOOGLE_REDIRECT_URI` (https, tanpa garis miring di akhir). Jangan lupa `php artisan config:cache` setelah ubah `.env`.
- **"Access blocked: app has not completed verification"** atau hanya akunmu yang bisa login: app masih *Testing*, publish dulu (langkah 7).
- Balik ke halaman Saya dengan pesan **"Login Google gagal"**: biasanya sesi hilang di tengah jalan (state tidak cocok). Pastikan `APP_URL` dan domain yang dibuka sama persis, `SESSION_SECURE_COOKIE=true` hanya kalau sudah https, lalu cek `storage/logs/laravel.log` (dicatat sebagai `Login Google gagal: ...`).
- OTP tidak masuk: cek worker queue (`sudo supervisorctl status`), dashboard GOWA (nomor masih login?), dan pesan error terakhir: `php artisan tinker --execute="App\\Models\\WaMessage::where('type','phone_otp')->latest()->first(['recipient','status','error'])"`.

