@extends('layouts.app')

@section('title', 'Buat Pesanan Restok')
@section('crumb', 'Pesanan Restok / Buat')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Buat Pesanan Restok</h1>
            <p>Pemasok akan melihat pesanan ini di portalnya dan mengonfirmasi saat barang dikirim.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('gudang.pesanan-restok.index') }}" class="btn btn-outline-secondary">Kembali</a>
        </div>
    </div>

    @if ($pemasok->isEmpty())
        <div class="alert alert-warning">
            Belum ada pemasok yang memiliki akun portal. Minta pemilik membuat akun melalui menu Kelola Pengguna.
        </div>
    @endif

    <form method="POST" action="{{ route('gudang.pesanan-restok.store') }}">
        @csrf
        <div class="row g-3">
            <div class="col-12 col-xl-8">
                <div class="card">
                    <div class="card-header"><div><h2>Informasi Pesanan</h2></div></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="no_pesanan" class="form-label">No. Pesanan *</label>
                            <input id="no_pesanan" name="no_pesanan" class="form-control @error('no_pesanan') is-invalid @enderror" value="{{ old('no_pesanan') }}" required>
                            @error('no_pesanan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label for="pemasok_id" class="form-label">Pemasok *</label>
                            <select id="pemasok_id" name="pemasok_id" class="form-select @error('pemasok_id') is-invalid @enderror" required>
                                <option value="">— Pilih pemasok —</option>
                                @foreach ($pemasok as $supplier)
                                    <option value="{{ $supplier->id }}" @selected((string) old('pemasok_id') === (string) $supplier->id)>{{ $supplier->nama }}</option>
                                @endforeach
                            </select>
                            @error('pemasok_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label for="kode_barang" class="form-label">Barang *</label>
                            <select id="kode_barang" name="kode_barang" class="form-select @error('kode_barang') is-invalid @enderror" required>
                                <option value="">— Pilih barang —</option>
                                @foreach ($barang as $item)
                                    <option value="{{ $item->kode }}" data-harga="{{ $item->harga_beli }}" @selected(old('kode_barang') === $item->kode)>
                                        {{ $item->kode }} — {{ $item->nama }}
                                    </option>
                                @endforeach
                            </select>
                            @error('kode_barang')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label for="jumlah" class="form-label">Jumlah *</label>
                                <input id="jumlah" type="number" min="1" name="jumlah" class="form-control @error('jumlah') is-invalid @enderror" value="{{ old('jumlah', 1) }}" required>
                                @error('jumlah')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="harga_satuan" class="form-label">Harga Beli per Unit (Rp) *</label>
                                <input id="harga_satuan" type="number" min="0" step="100" name="harga_satuan" class="form-control @error('harga_satuan') is-invalid @enderror" value="{{ old('harga_satuan') }}" required>
                                @error('harga_satuan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="mt-3">
                            <label for="catatan" class="form-label">Catatan</label>
                            <textarea id="catatan" name="catatan" rows="3" maxlength="500" class="form-control">{{ old('catatan') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-xl-4">
                <div class="card">
                    <div class="card-body">
                        <p class="mb-3">Pesanan baru berstatus <strong>Menunggu Pengiriman</strong> dan <strong>Belum Lunas</strong>.</p>
                        <p class="text-muted small">Status pesanan tidak mengubah stok. Untuk memperbarui stok, catat Penerimaan dan minta persetujuan Pemilik.</p>
                        <button type="submit" class="btn btn-primary w-100" @disabled($pemasok->isEmpty())>Simpan Pesanan</button>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    const barangSelect = document.getElementById('kode_barang');
    const hargaInput = document.getElementById('harga_satuan');
    barangSelect.addEventListener('change', () => {
        const selected = barangSelect.options[barangSelect.selectedIndex];
        if (selected.dataset.harga && !hargaInput.value) {
            hargaInput.value = selected.dataset.harga;
        }
    });
</script>
@endpush
