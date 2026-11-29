# SIGAP — UI/UX Design System v2.0

> **Nama aplikasi:** SIGAP
> **Kepanjangan:** Sistem Informasi Geografis dan Aspirasi Publik
> **Tagline:** Desa Terhubung, Masyarakat Terlayani.
> **Dokumen:** Design System Specification
> **Versi:** 2.0 (Apple-inspired, Green-forward)
> **Perubahan dari v1.0:** Frosted glass, mesh gradient, layered shadow, gradient CTA, sparkline, radius lebih besar, hijau lebih dominan.

---

## 1. Design Direction

**Tema:** Civic Green (Apple-inspired)
**Style:** Soft Modern — translucent, layered, organic
**Karakter:** Clean, Premium, Trustworthy, Warm, Human-centered

### Prinsip Inti (Apple-inspired)
1. **Layered depth** — gunakan multi-layer shadow, bukan border tebal.
2. **Translucency** — sidebar, topbar, dan overlay memakai frosted glass (`backdrop-blur` + `bg-white/60-80`).
3. **Generous radius** — kartu 16–22px, tombol full-round, ikon container 14px.
4. **Restrained color** — hijau sebagai identitas, muncul lewat gradient dan tint halus, bukan blok pekat. Hanya satu *hero metric* yang full hijau.
5. **Typography rhythm** — heading dengan tracking negatif (-0.025em), angka pakai `tabular-nums`.
6. **Micro-data-viz** — sparkline di stat card, tooltip pill di chart.
7. **Subtle motion** — hover lift 0.5px, icon rotate, ping pada dot. Tidak ada animasi dekoratif.

### Hindari
- Glassmorphism di seluruh komponen (hanya sidebar, topbar, dropdown, modal).
- Gradient warna-warni (hanya hijau → hijau gelap, satu arah).
- Shadow hitam tebal (pakai shadow berwarna).
- Border tebal (pakai `ring-1 ring-black/[0.03]` atau `ring-primary/[0.06]`).
- Lebih dari satu full-color card per section.
- Animasi tanpa fungsi.

---

## 2. Color System

### 2.1 Primary (Civic Green)

| Token | Hex | Tailwind | Penggunaan |
|---|---|---|---|
| `primary` | `#1B5E3B` | `bg-primary` | Branding, tombol utama, active state |
| `primary-mid` | `#2C7A52` | `bg-primary-mid` | Gradient stop tengah |
| `primary-soft` | `#3D9668` | `bg-primary-soft` | Aksen sekunder hijau |
| `primary-dark` | `#0F3D26` | `bg-primary-dark` | Gradient akhir, hover dark |
| `primary-light` | `#E7F1E9` | `bg-primary-light` | Tint background aktif, chip |
| `primary-softer` | `#F0F6F1` | `bg-primary-softer` | Background sangat muda |
| `primary-glow` | `#A7D9B8` | `bg-primary-glow` | Glow blur dekoratif |

### 2.2 Secondary (Lime)

| Token | Hex | Tailwind |
|---|---|---|
| `secondary` | `#A7C957` | `bg-secondary` |
| `secondary-light` | `#EDF5D8` | `bg-secondary-light` |

Secondary hanya untuk: dot glowing pada active menu, blob mesh, ikon container stat card 2.

### 2.3 Neutral

| Token | Hex | Tailwind |
|---|---|---|
| `canvas` | `#F1F5EE` | `bg-canvas` |
| `surface` | `#FFFFFF` | `bg-white` |
| `ink` | `#0F1A14` | `text-ink` |
| `ink-soft` | `#5B6670` | `text-ink-soft` |
| `ink-muted` | `#98A2AC` | `text-ink-muted` |

### 2.4 Semantic

| Token | Hex | Penggunaan |
|---|---|---|
| `success` | `#16A34A` | Status selesai/diverifikasi |
| `warning` | `#E08A1E` | Menunggu, usulan |
| `danger` | `#DC2626` | Ditolak, error, logout |
| `info` | `#2563EB` | Diproses (hanya jika perlu pembeda) |

**Aturan:** semantic colors TIDAK boleh dipakai sebagai dekorasi. Hanya untuk status.

### 2.5 Aturan Pemakaian Warna
- **Active sidebar** = `bg-gradient-to-r from-primary to-primary-mid` + text putih.
- **Hover sidebar** = `bg-primary-light/60` + `text-primary`.
- **Section label** = `text-primary/50` atau `text-primary/60`.
- **Border/divider** = `border-primary/[0.06]` (bukan abu netral).
- **Row table hover** = `bg-primary-light/30`.
- **Badge modul** = `bg-primary-light/70 text-primary ring-1 ring-primary/15`.
- **Badge status** = `bg-{semantic}/10 text-{semantic} ring-1 ring-{semantic}/15`.
- **Satu full-color card per section** = gradient `from-primary-mid via-primary to-primary-dark`, text putih.

---

## 3. Typography

### 3.1 Font Family
- **Heading:** Plus Jakarta Sans (weight 500–800)
- **Body:** Inter (weight 400–600)

### 3.2 Scale

| Elemen | Desktop | Mobile | Weight | Tracking |
|---|---:|---:|---:|---|
| Hero H1 | 34px | 28px | 800 | -0.025em |
| H1 | 28px | 24px | 800 | -0.025em |
| H2 (card title) | 18px | 18px | 700 | -0.025em |
| H3 | 16px | 16px | 600 | -0.01em |
| Body | 14px | 14px | 400 | 0 |
| Caption | 12px | 12px | 400 | 0 |
| Label uppercase | 11px | 11px | 700 | 0.08em |
| Stat number | 28px | 28px | 800 | -0.025em |

### 3.3 Aturan
- Stat angka WAJIB pakai `tabular-nums` agar sejajar.
- Heading WAJIB pakai `tracking-tightest` (`-0.025em`).
- Label kategori (`UTAMA`, `TREN`, `LOG`) pakai `uppercase tracking-[0.08em] text-[10.5px-11px] font-bold text-primary/50-60`.
- Gradient text hanya untuk satu kata di heading hero (`bg-gradient-to-r from-primary-mid via-primary to-primary-dark bg-clip-text text-transparent`).

---

## 4. Layout System

### 4.1 Shell

| Properti | Nilai |
|---|---|
| Sidebar width | 272px |
| Topbar height | 76px |
| Content max-width | 1440px |
| Content padding (desktop) | 32px |
| Content padding (mobile) | 16px |
| Section gap | 20px (`mt-5`) |

### 4.2 Radius

| Elemen | Radius |
|---|---|
| Card | 16px (`rounded-2xl`) |
| Hero panel | 22px (`rounded-[22px]`) |
| Icon container | 14px (`rounded-[14px]`) |
| Sidebar item | 12px (`rounded-[12px]`) |
| Button / badge / input / search | Full round (`rounded-full`) |
| Small chip / kbd | 6–8px (`rounded-md`) |

### 4.3 Shadow (multi-layer, berwarna)

```css
--shadow-soft:   0 1px 2px rgba(16,24,40,0.03),
                 0 12px 32px -12px rgba(16,24,40,0.08);

--shadow-lift:   0 1px 2px rgba(16,24,40,0.03),
                 0 20px 48px -16px rgba(16,24,40,0.14);

--shadow-glass:  0 0 0 1px rgba(255,255,255,0.5) inset,
                 0 20px 40px -20px rgba(16,24,40,0.12);

--shadow-button: 0 1px 0 rgba(255,255,255,0.25) inset,
                 0 10px 24px -8px rgba(27,94,59,0.55);

--shadow-green:  0 1px 2px rgba(16,24,40,0.03),
                 0 18px 40px -18px rgba(27,94,59,0.35);
