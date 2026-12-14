# Google Sheets setup — Carnival 12 registrations

Alur pendaftaran:

```
Form di index.php (foto dikompres di browser)
   → POST api/register.php          (validasi + token, simpan file ke /uploads)
      → Apps Script Web App /exec   (Code.gs, token check)
         → Spreadsheet, sheet per acara (kolom Bukti Transfer berisi URL gambar)
```

URL Apps Script dan token **hanya** disimpan di server (`config.php`). Browser tidak pernah
melihatnya, jadi tidak ada CORS dan token tidak bisa dicuri dari source halaman.

---

## 1. Siapkan spreadsheet

1. Buat spreadsheet baru, mis. `Malang Strudel Carnival 12 — Registrations`.
2. Salin ID dari URL:
   `https://docs.google.com/spreadsheets/d/`**`1AbC...xyz`**`/edit`

## 2. Pasang Apps Script

1. Di spreadsheet: **Extensions → Apps Script**.
2. Hapus isi `Code.gs`, tempel seluruh isi `google-apps-script/Code.gs`.
3. Isi dua konstanta di bagian atas:
   ```js
   const SPREADSHEET_ID = '1AbC...xyz';
   const TOKEN = 'string-acak-panjang-minimal-32-karakter';
   ```
   Buat token dengan mis. `openssl rand -hex 24`.
4. Simpan (Ctrl/Cmd + S).

## 3. Buat sheet & izin

1. Pilih fungsi **`setup`** di toolbar, klik **Run**, setujui permission prompt.
2. Semua sheet acara langsung dibuat dengan header, format teks, dan lebar kolom:
   `Art Exhibition`, `Yoga Naykilla`, `Parfumery Workshop`, `Mini Play Fest`,
   `Runwalk Carnival`, `Little Farmer Week 2`, `Lomba Mewarnai`.

## 4. Deploy Web App

1. **Deploy → New deployment → Select type → Web app**.
2. Isi:
   - **Description**: `Carnival 12 registrations v1`
   - **Execute as**: `Me`
   - **Who has access**: `Anyone`
3. Klik **Deploy**, lalu salin URL yang berakhiran `/exec`.
4. Buka URL tersebut di browser — harus muncul:
   ```json
   {"ok":true,"service":"Malang Strudel Carnival 12 — registrations", ...}
   ```

> **Penting:** setiap kali `Code.gs` diubah, buat **New deployment** (atau
> *Manage deployments → Edit → Version: New version*) agar URL `/exec` memakai kode terbaru.
> Versi ini menambah kolom **N (Bukti Transfer)**; header akan dibuat otomatis pada
> pendaftaran berikutnya, atau jalankan `setup()` sekali lagi.

## 5. Hubungkan ke website

Edit `config.php`:

```php
'sheets_webhook_url' => 'https://script.google.com/macros/s/AKfy.../exec',
'sheets_token'       => 'string-acak-yang-sama-dengan-TOKEN-di-Code.gs',
'payment_bank'       => 'BRI',
'payment_account'    => '005101005663565',
'payment_holder'     => 'TEDDY KURNIAWAN',
'max_peserta'        => 10, // default; event dapat override; 1 = input disembunyikan
'referral_enabled'   => true, // tampilkan field referral
'referrals'          => ['AFFILIATE1' => 'Nama Affiliate 1'], // code => nama
'public_base_url'    => '', // opsional, mis. https://malangstrudel.com
```

`public_base_url` dipakai untuk membentuk link bukti transfer yang ditulis ke spreadsheet.
Kosongkan jika situs diakses langsung tanpa proxy/CDN — alamat dideteksi otomatis.

**Mengubah rekening:** cukup ubah `payment_bank`, `payment_account`, dan `payment_holder`
di `config.php`. Form, FAQ, dan pesan fallback WhatsApp otomatis ikut berubah.

**Jumlah peserta:** default 10. Tambahkan `'max_peserta' => n` pada event di `config.php`
untuk override. Nilai `1` menyembunyikan input Jumlah Peserta dan otomatis mengirim qty `1`.

**Referral:** aktifkan dengan `'referral_enabled' => true` dan isi `'referrals'`
(code => nama). URL `/?ref=CODE` yang valid otomatis memilih dan mengunci field referral;
URL kosong/invalid membuat user memilih manual (default “Tanpa referral”). Kode disimpan
di kolom **Referral (O)**. Perlu deploy ulang `Code.gs` untuk kolom baru.

Setelah dua nilai terisi, halaman otomatis menampilkan form aktif dan
`api/register.php` akan menyimpan ke spreadsheet. Tidak perlu mengubah HTML/JS.

## 6. Uji coba

Dari editor Apps Script, jalankan fungsi **`testSubmission()`** — satu baris uji masuk ke
sheet `Runwalk Carnival`.

Atau lewat terminal:

```bash
curl -s -X POST "https://script.google.com/macros/s/AKfy.../exec" \
  -H "Content-Type: application/json" \
  -d '{
    "token":"TOKEN_KAMU",
    "event":"runwalk",
    "registration_id":"MSC12-TEST-001",
    "name":"Tes Manual",
    "phone":"081333977622",
    "email":"",
    "qty":1,
    "ticket":"",
    "notes":"tes",
    "payment_proof":"",
    "consent":true,
    "submitted_at":"2026-12-02 10:00:00"
  }'
```

Kalau `api/register.php` sudah terhubung, uji juga form dari website.

---

## Upload bukti transfer

- **Opsional untuk semua acara** — pendaftar boleh mengirim bukti transfer kapan saja.
- Form memakai input file `payment_proof` (JPG/PNG/WebP). Browser **mengompres** foto ke
  maksimal 1600px (JPEG kualitas 0.78) sebelum dikirim.
- `api/register.php` memvalidasi MIME + `getimagesize`, maksimal 6 MB, lalu menyimpan file
  dengan nama acak di folder `uploads/`.
- URL publik gambar dikirim ke Apps Script sebagai `payment_proof` dan ditulis di kolom
  **N (Bukti Transfer)** sebagai hyperlink.
- Folder `uploads/` harus writable oleh PHP. File `.htaccess` di dalamnya memblokir eksekusi
  skrip dan directory listing — jangan dihapus.
- Pastikan `upload_max_filesize` dan `post_max_size` server minimal ±8 MB.

---

## Struktur sheet

| Kolom | Isi |
|---|---|
| A | Timestamp (`yyyy-MM-dd HH:mm:ss`, Asia/Jakarta) |
| B | Registration ID (`MSC12-RUNWA-20261202-A1B2C3`) |
| C | Kode acara (dipakai sistem) |
| D | Nama acara |
| E | Nama pendaftar |
| F | WhatsApp (teks, leading zero aman) |
| G | Email |
| H | Jumlah peserta |
| I | Paket (khusus Little Farmer) |
| J | Keterangan (catatan + tanggal kedatangan + pendamping/total Little Farmer) |
| K | Persetujuan data |
| L | Sumber (halaman/form) |
| M | User agent |
| N | Bukti transfer (hyperlink ke file di `uploads/`) |
| O | Referral (kode partner dari `config.php`) |

Tanggal kedatangan Little Farmer digabung ke kolom **Keterangan (J)** sebagai baris pertama,
bukan kolom baru. Header lama `Catatan` otomatis diubah menjadi `Keterangan` saat submit berikutnya.

## Counter pendaftaran

Counter disimpan sederhana di `data/registrations.json`:

```json
{
    "runwalk": 104
}
```

- Hanya event dengan `max_registrations` yang dibatasi dan menampilkan kuota.
  Saat ini **Runwalk: 200 kuota, 104 terdaftar**.
- Config Runwalk:
  ```php
  'max_registrations'  => 200,
  'initial_registered' => 104,
  ```
- Nilai bertambah sesuai `qty` (jumlah peserta), bukan jumlah baris.
- Slot direservasi sebelum Apps Script dipanggil; jika upload/Sheet gagal, slot dikembalikan.
- `initial_registered` hanya dipakai jika key belum ada di JSON. Jika JSON dihapus, counter
  kembali ke nilai seed.
- Counter ini bukan hasil hitung ulang dari spreadsheet. Jika baris dihapus manual, sesuaikan
  `data/registrations.json` juga.
- Halaman boleh di-cache oleh hosting/CDN: browser memanggil `api/counters.php` dengan
  `Cache-Control: no-store` + timestamp untuk memperbarui angka kuota. Endpoint hanya
  mengembalikan angka, bukan data pribadi.
- Folder `data/` harus writable oleh PHP. `.htaccess` di dalamnya memblokir akses langsung.
- File JSON di-ignore Git; seed tetap aman di `config.php`.

## Pendamping Little Farmer

- Input **Jumlah Pendamping** hanya muncul untuk Little Farmer.
- Default `1`, bisa diubah, maksimal `10`.
- 1 pendamping gratis **per peserta**; pendamping tambahan Rp15.000/orang.
- Total = (harga paket × jumlah peserta) + ((pendamping - jumlah peserta) × Rp15.000).
  Total tampil di atas Petunjuk Pembayaran.
- Config:
  ```php
  'companion_fee'    => 15000,
  'free_companions'  => 1,
  'max_companions'   => 10,
  ```
- Pendamping dan total digabung ke kolom **Keterangan (J)**:
  `Pendamping: 2 (1 berbayar) · Total: Rp50.000` — tidak ada kolom baru.

## Troubleshooting 502

HTTP 502 dari `api/register.php` berarti langkah Apps Script gagal, bukan upload-nya.
Response JSON sekarang menyertakan `detail` dan `upstream_status`:

- **`UNAUTHORIZED`** — `sheets_token` di `config.php` tidak sama dengan konstanta `TOKEN`
  di `Code.gs`. Samakan keduanya dengan string acak yang baru, lalu deploy versi baru.
  Jangan memakai deployment ID dari URL `/exec` sebagai token.
- **`TOKEN_NOT_SET`** — isi `TOKEN` di `Code.gs`.
- **`UNKNOWN_EVENT`** — key acara berbeda antara `config.php` dan `SHEETS` di `Code.gs`.
- **`BUSY`** — lock spreadsheet sedang dipakai; coba lagi.
- **Response HTML / HTTP 405** — URL bukan deployment `/exec` yang benar, atau akses
  deployment bukan **Anyone**.

Catatan upload:

- `public_base_url` hanya menentukan link gambar yang ditulis ke spreadsheet. Jika diisi
  domain produksi saat testing, link-nya menunjuk ke server produksi dan bisa 404 — **tidak
  menyebabkan 502**.
- Jika 502 disertai body HTML (bukan JSON `sheet_unavailable`), penyebabnya biasanya proxy/WAF
  atau batas upload server, bukan `api/register.php`.
- Jika upload berhasil tapi penyimpanan sheet gagal, file tetap ada di `uploads/` dan baris
  sheet tidak dibuat. Hapus file yatim secara berkala.

## Keamanan & batasan

- **Token** wajib ada di setiap request. Ganti token = ubah `TOKEN` di `Code.gs`, deploy versi
  baru, lalu ubah `sheets_token` di `config.php`.
- **Formula injection** dicegah: nilai yang diawali `=`, `+`, `-`, `@` diberi spasi di depan,
  dan kolom teks memakai format `@`.
- **Duplikasi**: satu submission = satu baris. Registration ID acak, jadi aman untuk audit.
  Jika ingin mencegah pendaftaran ganda, cek kombinasi WhatsApp + kode acara sebelum menulis.
- **Kuota**: akun Google gratis mendukung ±20.000 request/hari untuk Web App — lebih dari cukup.
- **Rate limit**: `api/register.php` mengandalkan honeypot + validasi. Untuk trafik besar,
  tambahkan reCAPTCHA atau rate limit per IP di level server.
- **Data pribadi**: spreadsheet berisi nama, nomor WhatsApp, dan bukti transfer. Batasi akses
  spreadsheet hanya ke admin, dan hapus data uji sebelum publikasi.
- **Bukti transfer**: file disimpan dengan nama acak, tetapi URL-nya tidak terautentikasi —
  siapa pun yang punya link bisa membuka gambar. Jangan membagikan link/ spreadsheet ke publik.
