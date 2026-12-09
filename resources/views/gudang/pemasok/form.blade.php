@extends('layouts.app')

@section('title', $mode === 'create' ? 'Tambah Pemasok' : 'Edit Pemasok')
@section('crumb', 'Data Pemasok / ' . ($mode === 'create' ? 'Tambah' : 'Edit'))

@section('content')
    <div class="page-heading">
        <div>
            <h1>{{ $mode === 'create' ? 'Tambah Pemasok' : 'Edit Data Pemasok' }}</h1>
            <p>Informasi pemasok digunakan saat mencatat penerimaan barang.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('gudang.pemasok.index') }}" class="btn btn-outline-secondary"> Kembali</a>
        </div>
    </div>

    <div class="row">
        <div class="col-12 col-xl-8">
            <form method="POST" action="{{ $mode === 'create' ? route('gudang.pemasok.store') : route('gudang.pemasok.update', $pemasok) }}">
                @csrf
                @if ($mode === 'edit') @method('PUT') @endif
                @if ($mode === 'create') <input type="hidden" name="dari_daftar" value="1"> @endif

                <div class="card">
                    <div class="card-header"><div><h2>Informasi Pemasok</h2><div class="sub">Nama wajib diisi</div></div></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="nama" class="form-label">Nama Pemasok *</label>
                            <input id="nama" type="text" name="nama" class="form-control @error('nama') is-invalid @enderror"
                                   value="{{ old('nama', $pemasok->nama) }}" maxlength="120" required autofocus>
                            @error('nama')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label for="kontak" class="form-label">Kontak</label>
                            <input id="kontak" type="text" name="kontak" class="form-control @error('kontak') is-invalid @enderror"
                                   value="{{ old('kontak', $pemasok->kontak) }}" maxlength="80">
                            @error('kontak')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label for="alamat" class="form-label">Alamat</label>
                            <textarea id="alamat" name="alamat" rows="3" maxlength="200" class="form-control @error('alamat') is-invalid @enderror">{{ old('alamat', $pemasok->alamat) }}</textarea>
                            @error('alamat')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary"> Simpan Pemasok</button>
                            <a href="{{ route('gudang.pemasok.index') }}" class="btn btn-outline-secondary">Batal</a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection
