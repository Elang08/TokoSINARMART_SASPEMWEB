<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\JejakPerubahan;
use App\Models\Pemasok;
use App\Models\Penerimaan;
use App\Models\Pengguna;
use App\Models\PesananRestok;
use App\Models\Retur;
use App\Models\Shift;
use App\Models\Transaksi;
use App\Services\TransaksiService;
use App\Support\PengaturanDiskon;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SinarMartTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function pengguna(string $username): Pengguna
    {
        return Pengguna::where('username', $username)->firstOrFail();
    }

    public function test_login_pemilik_berhasil_dan_diarahkan_ke_dashboard(): void
    {
        $response = $this->post('/login', [
            'login' => 'pemilik',
            'password' => 'pemilik123',
        ]);

        $response->assertRedirect(route('pemilik.dashboard'));
        $this->assertAuthenticatedAs($this->pengguna('pemilik'));
        $this->assertTrue(Hash::check('pemilik123', $this->pengguna('pemilik')->password_hash));
    }

    public function test_login_dengan_password_salah_ditolak(): void
    {
        $response = $this->from('/login')->post('/login', [
            'login' => 'kasir',
            'password' => 'password-salah',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_kasir_tidak_bisa_mengakses_area_pemilik(): void
    {
        $this->actingAs($this->pengguna('kasir'))
            ->get('/pemilik/dashboard')
            ->assertForbidden();
    }

    public function test_admin_gudang_dapat_mengelola_data_pemasok(): void
    {
        $gudang = $this->pengguna('gudang');

        $this->actingAs($gudang)
            ->get(route('gudang.pemasok.index'))
            ->assertOk()
            ->assertSee('Data Pemasok');

        $this->post(route('gudang.pemasok.store'), [
            'nama' => 'Pemasok Uji',
            'kontak' => '08123456789',
            'alamat' => 'Jl. Uji No. 1',
            'dari_daftar' => true,
        ])->assertRedirect(route('gudang.pemasok.index'));

        $pemasok = Pemasok::where('nama', 'Pemasok Uji')->firstOrFail();

        $this->put(route('gudang.pemasok.update', $pemasok), [
            'nama' => 'Pemasok Uji Diperbarui',
            'kontak' => '08111111111',
            'alamat' => 'Jl. Baru No. 2',
        ])->assertRedirect(route('gudang.pemasok.index'));

        $this->assertDatabaseHas('pemasok', [
            'id' => $pemasok->id,
            'nama' => 'Pemasok Uji Diperbarui',
            'kontak' => '08111111111',
            'alamat' => 'Jl. Baru No. 2',
        ]);
    }

    public function test_pagination_data_barang_menggunakan_tampilan_bootstrap(): void
    {
        Barang::create([
            'kode' => 'B013',
            'nama' => 'Barang Pagination',
            'kategori' => 'Uji',
            'satuan' => 'pcs',
            'harga_beli' => 1000,
            'harga_jual' => 1500,
            'stok' => 10,
            'stok_minimum' => 2,
            'aktif' => true,
        ]);

        $this->actingAs($this->pengguna('gudang'))
            ->get(route('gudang.barang.index'))
            ->assertOk()
            ->assertSee('class="pagination"', false)
            ->assertSee('page-item', false)
            ->assertSee('page-link', false)
            ->assertDontSee('w-5 h-5', false);
    }

    public function test_dashboard_semua_peran_dapat_dibuka(): void
    {
        $this->actingAs($this->pengguna('pemilik'))
            ->get(route('pemilik.dashboard'))
            ->assertOk()
            ->assertSee('Transaksi Terbaru')
            ->assertDontSee('Penjualan Hari Ini')
            ->assertDontSee('Penjualan 7 Hari Terakhir')
            ->assertDontSee('Barang Terlaris');

        $this->actingAs($this->pengguna('gudang'))
            ->get(route('gudang.dashboard'))
            ->assertOk()
            ->assertSee('Pesanan Restok Terbaru')
            ->assertDontSee('Total Pemasok')
            ->assertDontSee('Total Stok');

        $this->actingAs($this->pengguna('kasir'))
            ->get(route('kasir.dashboard'))
            ->assertOk()
            ->assertSee('Transaksi Terakhir Saya')
            ->assertDontSee('Ringkasan Pembayaran')
            ->assertDontSee('Transaksi Hari Ini');

        $this->actingAs($this->pengguna('pemasok'))
            ->get(route('pemasok.dashboard'))
            ->assertOk()
            ->assertSee('Pesanan Terbaru')
            ->assertDontSee('Total Pesanan')
            ->assertDontSee('Belum Lunas');
    }

    public function test_laporan_pemilik_menampilkan_laba_kotor_per_barang_sesuai_rentang_tanggal(): void
    {
        $kasir = $this->pengguna('kasir');
        $shift = $kasir->shiftAktif();

        $buatTransaksi = function (string $nomor, string $waktu, int $jumlah, float $hargaBeli, float $hargaJual) use ($kasir, $shift): void {
            $subtotal = $jumlah * $hargaJual;
            $transaksi = Transaksi::create([
                'no_transaksi' => $nomor,
                'shift_id' => $shift->id,
                'kasir_id' => $kasir->id,
                'waktu' => $waktu,
                'subtotal' => $subtotal,
                'diskon' => 0,
                'total' => $subtotal,
                'metode_bayar' => 'tunai',
                'nominal_bayar' => $subtotal,
                'kembalian' => 0,
                'status' => 'lunas',
            ]);

            $transaksi->detail()->create([
                'kode_barang' => 'B001',
                'jumlah' => $jumlah,
                'harga_satuan' => $hargaJual,
                'harga_beli' => $hargaBeli,
            ]);
        };

        $buatTransaksi('TRX-20300115-0001', '2030-01-15 10:00:00', 2, 62000, 68000);
        $buatTransaksi('TRX-20300115-0002', '2030-01-15 12:00:00', 1, 64000, 70000);
        $buatTransaksi('TRX-20300116-0001', '2030-01-16 10:00:00', 10, 1, 100000);

        $this->actingAs($this->pengguna('pemilik'))
            ->get(route('pemilik.laporan.index', ['dari' => '2030-01-15', 'sampai' => '2030-01-15']))
            ->assertOk()
            ->assertSee('Laba Kotor per Barang')
            ->assertSee('Beras 5 kg')
            ->assertSee('Rp62.667')
            ->assertSee('Rp68.667')
            ->assertSee('3 kantong')
            ->assertSee('Rp6.000')
            ->assertSee('Rp18.000')
            ->assertDontSee('Rp999.990');
    }

    public function test_pos_menampilkan_qr_code_untuk_pembayaran_qris(): void
    {
        $this->actingAs($this->pengguna('kasir'))
            ->get(route('kasir.transaksi.index'))
            ->assertOk()
            ->assertSee('id="metode-qris"', false)
            ->assertSee('id="qris-panel"', false)
            ->assertSee('assets/images/qris-toko-sinar-mart.png')
            ->assertSee('id="qris-total"', false);
    }

    public function test_akun_demo_pemasok_dapat_login_dan_diarahkan_ke_portal(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('pemasok / pemasok123');

        $this->post('/login', [
            'login' => 'pemasok',
            'password' => 'pemasok123',
        ])->assertRedirect(route('pemasok.dashboard'));

        $this->assertAuthenticatedAs($this->pengguna('pemasok'));
    }

    public function test_pemasok_hanya_melihat_pesanan_miliknya_dan_tidak_dapat_mengonfirmasi_pesanan_lain(): void
    {
        $gudang = $this->pengguna('gudang');
        $pemasokA = Pemasok::create(['nama' => 'Pemasok Uji A']);
        $pemasokB = Pemasok::create(['nama' => 'Pemasok Uji B']);
        $akunA = Pengguna::create([
            'nama' => 'Akun Pemasok A',
            'username' => 'pemasok_uji_a',
            'password_hash' => Hash::make('pemasok123'),
            'peran' => 'pemasok',
            'pemasok_id' => $pemasokA->id,
            'aktif' => true,
        ]);
        $pesananA = PesananRestok::create([
            'no_pesanan' => 'ORDER-PRIVATE-A',
            'pemasok_id' => $pemasokA->id,
            'kode_barang' => 'B001',
            'jumlah' => 3,
            'harga_satuan' => 50000,
            'status_pengiriman' => 'menunggu_pengiriman',
            'status_pembayaran' => 'belum_lunas',
            'tanggal_pesanan' => now()->toDateString(),
            'dibuat_oleh' => $gudang->id,
        ]);
        $pesananB = PesananRestok::create([
            'no_pesanan' => 'ORDER-PRIVATE-B',
            'pemasok_id' => $pemasokB->id,
            'kode_barang' => 'B002',
            'jumlah' => 4,
            'harga_satuan' => 20000,
            'status_pengiriman' => 'menunggu_pengiriman',
            'status_pembayaran' => 'belum_lunas',
            'tanggal_pesanan' => now()->toDateString(),
            'dibuat_oleh' => $gudang->id,
        ]);

        $this->post('/login', ['login' => 'pemasok_uji_a', 'password' => 'pemasok123'])
            ->assertRedirect(route('pemasok.dashboard'));
        $this->assertAuthenticatedAs($akunA);

        $this->actingAs($akunA)
            ->get(route('pemasok.pesanan'))
            ->assertOk()
            ->assertSee('ORDER-PRIVATE-A')
            ->assertDontSee('ORDER-PRIVATE-B');

        foreach (['pemasok.dashboard', 'pemasok.penerimaan', 'pemasok.pembayaran', 'pemasok.faktur', 'pemasok.pengiriman', 'pemasok.profil'] as $routeName) {
            $this->actingAs($akunA)->get(route($routeName))->assertOk();
        }

        $this->actingAs($akunA)
            ->post(route('pemasok.pengiriman.konfirmasi', $pesananB->id))
            ->assertNotFound();

        $this->actingAs($akunA)
            ->get(route('pemasok.faktur.form', $pesananB->id))
            ->assertNotFound();

        $this->actingAs($akunA)
            ->post(route('pemasok.faktur.store', $pesananB->id), [
                'no_faktur' => 'FAKTUR-PEMASOK-LAIN',
                'tanggal_faktur' => now()->toDateString(),
                'jumlah_faktur' => 4,
            ])
            ->assertNotFound();

        $this->assertSame('menunggu_pengiriman', $pesananB->fresh()->status_pengiriman);
        $this->assertDatabaseHas('pesanan_restok', ['id' => $pesananA->id, 'pemasok_id' => $pemasokA->id]);
        $this->actingAs($akunA)->get(route('gudang.dashboard'))->assertForbidden();
    }

    public function test_siklus_pesanan_restok_tidak_mengubah_stok_otomatis(): void
    {
        $gudang = $this->pengguna('gudang');
        $pemasok = Pemasok::create(['nama' => 'Pemasok Siklus']);
        $akunPemasok = Pengguna::create([
            'nama' => 'Akun Pemasok Siklus',
            'username' => 'pemasok_siklus',
            'password_hash' => Hash::make('pemasok123'),
            'peran' => 'pemasok',
            'pemasok_id' => $pemasok->id,
            'aktif' => true,
        ]);
        $stokAwal = (int) Barang::whereKey('B001')->value('stok');

        $this->actingAs($gudang)
            ->post(route('gudang.pesanan-restok.store'), [
                'no_pesanan' => 'ORDER-LIFECYCLE-1',
                'pemasok_id' => $pemasok->id,
                'kode_barang' => 'B001',
                'jumlah' => 6,
                'harga_satuan' => 50000,
                'catatan' => 'Pesanan uji',
            ])
            ->assertRedirect(route('gudang.pesanan-restok.index'));

        $pesanan = PesananRestok::where('no_pesanan', 'ORDER-LIFECYCLE-1')->firstOrFail();
        $this->assertSame('menunggu_pengiriman', $pesanan->status_pengiriman);
        $this->assertSame('belum_lunas', $pesanan->status_pembayaran);

        $this->actingAs($akunPemasok)
            ->post(route('pemasok.pengiriman.konfirmasi', $pesanan->id))
            ->assertRedirect(route('pemasok.pengiriman'));
        $this->assertSame('dikirim', $pesanan->fresh()->status_pengiriman);

        $this->actingAs($gudang)
            ->post(route('gudang.pesanan-restok.terima', $pesanan))
            ->assertSessionHas('error');
        $this->assertSame('dikirim', $pesanan->fresh()->status_pengiriman);

        $this->actingAs($akunPemasok)
            ->get(route('pemasok.faktur.form', $pesanan->id))
            ->assertOk()
            ->assertSee('Isi Faktur Pemasok');

        $this->actingAs($akunPemasok)
            ->post(route('pemasok.faktur.store', $pesanan->id), [
                'no_faktur' => 'FAKTUR-ORDER-LIFECYCLE-1',
                'tanggal_faktur' => now()->toDateString(),
                'jumlah_faktur' => 5,
            ])
            ->assertRedirect(route('pemasok.faktur'));

        $this->assertDatabaseHas('pesanan_restok', [
            'id' => $pesanan->id,
            'no_faktur' => 'FAKTUR-ORDER-LIFECYCLE-1',
            'tanggal_faktur' => now()->toDateString(),
            'jumlah_faktur' => 5,
        ]);

        $this->actingAs($gudang)
            ->post(route('gudang.pesanan-restok.terima', $pesanan))
            ->assertRedirect();
        $this->assertSame('diterima', $pesanan->fresh()->status_pengiriman);
        $this->assertSame($stokAwal, (int) Barang::whereKey('B001')->value('stok'));

        $this->actingAs($gudang)
            ->get(route('gudang.penerimaan.create', ['pesanan_restok_id' => $pesanan->id]))
            ->assertOk()
            ->assertSee('FAKTUR-ORDER-LIFECYCLE-1')
            ->assertSee('pesanan_restok_id');

        $penerimaanData = [
            'pesanan_restok_id' => $pesanan->id,
            'no_faktur' => 'FAKTUR-ORDER-LIFECYCLE-1',
            'pemasok_id' => $pemasok->id,
            'tanggal' => now()->toDateString(),
            'status_bayar' => 'tunai',
        ];

        $this->actingAs($gudang)
            ->from(route('gudang.penerimaan.create', ['pesanan_restok_id' => $pesanan->id]))
            ->post(route('gudang.penerimaan.store'), [
                ...$penerimaanData,
                'items' => [[
                    'kode_barang' => 'B001',
                    'jumlah_faktur' => 6,
                    'jumlah_baik' => 6,
                    'jumlah_rusak' => 0,
                ]],
            ])
            ->assertSessionHasErrors('no_faktur');
        $this->assertDatabaseMissing('penerimaan', ['no_faktur' => 'FAKTUR-ORDER-LIFECYCLE-1']);

        $this->actingAs($gudang)
            ->post(route('gudang.penerimaan.store'), [
                ...$penerimaanData,
                'items' => [[
                    'kode_barang' => 'B001',
                    'jumlah_faktur' => 5,
                    'jumlah_baik' => 4,
                    'jumlah_rusak' => 1,
                ]],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('detail_penerimaan', [
            'kode_barang' => 'B001',
            'jumlah_faktur' => 5,
            'jumlah_baik' => 4,
            'jumlah_rusak' => 1,
        ]);
        $this->assertSame($stokAwal, (int) Barang::whereKey('B001')->value('stok'));

        $this->actingAs($gudang)
            ->post(route('gudang.pesanan-restok.bayar', $pesanan))
            ->assertRedirect();
        $this->assertSame('lunas', $pesanan->fresh()->status_pembayaran);
    }

    public function test_pemilik_dapat_membuat_akun_non_pemasok_tanpa_data_pemasok(): void
    {
        $this->actingAs($this->pengguna('pemilik'))
            ->post(route('pemilik.pengguna.store'), [
                'nama' => 'Kasir Tambahan',
                'username' => 'kasir_tambahan',
                'peran' => 'kasir',
                'password' => 'kasirtambahan123',
                'password_confirmation' => 'kasirtambahan123',
                'aktif' => 1,
            ])
            ->assertRedirect(route('pemilik.pengguna.index'));

        $this->assertDatabaseHas('pengguna', [
            'username' => 'kasir_tambahan',
            'peran' => 'kasir',
            'pemasok_id' => null,
        ]);
    }

    public function test_diskon_lima_persen_hanya_untuk_belanja_di_atas_seratus_ribu(): void
    {
        $this->assertSame(5950.0, PengaturanDiskon::hitung(119000.0));
        $this->assertSame(0.0, PengaturanDiskon::hitung(100000.0));
        $this->assertSame(0.0, PengaturanDiskon::hitung(90000.0));
        $this->assertSame(5000.05, PengaturanDiskon::hitung(100001.0));
    }

    public function test_transaksi_studi_kasus_menghasilkan_total_dan_kembalian_sesuai_struk(): void
    {
        $kasir = $this->pengguna('kasir');
        $shift = $kasir->shiftAktif();
        $stokBeras = Barang::whereKey('B001')->value('stok');
        $stokMinyak = Barang::whereKey('B002')->value('stok');
        $stokTeh = Barang::whereKey('B003')->value('stok');

        $response = $this->actingAs($kasir)->post('/kasir/transaksi', [
            'items' => [
                ['kode' => 'B001', 'jumlah' => 1],
                ['kode' => 'B002', 'jumlah' => 2],
                ['kode' => 'B003', 'jumlah' => 3],
            ],
            'metode_bayar' => 'tunai',
            'nominal_bayar' => 120000,
            'kunci_idempoten' => 'uji-struk-119000',
        ]);

        $transaksi = Transaksi::where('kunci_idempoten', 'uji-struk-119000')->firstOrFail();

        $response->assertRedirect(route('kasir.transaksi.struk', $transaksi));
        $this->assertSame(119000.0, (float) $transaksi->subtotal);
        $this->assertSame(5950.0, (float) $transaksi->diskon);
        $this->assertSame(113050.0, (float) $transaksi->total);
        $this->assertSame(120000.0, (float) $transaksi->nominal_bayar);
        $this->assertSame(6950.0, (float) $transaksi->kembalian);
        $this->assertSame('lunas', $transaksi->status);
        $this->assertSame($shift->id, $transaksi->shift_id);

        $this->assertSame($stokBeras - 1, Barang::whereKey('B001')->value('stok'));
        $this->assertSame($stokMinyak - 2, Barang::whereKey('B002')->value('stok'));
        $this->assertSame($stokTeh - 3, Barang::whereKey('B003')->value('stok'));
    }

    public function test_pembayaran_tunai_kurang_ditolak_dan_stok_tidak_berubah(): void
    {
        $kasir = $this->pengguna('kasir');
        $jumlahAwal = Transaksi::count();
        $stokAwal = Barang::whereKey('B001')->value('stok');

        $response = $this->actingAs($kasir)
            ->from('/kasir/transaksi')
            ->post('/kasir/transaksi', [
                'items' => [['kode' => 'B001', 'jumlah' => 1], ['kode' => 'B002', 'jumlah' => 2], ['kode' => 'B003', 'jumlah' => 3]],
                'metode_bayar' => 'tunai',
                'nominal_bayar' => 100000,
                'kunci_idempoten' => 'uji-kurang-bayar',
            ]);

        $response->assertRedirect('/kasir/transaksi');
        $response->assertSessionHasErrors('nominal_bayar');
        $this->assertSame($jumlahAwal, Transaksi::count());
        $this->assertSame($stokAwal, Barang::whereKey('B001')->value('stok'));
    }

    public function test_transaksi_ditolak_bila_kasir_tidak_punya_shift_aktif(): void
    {
        $kasir2 = $this->pengguna('kasir2');
        $this->assertNull($kasir2->shiftAktif());

        $response = $this->actingAs($kasir2)
            ->from('/kasir/transaksi')
            ->post('/kasir/transaksi', [
                'items' => [['kode' => 'B001', 'jumlah' => 1]],
                'metode_bayar' => 'tunai',
                'nominal_bayar' => 100000,
            ]);

        $response->assertRedirect('/kasir/transaksi');
        $response->assertSessionHasErrors('shift');
        $this->assertDatabaseCount('transaksi', 11);
    }

    public function test_nomor_transaksi_berurutan_per_hari(): void
    {
        $kasir = $this->pengguna('kasir');
        $prefiks = 'TRX-'.now()->format('Ymd').'-';

        $this->actingAs($kasir)->post('/kasir/transaksi', [
            'items' => [['kode' => 'B003', 'jumlah' => 1]],
            'metode_bayar' => 'tunai',
            'nominal_bayar' => 5000,
            'kunci_idempoten' => 'uji-urut-1',
        ])->assertRedirect();

        $this->actingAs($kasir)->post('/kasir/transaksi', [
            'items' => [['kode' => 'B003', 'jumlah' => 1]],
            'metode_bayar' => 'tunai',
            'nominal_bayar' => 5000,
            'kunci_idempoten' => 'uji-urut-2',
        ])->assertRedirect();

        $this->assertDatabaseHas('transaksi', ['no_transaksi' => $prefiks.'0005']);
        $this->assertDatabaseHas('transaksi', ['no_transaksi' => $prefiks.'0006']);
    }

    public function test_penerimaan_menunggu_belum_menambah_stok_dan_persetujuan_hanya_menambah_barang_baik(): void
    {
        $pemilik = $this->pengguna('pemilik');
        $penerimaan = Penerimaan::where('status_verifikasi', 'menunggu')->firstOrFail();
        $detail = $penerimaan->detail()->firstOrFail();

        $this->assertSame(24, (int) $detail->jumlah_faktur);
        $this->assertSame(22, (int) $detail->jumlah_baik);
        $this->assertSame(2, (int) $detail->jumlah_rusak);

        $stokAwal = Barang::whereKey('B004')->value('stok');
        $this->assertSame(10, $stokAwal);

        $this->actingAs($pemilik)
            ->post(route('pemilik.penerimaan.setujui', $penerimaan), ['catatan' => 'Sudah dicek.'])
            ->assertRedirect();

        $this->assertSame(32, Barang::whereKey('B004')->value('stok'));
        $this->assertSame(22, Barang::whereKey('B004')->value('stok') - $stokAwal);
        $this->assertSame('disetujui', $penerimaan->fresh()->status_verifikasi);

        // Persetujuan kedua tidak boleh menambah stok lagi.
        $this->actingAs($pemilik)
            ->post(route('pemilik.penerimaan.setujui', $penerimaan), ['catatan' => 'Ulang.'])
            ->assertRedirect();

        $this->assertSame(32, Barang::whereKey('B004')->value('stok'));
    }

    public function test_pemilik_dapat_menandai_pembayaran_penerimaan_utang_menjadi_lunas(): void
    {
        $pemilik = $this->pengguna('pemilik');
        $penerimaan = Penerimaan::where('status_bayar', 'utang')->firstOrFail();
        $statusVerifikasiSebelum = $penerimaan->status_verifikasi;
        $noFaktur = $penerimaan->no_faktur;

        $this->actingAs($pemilik)
            ->get(route('pemilik.penerimaan.show', $penerimaan))
            ->assertOk()
            ->assertSee('Tandai Lunas');

        $this->actingAs($pemilik)
            ->post(route('pemilik.penerimaan.tandai-lunas', $penerimaan))
            ->assertRedirect(route('pemilik.penerimaan.show', $penerimaan))
            ->assertSessionHas('success', 'Pembayaran faktur '.$noFaktur.' berhasil diubah menjadi Lunas.');

        $this->assertSame('lunas', $penerimaan->fresh()->status_bayar);
        $this->assertSame($statusVerifikasiSebelum, $penerimaan->fresh()->status_verifikasi);
        $this->assertDatabaseHas('jejak_perubahan', [
            'pengguna_id' => $pemilik->id,
            'tabel' => 'penerimaan',
            'aksi' => 'TANDAI_LUNAS',
            'nilai_lama' => 'no_faktur='.$noFaktur.'; status_bayar=utang',
            'nilai_baru' => 'no_faktur='.$noFaktur.'; status_bayar=lunas',
        ]);

        $jejak = \App\Models\JejakPerubahan::where('aksi', 'TANDAI_LUNAS')->firstOrFail();
        $this->assertNotNull($jejak->waktu);

        $this->actingAs($pemilik)
            ->get(route('pemilik.penerimaan.show', $penerimaan))
            ->assertOk()
            ->assertDontSee('Tandai Lunas');
    }

    public function test_hanya_pemilik_dapat_menandai_pembayaran_penerimaan_lunas(): void
    {
        $penerimaan = Penerimaan::where('status_bayar', 'utang')->firstOrFail();

        $this->actingAs($this->pengguna('kasir'))
            ->post(route('pemilik.penerimaan.tandai-lunas', $penerimaan))
            ->assertForbidden();

        $this->actingAs($this->pengguna('pemilik'))
            ->post(route('pemilik.penerimaan.tandai-lunas', $penerimaan))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->actingAs($this->pengguna('pemilik'))
            ->post(route('pemilik.penerimaan.tandai-lunas', $penerimaan))
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    public function test_retur_lebih_dari_dua_hari_ditolak(): void
    {
        $kasir = $this->pengguna('kasir');
        $transaksi = Transaksi::where('no_transaksi', 'TRX-'.now()->subDays(2)->format('Ymd').'-0007')->firstOrFail();
        $jumlahReturAwal = Retur::where('transaksi_id', $transaksi->id)->count();

        Carbon::setTestNow(now()->addDay());

        $response = $this->actingAs($kasir)
            ->from('/kasir/retur')
            ->post('/kasir/retur', [
                'no_transaksi' => $transaksi->no_transaksi,
                'kode_barang' => 'B003',
                'jumlah' => 1,
                'alasan' => 'Barang bocor saat dibuka pembeli.',
                'tindakan' => 'kembalikan_uang',
            ]);

        $response->assertRedirect('/kasir/retur');
        $response->assertSessionHasErrors('no_transaksi');
        $this->assertSame($jumlahReturAwal, Retur::where('transaksi_id', $transaksi->id)->count());

        Carbon::setTestNow();
    }

    public function test_retur_barang_layak_jual_menambah_stok_setelah_disetujui_pemilik(): void
    {
        $kasir = $this->pengguna('kasir');
        $pemilik = $this->pengguna('pemilik');
        $transaksi = Transaksi::where('no_transaksi', 'TRX-'.now()->format('Ymd').'-0001')->firstOrFail();
        $stokAwal = Barang::whereKey('B001')->value('stok');

        $this->actingAs($kasir)->post('/kasir/retur', [
            'no_transaksi' => $transaksi->no_transaksi,
            'kode_barang' => 'B001',
            'jumlah' => 1,
            'alasan' => 'Kemasan beras sobek, isi masih layak jual.',
            'tindakan' => 'tukar_barang',
            'layak_jual' => 1,
        ])->assertRedirect();

        $retur = Retur::latest('id')->firstOrFail();
        $this->assertSame('menunggu', $retur->status);
        $this->assertSame($stokAwal, Barang::whereKey('B001')->value('stok'));

        $this->actingAs($pemilik)
            ->post(route('pemilik.retur.setujui', $retur), ['catatan_pemilik' => 'Barang masih layak jual.'])
            ->assertRedirect();

        $this->assertSame($stokAwal + 1, Barang::whereKey('B001')->value('stok'));
        $this->assertSame('disetujui', $retur->fresh()->status);
    }

    public function test_daftar_persetujuan_retur_menampilkan_tombol_setuju_dan_tolak(): void
    {
        $kasir = $this->pengguna('kasir');
        $transaksi = Transaksi::where('no_transaksi', 'TRX-'.now()->format('Ymd').'-0001')->firstOrFail();

        $this->actingAs($kasir)->post('/kasir/retur', [
            'no_transaksi' => $transaksi->no_transaksi,
            'kode_barang' => 'B001',
            'jumlah' => 1,
            'alasan' => 'Kemasan rusak saat diterima pembeli.',
            'tindakan' => 'tukar_barang',
            'layak_jual' => 1,
        ])->assertRedirect();

        $retur = Retur::latest('id')->firstOrFail();

        $this->actingAs($this->pengguna('pemilik'))
            ->get(route('pemilik.retur.index'))
            ->assertOk()
            ->assertSee('Setuju')
            ->assertSee('Tolak')
            ->assertSee('modalSetuju'.$retur->id, false)
            ->assertSee('modalTolak'.$retur->id, false);
    }

    public function test_retur_barang_tidak_layak_jual_tidak_menambah_stok(): void
    {
        $kasir = $this->pengguna('kasir');
        $pemilik = $this->pengguna('pemilik');
        $transaksi = Transaksi::where('no_transaksi', 'TRX-'.now()->format('Ymd').'-0002')->firstOrFail();
        $stokAwal = Barang::whereKey('B006')->value('stok');

        $this->actingAs($kasir)->post('/kasir/retur', [
            'no_transaksi' => $transaksi->no_transaksi,
            'kode_barang' => 'B006',
            'jumlah' => 2,
            'alasan' => 'Sachet kopi penyok dan bocor.',
            'tindakan' => 'kembalikan_uang',
            'layak_jual' => 0,
        ])->assertRedirect();

        $retur = Retur::latest('id')->firstOrFail();

        $this->actingAs($pemilik)
            ->post(route('pemilik.retur.setujui', $retur), ['catatan_pemilik' => 'Tidak layak jual.'])
            ->assertRedirect();

        $this->assertSame($stokAwal, Barang::whereKey('B006')->value('stok'));
        $this->assertSame('disetujui', $retur->fresh()->status);
    }

    public function test_kode_barang_harus_unik(): void
    {
        $response = $this->actingAs($this->pengguna('gudang'))
            ->from('/gudang/barang/create')
            ->post('/gudang/barang', [
                'kode' => 'B001',
                'nama' => 'Beras Duplikat',
                'kategori' => 'Sembako',
                'satuan' => 'kantong',
                'harga_beli' => 62000,
                'harga_jual' => 68000,
                'stok' => 10,
                'stok_minimum' => 5,
                'aktif' => 1,
            ]);

        $response->assertRedirect('/gudang/barang/create');
        $response->assertSessionHasErrors('kode');
        $this->assertSame(1, Barang::where('kode', 'B001')->count());
    }

    public function test_harga_jual_di_bawah_harga_beli_ditolak_untuk_admin_gudang(): void
    {
        $response = $this->actingAs($this->pengguna('gudang'))
            ->from('/gudang/barang/create')
            ->post('/gudang/barang', [
                'kode' => 'B099',
                'nama' => 'Barang Uji Margin',
                'kategori' => 'Uji',
                'satuan' => 'pcs',
                'harga_beli' => 10000,
                'harga_jual' => 9000,
                'stok' => 5,
                'stok_minimum' => 1,
                'aktif' => 1,
            ]);

        $response->assertRedirect('/gudang/barang/create');
        $response->assertSessionHasErrors('harga_jual');
        $this->assertDatabaseMissing('barang', ['kode' => 'B099']);
    }

    public function test_satu_kasir_hanya_boleh_memiliki_satu_shift_aktif(): void
    {
        $kasir = $this->pengguna('kasir');
        $this->assertNotNull($kasir->shiftAktif());
        $jumlahAwal = Shift::where('kasir_id', $kasir->id)->where('terkunci', false)->count();

        $response = $this->actingAs($kasir)->post('/kasir/shift/buka', ['modal_awal' => 200000]);

        $response->assertRedirect(route('kasir.shift.index'));
        $response->assertSessionHas('error');
        $this->assertSame($jumlahAwal, Shift::where('kasir_id', $kasir->id)->where('terkunci', false)->count());
    }

    public function test_transaksi_tidak_bisa_memakai_shift_yang_sudah_tertutup(): void
    {
        $kasir = $this->pengguna('kasir');
        $shiftTertutup = Shift::where('kasir_id', $kasir->id)->where('terkunci', true)->firstOrFail();

        $this->expectException(ValidationException::class);

        app(TransaksiService::class)->simpan(
            $kasir,
            $shiftTertutup,
            [['kode' => 'B001', 'jumlah' => 1]],
            'tunai',
            100000,
            'uji-shift-tertutup',
        );
    }

    public function test_transaksi_lunas_tidak_dapat_diubah(): void
    {
        $transaksi = Transaksi::where('status', 'lunas')->firstOrFail();
        $totalAwal = (float) $transaksi->total;

        try {
            $transaksi->update(['total' => 1]);
            $this->fail('Transaksi lunas seharusnya tidak dapat diubah.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('transaksi', $e->errors());
        }

        $this->assertSame($totalAwal, (float) $transaksi->fresh()->total);
    }

    public function test_pemilik_dapat_menandai_transaksi_diduga_duplikat(): void
    {
        $transaksi = Transaksi::where('no_transaksi', 'TRX-'.now()->subDays(2)->format('Ymd').'-0008')->firstOrFail();
        $pemilik = $this->pengguna('pemilik');

        $this->assertSame('lunas', $transaksi->status);

        $this->actingAs($pemilik)
            ->get(route('pemilik.transaksi.show', $transaksi))
            ->assertOk()
            ->assertSee('Tandai Diduga Duplikat')
            ->assertSee('Sistem menemukan transaksi lain dengan rincian dan total identik');

        $this->actingAs($pemilik)
            ->post(route('pemilik.transaksi.tandai', $transaksi), ['alasan' => 'Rincian sama dengan transaksi lain.'])
            ->assertRedirect();

        $transaksi->refresh();
        $this->assertSame('diduga_duplikat', $transaksi->status);
        $this->assertSame('Rincian sama dengan transaksi lain.', $transaksi->catatan_pemeriksaan);
        $this->assertSame($pemilik->id, $transaksi->diperiksa_oleh);
        $this->assertNotNull($transaksi->diperiksa_pada);
        $this->assertDatabaseHas('jejak_perubahan', [
            'pengguna_id' => $pemilik->id,
            'tabel' => 'transaksi',
            'aksi' => 'TANDAI_DUPLIKAT',
            'nilai_baru' => 'status=diduga_duplikat; no_transaksi='.$transaksi->no_transaksi,
            'alasan' => 'Rincian sama dengan transaksi lain.',
        ]);

        $this->actingAs($pemilik)
            ->get(route('pemilik.transaksi.show', $transaksi))
            ->assertOk()
            ->assertSee($transaksi->no_transaksi)
            ->assertSee($pemilik->nama)
            ->assertSee('Rincian sama dengan transaksi lain.');
    }

    public function test_alasan_penandaan_wajib_dan_tidak_menyimpan_jika_kosong(): void
    {
        $transaksi = Transaksi::where('no_transaksi', 'TRX-'.now()->subDays(2)->format('Ymd').'-0008')->firstOrFail();
        $jumlahJejak = JejakPerubahan::where('tabel', 'transaksi')->where('aksi', 'TANDAI_DUPLIKAT')->count();

        $this->actingAs($this->pengguna('pemilik'))
            ->from(route('pemilik.transaksi.show', $transaksi))
            ->post(route('pemilik.transaksi.tandai', $transaksi), ['alasan' => ''])
            ->assertRedirect(route('pemilik.transaksi.show', $transaksi))
            ->assertSessionHasErrorsIn('tandaiDuplikat', ['alasan']);

        $this->get(route('pemilik.transaksi.show', $transaksi))
            ->assertOk()
            ->assertSee('Alasan pemeriksaan wajib diisi.')
            ->assertSee('bootstrap.Modal.getOrCreateInstance', false)
            ->assertSee('is-invalid', false);

        $this->assertSame('lunas', $transaksi->fresh()->status);
        $this->assertSame($jumlahJejak, JejakPerubahan::where('tabel', 'transaksi')->where('aksi', 'TANDAI_DUPLIKAT')->count());
    }

    public function test_hanya_pemilik_dapat_menandai_transaksi_dan_transaksi_harus_terdeteksi(): void
    {
        $duplikat = Transaksi::where('no_transaksi', 'TRX-'.now()->subDays(2)->format('Ymd').'-0008')->firstOrFail();
        $transaksiBiasa = Transaksi::where('no_transaksi', 'TRX-'.now()->format('Ymd').'-0002')->firstOrFail();

        $this->actingAs($this->pengguna('kasir'))
            ->post(route('pemilik.transaksi.tandai', $duplikat), ['alasan' => 'Transaksi memiliki rincian serupa.'])
            ->assertForbidden();

        $this->actingAs($this->pengguna('pemilik'))
            ->get(route('pemilik.transaksi.show', $transaksiBiasa))
            ->assertOk()
            ->assertDontSee('Tandai Diduga Duplikat');

        $this->actingAs($this->pengguna('pemilik'))
            ->post(route('pemilik.transaksi.tandai', $transaksiBiasa), ['alasan' => 'Transaksi memiliki rincian serupa.'])
            ->assertSessionHas('error');

        $this->assertSame('lunas', $transaksiBiasa->fresh()->status);
    }
}
