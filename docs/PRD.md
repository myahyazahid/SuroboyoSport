# PRD Suroboyo Sport — MVP

> Salinan PRD dari dokumen asli: https://claude.ai/artifact/NkfU1b1LAD5zFiB41zcfoD (versi 2026-12-09).
>
> Pembaruan setelah PRD ditulis:
> - Stack memakai versi terbaru: **Laravel 13, Livewire 4, Filament 5** (bukan Laravel 12 / Livewire 3 / Filament v4 seperti di tabel tech stack).
> - Pembayaran dimulai dengan **transfer manual + approve admin**; QRIS otomatis dikerjakan paling akhir. Urutan kerja ada di [tahapan.md](tahapan.md).
> - Identitas visual mengikuti desain terbaru di [design/](design/README.md) (violet, terinspirasi monad.xyz), menggantikan palet hijau di bagian "Arahan desain".

2026-12-09 · yahya

## Ringkasan produk

Suroboyo Sport adalah PWA untuk booking lapangan olahraga di Surabaya: pemain melihat slot kosong secara real-time, bayar QRIS, dan langsung dapat konfirmasi WhatsApp. MVP diluncurkan untuk **1 cabang olahraga di 1 area** dengan target titik impas **79 booking per bulan**.

**Masalah yang diselesaikan**

- Pemain harus chat satu per satu ke venue untuk cek jadwal, sering bentrok atau tidak dibalas.
- Venue mencatat booking manual (buku/WA), rawan double booking, dan jam sepi tidak terisi.
- Pembayaran DP via transfer manual sulit dicek dan rawan batal sepihak.

**Tujuan MVP**

1. Membuktikan pemain mau booking dan bayar lewat platform, bukan chat langsung ke venue.
2. Membuktikan venue mau memakai dashboard sebagai satu-satunya sumber jadwal.
3. Menjalankan alur uang dari pembayaran sampai settlement mingguan tanpa selisih.

**Metrik sukses (3 bulan pertama setelah rilis)**

| Metrik | Target |
| --- | --- |
| Venue mitra aktif | 5 venue |
| Booking lunas lewat platform | ≥ 79 per bulan (titik impas BMC) |
| Double booking | 0 kejadian |
| Booking dari slot jam sepi | ≥ 20% dari total booking |
| Pemain yang booking ulang dalam 30 hari | ≥ 30% |
| Settlement tepat waktu dan sesuai laporan | 100% |

## Pengguna

Ada tiga peran: pemain sebagai pembeli, pengelola venue sebagai mitra, dan admin Suroboyo Sport sebagai operator platform.

| Peran | Siapa | Kebutuhan utama | Perangkat |
| --- | --- | --- | --- |
| Pemain | Mahasiswa dan pekerja muda 17–35 tahun, tim futsal/badminton komunitas | Cari slot kosong cepat, bayar praktis, ada bukti booking | HP, lewat browser/PWA |
| Pengelola venue | Pemilik atau penjaga venue | Jadwal tidak bentrok, jam sepi terisi, uang masuk jelas tiap minggu | HP dan laptop di meja kasir |
| Admin | Tim Suroboyo Sport | Onboarding venue, pantau transaksi, hitung dan transfer settlement | Laptop |

**Persona utama: Raka (22), kapten tim futsal kampus.** Tiap minggu ia mengatur main bareng 10 orang lewat grup WA. Ia butuh tahu jam kosong malam ini tanpa menelepon tiga venue, lalu membagikan bukti booking ke grup.

**Persona mitra: Pak Hendra (45), pemilik venue futsal 2 lapangan.** Jam 19.00–22.00 selalu penuh, tetapi jam 10.00–15.00 sering kosong. Ia mau mencoba platform asal pelanggan lamanya tidak kena potongan dan uang cair rutin.

## Scope per fase

MVP hanya memuat fitur yang dibutuhkan agar satu booking bisa berjalan dari cari slot sampai uang sampai ke venue. Sisanya ditunda sampai MVP terbukti dipakai.

| Fitur | MVP (Fase 1) | Fase 2 | Fase 3 |
| --- | --- | --- | --- |
| Cakupan | 1 olahraga, 1 area, ±5 venue | Semua olahraga (futsal, badminton, mini soccer, padel), seluruh Surabaya | Kota sekitar |
| Cari dan booking slot | Ya, tanpa wajib akun (nama + nomor WA) | Akun pemain, riwayat, booking ulang 1 klik | Booking rutin mingguan |
| Pembayaran | QRIS lewat payment gateway | Tambah e-wallet dan VA | Split payment otomatis ke venue |
| Notifikasi | WA konfirmasi + e-tiket | Pengingat H-1 dan H-2 jam | WA Business API resmi |
| Dashboard venue | Jadwal, booking offline, blokir slot, harga | Statistik okupansi, ekspor | Langganan dashboard premium |
| Promo jam sepi | Venue tandai slot diskon (gratis selama pilot) | Paket promosi Rp50.000/bulan | Promo otomatis berbasis okupansi |
| Kode promo & rujukan | Kode promo komunitas dasar | Program rujukan pemain | Loyalty poin |
| Settlement | Laporan mingguan, transfer manual | Payout otomatis lewat PG | — |
| Lainnya | — | Rating dan ulasan venue | Turnamen, iklan venue |

## Kebutuhan fungsional MVP

Setiap fitur di bawah dianggap selesai kalau semua kriteria penerimaannya lolos diuji.

### F1. Cari venue dan lihat slot

Sebagai pemain, saya ingin melihat slot kosong semua venue di area saya untuk tanggal tertentu, supaya bisa langsung memilih tanpa chat.

- Halaman utama menampilkan daftar venue dengan foto, alamat, harga mulai, dan jarak (jika izin lokasi diberikan).
- Pemain memilih tanggal (hari ini sampai 14 hari ke depan) dan melihat grid slot per lapangan per jam.
- Status slot: tersedia, promo jam sepi (harga coret), sedang di-hold, terisi. Slot terisi tidak bisa diklik.
- Grid diperbarui otomatis tiap ±10 detik tanpa reload.

### F2. Booking dan hold slot

Sebagai pemain, saya ingin mengunci slot selama membayar, supaya tidak diambil orang lain.

- Pemain bisa memilih 1–4 jam berurutan di lapangan yang sama.
- Isian wajib: nama, nomor WA. Tanpa daftar akun, tanpa password.
- Setelah klik "Bayar", slot di-hold 15 menit. Kalau belum lunas, hold otomatis lepas.
- Dua pemain yang memilih slot sama di detik yang sama: hanya satu yang berhasil, yang lain melihat pesan "slot baru saja diambil".
- Ringkasan sebelum bayar: harga lapangan, diskon promo, biaya layanan Rp3.000, total.

### F3. Pembayaran QRIS

Pembayaran punya 2 opsi. Saat pilot dipakai **transfer manual** (QRIS statis atau rekening platform, pemain upload bukti, admin approve). **QRIS otomatis** lewat payment gateway dibangun paling akhir, lalu keduanya tersedia di checkout. Kriteria di bawah berlaku untuk QRIS otomatis.

Sebagai pemain, saya ingin bayar dengan scan QRIS dari aplikasi bank/e-wallet apa pun.

- Sistem membuat transaksi di payment gateway dan menampilkan QR beserta hitung mundur 15 menit.
- Status lunas hanya ditentukan dari webhook payment gateway yang tervalidasi signature, bukan dari halaman pemain.
- Webhook yang datang dua kali tidak membuat booking dobel (idempoten).
- Pembayaran yang masuk setelah hold habis dan slot sudah diambil orang lain: ditandai untuk refund penuh oleh admin.

### F4. Konfirmasi dan e-tiket

Sebagai pemain, saya ingin bukti booking yang bisa saya bagikan ke tim.

- Setelah lunas, pemain menerima WA berisi kode booking, venue, lapangan, tanggal, jam, dan link e-tiket.
- Halaman e-tiket bisa dibuka tanpa login lewat link unik dan menampilkan QR kode booking untuk dicek penjaga venue.
- Venue juga menerima notifikasi booking baru (WA ke nomor venue).
- Kalau WA gagal terkirim, e-tiket tetap tersedia di halaman sukses pembayaran.

### F5. Dashboard venue

Sebagai pengelola venue, saya ingin satu jadwal untuk booking online dan offline.

- Login dengan email dan password; satu venue bisa punya beberapa akun staf.
- Kalender harian/mingguan per lapangan, warna berbeda untuk online, offline, promo, dan blokir.
- Input booking offline (walk-in, telepon) dan blokir slot (perawatan, acara) dalam 2 klik. Slot itu langsung hilang dari tampilan pemain.
- Atur lapangan, jam buka, harga per jam, dan harga beda untuk jam peak/off-peak/akhir pekan.
- Cek kode booking dari e-tiket pemain (input atau scan) dan tandai "sudah datang".
- Ringkasan minggu berjalan: jumlah booking, pendapatan kotor, potongan, estimasi transfer.

### F6. Promo jam sepi

Sebagai pengelola venue, saya ingin memberi diskon di jam yang biasanya kosong.

- Venue membuat aturan promo: hari, rentang jam, lapangan, diskon persen atau nominal, periode berlaku.
- Slot promo diberi label di grid pemain dan muncul di bagian "Promo jam sepi hari ini" di halaman utama.
- Selama pilot fitur ini gratis; paket Rp50.000/bulan mulai berlaku di Fase 2.

### F7. Kode promo komunitas

Sebagai admin, saya ingin membagikan kode promo ke komunitas untuk akuisisi pemain.

- Admin membuat kode dengan nilai potongan, kuota, batas per nomor WA, dan masa berlaku.
- Potongan kode promo ditanggung platform (mengurangi biaya layanan/komisi), bukan venue.

### F8. Panel admin dan settlement

Sebagai admin, saya ingin mengelola venue dan membayar venue tiap minggu tanpa hitung manual.

- Tambah dan verifikasi venue beserta data rekening bank.
- Daftar semua transaksi dengan filter status dan venue; tombol tandai refund.
- Tiap Senin, sistem membuat laporan settlement per venue untuk periode Senin–Minggu sebelumnya: total booking, komisi, nilai transfer.
- Admin menandai settlement "sudah ditransfer" dan mengunggah bukti; venue melihat status yang sama di dashboard-nya.
- Ekspor laporan ke Excel/CSV.

## Aturan bisnis

Semua angka uang dihitung sistem, bukan manual, dan disimpan per transaksi supaya laporan settlement bisa ditelusuri.

**Komisi dan biaya**

- Biaya layanan pemain: Rp3.000 per booking (bukan per jam), dibayar pemain, masuk ke platform.
- Komisi platform: 5% dari harga lapangan setelah diskon promo jam sepi, hanya untuk **booking baru**.
- Diskon promo jam sepi ditanggung venue. Diskon kode promo komunitas ditanggung platform.
- Biaya payment gateway ditanggung platform dan tidak dibebankan ke pemain.

**Aturan "pelanggan lama" (komisi 0%)**

Booking ditentukan dari **sumber masuknya**, yang tercatat otomatis:

| Sumber booking | Contoh | Komisi |
| --- | --- | --- |
| Link atau QR akrilik milik venue | Pemain scan QR di meja kasir, atau klik link di bio Instagram venue | 0% |
| Booking offline yang diinput venue | Walk-in, telepon | 0%, tidak lewat pembayaran platform |
| Pencarian di platform | Halaman utama, promo jam sepi, kode promo komunitas | 5% |

Link venue menyimpan penanda sumber selama 30 hari di perangkat pemain. Biaya layanan Rp3.000 tetap berlaku untuk semua booking online.

**Contoh perhitungan (lapangan Rp80.000, booking baru)**

| Komponen | Nilai |
| --- | --- |
| Dibayar pemain | Rp83.000 (Rp80.000 + biaya layanan Rp3.000) |
| Komisi 5% | Rp4.000 |
| Ditransfer ke venue | Rp76.000 |
| Pendapatan kotor platform | Rp7.000 |

**Hold, pembatalan, dan refund**

- Hold slot 15 menit sejak pemain klik bayar.
- MVP belum ada pembatalan mandiri. Pemain menghubungi admin lewat WA.
- Dibatalkan pemain ≥ 24 jam sebelum main: harga lapangan dikembalikan, biaya layanan tidak.
- Dibatalkan pemain < 24 jam sebelum main: tidak ada refund.
- Dibatalkan venue (lapangan rusak, dll.): refund 100% termasuk biaya layanan.
- Pembayaran telat setelah slot diambil orang lain: refund 100%.

**Settlement**

- Periode Senin 00.00 – Minggu 23.59 WIB, berdasarkan tanggal main (bukan tanggal bayar).
- Laporan terbit Senin, transfer ke rekening venue paling lambat Rabu.
- Booking yang di-refund tidak masuk settlement.

## Arahan desain

Pemain dan venue harus melihat satu identitas visual yang sama. Dashboard Filament dibangun ulang tampilannya dengan tema sendiri, sehingga tidak terlihat seperti panel admin bawaan.

**Identitas visual**

| Elemen | Pilihan |
| --- | --- |
| Warna utama | Hijau lapangan tua (#0E5E3A) untuk aksi utama dan header |
| Warna aksen | Oranye sore (#F2994A) khusus untuk promo jam sepi dan badge penting |
| Netral | Off-white (#F7F6F2) sebagai latar, abu hangat untuk teks kedua; bukan abu kebiruan bawaan |
| Tipografi | Plus Jakarta Sans (judul dan angka), Inter (teks isi) |
| Bentuk | Sudut 12–16 px, kartu tanpa bayangan tebal, garis tipis 1 px |
| Ikon | Satu set ikon garis (Phosphor atau Lucide), ditambah ikon cabang olahraga buatan sendiri |

**Tema terang dan gelap**

- Tema terang menjadi bawaan untuk aplikasi pemain dan dashboard Filament.
- Ada tombol ganti tema terang/gelap di header (pemain) dan di menu profil (dashboard). Pilihan disimpan di perangkat dan dipakai lagi saat kunjungan berikutnya.
- Setiap warna punya pasangan versi gelap (latar hijau-hitam, teks off-white, oranye tetap sebagai aksen) dan kontras teks minimal WCAG AA di kedua tema.
- Tema Filament memakai token warna yang sama dengan PWA, jadi mode gelapnya ikut tema custom, bukan gelap bawaan Filament.

**Aplikasi pemain (PWA)**

- Mobile-first, lebar desain 375 px; navigasi bawah: Beranda, Booking Saya, Promo.
- Grid slot bergaya "papan jadwal": jam di sumbu kiri, lapangan sebagai kolom, slot promo bertanda oranye.
- E-tiket dibuat seperti tiket fisik (sobekan, QR besar) agar enak di-screenshot dan dibagikan ke grup.
- Bisa dipasang di layar utama HP (manifest + ikon + splash screen).

**Dashboard venue di Filament: tidak boleh terasa template**

- Pakai **custom theme Filament** (Tailwind) dengan warna, font, radius, dan spasi dari tabel di atas. Ubah juga warna sidebar, topbar, tombol, badge, dan tabel bawaan.
- **Halaman Jadwal** adalah halaman utama venue dan dibuat sebagai custom page (Livewire + Blade), bukan tabel CRUD: tampilan papan jadwal per lapangan, klik slot kosong untuk input booking offline atau blokir.
- **Beranda venue** pakai widget custom: kartu "Hari ini" (jumlah booking, jam kosong tersisa), grafik okupansi 7 hari, dan kartu settlement minggu ini. Bukan widget statistik bawaan.
- Halaman login dan sidebar memakai logo, ilustrasi, dan nama "Suroboyo Sport Mitra".
- Navigasi dibatasi 5 menu: Jadwal, Booking, Promo, Lapangan & Harga, Settlement. Menu teknis hanya untuk admin.
- Responsif di HP, karena penjaga venue sering cek jadwal dari HP.
- Panel admin internal boleh lebih standar, tetapi tetap memakai tema yang sama.

**Langkah desain**

1. Buat moodboard dan style guide singkat di Figma (warna, font, komponen dasar).
2. Wireframe 8 layar inti: beranda pemain, detail venue + grid slot, checkout, pembayaran QRIS, e-tiket, jadwal venue, beranda venue, settlement.
3. Uji klik dengan 3 pemain dan 2 penjaga venue sebelum coding halaman tersebut.

## Tech stack dan arsitektur

Satu aplikasi Laravel monolit di satu VPS sudah cukup untuk MVP dan masih masuk anggaran Rp150.000/bulan. Tidak perlu memisah backend dan frontend.

_[Diagram: arsitektur MVP · 1 VPS, 2 layanan luar — lihat PRD asli]_

Semua halaman dilayani satu aplikasi Laravel; status lunas hanya datang dari webhook payment gateway, dan semua pekerjaan lambat (WA, lepas hold, laporan) berjalan di queue.

| Lapisan | Pilihan | Alasan |
| --- | --- | --- |
| Backend | Laravel 12, PHP 8.3 | Sudah dikuasai tim |
| Frontend pemain | Blade + Livewire 3 + Tailwind CSS, PWA (manifest + service worker) | Satu codebase, interaktif tanpa SPA terpisah |
| Dashboard venue & admin | Filament v4 dengan custom theme | CRUD, form, tabel siap pakai; tampilan diganti total |
| Database | MySQL 8 | Sesuai BMC, mendukung transaksi dan row lock |
| Queue & jadwal | Laravel Queue (driver database) + Scheduler via cron | Tanpa Redis, hemat RAM |
| Pembayaran | Midtrans atau Xendit (QRIS + webhook) | Berizin, dokumentasi lengkap |
| WhatsApp | Gateway WA murah dengan nomor khusus | Murah untuk pilot; pindah ke API resmi saat volume naik |
| Server | VPS 2 GB, Ubuntu, Nginx, PHP-FPM, SSL Let's Encrypt | Sesuai biaya tetap BMC |
| Lainnya | Backup harian ke cloud storage, Sentry gratis untuk error, GitHub untuk kode | Murah dan cukup |

**Pencegahan double booking**

- Setiap jam yang dipesan disimpan sebagai baris di tabel `booking_slots` dengan unique key (`court_id`, `date`, `start_time`).
- Membuat booking dilakukan dalam satu transaksi database; insert kedua untuk slot yang sama otomatis ditolak oleh unique key.
- Slot yang hold-nya habis dihapus scheduler tiap menit, sehingga bisa dipesan lagi.

**Model data inti**

| Tabel | Isi utama |
| --- | --- |
| `venues` | nama, alamat, koordinat, foto, rekening bank, slug link venue |
| `courts` | venue, nama lapangan, cabang olahraga |
| `operating_hours` | lapangan, hari, jam buka, jam tutup |
| `price_rules` | lapangan, hari, rentang jam, harga per jam |
| `promos` | venue, lapangan, hari, rentang jam, diskon, periode |
| `bookings` | kode, nama dan WA pemain, sumber (venue_link / platform / offline), status, total, komisi, biaya layanan |
| `booking_slots` | booking, lapangan, tanggal, jam mulai (unique) |
| `payments` | booking, ID transaksi gateway, status, payload webhook |
| `promo_codes` | kode, potongan, kuota, batas per WA, masa berlaku |
| `settlements` | venue, periode, total, komisi, nilai transfer, status, bukti |
| `users` | admin dan staf venue, peran |

## Kebutuhan non-fungsional, risiko, dan jadwal

MVP bisa dibangun tim 3–4 orang dalam ±10 minggu, lalu pilot 4 minggu dengan venue mitra pertama.

**Kebutuhan non-fungsional**

- Halaman grid slot terbuka < 3 detik di koneksi 4G.
- Data pemain (nama, nomor WA) hanya dilihat venue terkait dan admin; seluruh situs memakai HTTPS.
- Webhook pembayaran wajib cek signature; kunci API disimpan di `.env`, tidak masuk GitHub.
- Backup database harian, disimpan minimal 7 hari.
- Semua waktu memakai zona WIB.

**Risiko dan mitigasi**

| Risiko | Dampak | Mitigasi |
| --- | --- | --- |
| Menampung dana pemain di rekening platform butuh izin | Bisa melanggar aturan BI | Pakai fitur sub-akun/split payment dari payment gateway; konsultasikan ke PG sebelum go-live |
| Venue tetap terima booking manual tanpa input ke dashboard | Double booking | Input offline dibuat 2 klik; latih penjaga venue; cek jadwal mingguan bersama |
| Nomor WA gateway tidak resmi diblokir | Konfirmasi tidak terkirim | E-tiket tetap di halaman sukses; siapkan nomor cadangan |
| Pemain langsung kontak venue setelah tahu lokasinya | Komisi hilang | Nilai tambah platform: promo jam sepi, kode promo, bukti booking |
| Anggota tim sibuk kuliah | Jadwal mundur | Scope MVP dikunci; fitur baru masuk Fase 2 |

**Rencana kerja (perkiraan)**

| Minggu | Kegiatan |
| --- | --- |
| 1–2 | Style guide, wireframe, setup repo, server, dan akun payment gateway sandbox |
| 3–4 | Data venue/lapangan/harga, grid slot, booking + hold |
| 5–6 | Pembayaran QRIS, webhook, e-tiket, notifikasi WA |
| 7–8 | Dashboard venue custom (jadwal, booking offline, promo) |
| 9 | Panel admin, kode promo, laporan settlement |
| 10 | Uji coba internal, perbaikan bug, onboarding venue pertama |
| 11–14 | Pilot dengan venue mitra, evaluasi metrik |

**Pertanyaan terbuka**

- Cabang olahraga dan area pertama yang dipilih?
- Midtrans atau Xendit, dan didaftarkan atas nama pribadi atau badan usaha?
- Berapa venue yang sudah bersedia ikut pilot?
- Gateway WA mana yang dipakai untuk pilot?

**Sumber**

- [Biaya QRIS Midtrans (MDR 0,7% merchant reguler)](https://docs.midtrans.com/docs/what-is-the-applicable-transaction-fee-for-qris)
- [MDR QRIS 0% mulai 1 Oktober 2026](https://www.metrotvnews.com/read/kM6C4njO-mdr-qris-gratis-mulai-1-oktober-2026-ini-batas-transaksinya)
- BMC Kelompok 7 Suroboyo Sport (dokumen tim)
