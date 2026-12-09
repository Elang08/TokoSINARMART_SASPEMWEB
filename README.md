# Toko Sinar Mart — Aplikasi Kasir & Persediaan

Aplikasi web dinamis untuk **Toko Sinar Mart** yang dibangun dengan **Laravel 12**, **PHP 8.2**, **MySQL/MariaDB (XAMPP)**, **Bootstrap 5**, dan JavaScript. Aplikasi menggantikan pencatatan manual penjualan, stok, shift kasir, retur, dan laporan pemilik.

> **SAS Pemrograman Web 2 — XI RPL**
> Studi kasus: Sistem Manajemen Inventaris, Pemantauan Transaksi, dan Pelaporan Terintegrasi Multi Hak Akses.

---

## 1. Ringkasan

| Aspek | Keterangan |
|---|---|
| Framework | Laravel 12.75.0 |
| Bahasa | PHP 8.2.12 |
| Basis data | MySQL / MariaDB 10.4.32 (XAMPP) |
| Frontend | Blade, Bootstrap 5.3.3, Bootstrap Icons, Chart.js (aset lokal) |
| Autentikasi | Session Laravel, password `password_hash` (bcrypt), login username/email |
| Hak akses | Pemilik, Admin Gudang, Kasir, Pemasok (middleware `role`) |
| Jumlah tabel aplikasi | **11 tabel**, termasuk pencatatan pesanan restok |
| Pengujian | 32 feature test, 239 assertion — **semua lulus** |

Aplikasi dapat dijalankan sepenuhnya **offline** karena seluruh aset CSS/JS disimpan di `public/assets/vendor`.

---

## 2. Akun Demo

| Peran | Username | Password | Nama |
|---|---|---|---|
| Pemilik | `pemilik` | `pemilik123` | Pemilik Sinar Mart |
| Admin Gudang | `gudang` | `gudang123` | Admin Gudang |
| Kasir | `kasir` | `kasir123` | Rina |
| Kasir (cadangan) | `kasir2` | `kasir123` | Sari |
| Admin Gudang (cadangan) | `gudang2` | `gudang123` | Budi |
| Pemasok | `pemasok` | `pemasok123` | Pemasok PT Sumber Sembako |

Login dapat memakai **username atau email**.

---

## 3. Cara Instalasi

### 3.1 Prasyarat
- XAMPP dengan PHP **8.2+** dan MySQL/MariaDB aktif
- Composer (hanya bila `vendor/` tidak disertakan)
- Browser modern (Chrome/Edge)

### 3.2 Langkah menjalankan

1. Ekstrak folder proyek, lalu buka terminal di folder proyek.
2. Nyalakan **Apache/MySQL** dari XAMPP Control Panel (cukup MySQL bila memakai `artisan serve`).
3. Periksa `.env`:

```env
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sinar_mart
DB_USERNAME=root
DB_PASSWORD=
SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
```

4. Buat basis data (jika belum ada), lalu jalankan migrasi + seeder:

```bash
mysql -u root -e "CREATE DATABASE IF NOT EXISTS sinar_mart CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
php artisan migrate:fresh --seed
```

5. Jalankan server:

```bash
php artisan serve
```

6. Buka **http://127.0.0.1:8000** dan login dengan akun demo.

> Jika `vendor/` tidak ada: jalankan `composer install` lalu `php artisan key:generate`.
> Jika memakai `php`/`mysql` XAMPP yang tidak ada di PATH, gunakan path lengkap, misalnya
> `C:\xampp\php\php.exe artisan serve` dan `C:\xampp\mysql\bin\mysql.exe`.

### 3.3 Menjalankan pengujian

```bash
php artisan test
```

Basis data pengujian memakai `sinar_mart_testing` (lihat `.env.testing`). Buat dulu:

```bash
mysql -u root -e "CREATE DATABASE IF NOT EXISTS sinar_mart_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

### 3.4 Impor basis data siap pakai

Berkas ekspor tersedia di **`database/sinar_mart.sql`**:

```bash
mysql -u root sinar_mart < database/sinar_mart.sql
php artisan migrate
```

Dump berisi skema awal proyek; jalankan migrasi setelah impor untuk menambahkan dukungan akun pemasok, pesanan restok, dan faktur pemasok.

---

## 4. Fitur per Peran

### 4.1 Pemilik
- **Dashboard**: daftar stok menipis, penerimaan menunggu, transaksi terbaru, shift hari ini, dan pekerjaan yang perlu diperiksa (tanpa kartu statistik atau grafik).
- **Kelola Pengguna**: tambah, ubah, aktif/nonaktifkan akun; peran dan status.
- **Harga Barang**: menetapkan harga jual (termasuk harga di bawah harga beli dengan persetujuan pemilik) dan stok minimum.
- **Verifikasi Penerimaan**: menyetujui/menolak penerimaan, serta menandai pembayaran berstatus Utang menjadi Lunas. Perubahan status pembayaran dicatat di jejak perubahan; stok bertambah **hanya sejumlah barang baik** saat penerimaan disetujui.
- **Persetujuan Retur**: menyetujui/menolak retur; barang layak jual menambah stok, barang tidak layak jual tidak menambah stok.
- **Monitoring Transaksi**: deteksi kemiripan hanya memberi peringatan; transaksi tetap lunas sampai Pemilik menandainya melalui modal dengan alasan wajib. Alasan, Pemilik, nomor transaksi, dan waktu pemeriksaan tercatat.
- **Laporan**: penjualan, laba kotor total dan per barang, barang terlaris, stok menipis, filter tanggal, dan **ekspor CSV**.
- **Laporan Shift**: modal awal, penjualan per metode, kas seharusnya, uang fisik, selisih, catatan klarifikasi, status terkunci.
- **Kelola Diskon**: diskon otomatis 5% untuk belanja **di atas Rp100.000**; perubahan pengaturan dicatat di jejak perubahan.
- **Jejak Perubahan**: audit trail perubahan harga, verifikasi, retur, diskon, dan penandaan transaksi.
- **Profil Saya**: melihat informasi akun.

### 4.2 Admin Gudang
- **CRUD Barang**: tambah, lihat, ubah, dan **nonaktifkan** (tidak menghapus) barang.
- Validasi **kode unik**, harga beli/jual, stok, dan stok minimum.
- **Stok & Peringatan**: total unit, nilai inventori, peringatan stok menipis/habis.
- **Catat Penerimaan**: faktur, pemasok, tanggal, status bayar/jatuh tempo, jumlah faktur, jumlah baik, jumlah rusak, dan catatan kondisi.
- Penerimaan berstatus **menunggu** dan **belum menambah stok** sampai disetujui pemilik.
- **Riwayat Penerimaan** dan **Barang Rusak** beserta estimasi kerugian.
- **Data Pemasok**: tambah/ubah pemasok.
- **Pesanan Restok**: buat pesanan barang untuk pemasok, catat status barang diterima dan pembayaran. Perubahan status pesanan tidak menambah stok; penerimaan tetap dicatat dan diverifikasi melalui alur yang sudah ada.
- **Profil Saya**: melihat informasi akun.

### 4.3 Kasir
- **Buka/Tutup Shift**: modal awal, satu shift aktif per kasir, shift terkunci setelah ditutup, perhitungan selisih otomatis.
- **POS**: pencarian barang, keranjang, ubah jumlah, diskon otomatis, pembayaran tunai/QRIS/transfer, validasi uang kurang, kembalian. Kode QRIS tampil saat metode QRIS dipilih; nominal mengikuti total belanja dan pembayaran tetap perlu dikonfirmasi Kasir.
- **Struk**: nomor transaksi berurutan, cetak/print-friendly, cetak ulang.
- **Riwayat Transaksi** pribadi.
- **Ajukan Retur**: maksimal 2 hari, pilih barang & jumlah, tindakan, kondisi layak jual, alasan; menunggu persetujuan pemilik.
- **Dashboard**: transaksi terbaru, retur, barang menipis, dan akses cepat untuk membuka/menutup shift (tanpa kartu statistik).

### 4.4 Pemasok
- Login dengan akun yang dibuat Pemilik dan ditautkan ke satu data pemasok.
- Melihat pesanan restok, status penerimaan, status pembayaran, dan profil.
- **Mengirim Barang**: mengonfirmasi pesanan setelah barang benar-benar dikirim.
- **Menyerahkan Faktur**: mengirim nomor faktur, tanggal faktur, dan jumlah barang lewat portal setelah pengiriman. Admin Gudang mencocokkan faktur saat mencatat penerimaan.
- Data pesanan dan penerimaan selalu dibatasi pada pemasok yang terhubung ke akun tersebut.

### 4.5 Pembeli (dilayani melalui Kasir)
- Pembeli melakukan pembelian di toko melalui POS Kasir dan menerima struk.
- Jika mengajukan retur, Kasir mencatat permintaan berdasarkan struk; Pemilik menyetujui atau menolak retur.
- Pembeli tidak memerlukan akun karena alur use case berlangsung di toko.

### 4.6 Kesesuaian dengan Use Case
- **Pemilik**: mengelola pengguna, melihat laporan, mengelola diskon, dan menyetujui retur.
- **Admin Gudang**: mengelola barang dan stok, mencatat penerimaan barang, serta mencatat barang rusak.
- **Kasir**: login, membuka shift, melakukan transaksi, memproses pembayaran, mencetak struk, dan menutup shift.
- **Pemasok**: mengirim barang dan menyerahkan faktur melalui portal.
- **Pembeli**: melakukan pembelian dan mengajukan retur melalui Kasir.

---

## 5. Aturan Bisnis yang Diterapkan

| No | Aturan | Implementasi |
|---|---|---|
| 1 | Kode barang unik; harga jual ≥ harga beli kecuali pemilik | Validasi `unique:barang,kode`; cek harga di controller Gudang; Pemilik dapat menetapkan harga khusus |
| 2 | Transaksi ditolak bila stok kurang | Validasi stok di `TransaksiService` dalam transaksi DB |
| 3 | Diskon 5% untuk total **> Rp100.000** | `App\Support\PengaturanDiskon::hitung()` + tampilan otomatis di POS |
| 4 | Tunai kurang ditolak; kelebihan jadi kembalian | Validasi backend + pencegahan di `kasir.js` |
| 5 | Nomor transaksi otomatis berurutan | Format `TRX-YYYYMMDD-0001`, dibuat atomik per hari |
| 6 | Transaksi lunas tidak dapat diubah/dihapus | Model event `updating` menolak perubahan; koreksi hanya lewat retur |
| 7 | Retur maksimal 2 hari + nomor transaksi | Validasi waktu & sisa jumlah retur |
| 8 | Stok minimum & peringatan | `Barang::isStokMenipis()`, dashboard, halaman stok |
| 9 | Satu kasir satu shift aktif | Dicek saat buka shift dan saat transaksi |
| 10 | Hak akses per peran | Middleware `EnsureRole` + sidebar berbasis peran |
| 11 | Akses pemasok hanya ke data miliknya | Akun pemasok ditautkan satu-ke-satu; portal memfilter pesanan dan penerimaan berdasarkan `pemasok_id` |

Tambahan:
- **Idempotensi transaksi** (`kunci_idempoten` unik) mencegah transaksi ganda saat klik ulang/koneksi terputus.
- **Deteksi duplikat** menandai transaksi dengan rincian & total sama dalam 60 detik.
- **Audit trail** pada `jejak_perubahan`.

---

## 6. Skema Basis Data (11 Tabel)

```mermaid
erDiagram
    pengguna ||--o{ penerimaan : "dibuat_oleh"
    pengguna ||--o{ shift : "kasir_id"
    pengguna ||--o{ transaksi : "kasir_id"
    pengguna ||--o{ retur : "diajukan_oleh"
    pemasok ||--o{ penerimaan : "pemasok_id"
    penerimaan ||--|{ detail_penerimaan : "penerimaan_id"
    barang ||--o{ detail_penerimaan : "kode_barang"
    barang ||--o{ detail_transaksi : "kode_barang"
    barang ||--o{ retur : "kode_barang"
    shift ||--o{ transaksi : "shift_id"
    transaksi ||--|{ detail_transaksi : "transaksi_id"
    transaksi ||--o{ retur : "transaksi_id"
    pengguna ||--o{ jejak_perubahan : "pengguna_id"
    pemasok ||--o| pengguna : "pemasok_id"
    pemasok ||--o{ pesanan_restok : "pemasok_id"
    barang ||--o{ pesanan_restok : "kode_barang"
    pengguna ||--o{ pesanan_restok : "dibuat_oleh"
```

| Tabel | Kolom utama | Keterangan |
|---|---|---|
| `pengguna` | id, nama, username, email, password_hash, peran, pemasok_id, aktif | Akun 4 peran; pemasok ditautkan secara opsional |
| `pemasok` | id, nama, kontak, alamat | Master pemasok |
| `pesanan_restok` | id, no_pesanan, pemasok_id, kode_barang, jumlah, harga_satuan, status_pengiriman, status_pembayaran, no_faktur, tanggal_faktur, jumlah_faktur | Pesanan restok dan faktur dari pemasok |
| `barang` | kode (PK), nama, kategori, satuan, harga_beli, harga_jual, stok, stok_minimum, aktif | Master barang |
| `penerimaan` | id, no_faktur, pemasok_id, tanggal, status_verifikasi, status_bayar, jatuh_tempo, dibuat_oleh, diverifikasi_oleh, diverifikasi_pada, catatan | Header faktur |
| `detail_penerimaan` | id, penerimaan_id, kode_barang, jumlah_faktur, jumlah_baik, jumlah_rusak, catatan | Rincian faktur |
| `shift` | id, kasir_id, waktu_buka, waktu_tutup, modal_awal, uang_fisik, selisih, terkunci, catatan_klarifikasi | Shift kasir |
| `transaksi` | id, no_transaksi, kunci_idempoten, shift_id, kasir_id, waktu, subtotal, diskon, total, metode_bayar, nominal_bayar, kembalian, status, catatan_pemeriksaan | Header penjualan |
| `detail_transaksi` | id, transaksi_id, kode_barang, jumlah, harga_satuan, harga_beli | Rincian penjualan + snapshot harga |
| `retur` | id, no_retur, transaksi_id, kode_barang, jumlah, alasan, tindakan, layak_jual, status, diajukan_oleh, disetujui_oleh | Retur & persetujuan |
| `jejak_perubahan` | id, waktu, pengguna_id, tabel, aksi, nilai_lama, nilai_baru, alasan | Audit trail |

Berkas migrasi: `database/migrations/2026_12_04_000001_...` s.d. `...000013_...`.
Seeder: `database/seeders/` (Pengguna, Master, Penerimaan, ShiftTransaksi, Retur).

---

## 7. Data Uji Studi Kasus

Data seeder mereproduksi bukti kejadian pada soal:

1. **Transaksi `TRX-<2 hari lalu>-0007`**
   - Beras 5 kg 1 × Rp68.000
   - Minyak 1 L 2 × Rp18.000
   - Teh Botol 3 × Rp5.000
   - Subtotal **Rp119.000**, diskon 5% **Rp5.950**, total **Rp113.050**
   - Tunai **Rp120.000**, kembalian **Rp6.950**
2. **Transaksi duplikat** nomor berbeda, isi & total sama, selisih waktu 1 menit, tanpa kunci idempoten → ditandai **diduga duplikat**.
3. **Penerimaan 24 botol air mineral**: 22 baik, 2 rusak; status **menunggu**; stok B004 tetap **10**; setelah disetujui menjadi **32** (+22).
4. **Retur 1 Teh Botol** dari transaksi kasus, tidak layak jual, status **menunggu** persetujuan.
5. **Shift tertutup**: modal Rp200.000, uang fisik Rp308.050, selisih **−Rp5.000**, catatan “ambil Rp5.000 tanpa keterangan”.

Data dibuat relatif terhadap tanggal seeder dijalankan.

---

## 8. Hasil Pengujian

Perintah: `php artisan test`

```
Tests:    32 passed (239 assertions)
Duration: 9.42s
```

Rincian kasus, langkah, hasil yang diharapkan, hasil aktual, dan bukti tangkapan layar ada di **[`docs/TABEL_PENGUJIAN.md`](docs/TABEL_PENGUJIAN.md)**.

Topik yang diuji: autentikasi & hak akses, dashboard, isolasi data pemasok, siklus pesanan restok, transaksi, pembayaran, shift, retur, dan fitur utama lainnya.

---

## 9. Tangkapan Layar

Seluruh bukti ada di **`docs/screenshots/`**:

| File | Isi |
|---|---|
| `01-login.png` | Halaman login + akun demo |
| `02-pemilik-dashboard.png` | Dashboard pemilik |
| `03-pemilik-laporan.png` | Laporan penjualan & laba |
| `04-pemilik-penerimaan.png` | Verifikasi penerimaan 24 botol |
| `05-pemilik-retur.png` | Persetujuan retur |
| `06-pemilik-transaksi-duplikat.png` | Transaksi ditandai diduga duplikat |
| `07-pemilik-pengguna.png` | Kelola pengguna |
| `08-pemilik-shift.png` | Ringkasan shift & selisih |
| `09-gudang-dashboard.png` | Dashboard admin gudang |
| `10-gudang-barang.png` | CRUD barang |
| `11-gudang-penerimaan-create.png` | Form penerimaan + barang rusak |
| `12-gudang-stok.png` | Stok & peringatan |
| `13-gudang-barang-rusak.png` | Daftar barang rusak |
| `14-kasir-dashboard.png` | Dashboard kasir |
| `15-kasir-pos.png` | POS dengan keranjang |
| `16-kasir-struk.png` | Struk studi kasus |
| `17-kasir-shift.png` | Buka/tutup shift |
| `18-kasir-retur.png` | Ajukan retur |
| `19-kasir-mobile.png` | Tampilan responsif (390 px) |
| `20-login-gagal.png` | Validasi login salah |
| `21-akses-ditolak.png` | Kasir ditolak membuka area pemilik |
| `22-shift-belum-dibuka.png` | Transaksi ditolak tanpa shift |
| `23-pos-kurang-bayar.png` | Pembayaran kurang ditolak |
| `24-kode-duplikat.png` | Validasi kode barang unik |
| `25-harga-di-bawah-beli.png` | Validasi harga jual vs harga beli |
| `26-retur-lewat-batas.png` | Retur melewati 2 hari ditolak |

---

## 10. Struktur Proyek Penting

```
app/
  Http/Controllers/
    AuthController.php
    Pemilik/        Dashboard, Pengguna, Barang, Laporan, Penerimaan,
                    Retur, Transaksi, Shift, Diskon, Jejak
    Gudang/         Barang, Penerimaan, Stok, Pemasok, PesananRestok
    Pemasok/        Portal pemasok
    Kasir/          Dashboard, Shift, Transaksi, Retur
  Http/Middleware/EnsureRole.php
  Models/           Pengguna, Barang, Pemasok, PesananRestok, Penerimaan, DetailPenerimaan,
                    Shift, Transaksi, DetailTransaksi, Retur, JejakPerubahan
  Services/         TransaksiService, DeteksiDuplikat
  Support/          PengaturanDiskon
database/
  migrations/       12 migrasi
  seeders/          data demo & studi kasus
  sinar_mart.sql    ekspor basis data siap pakai
docs/
  TABEL_PENGUJIAN.md
  PANDUAN_PRESENTASI.md
  PRESENTASI_SINAR_MART.pptx
  screenshots/
public/assets/      Bootstrap, Icons, Chart.js, CSS, JS, logo
resources/views/    layout, auth, pemilik, gudang, kasir, pemasok
routes/web.php      halaman dan aksi untuk 4 peran
tests/Feature/SinarMartTest.php
```

---

## 11. Catatan Teknis & Keamanan

- **Password di-hash** dengan `Hash::make` (bcrypt), tidak pernah disimpan plaintext.
- **CSRF** aktif pada seluruh form (`@csrf`).
- **Otorisasi** dicek di middleware `EnsureRole` dan di controller (mis. kasir hanya boleh melihat struk miliknya).
- **Transaksi database** (`DB::transaction`) + `lockForUpdate` menjaga stok dan nomor urut tetap konsisten.
- **Snapshot harga** (`detail_transaksi.harga_beli`, `harga_satuan`) menjaga laporan historis meski harga master berubah.
- **Idempotensi** mencegah duplikasi transaksi.
- **Soft-deactivation** barang (kolom `aktif`) agar riwayat transaksi tetap utuh.
- Tabel `sessions`, `cache`, `jobs` **tidak** dibuat; session/cache memakai file dan queue `sync`. Fitur restok menambahkan satu tabel aplikasi terpisah.
- Pengaturan diskon disimpan sebagai berkas JSON di `storage/app/pengaturan_diskon.json` (bukan tabel tambahan) dan setiap perubahan dicatat ke `jejak_perubahan`.

---

## 12. Pemecahan Masalah

| Masalah | Solusi |
|---|---|
| `could not find driver` | Aktifkan ekstensi `pdo_mysql` di `php.ini`, restart terminal |
| `Access denied for user 'root'` | Sesuaikan `DB_USERNAME`/`DB_PASSWORD` di `.env` |
| Halaman blank / error 500 | `php artisan config:clear && php artisan view:clear`, cek `storage/logs/laravel.log` |
| Aset CSS/JS tidak muncul | Pastikan diakses lewat `php artisan serve` atau Apache dengan document root `public/` |
| Data ingin diulang dari awal | `php artisan migrate:fresh --seed` |
| `Module openssl is already loaded` | Peringatan PHP XAMPP, tidak memengaruhi aplikasi |

---

## 13. Identitas

- **Nama:** Mahesa
- **Kelas:** XI RPL
- **Mata Pelajaran:** Pemrograman Web 2
- **Tahun:** 2026/2027

Dokumen pendukung: `docs/TABEL_PENGUJIAN.md`, `docs/PANDUAN_PRESENTASI.md`, `docs/PRESENTASI_SINAR_MART.pptx`.
