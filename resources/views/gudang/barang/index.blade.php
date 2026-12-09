@extends('layouts.app')

@section('title', 'Data Barang')
@section('crumb', 'Data Barang')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Data Barang</h1>
            <p>Kelola master barang. Barang tidak dihapus permanen, melainkan dinonaktifkan agar riwayat transaksi tetap utuh.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('gudang.barang.create') }}" class="btn btn-primary"> Tambah Barang</a>
        </div>
    </div>

    @if ($jumlahMenipis > 0)
        <div class="alert alert-warning d-flex align-items-center gap-2">
            
            <div class="flex-grow-1">{{ $jumlahMenipis }} barang berada di bawah stok minimum.</div>
            <a href="{{ route('gudang.barang.index', ['menipis' => 1]) }}" class="btn btn-sm btn-warning">Lihat</a>
        </div>
    @endif

    <div class="card">
        <div class="card-header">
            <div><h2>Daftar Barang</h2></div>
            <form method="GET" class="table-toolbar">
                <div class="search-box">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari kode / nama">
                </div>
                <select name="kategori" class="form-select" style="width:auto" onchange="this.form.submit()">
                    <option value="">Semua kategori</option>
                    @foreach ($kategori as $k)
                        <option value="{{ $k }}" @selected(request('kategori') === $k)>{{ $k }}</option>
                    @endforeach
                </select>
                <select name="status" class="form-select" style="width:auto" onchange="this.form.submit()">
                    <option value="">Semua status</option>
                    <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
                </select>
                <button class="btn btn-outline-primary btn-sm" type="submit">Filter</button>
            </form>
        </div>
        <div class="card-body p-0">
            @if ($barang->isEmpty())
                <div class="empty-state"><p>Tidak ada barang yang cocok.</p></div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead><tr><th>Kode</th><th>Nama Barang</th><th>Kategori</th><th>Harga Beli</th><th>Harga Jual</th><th>Stok</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                        <tbody>
                        @foreach ($barang as $b)
                            <tr>
                                <td><code style="font-size:.78rem">{{ $b->kode }}</code></td>
                                <td>
                                    <a href="{{ route('gudang.barang.show', $b) }}" class="fw-semibold text-reset">{{ $b->nama }}</a>
                                    <div class="text-muted" style="font-size:.71rem">{{ $b->satuan }}</div>
                                </td>
                                <td>{{ $b->kategori }}</td>
                                <td>Rp{{ number_format((float) $b->harga_beli, 0, ',', '.') }}</td>
                                <td>Rp{{ number_format((float) $b->harga_jual, 0, ',', '.') }}</td>
                                <td>
                                    <span class="soft-badge {{ $b->stok == 0 ? 'red' : ($b->isStokMenipis() ? 'amber' : 'green') }}">
                                        {{ $b->stok }}
                                    </span>
                                    <div class="text-muted" style="font-size:.68rem">min {{ $b->stok_minimum }}</div>
                                </td>
                                <td>
                                    @if ($b->aktif)<span class="soft-badge green">Aktif</span>
                                    @else<span class="soft-badge gray">Nonaktif</span>@endif
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('gudang.barang.edit', $b) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                    <form method="POST" action="{{ route('gudang.barang.toggle', $b) }}" class="d-inline"
                                          data-confirm="Yakin ingin {{ $b->aktif ? 'menonaktifkan' : 'mengaktifkan' }} barang {{ $b->nama }}?">
                                        @csrf
                                        <button class="btn btn-sm {{ $b->aktif ? 'btn-outline-danger' : 'btn-outline-success' }}" title="Ubah status">
                                            {{ $b->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        @if ($barang->hasPages())
            <div class="card-body pt-0">{{ $barang->links() }}</div>
        @endif
    </div>
@endsection
