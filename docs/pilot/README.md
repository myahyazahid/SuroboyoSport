# Tahap 0 — Persiapan pilot

Bagian Tahap 0 yang berupa kode dan desain sudah selesai (PRD, desain 7 layar, token, repo). Sisanya harus dikerjakan tim di lapangan. Checklist di bawah ini urut dari yang paling menentukan.

## Checklist tim

- [ ] **Tentukan 1 cabang olahraga + 1 area pilot.** Contoh: futsal di Surabaya Timur (Gubeng, Sukolilo, Mulyorejo). Ini menentukan venue mana yang didatangi dulu.
- [ ] **Datangi 3–5 venue calon mitra** dan minta mereka setuju ikut pilot 4 minggu (komisi 5% hanya untuk pelanggan baru, pelanggan lama 0%).
- [ ] **Isi data venue** memakai format tiga file CSV di folder ini. Salin dulu ke Google Sheets / Excel tim, lalu isi di sana. **Jangan commit data asli** (nama pemilik, nomor WA, rekening) ke repo.
  - [`venue.csv`](venue.csv): satu baris per venue, termasuk rekening untuk settlement.
  - [`lapangan.csv`](lapangan.csv): satu baris per lapangan, jam buka per hari (`HH:MM-HH:MM`, kosongkan kalau tutup).
  - [`harga.csv`](harga.csv): harga per jam per rentang waktu. `hari` diisi `senin-jumat`, `sabtu-minggu`, atau nama satu hari.
- [ ] **Siapkan rekening/QRIS statis platform** untuk pembayaran manual (Tahap 4). Simpan detailnya di catatan tim, bukan di repo.
- [ ] **Uji klik desain** dengan 3 pemain dan 2 penjaga venue. Catat bagian yang membingungkan.
- [ ] **Pilih gateway WA** untuk konfirmasi booking (Tahap 5).

Baris `CONTOH` di tiap CSV hanya contoh format dan dilewati saat impor.

## Impor ke database

Unduh ketiga sheet sebagai CSV ke satu folder di server (di luar repo), lalu jalankan:

```bash
php artisan pilot:import /path/ke/folder-csv
```

Perintah ini aman diulang: venue dicocokkan dari nama, lapangan dari nama per venue, dan harga lapangan diganti sesuai `harga.csv`. Kalau `email_staf` diisi, akun staf venue dibuat dan kata sandinya tampil sekali di terminal. Kirim ke penjaga venue lalu minta ganti.

## Selesai kalau

Venue pilot sudah konfirmasi ikut, datanya lengkap di tiga CSV, dan hasil uji klik sudah dicatat.
