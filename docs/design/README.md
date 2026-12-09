# Desain UI Suroboyo Sport

Desain lengkap berupa canvas interaktif (bisa ganti tema terang/gelap), linknya ada di workspace tim.

Token warna, font, dan spasi untuk dipakai di kode ada di [`docs/token.md`](../token.md).

## Arah visual

- Terinspirasi gaya monad.xyz: aksen ungu ala Monad `#836EF9` dan label huruf mono. Tidak memakai logo atau nama mereka.
- **Tema terang jadi default**, ada tombol matahari/bulan untuk ganti ke tema gelap. Pilihan disimpan di perangkat.
- Font: Space Grotesk (judul), Inter (teks), JetBrains Mono (label).
- Arti warna di grid slot: **cyan** = slot kosong, **oranye** = promo jam sepi, **coret** = sudah dibooking.
- Dashboard mitra memakai Filament 5 yang di-custom total supaya tidak terlihat seperti template bawaan.

## Layar

| No | Layar | File sumber | Ukuran |
| --- | --- | --- | --- |
| 01 | Beranda + pencarian (gaya marketplace) | [Main.dc.html](screens/Main.dc.html) | 390 × 1440 |
| 02 | Daftar venue dengan slot real-time | [Venues.dc.html](screens/Venues.dc.html) | 390 × 1080 |
| 03 | Detail venue + pilih slot | [Detail.dc.html](screens/Detail.dc.html) | 390 × 1040 |
| 04 | Checkout | [Checkout.dc.html](screens/Checkout.dc.html) | 390 × 980 |
| 05 | Detail booking (konfirmasi + WhatsApp) | [Confirm.dc.html](screens/Confirm.dc.html) | 390 × 880 |
| 06 | Dashboard mitra venue (desktop) | [Dashboard.dc.html](screens/Dashboard.dc.html) | 1440 × 1180 |
| 07 | Dashboard mitra versi HP | [DashboardMobile.dc.html](screens/DashboardMobile.dc.html) | 390 × 1360 |

File di `screens/` adalah sumber canvas desain (HTML + CSS inline dengan variabel tema `.th-light` / `.th-dark`). Pakai sebagai acuan markup, warna, dan jarak saat membuat Blade/Livewire. File ini tidak bisa dibuka langsung di browser karena butuh viewer canvas; untuk melihat tampilannya, buka canvas desain di workspace tim.

Catatan: layar Checkout di desain masih menampilkan QRIS otomatis. Sesuai [tahapan](../tahapan.md), versi awal memakai transfer manual + upload bukti, dan QRIS otomatis ditambahkan di Tahap 8 sebagai opsi kedua.
