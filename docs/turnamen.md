# Rencana Fitur Turnamen — Suroboyo Sport

Status: rencana, belum ada kode. Disusun 10 Desember 2026 dari diskusi dengan yahya.

## Keputusan yang sudah diambil

| Hal | Keputusan |
| --- | --- |
| Penyelenggara | Mitra venue **dan** komunitas/EO (peran baru "Penyelenggara") |
| Format pertandingan | Bisa diatur per turnamen (dinamis) |
| Jenis peserta | Bisa diatur per turnamen (dinamis) |
| Komisi platform | 5% dari biaya pendaftaran |
| Pintu masuk pemain | Dari Beranda (tidak menambah tab di menu bawah) |
| Pencairan uang daftar | Ditahan sampai turnamen selesai |

## Masih perlu dijawab

1. **Uang daftar turnamen EO dicairkan ke siapa?** Usulan: venue memasang harga sewa lapangan untuk turnamen, sewa itu dibayar ke venue dari uang daftar, sisanya ke EO. Turnamen milik venue sendiri: semua ke venue.
2. **Fee layanan pemain Rp3.000 ikut berlaku?** Usulan: bisa diatur admin, default Rp3.000 per pendaftaran (per tim / per orang).
3. **Daftar wajib punya akun?** Usulan: wajib masuk (Google) + nomor WA terverifikasi, supaya kapten bisa melihat status tim dan bagan dari halaman Booking/Saya.

Kalau tidak ada keberatan, rencana di bawah memakai usulan ini.

---

## Pengaturan dinamis per turnamen

**Jenis peserta**
- Tim (futsal, mini soccer): jumlah pemain min–maks, misal 5–10
- Ganda (badminton/padel ganda): 2 orang
- Perorangan (badminton tunggal): 1 orang

**Format**
- Sistem gugur (single elimination), opsional perebutan juara 3
- Fase grup + gugur: jumlah grup, lolos berapa per grup
- Setengah kompetisi (round robin) untuk peserta sedikit

**Lainnya:** kuota peserta, biaya daftar, periode pendaftaran, tanggal & jam main, lapangan yang dipakai, hadiah, aturan, poster, cabang olahraga, persetujuan peserta manual atau otomatis setelah bayar.

---

## Alur utama

1. **Penyelenggara (EO) daftar** → isi data komunitas, nomor WA, rekening → admin verifikasi.
2. **Buat turnamen** (EO atau mitra) → pilih venue mitra, lapangan, tanggal/jam.
3. **Persetujuan venue** (khusus EO) → mitra setuju + pasang harga sewa → lapangan otomatis terblokir di Jadwal mitra.
4. **Persetujuan admin** → turnamen tayang di Beranda pemain.
5. **Pendaftaran** → pemain isi tim/anggota → bayar (QRIS otomatis atau transfer manual, alur sama dengan booking) → WA konfirmasi via GOWA.
6. **Pendaftaran tutup** → penyelenggara generate bagan/grup otomatis (bisa acak atau unggulan manual) → WA jadwal ke kapten.
7. **Hari H** → penyelenggara input skor, pemenang otomatis maju di bagan, halaman publik ikut update.
8. **Selesai** → admin cairkan uang: total daftar − komisi 5% → sewa ke venue, sisa ke EO.
9. **Batal** → semua peserta lunas ditandai refund, lapangan dilepas, WA pemberitahuan.

---

## Layar

**Pemain (tema terang, aksen #836EF9)**
- Beranda: seksi "Turnamen" (kartu geser) + tombol "Lihat semua"
- `/turnamen`: daftar, filter cabang & status (buka pendaftaran / berlangsung / selesai)
- `/turnamen/{slug}`: poster, info, hadiah, aturan, sisa kuota, tombol Daftar
- Form pendaftaran + checkout pembayaran
- Bagan / klasemen / jadwal pertandingan (publik, bisa dibagikan)
- Halaman Booking: tab atau kartu "Turnamen saya"

**Penyelenggara (panel baru `/penyelenggara`, gaya sama dengan panel mitra)**
- Beranda: turnamen aktif, jumlah pendaftar, uang terkumpul
- Turnamen: buat/ubah, status persetujuan
- Peserta: daftar, setujui/tolak, ekspor CSV
- Bagan & skor: generate, atur jadwal & lapangan, input skor
- Pencairan: status dan bukti transfer

**Mitra (panel `/mitra`, tambahan)**
- Menu Turnamen: permintaan dari EO (setuju/tolak, harga sewa) + turnamen milik venue sendiri (fitur sama dengan panel penyelenggara)
- Jadwal: slot turnamen tampil dengan warna/label khusus

**Admin (panel `/admin`, tambahan)**
- Verifikasi penyelenggara
- Antrean persetujuan turnamen, tandai unggulan
- Pembayaran pendaftaran masuk antrean verifikasi yang sama
- Pencairan turnamen + refund

---

## Sketsa data

- `users.role` tambah `organizer`; tabel `organizers` (nama komunitas, WA, rekening, status verifikasi)
- `tournaments`: penyelenggara (venue / organizer), venue, cabang, judul, slug, poster, deskripsi, aturan, hadiah, jenis peserta, min/maks anggota, kuota, format + pengaturan format (json), biaya daftar, periode daftar, status, unggulan, harga sewa venue
- `tournament_schedules`: lapangan + tanggal + jam → membuat booking `blocked` di lapangan itu (pakai mekanisme blokir yang sudah ada, anti bentrok tetap jalan)
- `tournament_registrations`: turnamen, user kapten, nama tim, anggota (json), status, nominal, kode
- `payments`: dibuat polymorphic (booking **atau** pendaftaran turnamen) supaya QRIS, transfer manual, webhook, dan antrean admin dipakai ulang
- `tournament_matches`: babak, grup, urutan, peserta A/B, skor, pemenang, lapangan, jadwal, match berikutnya
- `tournament_payouts`: per turnamen, porsi venue, porsi EO, komisi, status transfer, bukti

Status turnamen: `draft` → `menunggu_venue` → `menunggu_admin` → `buka` → `tutup_daftar` → `berlangsung` → `selesai` / `batal`.

---

## Tahapan pengerjaan

| Tahap | Isi | Perkiraan |
| --- | --- | --- |
| T1 | Peran penyelenggara + verifikasi admin, tabel turnamen, buat turnamen, persetujuan venue & admin, blokir lapangan | 1–2 minggu |
| T2 | Halaman pemain (Beranda, daftar, detail), pendaftaran, payments polymorphic, bayar QRIS/manual, WA | 1–2 minggu |
| T3 | Generate bagan/grup/round robin, jadwal pertandingan, input skor, halaman bagan publik | 2 minggu |
| T4 | Pencairan setelah selesai, pembatalan & refund, laporan + ekspor CSV | 1 minggu |

Setelah T2 turnamen sudah bisa dibuka pendaftarannya (bagan bisa dikerjakan manual dulu). Branch: `feat/turnamen` bertahap, PR ke `dev` dibuat yahya.

## Nanti (setelah v1)

Slot sponsor di halaman turnamen, biaya pasang "turnamen unggulan", statistik tim/pemain, liga musiman, live skor real-time.
