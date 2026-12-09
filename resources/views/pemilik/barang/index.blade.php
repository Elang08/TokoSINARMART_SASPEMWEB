@extends('layouts.app')

@section('title', 'Harga Barang')
@section('crumb', 'Harga Barang')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Harga Barang</h1>
            <p>Pemilik dapat menetapkan harga jual, harga beli, dan stok minimum. Setiap perubahan wajib disertai alasan dan tercatat di jejak perubahan.</p>
        </div>
    </div>

    <div class="alert alert-info d-flex align-items-start gap-2">
        
        <div>
            Aturan bisnis: harga jual <strong>tidak boleh di bawah harga beli</strong>. Admin gudang tidak dapat menetapkan harga jual di bawah harga beli;
            hanya pemilik yang dapat mengubah harga melalui halaman ini, dan tetap dengan batas harga beli.
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div><h2>Daftar Harga</h2></div>
            <form method="GET" class="table-toolbar">
                <div class="search-box">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari kode / nama barang">
                </div>
                <button class="btn btn-outline-primary btn-sm" type="submit">Cari</button>
            </form>
        </div>
        <div class="card-body p-0">
            @if ($barang->isEmpty())
                <div class="empty-state"><p>Tidak ada barang yang cocok.</p></div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                        <tr><th>Kode</th><th>Barang</th><th>Harga Beli</th><th>Harga Jual</th><th>Margin</th><th>Stok</th><th>Min.</th><th class="text-end">Aksi</th></tr>
                        </thead>
                        <tbody>
                        @foreach ($barang as $b)
                            <tr>
                                <td><code style="font-size:.78rem">{{ $b->kode }}</code></td>
                                <td>
                                    <div class="fw-semibold">{{ $b->nama }}</div>
                                    <div class="text-muted" style="font-size:.71rem">{{ $b->kategori }} &middot; {{ $b->satuan }}</div>
                                </td>
                                <td>Rp{{ number_format((float) $b->harga_beli, 0, ',', '.') }}</td>
                                <td class="fw-semibold">Rp{{ number_format((float) $b->harga_jual, 0, ',', '.') }}</td>
                                <td>
                                    <span class="soft-badge {{ $b->margin() >= 0 ? 'green' : 'red' }}">
                                        Rp{{ number_format($b->margin(), 0, ',', '.') }}
                                    </span>
                                </td>
                                <td>{{ $b->stok }}</td>
                                <td>{{ $b->stok_minimum }}</td>
                                <td class="text-end">
                                    <a href="{{ route('pemilik.barang.edit', $b) }}" class="btn btn-sm btn-outline-primary">
                                         Atur
                                    </a>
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
