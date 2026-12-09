# Panduan Presentasi & Demo — Toko Sinar Mart

**Durasi target: 10 menit** (+ tanya jawab)
**Media:** `docs/PRESENTASI_SINAR_MART.pptx` (juga tersedia `.pdf`)

---

## Persiapan 5 Menit Sebelum Tampil

1. Nyalakan **MySQL** (XAMPP) dan jalankan:
   ```bash
   C:\xampp\php\php.exe artisan serve
   ```
2. Buka `http://127.0.0.1:8000` di Chrome, zoom 100%.
3. Siapkan 3 tab login (bisa memakai jendela incognito berbeda):
   - Pemilik: `pemilik` / `pemilik123`
   - Admin Gudang: `gudang` / `gudang123`
   - Kasir: `kasir` / `kasir123`
4. Pastikan data demo masih utuh. Jika sudah berubah, jalankan:
   ```bash
   php artisan migrate:fresh --seed
   ```
5. Tutup notifikasi/chat agar layar bersih.

---

## Susunan Slide (14 slide)

| Slide | Isi | Waktu |
|---|---|---|
| 1 | Judul, nama, kelas | 0:20 |
| 2 | Latar belakang & masalah toko | 0:50 |
| 3 | Tujuan & aturan bisnis | 0:40 |
| 4 | Tiga peran & matriks hak akses | 0:50 |
| 5 | Arsitektur Laravel & 10 tabel | 0:40 |
| 6 | Dashboard Pemilik | 0:50 |
| 7 | Laporan penjualan & laba | 0:40 |
| 8 | Verifikasi penerimaan (22 baik / 2 rusak) | 0:50 |
| 9 | Retur & transaksi diduga duplikat | 0:50 |
| 10 | Dashboard Admin Gudang & stok | 0:50 |
| 11 | POS Kasir & struk | 0:50 |
| 12 | Shift & selisih kas | 0:40 |
| 13 | Pengujian: 18 lulus | 0:30 |
| 14 | Demo & penutup | 0:30 |

---

## Naskah Demo (± 10 Menit)

### 0:00 — Pembuka
> “Selamat pagi. Saya **Mahesa** dari kelas **XI RPL**. Saya akan mempresentasikan **Toko Sinar Mart**, aplikasi kasir dan persediaan berbasis Laravel yang menggantikan pencatatan manual pemilik toko.”

### 0:30 — Masalah & solusi (slide 2–3)
> “Toko mencatat penjualan dengan buku dan kalkulator. Akibatnya harga sering salah, stok tidak terpantau, uang laci selisih, struk tidak bisa dicetak ulang, dan laporan dihitung manual. Aplikasi ini menjawab empat hal: **transaksi cepat**, **stok otomatis**, **kas terkontrol per shift**, dan **laporan pemilik real-time**.”

Sebutkan aturan kunci: diskon 5% di atas Rp100.000, uang kurang ditolak, nomor transaksi berurutan, transaksi lunas tidak bisa diubah, retur maksimal 2 hari, satu shift aktif per kasir.

### 1:20 — Hak akses (slide 4)
> “Ada tiga peran login. **Pemilik** mengakses semua laporan, verifikasi, retur, diskon, dan pengguna. **Admin Gudang** mengelola barang, stok, penerimaan, dan pemasok. **Kasir** hanya transaksi, shift, dan retur. Pemasok dan pembeli adalah aktor eksternal tanpa akun.”

**Demo cepat:** tunjukkan sidebar berbeda saat login pemilik vs gudang vs kasir (buka 3 tab).

### 2:10 — Arsitektur (slide 5)
> “Aplikasi memakai pola MVC Laravel: route → controller → model → Blade. Ada **tepat 10 tabel** sesuai rancangan soal, dengan foreign key dan index. Session/cache memakai file dan queue `sync`, sehingga tidak menambah tabel di luar rancangan.”

Sebutkan keamanan: password bcrypt, CSRF, middleware role, transaksi database, dan idempotensi.

### 2:50 — Dashboard Pemilik (slide 6, demo)
Buka `/pemilik/dashboard`.
> “Dashboard menampilkan penjualan hari ini, jumlah transaksi, laba kotor, barang terlaris, stok menipis, penerimaan menunggu, dan retur menunggu. Angka diambil langsung dari database.”

Tunjuk kartu **Penerimaan Menunggu = 1** dan **Retur Menunggu = 1**.

### 3:40 — Laporan (slide 7, demo)
Buka `/pemilik/laporan`.
> “Pemilik dapat memfilter tanggal dan mengekspor CSV. Laba kotor dihitung dari snapshot harga beli saat transaksi, bukan harga master saat ini, sehingga laporan lama tetap akurat.”

### 4:20 — Verifikasi penerimaan (slide 8, demo)
Buka `/pemilik/penerimaan/1`.
> “Faktur 24 botol air mineral: 22 baik, 2 penyok. Status masih **menunggu**, jadi stok belum bertambah. Setelah saya setujui, sistem hanya menambah **22** unit; 2 unit rusak dicatat sebagai kerugian Rp4.000 dan masuk jejak perubahan.”

**Aksi:** klik **Setujui & Tambah Stok**, lalu tunjukkan stok B004 berubah dari 10 → 32 di `/gudang/stok` (bisa di tab gudang).
> “Persetujuan kedua tidak akan menambah stok lagi karena status sudah disetujui.”

### 5:10 — Retur & duplikat (slide 9, demo)
Buka `/pemilik/retur`.
> “Retur 1 Teh Botol dari transaksi kasus, tidak layak jual. Jika disetujui, uang dikembalikan tetapi stok tidak bertambah karena barang rusak.”

Buka `/pemilik/transaksi` lalu detail transaksi `...-0008`.
> “Sistem mendeteksi transaksi dengan rincian dan total identik dalam 60 detik. Transaksi ini ditandai **diduga duplikat** dengan alasan, dan transaksi lunas tidak dapat diubah atau dihapus — koreksi hanya lewat retur.”

### 6:00 — Admin Gudang (slide 10, demo)
Login `gudang`, buka dashboard dan `/gudang/barang`.
> “Admin gudang dapat menambah, mengubah, dan **menonaktifkan** barang — bukan menghapus — agar riwayat transaksi tetap utuh. Kode barang wajib unik dan harga jual tidak boleh di bawah harga beli kecuali lewat pemilik.”

Buka `/gudang/stok`, tunjukkan peringatan **3 barang menipis** dan nilai inventori.
Buka `/gudang/penerimaan/create`, tunjukkan form jumlah faktur/baik/rusak.

### 7:00 — Kasir & struk (slide 11, demo)
Login `kasir`, buka POS.
> “Kasir memilih barang, jumlah otomatis dibatasi stok. Diskon 5% muncul otomatis bila subtotal di atas Rp100.000. Uang kurang ditolak baik di browser maupun di server.”

**Aksi:** klik Beras 1×, Minyak 2×, Teh 3× → total Rp113.050; isi tunai Rp120.000 → kembalian Rp6.950; proses → struk tercetak.
> “Nomor transaksi berurutan per hari, dan struk dapat dicetak ulang dari riwayat.”

### 8:10 — Shift (slide 12, demo)
Buka `/pemilik/shift/1` (pemilik) atau halaman shift kasir.
> “Shift kasus: modal Rp200.000, penjualan tunai Rp113.050, kas seharusnya Rp313.050, uang fisik Rp308.050, sehingga selisih **−Rp5.000**. Sistem menampilkan catatan klarifikasi ‘ambil Rp5.000’ dan mengunci shift setelah ditutup.”

### 8:50 — Pengujian (slide 13)
> “Saya menjalankan **18 feature test** dengan **90 assertion**: semuanya lulus dalam 2,52 detik. Cakupannya meliputi hak akses, diskon, pembayaran kurang, shift, penerimaan, retur, kode unik, dan immutability transaksi. Bukti tangkapan layar ada di folder `docs/screenshots`.”

### 9:20 — Penutup (slide 14)
> “Kesimpulannya, Toko Sinar Mart menyatukan penjualan, stok, shift, retur, dan laporan dalam satu aplikasi dengan hak akses yang jelas. Terima kasih, saya siap menerima pertanyaan.”

---

## Antisipasi “Perubahan Kasus dari Guru”

Guru dapat meminta perubahan kecil saat demo. Berikut cara aman melakukannya:

| Permintaan | Langkah demo |
|---|---|
| Tambah barang baru | Login gudang → Data Barang → Tambah → isi kode unik & harga jual ≥ harga beli → Simpan |
| Ubah harga jual | Login pemilik → Harga Barang → Edit → simpan (perubahan masuk jejak) |
| Ubah diskon (mis. 10%) | Login pemilik → Kelola Diskon → ubah persen/minimum → simpan → buktikan di POS |
| Nonaktifkan barang | Login gudang → Data Barang → toggle status → barang hilang dari POS, riwayat tetap |
| Tandai transaksi duplikat | Login pemilik → Monitoring Transaksi → detail → isi alasan → Tandai |
| Setujui retur | Login pemilik → Persetujuan Retur → centang/klik setuju |
| Transaksi dengan uang kurang | POS → total > nominal → sistem menolak (tunjukkan pesan) |
| Retur > 2 hari | Ajukan Retur → cari transaksi lama → sistem menolak |

**Tips:** jika diminta mengubah kode, jelaskan file yang relevan:
- Aturan diskon → `app/Support/PengaturanDiskon.php`
- Transaksi & stok → `app/Services/TransaksiService.php`
- Hak akses → `app/Http/Middleware/EnsureRole.php` dan `routes/web.php`
- Deteksi duplikat → `app/Services/DeteksiDuplikat.php`

---

## Pertanyaan yang Sering Diajukan

**1. Mengapa hanya 10 tabel?**
> Sesuai rancangan soal. Session, cache, dan queue tidak memakai tabel database agar tidak menambah skema. Pengaturan diskon disimpan sebagai JSON dan perubahannya diaudit ke `jejak_perubahan`.

**2. Bagaimana mencegah transaksi ganda saat jaringan putus?**
> Form mengirim `kunci_idempoten` unik. Kolom itu `unique`, jadi pengiriman ulang dengan kunci sama tidak membuat transaksi kedua. Sistem juga punya pendeteksi duplikat berbasis rincian, total, kasir, dan selisih waktu ≤60 detik.

**3. Bagaimana stok dijaga saat dua kasir menjual bersamaan?**
> `TransaksiService` memakai `DB::transaction` dan `lockForUpdate` saat membaca stok, sehingga stok tidak bisa minus.

**4. Mengapa harga lama tetap benar di laporan?**
> `detail_transaksi` menyimpan snapshot `harga_satuan` dan `harga_beli` saat transaksi terjadi.

**5. Apakah password aman?**
> Password di-hash bcrypt melalui `Hash::make`; tidak ada plaintext. Login memakai session dan seluruh form memakai CSRF token.

**6. Apa bedanya menonaktifkan dan menghapus barang?**
> Menonaktifkan menyembunyikan barang dari POS tanpa merusak foreign key riwayat transaksi. Menghapus akan merusak integritas data.

**7. Bagaimana retur memengaruhi stok?**
> Hanya jika pemilik menyetujui **dan** barang ditandai layak jual. Barang rusak tidak menambah stok, tetapi tetap tercatat sebagai kerugian.

**8. Apakah aplikasi bisa dipakai di HP?**
> Ya, layout responsif. Bukti: `docs/screenshots/19-kasir-mobile.png` (390 px).

---

## Checklist Sebelum Selesai

- [ ] Aplikasi berjalan tanpa error di `http://127.0.0.1:8000`
- [ ] Ketiga akun demo berhasil login
- [ ] Data kasus (transaksi 119.000, penerimaan 24 botol, retur, shift −5.000) tampil
- [ ] Slide terbuka dan gambar tidak pecah
- [ ] Folder `docs/screenshots` tersedia sebagai bukti
- [ ] ZIP `Mahesa_SAS_Web2_XIRPL.zip` sudah diunggah ke BiSmart LMS
