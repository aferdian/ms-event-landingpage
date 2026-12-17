# Malang Strudel — Style & Layout Guide

Analisis desain **malangstrudel.com**, lalu dijadikan acuan (PRD visual) untuk landing page
**Malang Strudel Carnival 12**.

---

## 1. Hasil Analisis Website malangstrudel.com

### 1.1 Karakter visual
- **Editorial, tenang, premium-tapi-hangat.** Situs tidak terasa seperti toko online; lebih seperti
  brand story / travel journal. Banyak ruang kosong, teks besar, dan ritme section yang lapang.
- **Dua bahasa tipografi:** serif klasik (Playfair Display) untuk headline emosional, sans-serif
  geometris (Poppins) untuk UI, label, dan body. Ini kontras utama yang membuatnya terasa "mahal".
- **Palet hijau bertingkat** (bukan satu hijau): hijau brand terang untuk aksen, hijau sangat gelap
  untuk headline/footer, dan krem untuk bidang besar. Aksen emas hanya untuk focus ring.
- **Sudut membulat besar** (18–24px) pada kartu dan tombol pill penuh (999px). Bayangan sangat halus
  dan berwarna hijau, bukan hitam pekat.
- **Foto sebagai pahlawan.** Hero memakai foto besar dengan overlay gradasi krem, judul diletakkan
  di atasnya. Kartu produk/outlet memakai foto `object-fit: cover` dengan zoom halus saat hover.
- **Label kecil yang konsisten.** Eyebrow uppercase 10px, letter-spacing 0.18em, sering diapit garis
  tipis (`.centered-rule`) — pola pengulangan yang menyatukan seluruh halaman.
- **Motion minimal:** transisi 0.2s pada tombol, 0.5s zoom gambar, tanpa animasi scroll yang ramai.

### 1.2 Design token yang terbaca dari CSS
```css
--green:        #00a550;  /* brand accent */
--green-deep:   #07532e;  /* headline, tombol utama */
--green-dark:   #073920;  /* hero headline */
--green-mid:    #187548;  /* hover, label */
--mint:         #eaf5e8;  /* chip / meta */
--cream:        #faf7ef;  /* background section */
--cream-deep:   #f2ebdd;  /* background alternatif */
--ink:          #153725;  /* teks utama */
--text:         #3d5547;  /* body */
--muted:        #68756a;  /* teks sekunder */
--border:       #e8e5dc;  /* garis kartu */
--shadow: 0 16px 45px rgba(20,63,37,.085);
--r: 21px;
--focus: #f0ba35;         /* gold focus ring */
```
Tipografi:
- Headline: `"Playfair Display", Georgia, serif` — weight 500–700, `letter-spacing: -0.026em`,
  `line-height: 1.22`. Headline sering memakai `<em>` berwarna hijau mid sebagai penekanan.
- UI/body: `Poppins, Montserrat, "Segoe UI", Arial, sans-serif` — body 13–15px, `line-height: 1.68–1.9`.
- Ukuran headline responsif: `clamp(2.15rem, 4.2vw, 4.05rem)` untuk H2;
  hero `clamp(2.4rem, 4.4vw, 4.8rem)`.

### 1.3 Sistem layout
- Container: `width: min(1190px, calc(100% - 56px))`; mobile `calc(100% - 32px)`.
- Section: `padding: 100px 0` desktop, `76px` tablet, `64px` mobile.
- Grid:
  - outlet tematik & produk: 4 kolom → 2 kolom (≤1070px) → 1–2 kolom (≤560px).
  - signature: `1.05fr 1fr` → 1 kolom.
  - memory/gallery split: `0.93fr 1.07fr` dengan gap 70px → 1 kolom.
- Header sticky 89px (75px mobile), `backdrop-filter: blur(10px)`, border bawah tipis.
- Section alternation: putih → krem → putih → krem, ditutup CTA hijau gelap dan footer `#052f1c`.
- Mobile: menu hamburger + **bottom action bar** fixed berisi 2 tombol (CTA utama + WhatsApp).

### 1.4 Pola komponen yang dipakai ulang
| Komponen | Ciri |
|---|---|
| Tombol | Pill, tinggi min. 45px, padding 12/24, font 13px/600, ikon panah `↗` / pin `⌖` |
| Tombol sekunder | Outline 1.5px hijau deep, background putih transparan |
| Kartu | Radius 18–24px, border 1px `--border`, shadow halus, gambar 200–340px |
| Eyebrow | 10px, uppercase, 0.18em, hijau mid, garis kiri-kanan 47px |
| Chip/meta | Pill `--mint`, 10px/600, teks `#547055` |
| Nomor urut | Bulatan 33px di atas gambar (kartu outlet) |
| CTA band | Gradasi `#075732 → #083820`, lingkaran dekoratif garis putih 8% |
| Footer | 3 kolom, slogan serif italic diapit garis vertikal, kontak hijau muda |

### 1.5 Hal yang perlu diperbaiki / tidak ditiru
- Beberapa section memakai teks 10–11px — terlalu kecil untuk keterbacaan mobile.
  Landing page baru memakai minimum **12px** untuk body kecil dan 13px untuk body utama.
- Fokus ring emas hanya muncul saat keyboard `:focus-visible`; pertahankan, tapi naikkan kontras.
- Situs asli sangat foto-driven. Karena aset kampanye hanya berupa poster, landing page baru memakai
  **poster sebagai objek hero** (dibingkai seperti tiket) agar tidak terlihat seperti gambar stretch.

---

## 2. PRD Visual — Malang Strudel Carnival 12

### 2.1 Tujuan halaman
Satu halaman yang membuat pengunjung:
1. memahami bahwa ini perayaan 12 tahun Malang Strudel,
2. melihat 6 rangkaian acara beserta tanggal, lokasi, dan HTM,
3. mendaftar secepat mungkin lewat WhatsApp (satu klik, pesan otomatis terisi),
4. percaya pada acara (partner, galeri, FAQ, kontak resmi).

**Konversi utama:** tombol *Daftar Sekarang* → form pendaftaran.
**Konversi sekunder:** *Explore Events* (scroll), *Instagram*, *Contact Person*.

### 2.2 Arah desain
- **“Festive editorial”**: fondasi tenang ala malangstrudel.com (krem, serif, ruang lega),
  ditambah energi karnival lewat **emas** dan **hijau poster** — bukan dengan warna-warni ramai.
- Nuansa poster dipertahankan lewat: garis putus-putus tiket, nomor acara emas, bendera/bunting
  halus di hero, dan label uppercase.
- Palet baru (turunan dari brand + poster kampanye):

```css
--green-900: #06301d;   /* footer / CTA band */
--green-800: #073f27;
--green-700: #07532e;   /* tombol utama, headline */
--green-600: #0f6b3d;
--green-500: #12854c;
--green-300: #6fbf8a;
--mint:      #eaf5e8;
--cream:     #faf7ef;   /* background utama */
--cream-2:   #f3ecdd;
--paper:     #fffdf7;
--gold:      #e6b13a;   /* aksen karnival */
--gold-soft: #f7e3ad;
--gold-deep: #b8862a;
--gold-ink:  #8a6218;   /* teks emas kecil (kontras AA) */
--ink:       #153725;
--text:      #3d5547;
--muted:     #6b7668;
--border:    #e6e1d3;
```

- Tipografi: **Playfair Display** (headline, angka besar, kutipan) + **Poppins** (UI/body).
  Semua teks dari Google Fonts dengan `display=swap`, plus fallback sistem.
- Radius: kartu 22px, tombol pill, gambar 18px. Shadow: `0 18px 50px rgba(20,63,37,.10)`.
- Motion: reveal halus 400ms saat masuk viewport, hover lift 2px, zoom gambar 1.03.
  Semua dibungkus `prefers-reduced-motion`.

### 2.3 Struktur halaman (urutan final)
1. **Header** sticky — logo resmi Malang Strudel, nav (Acara, Galeri, Partner, FAQ),
   CTA *Daftar Sekarang*, hamburger di mobile.
2. **Hero** — eyebrow `12TH ANNIVERSARY · SEJAK 2014`, H1 “12 Years of *Sharing Happiness*”,
   subjudul “One Big Celebration, Many Experiences.”, tanggal `18–20 Desember 2026 · Malang Strudel`,
   dua CTA, dan poster utama dalam bingkai tiket (miring -2°, border emas putus-putus, badge “12”).
   Di bawahnya: strip statistik (12 Tahun / 8 Acara / 3 Hari / 10 Media Partner).
3. **About** — paragraf dari CONTENT.md, kutipan serif italic, chip lokasi.
4. **Rangkaian Acara** — 8 kartu bernomor 01–08 dalam flex 3 kolom (baris terakhir
   di tengah), 2 kolom ≤1080px, 1 kolom ≤720px. Kartu unggulan (Runwalk, Little Farmer) memakai
   gambar dan benefit list; kartu lain memakai layout bersih. HTM ditonjolkan, tombol per acara.
   - Status `HTM: Menyusul` tetap bisa didaftarkan lewat tombol *Daftar Minat*; harga dikonfirmasi admin.
   - Runwalk: badge “Kuota Terbatas”, benefit T-shirt + voucher.
   - Little Farmer: dua pilihan tiket (35K / 85K) tampil sebagai baris harga dan pilihan paket di form.
5. **Gallery** — “12 Years of Memories”, 7 poster kampanye dalam flex 3 kolom
   (baris terakhir di tengah) + caption.
6. **Media Partner** — 10 nama partner sebagai wordmark chip, marquee halus (berhenti saat hover).
7. **FAQ** — accordion native `<details>` (tanpa JS), 6 pertanyaan seputar pendaftaran, HTM,
   benefit, lokasi, anak, dan pembatalan.
8. **Closing CTA** — band hijau gelap “Let’s Celebrate Together!” + Register & Explore.
9. **Footer** — contact person 0813 3397 7622, Instagram @malangstrudelcarnival,
   copyright 2026, tautan kembali ke atas.
10. **Mobile bottom bar** — *Daftar Sekarang* + *Lihat Acara* (muncul ≤720px).
11. **Registration dialog** — modal `<dialog>` dengan ringkasan acara, field peserta, pilihan paket,
    status sukses berisi Registration i Registration ID, dan tombol konfirmasi WhatsApp.

### 2.4 Aturan penulisan
- Bahasa Indonesia untuk body, Inggris hanya untuk nama acara/tagline yang sudah ada di poster.
- Judul section selalu: eyebrow kecil → H2 serif dengan satu `<em>` → satu kalimat pendukung.
- Angka dan tanggal memakai format poster: `18–20 Desember 2026`, `Rp100.000`, `50K`.
- Hindari kalimat promosi berlebihan; gunakan bahasa faktual dan hangat.

### 2.5 Aksesibilitas & performa
- Kontras teks minimal 4.5:1; jangan pakai hijau mid di atas emas.
- `:focus-visible` ring emas 3px, `scroll-padding-top` mengikuti tinggi header.
- Semua gambar punya `alt` deskriptif, `loading="lazy"` kecuali hero (`fetchpriority="high"`).
- Target sentuh ≥44px; nav mobile full-width; `aria-expanded` pada hamburger dan FAQ.
- Tanpa framework/CSS eksternal selain Google Fonts; CSS ±40KB, JS ±10KB (sebelum gzip).

---

## 3. Arsitektur Registrasi

Pendaftaran memakai form di dalam halaman (mode default `form`), bukan lagi langsung ke WhatsApp:

```
CTA kartu / hero / header
  → <dialog> form (acara terpilih otomatis)
    → kompres bukti transfer di browser
      → POST api/register.php          validasi, simpan gambar, token
        → Apps Script Web App /exec    cek token, pilih sheet
          → Google Sheets              1 spreadsheet, 1 sheet per acara
```

- Setiap CTA membawa `data-register="<key>"` dan tetap menyimpan `href` WhatsApp sebagai
  **fallback tanpa JavaScript**. Klik dengan Ctrl/Cmd tetap membuka WhatsApp.
- Field form: event, nama, WhatsApp, email (opsional), jumlah peserta, pilihan paket
  (hanya Little Farmer), keterangan, bukti transfer (opsional), persetujuan data, honeypot anti-bot.
- Tier habis: tulis elemen ketiga `false` pada tier (`['Rp85.000', 'Kaos', false]`).
  Tier tetap tampil dengan label **Habis** dan `<option disabled>` di form; API menolak
  tier tersebut (dan menolak pendaftaran bila semua tier habis). Harga "HTM mulai"
  memakai tier tersedia termurah.
- T&C per event opsional (`tnc` di `config.php`) tampil di modal. Little Farmer punya
  `arrival_dates` (18/19/20 Desember) yang wajib dipilih dan digabung ke Keterangan.
- Jumlah peserta default 10. Tambahkan `'max_peserta' => n` pada event untuk override.
  Jika nilainya 1, field disembunyikan dan qty otomatis 1.
- Status acara per event: `'status' => 'open' | 'soon' | 'closed'`. Selain `open`,
  tombol kartu dinonaktifkan, form dinonaktifkan, dan API menolak pendaftaran.
- Referral per event: `referral_enabled` + `referrals` (code => nama) di dalam event.
  URL `?ref=CODE` hanya valid untuk event yang memiliki kode itu; form memperbarui pilihan
  saat event berubah. Kosong/invalid membuat user memilih manual (default tanpa referral).
  Kode tersimpan di kolom **Referral (O)**.
- Counter pendaftaran disimpan di `data/registrations.json` dan bertambah sesuai `qty`.
  Hanya event dengan `max_registrations` yang dibatasi dan menampilkan kuota.
  Runwalk: kuota 200, seed 104 (`initial_registered`).
- HTML boleh di-cache: `assets/app.js` memanggil `api/counters.php?t=...` (no-store)
  saat page load/dialog open untuk memperbarui kuota kartu dan form.
- Little Farmer punya `companion_fee` (Rp15.000), `free_companions` (1 per peserta), dan
  `max_companions` (10). Total = (paket × jumlah peserta) + (pendamping - jumlah peserta) × fee;
  tampil sebelum Petunjuk Pembayaran dan digabung ke kolom Keterangan, bukan kolom baru.
- Petunjuk pembayaran, nomor rekening, dan nama pemilik diambil dari `payment_bank`,
  `payment_account`, dan `payment_holder` di `config.php` — tidak perlu mengubah HTML.
- `api/register.php` memvalidasi seluruh input, membuat Registration ID
  (`MSC12-RUNWA-20261202-A1B2C3`), menyimpan bukti transfer ke `uploads/`, lalu meneruskan
  payload + URL bukti + token ke Apps Script.
- Jika webhook/token belum diisi, form tetap terbuka dan tombol submit menampilkan tautan
  WhatsApp yang sudah terisi data — tidak pernah gagal diam-diam.
- Sheet yang dibuat otomatis: `Art Exhibition`, `Yoga Naykilla`, `Parfumery Workshop`,
  `Mini Play Fest`, `Runwalk Carnival`, `Little Farmer Week 2`, `Lomba Mewarnai`, `Little Science`.

### 3.1 Konfigurasi

Seluruh konfigurasi ada di `config.php`:

```php
$CONFIG = [
    'registration_mode' => 'form',          // 'form' | 'whatsapp' | 'external'
    'whatsapp'          => '6281333977622',
    'max_peserta'       => 10,              // default; event dapat override; 1 = input disembunyikan
    'form_endpoint'     => 'api/register.php',
    'external_url'      => '',
    'sheets_webhook_url' => 'https://script.google.com/macros/s/.../exec',
    'sheets_token'       => 'token-yang-sama-dengan-Code.gs',
    'timezone'           => 'Asia/Jakarta',
    'payment_bank'       => 'BRI',
    'payment_account'    => '005101005663565',
    'payment_holder'     => 'TEDDY KURNIAWAN',
    'public_base_url'    => '',             // opsional, untuk link bukti transfer
];
```

Langkah deploy spreadsheet + Apps Script ada di `google-apps-script/README.md`.

### 3.2 File implementasi
| File | Isi |
|---|---|
| `config.php` | Config registrasi + katalog `$EVENTS` (dipakai halaman dan API) |
| `index.php` | Markup halaman, modal form, JSON data acara untuk JS |
| `api/register.php` | Validasi server-side, simpan bukti transfer, Registration ID, counter kuota, proxy ke Apps Script |
| `api/counters.php` | Endpoint read-only angka kuota, `no-store`, untuk refresh saat HTML di-cache |
| `lib/counters.php` | Counter JSON, reservasi/rollback kuota dengan file lock |
| `lib/tiers.php` | Helper status tier habis dan harga mulai dari tier tersedia |
| `data/registrations.json` | Counter runtime (ignored Git) + `.htaccess` pengaman |
| `uploads/` | Bukti transfer (foto terkompres) + `.htaccess` pengaman |
| `google-apps-script/Code.gs` | Penerima JSON → tulis baris ke sheet acara |
| `google-apps-script/README.md` | Panduan deploy, token, tes, keamanan |
| `assets/style.css` | Design token, komponen, modal, responsive (1080 / 900 / 720 / 380 px) |
| `assets/app.js` | Nav, scroll reveal, logika form + fallback WhatsApp |
| `assets/images/*.jpg` | Poster kampanye (hero, banner acara, galeri) |
| `assets/images/logo-malang-strudel.png` | Logo resmi — favicon & brand header/footer |

Menjalankan lokal: `php -S localhost:8000` lalu buka `http://localhost:8000/`.
Tidak ada build step, framework, atau database.

### 3.3 Checklist konten yang perlu dikonfirmasi klien
- [ ] Spreadsheet ID, token, dan URL `/exec` sudah diisi di `config.php` + `Code.gs`.
- [ ] Kebijakan retensi data pendaftar (berapa lama data disimpan).
- [ ] Link Google Maps tiap lokasi (Semeru, Green Dome, Playland KM 84B, Farm).
- [ ] HTM final untuk Art Exhibition & Mini Play Fest.
- [ ] Kebijakan pembayaran, refund, dan batas usia peserta.
- [ ] Foto dokumentasi asli untuk section galeri (saat ini memakai poster kampanye).
