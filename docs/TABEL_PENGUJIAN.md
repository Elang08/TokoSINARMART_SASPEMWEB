# Tabel Pengujian — Toko Sinar Mart

**Aplikasi:** Toko Sinar Mart (Laravel 12)
**Tanggal pengujian:** 4 Desember 2026
**Lingkungan:** Windows 11, XAMPP (PHP 8.2.12, MariaDB 10.4.32), Chrome, `php artisan serve`
**Perintah otomatis:** `php artisan test`

## Ringkasan Hasil

| Keterangan | Hasil |
|---|---|
| Jumlah kasus otomatis | 32 |
| Assertion | 239 |
| Lulus | **32** |
| Gagal | **0** |
| Durasi | **9,42 detik** |

Bukti keluaran terminal: [`test-run-output.txt`](test-run-output.txt)

```
PASS  Tests\Feature\SinarMartTest
Tests:    32 passed (239 assertions)
Duration: 9.42s
```

Selain 32 pengujian otomatis, terdapat 1 pengujian manual berbasis data tampilan (selisih shift), sehingga total **33 kasus uji**.

---

## Detail Kasus Uji

### 1. Login Pemilik berhasil
- **Langkah:** Buka `/login`, isi `pemilik` / `pemilik123`, klik **Masuk**.
- **Hasil diharapkan:** Login berhasil, diarahkan ke dashboard pemilik, sesi terautentikasi, password cocok dengan hash.
- **Hasil aktual:** `302` ke `/pemilik/dashboard`, dashboard `200`, `assertAuthenticatedAs` lulus, `Hash::check` = **true**.
- **Status:** ✅ Lulus
- **Bukti:** `screenshots/01-login.png`, `screenshots/02-pemilik-dashboard.png`

### 2. Login dengan password salah ditolak
- **Langkah:** Isi `kasir` / `password-salah`, klik **Masuk**.
- **Hasil diharapkan:** Kembali ke login, pesan error, tetap guest.
- **Hasil aktual:** Redirect `/login`, session memiliki error `login`, `assertGuest` lulus. Pesan tampil: *“Username/email atau password salah.”*
- **Status:** ✅ Lulus
- **Bukti:** `screenshots/20-login-gagal.png`

### 3. Kasir tidak dapat mengakses area Pemilik
- **Langkah:** Login sebagai `kasir`, buka `/pemilik/dashboard`.
- **Hasil diharapkan:** HTTP **403** (akses ditolak).
- **Hasil aktual:** `403 Forbidden`, halaman “Akses Ditolak” tampil.
- **Status:** ✅ Lulus
- **Bukti:** `screenshots/21-akses-ditolak.png`

### 4. Diskon 5% hanya untuk belanja di atas Rp100.000
- **Langkah:** Uji fungsi `PengaturanDiskon::hitung()` untuk beberapa nilai.
- **Hasil diharapkan:** 119.000 → 5.950; 100.000 → 0; 90.000 → 0; 100.001 → 5.000,05.
- **Hasil aktual:** 119.000 → **5.950**; 100.000 → **0**; 90.000 → **0**; 100.001 → **5.000,05**. Semua assertion lulus.
- **Status:** ✅ Lulus
- **Bukti:** `screenshots/16-kasir-struk.png`, `screenshots/03-pemilik-laporan.png`

### 5. Transaksi studi kasus sesuai struk
- **Langkah:** Login kasir dengan shift aktif, masukkan Beras 1×68.000, Minyak 2×18.000, Teh 3×5.000, tunai 120.000.
- **Hasil diharapkan:** Subtotal 119.000; diskon 5.950; total 113.050; kembalian 6.950; status lunas; stok berkurang 1/2/3.
- **Hasil aktual:** subtotal **119.000**, diskon **5.950**, total **113.050**, bayar **120.000**, kembalian **6.950**, status **lunas**, shift benar. Stok B001 −1, B002 −2, B003 −3.
- **Status:** ✅ Lulus
- **Bukti:** `screenshots/16-kasir-struk.png`, `screenshots/15-kasir-pos.png`

### 6. Pembayaran tunai kurang ditolak dan stok tidak berubah
- **Langkah:** Kirim transaksi total Rp98.800 dengan nominal Rp50.000.
- **Hasil diharapkan:** Ditolak, error `nominal_bayar`, tidak ada transaksi baru, stok tetap.
- **Hasil aktual:** Redirect kembali, error *“Pembayaran kurang. Uang diterima Rp50.000, total yang harus dibayar Rp98.800.”* Jumlah transaksi dan stok tidak berubah. Frontend juga memblokir lewat `alert`.
- **Status:** ✅ Lulus
- **Bukti:** `screenshots/23-pos-kurang-bayar.png`

### 7. Transaksi ditolak bila kasir tidak punya shift aktif
- **Langkah:** Login `kasir2` (tanpa shift), buka `/kasir/transaksi`, lalu coba simpan transaksi.
- **Hasil diharapkan:** Ditolak dengan pesan shift; tidak ada transaksi baru.
- **Hasil aktual:** Redirect ke halaman shift dengan error *“Anda harus membuka shift terlebih dahulu…”*; `assertDatabaseCount('transaksi', 11)` lulus.
- **Status:** ✅ Lulus
- **Bukti:** `screenshots/22-shift-belum-dibuka.png`

### 8. Nomor transaksi otomatis dan berurutan per hari
- **Langkah:** Buat dua transaksi berturut-turut pada hari yang sama.
- **Hasil diharapkan:** Nomor lanjut dari urutan terakhir: `...-0005`, `...-0006`.
- **Hasil aktual:** Tersimpan `TRX-20261204-0005` dan `TRX-20261204-0006` (data awal hari itu berakhir di `0004`).
- **Status:** ✅ Lulus
- **Bukti:** `screenshots/06-pemilik-transaksi-duplikat.png` (menampilkan deret nomor), keluaran test

### 9. Penerimaan menunggu belum menambah stok; persetujuan hanya menambah barang baik
- **Langkah:** Verifikasi penerimaan 24 botol (22 baik, 2 rusak) melalui akun pemilik.
- **Hasil diharapkan:** Sebelum disetujui stok tetap 10; setelah disetujui stok 32 (+22); persetujuan kedua tidak menambah stok lagi.
- **Hasil aktual:** Detail 24/22/2; stok awal **10**; setelah setuju **32**; selisih **+22**; status **disetujui**; persetujuan ulang tetap **32**.
- **Status:** ✅ Lulus
- **Bukti:** `screenshots/04-pemilik-penerimaan.png`, `screenshots/12-gudang-stok.png`

### 10. Retur lebih dari 2 hari ditolak
- **Langkah:** Gunakan transaksi 2 hari lalu, majukan waktu 1 hari, ajukan retur.
- **Hasil diharapkan:** Ditolak dengan error, tidak ada retur baru.
- **Hasil aktual:** Error pada `no_transaksi`; jumlah retur tidak berubah. Tampilan juga menolak transaksi 30/11/2026 dengan badge **“Lewat 2 hari”**.
- **Status:** ✅ Lulus
- **Bukti:** `screenshots/26-retur-lewat-batas.png`

### 11. Retur barang layak jual menambah stok setelah disetujui
- **Langkah:** Ajukan retur 1 Beras, `layak_jual = 1`, lalu setujui sebagai pemilik.
- **Hasil diharapkan:** Saat menunggu stok tetap; setelah disetujui stok +1.
- **Hasil aktual:** Status awal **menunggu**, stok tidak berubah; setelah disetujui stok **+1**, status **disetujui**.
- **Status:** ✅ Lulus
- **Bukti:** `screenshots/05-pemilik-retur.png`, `screenshots/18-kasir-retur.png`

### 12. Retur barang tidak layak jual tidak menambah stok
- **Langkah:** Ajukan retur 2 Kopi Sachet rusak, `layak_jual = 0`, lalu setujui.
- **Hasil diharapkan:** Stok tidak bertambah, status disetujui.
- **Hasil aktual:** Stok tetap sama; status **disetujui**; catatan pemilik tersimpan.
- **Status:** ✅ Lulus
- **Bukti:** `screenshots/05-pemilik-retur.png`

### 13. Kode barang harus unik
- **Langkah:** Tambah barang baru dengan kode `B001` yang sudah ada.
- **Hasil diharapkan:** Ditolak, error `kode`, tidak ada duplikat.
- **Hasil aktual:** Error *“Kode barang sudah digunakan. Kode barang harus unik.”*; hanya ada 1 baris `B001`.
- **Status:** ✅ Lulus
- **Bukti:** `screenshots/24-kode-duplikat.png`

### 14. Harga jual di bawah harga beli ditolak untuk Admin Gudang
- **Langkah:** Tambah barang `B099`, harga beli 10.000, harga jual 9.000.
- **Hasil diharapkan:** Ditolak, error `harga_jual`, barang tidak tersimpan.
- **Hasil aktual:** Error *“Harga jual tidak boleh lebih rendah dari harga beli…”*; `B099` tidak ada di database.
- **Status:** ✅ Lulus
- **Bukti:** `screenshots/25-harga-di-bawah-beli.png`

### 15. Satu kasir hanya boleh memiliki satu shift aktif
- **Langkah:** Kasir yang sudah punya shift aktif mencoba membuka shift baru.
- **Hasil diharapkan:** Ditolak dengan pesan error; jumlah shift aktif tidak bertambah.
- **Hasil aktual:** Redirect ke halaman shift, session `error`, jumlah shift aktif tetap.
- **Status:** ✅ Lulus
- **Bukti:** `screenshots/17-kasir-shift.png`

### 16. Transaksi tidak dapat memakai shift yang sudah tertutup
- **Langkah:** Panggil `TransaksiService::simpan()` dengan shift `terkunci = true`.
- **Hasil diharapkan:** `ValidationException`.
- **Hasil aktual:** Exception dilempar, transaksi tidak dibuat.
- **Status:** ✅ Lulus
- **Bukti:** `screenshots/08-pemilik-shift.png`, keluaran test

### 17. Transaksi lunas tidak dapat diubah
- **Langkah:** Ubah `total` pada transaksi berstatus lunas.
- **Hasil diharapkan:** Ditolak; nilai lama tetap.
- **Hasil aktual:** `ValidationException` dengan key `transaksi`; total di database tidak berubah.
- **Status:** ✅ Lulus
- **Bukti:** `screenshots/06-pemilik-transaksi-duplikat.png`, keluaran test

### 18. Pemilik dapat menandai transaksi diduga duplikat
- **Langkah:** Buka detail transaksi yang terdeteksi mirip, isi alasan pada modal, lalu klik tandai duplikat.
- **Hasil diharapkan:** Deteksi kemiripan tidak mengubah status transaksi; setelah Pemilik mengisi alasan, status menjadi `diduga_duplikat` dan penandaan tercatat.
- **Hasil aktual:** Kandidat seed tetap lunas sampai ditandai manual; setelah ditandai, alasan, ID Pemilik, dan waktu tersimpan pada transaksi; detail menampilkan nomor transaksi, nama Pemilik, dan alasan.
- **Status:** ✅ Lulus
- **Bukti:** `screenshots/06-pemilik-transaksi-duplikat.png`, test `test_pemilik_dapat_menandai_transaksi_diduga_duplikat`.

### 19. Ringkasan tutup shift menampilkan selisih dan catatan klarifikasi (manual)
- **Langkah:** Login pemilik, buka **Laporan Shift** → detail shift Rina.
- **Hasil diharapkan:** Modal 200.000; penjualan tunai 113.050; kas seharusnya 313.050; uang fisik 308.050; selisih **−5.000**; status terkunci; catatan “ambil Rp5.000” tampil.
- **Hasil aktual:** Seluruh angka tampil sesuai; selisih **−Rp5.000** ditandai merah; shift **Terkunci**; catatan klarifikasi tampil pada peringatan.
- **Status:** ✅ Lulus
- **Bukti:** `screenshots/08-pemilik-shift.png`

### 20. Dashboard empat peran tanpa statistik
- **Langkah:** Buka dashboard sebagai Pemilik, Admin Gudang, Kasir, dan Pemasok.
- **Hasil diharapkan:** Dashboard tetap menampilkan daftar operasional tanpa kartu angka statistik atau grafik.
- **Hasil aktual:** Semua halaman merespons `200`; kartu statistik, ringkasan pembayaran, grafik penjualan, dan daftar barang terlaris tidak ditampilkan.
- **Status:** ✅ Lulus
- **Bukti:** Keluaran test `test_dashboard_semua_peran_dapat_dibuka`.

### 21. Pemasok hanya dapat melihat data miliknya
- **Langkah:** Login sebagai pemasok A, buka semua halaman portal, lalu coba melihat pesanan, faktur, dan konfirmasi pengiriman milik pemasok B.
- **Hasil diharapkan:** Login mengarah ke dashboard pemasok; seluruh portal dapat dibuka; data pemasok B tidak terlihat dan pengiriman/fakturnya tidak dapat diakses atau diubah; akses ke area gudang ditolak.
- **Hasil aktual:** Login diarahkan ke `/pemasok/dashboard`; halaman portal merespons `200`; pesanan B tidak tampil; akses faktur dan konfirmasi pesanan B merespons `404`; area gudang merespons `403`.
- **Status:** ✅ Lulus
- **Bukti:** Keluaran test `test_pemasok_hanya_melihat_pesanan_miliknya_dan_tidak_dapat_mengonfirmasi_pesanan_lain`.

### 22. Siklus pesanan restok dan status pembayaran
- **Langkah:** Admin membuat pesanan; pemasok mengonfirmasi pengiriman dan menyerahkan faktur; Admin menerima barang, mencocokkan faktur, lalu mencatat pembayaran.
- **Hasil diharapkan:** Admin tidak dapat menerima pesanan sebelum faktur diserahkan; rincian penerimaan harus cocok dengan faktur; stok tidak bertambah otomatis sebelum disetujui Pemilik.
- **Hasil aktual:** Faktur tersimpan pada pesanan; penerimaan tanpa faktur ditolak; jumlah barang penerimaan yang tidak cocok ditolak; jumlah baik/rusak yang cocok tercatat dan stok tetap sama sebelum persetujuan Pemilik.
- **Status:** ✅ Lulus
- **Bukti:** Keluaran test `test_siklus_pesanan_restok_tidak_mengubah_stok_otomatis`.

### 23. Akun non-pemasok tidak memerlukan tautan pemasok
- **Langkah:** Pemilik membuat akun Kasir tanpa mengirim `pemasok_id`.
- **Hasil diharapkan:** Akun tersimpan dengan tautan pemasok kosong.
- **Hasil aktual:** Akun berhasil dibuat dengan `pemasok_id = NULL`.
- **Status:** ✅ Lulus
- **Bukti:** Keluaran test `test_pemilik_dapat_membuat_akun_non_pemasok_tanpa_data_pemasok`.

### 24. Akun demo pemasok dapat login
- **Langkah:** Login memakai `pemasok` / `pemasok123`.
- **Hasil diharapkan:** Login berhasil dan diarahkan ke dashboard pemasok.
- **Hasil aktual:** Login berhasil dan diarahkan ke `/pemasok/dashboard`.
- **Status:** ✅ Lulus
- **Bukti:** Keluaran test `test_akun_demo_pemasok_dapat_login_dan_diarahkan_ke_portal`.

### 25. POS menampilkan QRIS saat metode QRIS dipilih
- **Langkah:** Buka POS, pilih metode QRIS, lalu tambahkan barang ke keranjang.
- **Hasil diharapkan:** QRIS terlihat, nominal mengikuti total keranjang, dan QRIS tersembunyi saat memilih Tunai atau Transfer.
- **Hasil aktual:** Gambar QRIS berhasil dimuat; nominal mengikuti total (contoh Rp68.000); panel QRIS tersembunyi saat beralih metode pembayaran.
- **Status:** ✅ Lulus
- **Bukti:** Test `test_pos_menampilkan_qr_code_untuk_pembayaran_qris` dan pemeriksaan tampilan POS.

### 26. Pagination data barang menggunakan tampilan Bootstrap
- **Langkah:** Buka Data Barang dengan lebih dari 12 barang.
- **Hasil diharapkan:** Navigasi halaman tampil kecil dan rapi sesuai Bootstrap, tanpa ikon panah besar.
- **Hasil aktual:** Pagination memakai `pagination`, `page-item`, dan `page-link`; markup ikon Tailwind tidak muncul.
- **Status:** ✅ Lulus
- **Bukti:** Test `test_pagination_data_barang_menggunakan_tampilan_bootstrap`.

### 27. Laporan laba kotor per barang mengikuti filter tanggal
- **Langkah:** Buat transaksi dengan harga beli/jual saat transaksi berbeda, lalu buka laporan Pemilik pada rentang tanggal tertentu.
- **Hasil diharapkan:** Menampilkan harga rata-rata tertimbang, jumlah terjual, laba kotor per unit, dan total laba sesuai transaksi lunas dalam rentang tanggal.
- **Hasil aktual:** Harga dan jumlah dihitung dari detail transaksi; total laba B001 Rp18.000 untuk 3 unit; transaksi di luar rentang tidak ikut.
- **Status:** ✅ Lulus
- **Bukti:** Test `test_laporan_pemilik_menampilkan_laba_kotor_per_barang_sesuai_rentang_tanggal`.

### 28. Alasan penandaan wajib diisi
- **Langkah:** Kirim form penandaan transaksi terdeteksi dengan kolom alasan kosong.
- **Hasil diharapkan:** Validasi menampilkan pesan; status dan jejak penandaan tidak berubah.
- **Hasil aktual:** Pesan validasi masuk ke form/modal penandaan; transaksi tetap lunas dan tidak ada jejak baru.
- **Status:** ✅ Lulus
- **Bukti:** Test `test_alasan_penandaan_wajib_dan_tidak_menyimpan_jika_kosong`.

### 29. Penandaan hanya untuk Pemilik dan transaksi terdeteksi
- **Langkah:** Coba tandai transaksi sebagai Kasir dan coba tandai transaksi yang tidak terdeteksi mirip sebagai Pemilik.
- **Hasil diharapkan:** Kasir ditolak; transaksi biasa tidak menampilkan tombol dan tidak dapat ditandai melalui endpoint.
- **Hasil aktual:** Akses Kasir `403`; tombol tidak tampil untuk transaksi biasa; endpoint menolak penandaan.
- **Status:** ✅ Lulus
- **Bukti:** Test `test_hanya_pemilik_dapat_menandai_transaksi_dan_transaksi_harus_terdeteksi`.

### 30. Tombol Setuju dan Tolak tampil pada persetujuan retur
- **Langkah:** Buka daftar Persetujuan Retur dengan pengajuan berstatus menunggu.
- **Hasil diharapkan:** Kolom Aksi menampilkan tombol Setuju dan Tolak yang membuka modal keputusan terkait.
- **Hasil aktual:** Kedua tombol dan modal untuk pengajuan yang dibuat tampil.
- **Status:** ✅ Lulus
- **Bukti:** Test `test_daftar_persetujuan_retur_menampilkan_tombol_setuju_dan_tolak`.

### 31. Pemilik menandai pembayaran penerimaan Utang menjadi Lunas
- **Langkah:** Buka detail penerimaan berstatus pembayaran Utang dan klik Tandai Lunas.
- **Hasil diharapkan:** `status_bayar` menjadi `lunas`, notifikasi sukses tampil, faktur dan pengguna tercatat pada jejak perubahan bersama status lama/baru dan waktu.
- **Hasil aktual:** Pembayaran berubah menjadi Lunas tanpa mengubah status verifikasi; jejak `TANDAI_LUNAS` mencatat pengguna, nomor faktur, status sebelum/sesudah, serta waktu.
- **Status:** ✅ Lulus
- **Bukti:** Test `test_pemilik_dapat_menandai_pembayaran_penerimaan_utang_menjadi_lunas`.

### 32. Pembayaran Lunas tidak dapat ditandai ulang dan tindakan terbatas untuk Pemilik
- **Langkah:** Coba jalankan endpoint sebagai Kasir dan ulangi penandaan pada penerimaan yang sudah Lunas.
- **Hasil diharapkan:** Kasir mendapat 403; penerimaan Lunas tidak berubah dan tidak membuat catatan penandaan baru.
- **Hasil aktual:** Middleware menolak Kasir; permintaan berulang menampilkan notifikasi error tanpa mengubah data.
- **Status:** ✅ Lulus
- **Bukti:** Test `test_hanya_pemilik_dapat_menandai_pembayaran_penerimaan_lunas`.

---

## Matriks Kesesuaian dengan Soal

| Tuntutan soal | Kasus uji |
|---|---|
| Hak akses / autentikasi | 1, 2, 3, 21 |
| Verifikasi penerimaan & stok hanya barang baik | 9 |
| Penandaan status pembayaran penerimaan oleh Pemilik | 31, 32 |
| Retur (batas 2 hari, layak/tidak layak jual) | 10, 11, 12 |
| Transaksi diduga duplikat dan pencatatan alasannya | 18, 28, 29 |
| Selisih shift | 19, 16 |
| Diskon 5% > Rp100.000 | 4, 5 |
| Pembayaran kurang ditolak | 6 |
| Nomor transaksi berurutan | 8 |
| Transaksi lunas tidak dapat diubah | 17 |
| Kode unik & harga jual vs harga beli | 13, 14 |
| Satu shift aktif per kasir | 7, 15 |
| Dashboard tanpa kartu statistik | 20 |
| Dashboard berbasis peran | 20, 21 |
| Isolasi data dan alur pesanan pemasok | 21, 22 |
| Pemasok menyerahkan faktur untuk penerimaan barang | 21, 22 |
| Pembayaran QRIS menampilkan kode dan nominal transaksi | 25 |
| Pagination data barang tidak menampilkan ikon terlalu besar | 26 |
| Laba kotor per barang menggunakan data penjualan terfilter | 27 |
| Pengelolaan akun pemasok | 23, 24 |

---

## Catatan

- Semua hasil di atas berasal dari eksekusi nyata (`php artisan test`) dan tangkapan layar aplikasi yang berjalan, bukan hasil rekaan.
- Pengujian otomatis memakai `RefreshDatabase` sehingga data uji dibuat ulang dari seeder pada setiap test.
- Tangkapan layar diambil dari basis data demo (`sinar_mart`) setelah `migrate:fresh --seed`.
