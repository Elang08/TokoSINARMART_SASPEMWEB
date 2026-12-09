@extends('layouts.app')

@section('title', 'Kelola Pengguna')
@section('crumb', 'Kelola Pengguna')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Kelola Pengguna</h1>
            <p>Tambah akun untuk setiap peran, perbarui data, dan nonaktifkan akun tanpa menghapus riwayatnya.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('pemilik.pengguna.create') }}" class="btn btn-primary">
                 Tambah Pengguna
            </a>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div><h2>Daftar Pengguna</h2></div>
            <form method="GET" class="table-toolbar">
                <div class="search-box">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nama / username">
                </div>
                <select name="peran" class="form-select" style="width:auto" onchange="this.form.submit()">
                    <option value="">Semua peran</option>
                    <option value="pemilik" @selected(request('peran') === 'pemilik')>Pemilik</option>
                    <option value="admin_gudang" @selected(request('peran') === 'admin_gudang')>Admin Gudang</option>
                    <option value="kasir" @selected(request('peran') === 'kasir')>Kasir</option>
                    <option value="pemasok" @selected(request('peran') === 'pemasok')>Pemasok</option>
                </select>
                <button class="btn btn-outline-primary btn-sm" type="submit">Filter</button>
            </form>
        </div>
        <div class="card-body p-0">
            @if ($pengguna->isEmpty())
                <div class="empty-state"><p>Tidak ada pengguna yang cocok.</p></div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                        <tr><th>Nama</th><th>Username</th><th>Email</th><th>Peran</th><th>Pemasok</th><th>Status</th><th class="text-end">Aksi</th></tr>
                        </thead>
                        <tbody>
                        @foreach ($pengguna as $u)
                            <tr data-row>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="avatar" style="width:32px;height:32px;font-size:.76rem">{{ strtoupper(substr($u->nama, 0, 1)) }}</span>
                                        <span class="fw-semibold">{{ $u->nama }}</span>
                                    </div>
                                </td>
                                <td><code style="font-size:.78rem">{{ $u->username }}</code></td>
                                <td>{{ $u->email ?? '—' }}</td>
                                <td>
                                    @if ($u->peran === 'pemilik')<span class="soft-badge violet">Pemilik</span>
                                    @elseif ($u->peran === 'admin_gudang')<span class="soft-badge blue">Admin Gudang</span>
                                    @elseif ($u->peran === 'pemasok')<span class="soft-badge blue">Pemasok</span>
                                    @else<span class="soft-badge gray">Kasir</span>@endif
                                </td>
                                <td>{{ $u->pemasok?->nama ?? '—' }}</td>
                                <td>
                                    @if ($u->aktif)
                                        <span class="soft-badge green"> Aktif</span>
                                    @else
                                        <span class="soft-badge red"> Nonaktif</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('pemilik.pengguna.edit', $u) }}" class="btn btn-sm btn-outline-primary" title="Edit pengguna" aria-label="Edit pengguna {{ $u->nama }}">
                                        <i class="bi bi-pencil" aria-hidden="true"></i> Edit
                                    </a>
                                    @if ($u->id !== auth()->id())
                                        <form method="POST" action="{{ route('pemilik.pengguna.toggle', $u) }}" class="d-inline"
                                              data-confirm="Yakin ingin {{ $u->aktif ? 'menonaktifkan' : 'mengaktifkan' }} akun {{ $u->nama }}?">
                                            @csrf
                                            <button type="submit" class="btn btn-sm {{ $u->aktif ? 'btn-outline-danger' : 'btn-outline-success' }}" title="Ubah status">
                                                {{ $u->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        @if ($pengguna->hasPages())
            <div class="card-body pt-0">{{ $pengguna->links() }}</div>
        @endif
    </div>
@endsection
