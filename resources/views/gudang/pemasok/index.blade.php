@extends('layouts.app')

@section('title', 'Data Pemasok')
@section('crumb', 'Data Pemasok')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Data Pemasok</h1>
            <p>Kelola informasi pemasok untuk pencatatan penerimaan barang.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('gudang.pemasok.create') }}" class="btn btn-primary"> Tambah Pemasok</a>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div><h2>Daftar Pemasok</h2></div>
            <form method="GET" class="table-toolbar">
                <div class="search-box">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nama / kontak">
                </div>
                <button class="btn btn-outline-primary btn-sm" type="submit">Cari</button>
            </form>
        </div>
        <div class="card-body p-0">
            @if ($pemasok->isEmpty())
                <div class="empty-state"><p>Belum ada pemasok yang cocok.</p></div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead><tr><th>Nama Pemasok</th><th>Kontak</th><th>Alamat</th><th>Penerimaan</th><th class="text-end">Aksi</th></tr></thead>
                        <tbody>
                        @foreach ($pemasok as $p)
                            <tr>
                                <td class="fw-semibold">{{ $p->nama }}</td>
                                <td>{{ $p->kontak ?: '—' }}</td>
                                <td>{{ $p->alamat ?: '—' }}</td>
                                <td>{{ $p->penerimaan_count }}</td>
                                <td class="text-end">
                                    <a href="{{ route('gudang.pemasok.edit', $p) }}" class="btn btn-sm btn-outline-primary">
                                         Edit
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        @if ($pemasok->hasPages())
            <div class="card-body pt-0">{{ $pemasok->links() }}</div>
        @endif
    </div>
@endsection
