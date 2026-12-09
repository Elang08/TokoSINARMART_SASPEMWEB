@extends('layouts.app')

@section('title', 'Barang Rusak')
@section('crumb', 'Barang Rusak')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Barang Rusak</h1>
            <p>Barang rusak yang tercatat pada penerimaan. Barang rusak tidak menambah stok dan nilainya dicatat sebagai kerugian.</p>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div><h2>Daftar Barang Rusak</h2></div>
            <form method="GET" class="table-toolbar">
                <div class="search-box">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nama barang">
                </div>
                <button class="btn btn-outline-primary btn-sm" type="submit">Cari</button>
            </form>
        </div>
        <div class="card-body p-0">
            @if ($detail->isEmpty())
                <div class="empty-state"><p>Tidak ada barang rusak tercatat.</p></div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead><tr><th>Barang</th><th>Faktur</th><th>Pemasok</th><th>Tanggal</th><th>Rusak</th><th>Kerugian</th><th>Catatan</th></tr></thead>
                        <tbody>
                        @foreach ($detail as $d)
                            <tr>
                                <td class="fw-semibold">{{ $d->barang?->nama ?? $d->kode_barang }}</td>
                                <td>{{ $d->penerimaan?->no_faktur }}</td>
                                <td>{{ $d->penerimaan?->pemasok?->nama ?? '-' }}</td>
                                <td>{{ $d->penerimaan?->tanggal?->format('d/m/Y') }}</td>
                                <td><span class="soft-badge red">{{ $d->jumlah_rusak }} unit</span></td>
                                <td>Rp{{ number_format((float) $d->barang?->harga_beli * (int) $d->jumlah_rusak, 0, ',', '.') }}</td>
                                <td>{{ $d->catatan ?? '—' }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        @if ($detail->hasPages())
            <div class="card-body pt-0">{{ $detail->links() }}</div>
        @endif
    </div>
@endsection
