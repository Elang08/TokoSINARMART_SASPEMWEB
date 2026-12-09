@extends('layouts.app')

@section('title', $mode === 'create' ? 'Tambah Barang' : 'Edit Barang')
@section('crumb', 'Data Barang / ' . ($mode === 'create' ? 'Tambah' : 'Edit'))

@section('content')
    <div class="page-heading">
        <div>
            <h1>{{ $mode === 'create' ? 'Tambah Barang Baru' : 'Edit Data Barang' }}</h1>
            <p>{{ $mode === 'create' ? 'Kode barang harus unik dan tidak dapat diubah setelah disimpan.' : 'Perubahan dicatat pada jejak perubahan. Kode barang tidak dapat diubah.' }}</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('gudang.barang.index') }}" class="btn btn-outline-secondary"> Kembali</a>
        </div>
    </div>

    <form method="POST" action="{{ $mode === 'create' ? route('gudang.barang.store') : route('gudang.barang.update', $barang) }}">
        @csrf
        @if ($mode === 'edit') @method('PUT') @endif

        <div class="row g-3">
            <div class="col-12 col-xl-8">
                <div class="card">
                    <div class="card-header"><div><h2>Informasi Barang</h2><div class="sub">Kolom bertanda * wajib diisi</div></div></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-12 col-md-4">
                                <label class="form-label">Kode Barang *</label>
                                <input type="text" name="kode" class="form-control @error('kode') is-invalid @enderror"
                                       value="{{ old('kode', $barang->kode) }}" {{ $mode === 'edit' ? 'disabled' : 'required' }}>
                                @error('kode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <div class="form-text">{{ $mode === 'edit' ? 'Kode tidak dapat diubah.' : 'Contoh: B013. Harus unik.' }}</div>
                            </div>
                            <div class="col-12 col-md-8">
                                <label class="form-label">Nama Barang *</label>
                                <input type="text" name="nama" class="form-control @error('nama') is-invalid @enderror"
                                       value="{{ old('nama', $barang->nama) }}" required>
                                @error('nama')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label">Kategori *</label>
                                <input type="text" name="kategori" list="daftar-kategori" class="form-control @error('kategori') is-invalid @enderror"
                                       value="{{ old('kategori', $barang->kategori) }}" required>
                                <datalist id="daftar-kategori">
                                    @foreach ($kategori as $k)<option value="{{ $k }}">@endforeach
                                </datalist>
                                @error('kategori')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label">Satuan *</label>
                                <input type="text" name="satuan" class="form-control @error('satuan') is-invalid @enderror"
                                       value="{{ old('satuan', $barang->satuan) }}" placeholder="pcs / botol / kg" required>
                                @error('satuan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label">Harga Beli (Rp) *</label>
                                <input type="number" min="0" step="100" name="harga_beli" class="form-control @error('harga_beli') is-invalid @enderror"
                                       value="{{ old('harga_beli', (int) $barang->harga_beli) }}" required>
                                @error('harga_beli')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label">Harga Jual (Rp) *</label>
                                <input type="number" min="0" step="100" name="harga_jual" class="form-control @error('harga_jual') is-invalid @enderror"
                                       value="{{ old('harga_jual', (int) $barang->harga_jual) }}" required>
                                @error('harga_jual')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <div class="form-text">Tidak boleh di bawah harga beli. Harga khusus ditetapkan pemilik.</div>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label">Stok Saat Ini *</label>
                                <input type="number" min="0" name="stok" class="form-control @error('stok') is-invalid @enderror"
                                       value="{{ old('stok', $barang->stok) }}" required>
                                @error('stok')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label">Stok Minimum *</label>
                                <input type="number" min="0" name="stok_minimum" class="form-control @error('stok_minimum') is-invalid @enderror"
                                       value="{{ old('stok_minimum', $barang->stok_minimum) }}" required>
                                @error('stok_minimum')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <div class="form-text">Peringatan muncul bila stok di bawah nilai ini.</div>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label">Status</label>
                                <div class="form-check form-switch mt-2">
                                    <input class="form-check-input" type="checkbox" role="switch" id="aktif" name="aktif" value="1"
                                           @checked(old('aktif', $barang->aktif))>
                                    <label class="form-check-label" for="aktif">Barang aktif dijual</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-xl-4">
                <div class="card">
                    <div class="card-body d-grid gap-2">
                        <button type="submit" class="btn btn-primary"> Simpan Barang</button>
                        <a href="{{ route('gudang.barang.index') }}" class="btn btn-outline-secondary">Batal</a>
                    </div>
                </div>
                @if ($mode === 'edit')
                    <div class="card mt-3">
                        <div class="card-body">
                            <p class="text-muted mb-0" style="font-size:.78rem">
                                Ingin menonaktifkan barang? Gunakan tombol status pada daftar barang. Barang yang nonaktif tidak muncul di kasir,
                                tetapi riwayat transaksinya tetap tersimpan.
                            </p>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </form>
@endsection
