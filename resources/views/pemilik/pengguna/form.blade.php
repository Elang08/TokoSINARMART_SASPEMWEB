@extends('layouts.app')

@section('title', $mode === 'create' ? 'Tambah Pengguna' : 'Edit Pengguna')
@section('crumb', $mode === 'create' ? 'Tambah Pengguna' : 'Edit Pengguna')

@section('content')
    <div class="page-heading">
        <div>
            <h1>{{ $mode === 'create' ? 'Tambah Pengguna Baru' : 'Edit Data Pengguna' }}</h1>
            <p>{{ $mode === 'create' ? 'Buat akun untuk kasir, admin gudang, atau pemasok.' : 'Perbarui data akun. Kosongkan password bila tidak ingin menggantinya.' }}</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('pemilik.pengguna.index') }}" class="btn btn-outline-secondary">
                 Kembali
            </a>
        </div>
    </div>

    <form method="POST" action="{{ $mode === 'create' ? route('pemilik.pengguna.store') : route('pemilik.pengguna.update', $pengguna) }}">
        @csrf
        @if ($mode === 'edit') @method('PUT') @endif

        <div class="row g-3">
            <div class="col-12 col-xl-8">
                <div class="card">
                    <div class="card-header"><div><h2>Informasi Akun</h2><div class="sub">Semua kolom bertanda * wajib diisi</div></div></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label for="nama" class="form-label">Nama Lengkap *</label>
                                <input type="text" id="nama" name="nama" class="form-control @error('nama') is-invalid @enderror"
                                       value="{{ old('nama', $pengguna->nama) }}" required>
                                @error('nama')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="username" class="form-label">Username *</label>
                                <input type="text" id="username" name="username" class="form-control @error('username') is-invalid @enderror"
                                       value="{{ old('username', $pengguna->username) }}" required>
                                @error('username')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <div class="form-text">Digunakan untuk login. Hanya huruf, angka, strip, dan garis bawah.</div>
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" id="email" name="email" class="form-control @error('email') is-invalid @enderror"
                                       value="{{ old('email', $pengguna->email) }}" placeholder="opsional">
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="peran" class="form-label">Peran *</label>
                                <select id="peran" name="peran" class="form-select @error('peran') is-invalid @enderror" required>
                                    <option value="kasir" @selected(old('peran', $pengguna->peran) === 'kasir')>Kasir</option>
                                    <option value="admin_gudang" @selected(old('peran', $pengguna->peran) === 'admin_gudang')>Admin Gudang</option>
                                    <option value="pemilik" @selected(old('peran', $pengguna->peran) === 'pemilik')>Pemilik</option>
                                    <option value="pemasok" @selected(old('peran', $pengguna->peran) === 'pemasok')>Pemasok</option>
                                </select>
                                @error('peran')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-md-6 {{ old('peran', $pengguna->peran) === 'pemasok' ? '' : 'd-none' }}" id="pemasok-field">
                                <label for="pemasok_id" class="form-label">Data Pemasok *</label>
                                <select id="pemasok_id" name="pemasok_id" class="form-select @error('pemasok_id') is-invalid @enderror">
                                    <option value="">— Pilih pemasok —</option>
                                    @foreach ($pemasok as $p)
                                        <option value="{{ $p->id }}" @selected((string) old('pemasok_id', $pengguna->pemasok_id) === (string) $p->id)>{{ $p->nama }}</option>
                                    @endforeach
                                </select>
                                @error('pemasok_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <div class="form-text">Setiap pemasok hanya dapat terhubung ke satu akun pemasok.</div>
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="password" class="form-label">Password {{ $mode === 'create' ? '*' : '' }}</label>
                                <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror"
                                       {{ $mode === 'create' ? 'required' : '' }} autocomplete="new-password">
                                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <div class="form-text">{{ $mode === 'create' ? 'Minimal 6 karakter.' : 'Kosongkan jika tidak diubah.' }}</div>
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="password_confirmation" class="form-label">Konfirmasi Password</label>
                                <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" autocomplete="new-password">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-xl-4">
                <div class="card mb-3">
                    <div class="card-header"><div><h2>Status Akun</h2></div></div>
                    <div class="card-body">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="aktif" name="aktif" value="1"
                                   @checked(old('aktif', $pengguna->aktif)) @disabled($mode === 'edit' && $pengguna->id === auth()->id())>
                            <label class="form-check-label" for="aktif">Akun aktif</label>
                        </div>
                        <p class="text-muted mb-0 mt-2" style="font-size:.76rem">
                            Akun nonaktif tidak dapat login, tetapi seluruh riwayat transaksinya tetap tersimpan.
                        </p>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body d-grid gap-2">
                        <button type="submit" class="btn btn-primary">
                             {{ $mode === 'create' ? 'Simpan Pengguna' : 'Simpan Perubahan' }}
                        </button>
                        <a href="{{ route('pemilik.pengguna.index') }}" class="btn btn-outline-secondary">Batal</a>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <script>
        const roleSelect = document.getElementById('peran');
        const supplierField = document.getElementById('pemasok-field');
        const supplierSelect = document.getElementById('pemasok_id');

        function updateSupplierField() {
            const isSupplier = roleSelect.value === 'pemasok';
            supplierField.classList.toggle('d-none', !isSupplier);
            supplierSelect.required = isSupplier;
            if (!isSupplier) supplierSelect.value = '';
        }

        roleSelect.addEventListener('change', updateSupplierField);
        updateSupplierField();
    </script>
@endsection
