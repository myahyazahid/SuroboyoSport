# Tahapan Pengerjaan Suroboyo Sport (MVP)

Dokumen ini membagi pengerjaan MVP menjadi 8 tahap. Pembayaran dimulai dengan **cara manual (transfer/QRIS statis + upload bukti, lalu di-approve admin)**. **QRIS otomatis lewat payment gateway dikerjakan paling akhir**, dan setelah selesai keduanya tetap tersedia sebagai **2 opsi pembayaran**.

Acuan lengkap: [PRD Suroboyo Sport — MVP](PRD.md)

Perkiraan waktu dihitung untuk tim 3–4 orang yang sambil kuliah.

---

## Ringkasan

| Tahap | Isi | Perkiraan |
| --- | --- | --- |
| 0 | Persiapan & desain | 1–2 minggu |
| 1 | Fondasi project & tema | 1 minggu |
| 2 | Data venue, lapangan, harga | 1 minggu |
| 3 | Grid slot & booking (anti double booking) | 1–2 minggu |
| 4 | Pembayaran manual + approve admin | 1 minggu |
| 5 | Konfirmasi WA & e-tiket | 1 minggu |
| 6 | Dashboard venue custom & promo jam sepi | 2 minggu |
| 7 | Panel admin, kode promo, settlement → **siap pilot** | 1 minggu |
| 8 | QRIS otomatis via payment gateway (opsi ke-2) | 1–2 minggu |

Pilot dengan venue bisa dimulai setelah Tahap 7, tanpa menunggu QRIS otomatis.

---

## Tahap 0 — Persiapan & desain

- [ ] Tentukan 1 cabang olahraga + 1 area untuk pilot
- [ ] Kumpulkan data 3–5 venue calon mitra (lapangan, jam buka, harga, rekening): format di [pilot/](pilot/README.md)
- [x] Moodboard + style guide (warna, font, komponen), versi tema terang dan gelap: lihat [design](design/README.md) dan [token](token.md)
- [ ] Wireframe 8 layar inti: beranda pemain, detail venue + grid slot, checkout, pembayaran, e-tiket, jadwal venue, beranda venue, settlement
- [ ] Uji klik wireframe dengan 3 pemain dan 2 penjaga venue
- [ ] Siapkan rekening/QRIS statis untuk pembayaran manual

**Selesai kalau:** desain 8 layar disetujui tim dan venue pilot sudah konfirmasi ikut.

## Tahap 1 — Fondasi project & tema

- [x] Install Laravel 13, Livewire 4, Tailwind, Filament 5
- [x] Setup repo GitHub, branch `main` + `dev`, `.env.example`
- [x] Buat custom theme Filament + layout PWA dengan token warna yang sama
- [x] Tema terang sebagai default, tombol ganti terang/gelap, pilihan tersimpan di perangkat
- [x] Auth admin & staf venue (peran: admin, venue)
- [x] Manifest PWA + ikon + service worker dasar
- [ ] Sewa VPS, deploy versi kosong dengan domain + SSL

**Selesai kalau:** halaman kosong pemain dan login dashboard sudah online di domain, tema terang/gelap jalan.

## Tahap 2 — Data venue, lapangan, harga

- [x] Migrasi tabel: `venues`, `courts`, `operating_hours`, `price_rules`, `users`
- [x] Admin bisa tambah venue + akun staf venue
- [x] Venue bisa atur lapangan, jam buka, harga per jam (peak / off-peak / akhir pekan)
- [x] Halaman daftar venue + detail venue untuk pemain
- [x] Setiap venue punya link khusus (slug) untuk penanda pelanggan lama

**Selesai kalau:** data venue pilot sudah masuk dan tampil di halaman pemain.

## Tahap 3 — Grid slot & booking

- [x] Tabel `bookings` + `booking_slots` dengan unique key (`court_id`, `date`, `start_time`)
- [x] Grid slot per tanggal (14 hari ke depan), refresh otomatis ±10 detik
- [x] Pilih 1–4 jam berurutan, isi nama + nomor WA (tanpa akun)
- [x] Hold slot saat checkout; scheduler melepas hold yang kedaluwarsa
- [x] Catat sumber booking: `venue_link` / `platform` / `offline`
- [x] Hitung otomatis: harga, diskon, biaya layanan Rp3.000, komisi 5% atau 0%
- [x] Uji double booking: 2 browser booking slot sama di saat bersamaan, hanya 1 yang berhasil

**Selesai kalau:** booking bisa dibuat sampai status "menunggu pembayaran" dan tidak pernah bentrok.

## Tahap 4 — Pembayaran manual + approve admin

Opsi pembayaran pertama, dipakai saat pilot.

- [x] Halaman pembayaran menampilkan QRIS statis / nomor rekening platform + total yang harus dibayar
- [x] Nominal unik (misal +3 digit acak) supaya admin mudah mencocokkan transfer
- [x] Pemain upload bukti transfer
- [x] Status booking: `menunggu_pembayaran` → `menunggu_verifikasi` → `lunas` / `ditolak`
- [x] Hold diperpanjang selama status `menunggu_verifikasi` (misal maks. 60 menit) supaya slot tidak lepas saat menunggu admin
- [x] Admin melihat antrean verifikasi, cocokkan dengan mutasi rekening, klik **Approve** atau **Tolak** (dengan alasan)
- [x] Notifikasi ke admin setiap ada bukti baru (badge + lonceng notifikasi di panel admin, plus WA ke grup admin sejak Tahap 5)
- [x] Tabel `payments` dengan kolom `method` (`manual` / `gateway`) agar Tahap 8 tinggal menambah metode baru

**Selesai kalau:** booking bisa sampai lunas lewat approve admin, dan booking yang ditolak atau kedaluwarsa melepas slotnya.

## Tahap 5 — Konfirmasi WA & e-tiket

- [x] Integrasi gateway WA (nomor khusus) lewat queue: GOWA (go-whatsapp-web-multidevice) yang di-host sendiri, `WA_DRIVER=gowa`. Riwayat WA tersimpan di tabel `wa_messages`, gagal dicoba ulang 3x
- [x] WA ke pemain saat booking lunas: kode booking, venue, jam, link e-tiket
- [x] WA ke pemain kalau pembayaran ditolak (dengan alasan)
- [x] WA ke venue setiap ada booking baru (dikirim saat booking lunas, ke nomor WA venue)
- [x] Halaman e-tiket (link unik `/tiket/{token}`, tanpa login) + QR
- [x] Fallback: e-tiket tetap tampil di halaman booking walau WA gagal; admin bisa kirim ulang WA gagal dari detail booking
- [x] Tambahan dari Tahap 4: WA ke nomor/grup admin setiap ada bukti transfer baru (`WA_ADMIN_TARGET`)

**Selesai kalau:** setiap booking lunas menghasilkan WA + e-tiket yang bisa dicek penjaga venue.

## Tahap 6 — Dashboard venue custom & promo jam sepi

- [x] Halaman **Jadwal** custom (papan jadwal per lapangan), bukan tabel CRUD bawaan
- [x] Klik slot kosong → input booking offline atau blokir slot (bisa juga batalkan booking offline / buka blokir)
- [x] Cek kode booking (ketik kode atau tempel link e-tiket), tandai "sudah datang". Scan QR e-tiket pakai kamera HP membuka halaman tiket; kalau penjaga venue sedang login, ada tombol "Tandai sudah datang"
- [x] Beranda venue: kartu hari ini, grafik okupansi 7 hari, estimasi settlement
- [x] Menu dibatasi: Jadwal, Booking, Promo, Lapangan & Harga, Settlement (Pengaturan venue pindah ke menu akun)
- [x] Promo jam sepi: venue atur hari, jam, lapangan, diskon %, periode; tampil oranye di grid pemain. Diskon ditanggung venue, komisi dihitung setelah diskon, tidak berlaku untuk booking offline
- [x] Section "Promo jam sepi hari ini" di beranda pemain
- [x] Cek tampilan dashboard di HP dan di kedua tema

**Selesai kalau:** penjaga venue pilot bisa mengelola semua booking harian hanya dari dashboard.

## Tahap 7 — Panel admin, kode promo, settlement → siap pilot

- [x] Kode promo komunitas: potongan rupiah/persen (dengan batas maksimal), kuota, batas per nomor WA, masa berlaku. Diketik pemain di checkout; potongan ditanggung platform
- [x] Daftar semua transaksi + filter (status, venue, sumber, tanggal main, kode promo), tandai refund
- [x] Laporan settlement otomatis tiap Senin 01.00 (periode Senin–Minggu, berdasarkan tanggal main)
- [x] Admin tandai "sudah ditransfer" + upload bukti; venue melihat status & bukti yang sama, plus WA ke venue
- [x] Ekspor laporan ke CSV (dibuka langsung di Excel): transaksi dan settlement
- [x] Backup database harian (panduan deploy bagian 13), monitoring error lewat WA admin + uptime `/up`
- [x] Uji coba internal end-to-end (tes otomatis satu siklus penuh), perbaikan bug
- [ ] Onboarding + pelatihan venue pilot (materi: `docs/panduan-mitra.md`, pelaksanaan di lapangan)

**Selesai kalau:** satu siklus penuh berjalan: booking → bayar manual → approve → main → settlement → transfer ke venue.

**→ Mulai pilot di sini (±4 minggu), sambil mengerjakan Tahap 8.**

## Tahap 8 — QRIS otomatis via payment gateway (opsi ke-2)

Dikerjakan terakhir. Setelah selesai, pemain bisa memilih **2 opsi**: QRIS otomatis atau transfer manual.

- [ ] Pilih payment gateway, daftar akun, lengkapi KYC (kode sudah siap untuk **Midtrans**; driver lain bisa ditambah di `app/Services/Payments`)
- [ ] Tanyakan ke PG soal alur dana untuk marketplace (sub-akun / split payment) agar sesuai aturan
- [x] Integrasi: buat tagihan QRIS (Midtrans Core API), tampilkan QR + hitung mundur 15 menit. Lokal pakai `PAYMENT_GATEWAY=fake` + tombol simulasi
- [x] Endpoint webhook `/webhooks/payment/midtrans` dengan cek signature, idempoten (webhook ganda tidak membuat booking dobel). Cadangan: halaman booking cek status langsung ke gateway
- [x] Booking otomatis `lunas` dari webhook, lalu kirim WA + e-tiket seperti alur manual
- [x] Halaman checkout: pilihan metode **QRIS otomatis** (disarankan) atau **Transfer manual**; bisa pindah metode di halaman bayar. Gateway gangguan → otomatis jatuh ke transfer manual
- [x] Admin bisa menyalakan/mematikan tiap metode dari Pengaturan pembayaran (minimal satu aktif)
- [x] Pembayaran telat: slot dipasang lagi kalau masih kosong; kalau sudah diambil orang lain → status **Perlu refund** + WA ke pemain & admin. Bayar dobel → ditandai perlu dikembalikan
- [ ] Uji di sandbox, lalu go-live dengan transaksi kecil (langkah: `docs/deploy.md` bagian 16)

**Selesai kalau:** pembayaran QRIS otomatis lunas tanpa campur tangan admin, dan opsi manual tetap berjalan.

---

## Setelah MVP (Fase 2)

Akun pemain & riwayat, pengingat H-1, rating venue, program rujukan, paket promosi Rp50.000/bulan, payout otomatis, semua cabang olahraga dan seluruh Surabaya.
