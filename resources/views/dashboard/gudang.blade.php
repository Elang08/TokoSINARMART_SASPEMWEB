@extends('layouts.app')

@section('title', 'Dashboard Admin Gudang')
@section('crumb', 'Dashboard Admin Gudang')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Dashboard Gudang</h1>
            <p>Kelola barang, stok, pemasok, dan penerimaan.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('gudang.pesanan-restok.create') }}" class="btn btn-outline-primary">
                Buat Pesanan Restok
            </a>
            <a href="{{ route('gudang.penerimaan.create') }}" class="btn btn-outline-primary">
                 Catat Penerimaan
            </a>
            <a href="{{ route('gudang.barang.create') }}" class="btn btn-primary">
                 Tambah Barang
            </a>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-12 col-xl-6">
            <div class="card h-100">
                <div class="card-header">
                    <div><h2>Peringatan Stok</h2><div class="sub">Barang aktif di bawah stok minimum</div></div>
                    <a href="{{ route('gudang.stok.index') }}" class="btn btn-sm btn-outline-primary ms-auto">Lihat stok</a>
                </div>
                <div class="card-body p-0">
                    @if ($stokMenipis->isEmpty())
                        <div class="empty-state"><p>Semua stok dalam kondisi aman.</p></div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead><tr><th>Barang</th><th>Stok</th><th>Minimum</th><th>Status</th><th></th></tr></thead>
                                <tbody>
                                @foreach ($stokMenipis as $b)
                                    <tr>
                                        <td>
                                            <div class="fw-semibold">{{ $b->nama }}</div>
                                            <div class="text-muted" style="font-size:.71rem">{{ $b->kode }} &middot; {{ $b->kategori }}</div>
                                        </td>
                                        <td class="fw-bold">{{ $b->stok }}</td>
                                        <td>{{ $b->stok_minimum }}</td>
                                        <td>
                                            <span class="soft-badge {{ $b->stok == 0 ? 'red' : 'amber' }}">
                                                {{ $b->stok == 0 ? 'Habis' : 'Menipis' }}
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <a href="{{ route('gudang.barang.edit', $b) }}" class="btn btn-sm btn-outline-primary">Kelola</a>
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
                <div class="card-header">
                    <div><h2>Penerimaan Terbaru</h2><div class="sub">5 faktur terakhir</div></div>
                    <a href="{{ route('gudang.penerimaan.index') }}" class="btn btn-sm btn-outline-primary ms-auto">Semua</a>
                </div>
                <div class="card-body">
                    @forelse ($penerimaanTerbaru as $p)
                        <div class="d-flex align-items-start gap-2 py-2 border-bottom">
                            <div class="flex-grow-1">
                                <a href="{{ route('gudang.penerimaan.show', $p) }}" class="fw-semibold text-reset" style="font-size:.83rem">{{ $p->no_faktur }}</a>
                                <div class="text-muted" style="font-size:.72rem">{{ $p->pemasok?->nama ?? '-' }} &middot; {{ $p->tanggal->format('d/m/Y') }}</div>
                            </div>
                            @if ($p->status_verifikasi === 'menunggu')
                                <span class="soft-badge amber">Menunggu</span>
                            @elseif ($p->status_verifikasi === 'disetujui')
                                <span class="soft-badge green">Disetujui</span>
                            @else
                                <span class="soft-badge red">Ditolak</span>
                            @endif
                        </div>
                    @empty
                        <div class="empty-state"><p>Belum ada penerimaan.</p></div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-6">
            <div class="card h-100">
                <div class="card-header">
                    <div><h2>Barang Terbaru</h2><div class="sub">Barang yang terakhir ditambahkan</div></div>
                    <a href="{{ route('gudang.barang.index') }}" class="btn btn-sm btn-outline-primary ms-auto">Semua</a>
                </div>
                <div class="card-body p-0">
                    @if ($barangTerbaru->isEmpty())
                        <div class="empty-state"><p>Belum ada data barang.</p></div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead><tr><th>Barang</th><th>Kategori</th><th>Stok</th></tr></thead>
                                <tbody>
                                @foreach ($barangTerbaru as $barang)
                                    <tr>
                                        <td><a href="{{ route('gudang.barang.show', $barang) }}" class="fw-semibold">{{ $barang->nama }}</a></td>
                                        <td>{{ $barang->kategori }}</td>
                                        <td>{{ $barang->stok }} {{ $barang->satuan }}</td>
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
                <div class="card-header">
                    <div><h2>Pesanan Restok Terbaru</h2><div class="sub">Pesanan dari pemasok</div></div>
                    <a href="{{ route('gudang.pesanan-restok.index') }}" class="btn btn-sm btn-outline-primary ms-auto">Semua</a>
                </div>
                <div class="card-body p-0">
                    @if ($pesananRestokTerbaru->isEmpty())
                        <div class="empty-state"><p>Belum ada pesanan restok.</p></div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead><tr><th>No. Pesanan</th><th>Pemasok</th><th>Status</th></tr></thead>
                                <tbody>
                                @foreach ($pesananRestokTerbaru as $pesanan)
                                    <tr>
                                        <td class="fw-semibold">{{ $pesanan->no_pesanan }}</td>
                                        <td>{{ $pesanan->pemasok->nama }}</td>
                                        <td>{{ $pesanan->labelPengiriman() }}</td>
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
                    <div><h2>Barang Rusak Terakhir</h2><div class="sub">Stok tidak bertambah untuk barang rusak</div></div>
                    <a href="{{ route('gudang.penerimaan.rusak') }}" class="btn btn-sm btn-outline-primary ms-auto">Lihat semua</a>
                </div>
                <div class="card-body p-0">
                    @if ($barangRusak->isEmpty())
                        <div class="empty-state"><p>Tidak ada barang rusak tercatat.</p></div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead><tr><th>Barang</th><th>Faktur</th><th>Pemasok</th><th>Rusak</th><th>Tanggal</th></tr></thead>
                                <tbody>
                                @foreach ($barangRusak as $d)
                                    <tr>
                                        <td class="fw-semibold">{{ $d->barang?->nama ?? $d->kode_barang }}</td>
                                        <td>{{ $d->penerimaan?->no_faktur }}</td>
                                        <td>{{ $d->penerimaan?->pemasok?->nama ?? '-' }}</td>
                                        <td><span class="soft-badge red">{{ $d->jumlah_rusak }} unit</span></td>
                                        <td>{{ $d->penerimaan?->tanggal?->format('d/m/Y') }}</td>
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
