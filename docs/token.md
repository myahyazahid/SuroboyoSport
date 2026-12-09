# Design Token — Suroboyo Sport

Token desain untuk PWA pemain dan dashboard mitra venue. Sumber visual: canvas desain UI
(Beranda, Daftar venue, Detail + slot, Checkout QRIS, Detail booking, Dashboard mitra desktop & HP).

- **Tema default: terang.** Pengguna bisa switch ke gelap; simpan pilihan di `localStorage`
  (key `ss-theme`, nilai `terang` | `gelap`) dan pasang class `th-light` / `th-dark` di `<html>`.
- Semua warna dipakai lewat CSS variable, jangan hardcode hex di komponen.
- Gaya: violet + label huruf mono, kartu bersih, sudut membulat. Terinspirasi monad.xyz tanpa
  memakai logo/nama mereka.

---

## 1. Warna

### 1.1 Brand (sama di dua tema)

| Token | Hex | Pakai untuk |
|---|---|---|
| `--brand` | `#836EF9` | Tombol utama, tab aktif, header beranda, toggle aktif, slot dipilih |
| `--brand-hover` | `#6A55E8` | Hover/pressed tombol utama |
| `--brand-border` | `#B4A6FC` | Border slot yang dipilih |
| `--on-brand` | `#FFFFFF` | Teks/ikon di atas `--brand` |
| `--lavender` | `#DCD5FF` | Kartu highlight (rujukan, paket promo mitra) |
| `--on-lavender` | `#140E2E` | Teks di atas `--lavender` |
| `--badge-promo` | `#FFB347` | Badge diskon (`-30%`), titik notifikasi |
| `--on-badge-promo` | `#1A1206` | Teks di atas `--badge-promo` |

### 1.2 Semantik per tema

| Token | Terang (default) | Gelap | Pakai untuk |
|---|---|---|---|
| `--bg` | `#F7F5FF` | `#0E0A1F` | Latar halaman |
| `--surface` | `#FFFFFF` | `#19132F` | Kartu, input |
| `--bar` | `#FFFFFF` | `#140F2A` | Header, bottom bar, bottom nav |
| `--surface2` | `#ECE8FF` | `#231B42` | Menu aktif, info box ringan |
| `--line` | `#E4DFF5` | `#2C2450` | Border kartu, divider |
| `--line2` | `#D3CCEB` | `#3A3166` | Border tombol sekunder, garis putus-putus |
| `--text` | `#140E2E` | `#F5F3FF` | Teks utama |
| `--muted` | `#5E5682` | `#A79FC9` | Teks sekunder, label |
| `--muted2` | `#8A82AD` | `#8F87B5` | Placeholder, harga dicoret, slot terisi |
| `--soft` | `#4C3BB0` | `#DCD5FF` | Link, chip tidak aktif |
| `--label` | `#6A55E8` | `#B7ADFF` | Eyebrow label mono, ikon aksen, harga |
| `--off` | `#EEEBF6` | `#1C1736` | Latar slot terisi |
| `--star` | `#A86F00` | `#FFD27A` | Rating |

### 1.3 Status slot & transaksi

| Status | Latar | Border | Teks | Catatan |
|---|---|---|---|---|
| Slot kosong | `--freeBg` `#E6F7FC` / `#12202A` | `--freeLine` `#6CC3DB` / `#2E6275` | `--freeText` `#0B5C73` / `#BFEFFF` | Titik live: `--cyan` `#08708C` / `#7FE0FF` |
| Promo jam sepi | `--promoBg` `#FFF1DD` / `#2A1F0E` | `--promoLine` `#F2C48A` / `#5A4220` | `--promoText` `#8A4B00` / `#FFD9A0` | Angka diskon: `--promo` `#B35F00` / `#FFB347` |
| Slot terisi | `--off` | – | `--muted2` + `line-through` | Tombol `disabled` |
| Slot dipilih | `--brand` | `--brand-border` | `--on-brand` | |
| Sukses / Lunas / 0% | `--okBg` `#DDF5E6` / `#10301F` | – | `--ok` `#137A43` / `#8DF0B4` | |
| WhatsApp | `--waBg` `#E9F8EE` / `#0F2A1E` | `--waLine` `#A8DDBC` / `#1D4D36` | `--ok` | |
| Booking manual (mitra) | `--manual` `#B9B0DB` / `#4A4170` | – | `--manualText` `#1E1840` / `#E4E0FF` | Di grid jadwal dashboard |

Label komisi di dashboard: **Baru · 5%** pakai gaya promo, **Lama · 0%** pakai gaya sukses.

### 1.4 Warna thumbnail lapangan (placeholder sebelum ada foto)

`#1F7A5A` futsal, `#2F5DA8` badminton, `#7A4E1F` padel, `#2D6A8F` mini soccer, `#5B3FA8` lain-lain.
Garis lapangan: `rgba(255,255,255,0.5)`, tebal 2px.

---

## 2. Tipografi

Google Fonts: `Space Grotesk` (500/600/700), `Inter` (400/500/600/700), `JetBrains Mono` (500).

| Token | Font | Ukuran / line-height | Berat | Pakai untuk |
|---|---|---|---|---|
| `display` | Space Grotesk | 32/1.05, `-0.03em` | 600 | Judul dashboard desktop |
| `h1` | Space Grotesk | 22–28/1.1, `-0.02em` | 600 | Judul layar HP, nama venue |
| `h2` | Space Grotesk | 18–20/1.2 | 600 | Judul section |
| `price` | Space Grotesk | 15–26 | 700 | Harga, total, angka KPI |
| `body` | Inter | 14/1.5 | 400–500 | Teks umum |
| `body-sm` | Inter | 13/1.45 | 400–600 | Kartu, list |
| `caption` | Inter | 11–12/1.4 | 400–600 | Keterangan, label nav |
| `eyebrow` | JetBrains Mono | 11, uppercase, `0.08–0.1em` | 500 | Label kecil di atas judul (`BOOKING LAPANGAN`, tanpa awalan `//`) |
| `mono` | JetBrains Mono | 12–20, `0.04–0.06em` | 500 | Kode booking, kode promo, jam slot, timer |

Ukuran teks minimum 11px. Kontras teks minimal 4.5:1 di dua tema.

---

## 3. Spasi, radius, ukuran

| Token | Nilai |
|---|---|
| Skala spasi | `4, 6, 8, 10, 12, 14, 16, 20, 24, 28, 32` px |
| Padding layar HP | `16px` (layar daftar/beranda), `20px` (detail/checkout) |
| Padding kartu | `14–16px` |
| Gap antar kartu | `10–16px` |
| `radius-xs` | `6px` (tag, sel jadwal) |
| `radius-sm` | `10px` (tombol kecil, thumbnail) |
| `radius-md` | `12px` (input, tombol, slot) |
| `radius-lg` | `16px` (kartu, banner) |
| `radius-xl` | `20px` (kartu besar, QRIS) |
| `radius-pill` | `999px` (chip, badge, toggle) |
| Target sentuh minimum | `44px` |
| Tinggi input | `48px` |
| Tinggi tombol utama | `48–52px` |
| Bottom nav | `68px`, 5 item |
| Lebar acuan HP | `390px` |
| Breakpoint dashboard | `< 760px`: menu samping jadi tab horizontal yang bisa digeser |

Border selalu `1px solid var(--line)`; garis pemisah rincian harga `1px dashed var(--line2)`.
Hindari shadow tebal; elevasi cukup lewat border + `--surface`.

---

## 4. Komponen kunci

- **Tombol utama**: `--brand`, teks `--on-brand`, radius 12–14, tinggi 48–52, Space Grotesk 600 16px.
- **Tombol sekunder**: transparan, border `--line2`, teks `--text`.
- **Chip filter**: pill 36px; aktif = latar `--text` teks `--bg`; tidak aktif = border `--line2` teks `--soft`.
- **Toggle**: 48×28, knob 22px putih; aktif `--brand`, mati `--line2`.
- **Slot jam**: tinggi 52px, grid 3 kolom (HP); isi jam (mono 13) + catatan (11).
- **Badge diskon**: `--badge-promo` + `--on-badge-promo`, mono/bold 11px.
- **Kartu tiket booking**: jam besar (Space Grotesk 26/700), QR check-in, kode booking + tombol Salin.
- **Ikon**: SVG garis (stroke 1.8–2px), tanpa emoji.

---

## 5. Implementasi

### 5.1 CSS variable (`resources/css/tokens.css`)

```css
:root, .th-light {
  --brand:#836EF9; --brand-hover:#6A55E8; --brand-border:#B4A6FC; --on-brand:#FFFFFF;
  --lavender:#DCD5FF; --on-lavender:#140E2E; --badge-promo:#FFB347; --on-badge-promo:#1A1206;
  --bg:#F7F5FF; --surface:#FFFFFF; --bar:#FFFFFF; --surface2:#ECE8FF;
  --line:#E4DFF5; --line2:#D3CCEB;
  --text:#140E2E; --muted:#5E5682; --muted2:#8A82AD; --soft:#4C3BB0; --label:#6A55E8; --off:#EEEBF6;
  --freeBg:#E6F7FC; --freeLine:#6CC3DB; --freeText:#0B5C73; --cyan:#08708C;
  --promoBg:#FFF1DD; --promoLine:#F2C48A; --promoText:#8A4B00; --promo:#B35F00;
  --ok:#137A43; --okBg:#DDF5E6; --waBg:#E9F8EE; --waLine:#A8DDBC;
  --manual:#B9B0DB; --manualText:#1E1840; --star:#A86F00;
}
.th-dark {
  --bg:#0E0A1F; --surface:#19132F; --bar:#140F2A; --surface2:#231B42;
  --line:#2C2450; --line2:#3A3166;
  --text:#F5F3FF; --muted:#A79FC9; --muted2:#8F87B5; --soft:#DCD5FF; --label:#B7ADFF; --off:#1C1736;
  --freeBg:#12202A; --freeLine:#2E6275; --freeText:#BFEFFF; --cyan:#7FE0FF;
  --promoBg:#2A1F0E; --promoLine:#5A4220; --promoText:#FFD9A0; --promo:#FFB347;
  --ok:#8DF0B4; --okBg:#10301F; --waBg:#0F2A1E; --waLine:#1D4D36;
  --manual:#4A4170; --manualText:#E4E0FF; --star:#FFD27A;
}
```

### 5.2 Tailwind v4 (`resources/css/app.css`)

```css
@import "tailwindcss";
@import "./tokens.css";
@custom-variant dark (&:where(.th-dark, .th-dark *));

@theme inline {
  --color-brand: var(--brand);
  --color-bg: var(--bg);
  --color-surface: var(--surface);
  --color-surface2: var(--surface2);
  --color-line: var(--line);
  --color-ink: var(--text);
  --color-muted: var(--muted);
  --color-label: var(--label);
  --color-free: var(--freeText);
  --color-promo: var(--promo);
  --color-ok: var(--ok);
  --font-display: "Space Grotesk", sans-serif;
  --font-sans: "Inter", sans-serif;
  --font-mono: "JetBrains Mono", monospace;
  --radius-md: 12px;
  --radius-lg: 16px;
  --radius-xl: 20px;
}
```

### 5.3 Switch tema

```js
const root = document.documentElement;
const saved = localStorage.getItem('ss-theme') ?? 'terang'; // default terang
root.classList.toggle('th-dark', saved === 'gelap');
root.classList.toggle('th-light', saved !== 'gelap');

function toggleTheme() {
  const next = root.classList.contains('th-dark') ? 'terang' : 'gelap';
  localStorage.setItem('ss-theme', next);
  root.classList.toggle('th-dark', next === 'gelap');
  root.classList.toggle('th-light', next !== 'gelap');
}
```

Pasang script inisialisasi di `<head>` sebelum CSS dirender supaya tidak berkedip.
Untuk dashboard Filament, petakan `--brand` ke warna primary panel dan pakai token yang sama.
