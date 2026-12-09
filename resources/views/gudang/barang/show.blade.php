@extends('layouts.app')

@section('title', 'Detail Barang')
@section('crumb', 'Data Barang / Detail')

@section('content')
    <div class="page-heading">
        <div>
            <h1>{{ $barang->nama }}</h1>
            <p>{{ $barang->kode }} &middot; {{ $barang->kategori }} &middot; {{ $barang->satuan }}</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('gudang.barang.index') }}" class="btn btn-outline-secondary"> Kembali</a>
            <a href="{{ route('gudang.barang.edit', $barang) }}" class="btn btn-primary"> Edit Barang</a>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-12 col-xl-4">
            <div class="card mb-3">
                <div class="card-header"><div><h2>Informasi</h2></div></div>
                <div class="card-body">
                    <div class="summary-line"><span>Status</span><strong>{{ $barang->aktif ? 'Aktif' : 'Nonaktif' }}</strong></div>
                    <div class="summary-line"><span>Harga Beli</span><strong>Rp{{ number_format((float) $barang->harga_beli, 0, ',', '.') }}</strong></div>
                    <div class="summary-line"><span>Harga Jual</span><strong>Rp{{ number_format((float) $barang->harga_jual, 0, ',', '.') }}</strong></div>
                    <div class="summary-line"><span>Margin</span><strong>Rp{{ number_format($barang->margin(), 0, ',', '.') }}</strong></div>
                    <div class="summary-line"><span>Stok</span><strong>{{ $barang->stok }} {{ $barang->satuan }}</strong></div>
                    <div class="summary-line"><span>Stok Minimum</span><strong>{{ $barang->stok_minimum }}</strong></div>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-8">
            <div class="card">
                <div class="card-header"><div><h2>Riwayat Penjualan Terakhir</h2><div class="sub">10 transaksi terakhir yang memuat barang ini</div></div></div>
                <div class="card-body p-0">
                    @if ($riwayat->isEmpty())
                        <div class="empty-state"><p>Barang ini belum pernah terjual.</p></div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead><tr><th>No. Transaksi</th><th>Waktu</th><th>Jumlah</th><th>Harga</th><th>Status</th></tr></thead>
                                <tbody>
                                @foreach ($riwayat as $d)
                                    <tr>
                                        <td class="fw-semibold">{{ $d->transaksi?->no_transaksi }}</td>
                                        <td>{{ $d->transaksi?->waktu?->format('d/m/Y H:i') }}</td>
                                        <td>{{ $d->jumlah }}</td>
                                        <td>Rp{{ number_format((float) $d->harga_satuan, 0, ',', '.') }}</td>
                                        <td>
                                            @if ($d->transaksi?->status === 'lunas')<span class="soft-badge green">Lunas</span>
                                            @else<span class="soft-badge amber">Diduga Duplikat</span>@endif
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
    </div>
@endsection
