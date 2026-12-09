@extends('layouts.app')

@section('title', 'Laporan Penjualan')
@section('crumb', 'Laporan Penjualan')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Laporan Penjualan &amp; Laba</h1>
            <p>Rekap penjualan, laba kotor, barang terlaris, stok menipis, penerimaan, retur, dan shift pada rentang tanggal yang dipilih.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('pemilik.laporan.export', request()->query()) }}" class="btn btn-outline-primary">
                 Export CSV
            </a>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-12 col-md-4 col-lg-3">
                    <label class="form-label">Dari Tanggal</label>
                    <input type="date" name="dari" value="{{ $dari->toDateString() }}" class="form-control">
                </div>
                <div class="col-12 col-md-4 col-lg-3">
                    <label class="form-label">Sampai Tanggal</label>
                    <input type="date" name="sampai" value="{{ $sampai->toDateString() }}" class="form-control">
                </div>
                <div class="col-12 col-md-4 col-lg-3">
                    <button class="btn btn-primary w-100"> Terapkan</button>
                </div>
                <div class="col-12 col-lg-3 text-lg-end">
                    <span class="soft-badge blue">{{ $dari->format('d/m/Y') }} — {{ $sampai->format('d/m/Y') }}</span>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-12 col-xl-8">
            <div class="card h-100">
                <div class="card-header"><div><h2>Penjualan Harian</h2><div class="sub">Nilai transaksi lunas per hari</div></div></div>
                <div class="card-body">
                    @if ($harian->isEmpty())
                        <div class="empty-state"><p>Belum ada transaksi pada rentang ini.</p></div>
                    @else
                        <div class="table-responsive">
                            <table class="table">
                                <thead><tr><th>Tanggal</th><th>Transaksi</th><th>Subtotal</th><th>Diskon</th><th>Total</th><th>Laba</th></tr></thead>
                                <tbody>
                                @foreach ($harian as $row)
                                    <tr>
                                        <td class="fw-semibold">{{ $row['tanggal']->format('d/m/Y') }}</td>
                                        <td>{{ $row['jumlah'] }}</td>
                                        <td>Rp{{ number_format($row['subtotal'], 0, ',', '.') }}</td>
                                        <td>Rp{{ number_format($row['diskon'], 0, ',', '.') }}</td>
                                        <td class="fw-semibold">Rp{{ number_format($row['total'], 0, ',', '.') }}</td>
                                        <td>Rp{{ number_format($row['laba'], 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                                </tbody>
                                <tfoot>
                                <tr class="fw-bold">
                                    <td>Total</td><td>{{ $jumlahTransaksi }}</td>
                                    <td>Rp{{ number_format($totalSubtotal, 0, ',', '.') }}</td>
                                    <td>Rp{{ number_format($totalDiskon, 0, ',', '.') }}</td>
                                    <td>Rp{{ number_format($totalPenjualan, 0, ',', '.') }}</td>
                                    <td>Rp{{ number_format($labaKotor, 0, ',', '.') }}</td>
                                </tr>
                                </tfoot>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-4">
            <div class="card h-100">
                <div class="card-header"><div><h2>Barang Terlaris</h2><div class="sub">Berdasarkan jumlah terjual</div></div></div>
                <div class="card-body p-0">
                    @if ($terlaris->isEmpty())
                        <div class="empty-state"><p>Belum ada data.</p></div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead><tr><th>#</th><th>Barang</th><th>Terjual</th><th>Nilai</th></tr></thead>
                                <tbody>
                                @foreach ($terlaris as $i => $row)
                                    <tr>
                                        <td>{{ $i + 1 }}</td>
                                        <td>
                                            <div class="fw-semibold">{{ $row->barang?->nama ?? $row->kode_barang }}</div>
                                            <div class="text-muted" style="font-size:.71rem">{{ $row->barang?->kategori }}</div>
                                        </td>
                                        <td><span class="soft-badge green">{{ (int) $row->total_terjual }}</span></td>
                                        <td>Rp{{ number_format((float) $row->total_nilai, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div>
                        <h2>Laba Kotor per Barang</h2>
                        <div class="sub">Rumus: (harga jual − harga beli) × jumlah terjual. Harga per unit mengikuti rata-rata tertimbang harga saat transaksi.</div>
                    </div>
                </div>
                <div class="card-body p-0">
                    @if ($labaPerBarang->isEmpty())
                        <div class="empty-state"><p>Tidak ada penjualan barang pada rentang tanggal ini.</p></div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Nama Barang</th>
                                        <th>Harga Beli</th>
                                        <th>Harga Jual</th>
                                        <th>Jumlah Terjual</th>
                                        <th>Laba Kotor per Unit</th>
                                        <th>Total Laba Kotor per Barang</th>
                                    </tr>
                                </thead>
                                <tbody>
                                @foreach ($labaPerBarang as $row)
                                    <tr>
                                        <td class="fw-semibold">{{ $row->barang?->nama ?? $row->kode_barang }}</td>
                                        <td>Rp{{ number_format((float) $row->harga_beli, 0, ',', '.') }}</td>
                                        <td>Rp{{ number_format((float) $row->harga_jual, 0, ',', '.') }}</td>
                                        <td>{{ (int) $row->jumlah_terjual }} {{ $row->barang?->satuan }}</td>
                                        <td>Rp{{ number_format((float) $row->laba_kotor_per_unit, 0, ',', '.') }}</td>
                                        <td class="fw-semibold">Rp{{ number_format((float) $row->total_laba_kotor, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-6">
            <div class="card h-100">
                <div class="card-header"><div><h2>Stok Menipis</h2><div class="sub">Saat laporan dibuat</div></div></div>
                <div class="card-body p-0">
                    @if ($stokMenipis->isEmpty())
                        <div class="empty-state"><p>Semua stok aman.</p></div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead><tr><th>Barang</th><th>Stok</th><th>Minimum</th><th>Kurang</th></tr></thead>
                                <tbody>
                                @foreach ($stokMenipis as $b)
                                    <tr>
                                        <td class="fw-semibold">{{ $b->nama }}</td>
                                        <td>{{ $b->stok }}</td>
                                        <td>{{ $b->stok_minimum }}</td>
                                        <td><span class="soft-badge red">{{ max(0, $b->stok_minimum - $b->stok) }}</span></td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-6">
            <div class="card h-100">
                <div class="card-header"><div><h2>Penerimaan Barang</h2><div class="sub">Total kerugian barang rusak: Rp{{ number_format($kerugianRusak, 0, ',', '.') }}</div></div></div>
                <div class="card-body p-0">
                    @if ($penerimaan->isEmpty())
                        <div class="empty-state"><p>Tidak ada penerimaan pada rentang ini.</p></div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead><tr><th>Faktur</th><th>Pemasok</th><th>Tanggal</th><th>Status</th><th>Rusak</th></tr></thead>
                                <tbody>
                                @foreach ($penerimaan as $p)
                                    <tr>
                                        <td class="fw-semibold">{{ $p->no_faktur }}</td>
                                        <td>{{ $p->pemasok?->nama }}</td>
                                        <td>{{ $p->tanggal->format('d/m/Y') }}</td>
                                        <td>
                                            @if ($p->status_verifikasi === 'disetujui')<span class="soft-badge green">Disetujui</span>
                                            @elseif ($p->status_verifikasi === 'menunggu')<span class="soft-badge amber">Menunggu</span>
                                            @else<span class="soft-badge red">Ditolak</span>@endif
                                        </td>
                                        <td>{{ $p->detail->sum('jumlah_rusak') }} unit</td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-6">
            <div class="card h-100">
                <div class="card-header"><div><h2>Retur</h2></div></div>
                <div class="card-body p-0">
                    @if ($retur->isEmpty())
                        <div class="empty-state"><p>Tidak ada retur pada rentang ini.</p></div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead><tr><th>No. Retur</th><th>Barang</th><th>Jumlah</th><th>Layak Jual</th><th>Status</th></tr></thead>
                                <tbody>
                                @foreach ($retur as $r)
                                    <tr>
                                        <td class="fw-semibold">{{ $r->no_retur }}</td>
                                        <td>{{ $r->barang?->nama }}</td>
                                        <td>{{ $r->jumlah }}</td>
                                        <td>{{ $r->layak_jual ? 'Ya' : 'Tidak' }}</td>
                                        <td>
                                            @if ($r->status === 'disetujui')<span class="soft-badge green">Disetujui</span>
                                            @elseif ($r->status === 'menunggu')<span class="soft-badge amber">Menunggu</span>
                                            @else<span class="soft-badge red">Ditolak</span>@endif
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-6">
            <div class="card h-100">
                <div class="card-header"><div><h2>Shift Kasir</h2></div></div>
                <div class="card-body p-0">
                    @if ($shift->isEmpty())
                        <div class="empty-state"><p>Tidak ada shift pada rentang ini.</p></div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead><tr><th>Kasir</th><th>Buka</th><th>Tutup</th><th>Selisih</th><th>Status</th></tr></thead>
                                <tbody>
                                @foreach ($shift as $s)
                                    <tr>
                                        <td class="fw-semibold">{{ $s->kasir?->nama }}</td>
                                        <td>{{ $s->waktu_buka?->format('d/m H:i') }}</td>
                                        <td>{{ $s->waktu_tutup?->format('d/m H:i') ?? '—' }}</td>
                                        <td>
                                            @if ($s->selisih === null)
                                                <span class="text-muted">—</span>
                                            @else
                                                <span class="soft-badge {{ (float) $s->selisih == 0 ? 'green' : 'red' }}">Rp{{ number_format((float) $s->selisih, 0, ',', '.') }}</span>
                                            @endif
                                        </td>
                                        <td>{{ $s->terkunci ? 'Terkunci' : 'Aktif' }}</td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

