@extends('layouts.app')

@section('title', 'Atur Harga Barang')
@section('crumb', 'Harga Barang / Atur')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Atur Harga &amp; Stok Minimum</h1>
            <p>{{ $barang->nama }} &middot; <code>{{ $barang->kode }}</code></p>
        </div>
        <div class="page-actions">
            <a href="{{ route('pemilik.barang.index') }}" class="btn btn-outline-secondary">
                 Kembali
            </a>
        </div>
    </div>

    <form method="POST" action="{{ route('pemilik.barang.update', $barang) }}">
        @csrf
        @method('PUT')

        <div class="row g-3">
            <div class="col-12 col-xl-7">
                <div class="card">
                    <div class="card-header"><div><h2>Harga Barang</h2><div class="sub">Perubahan akan dicatat pada jejak perubahan</div></div></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label class="form-label">Harga Beli (Rp) *</label>
                                <input type="number" min="0" step="100" name="harga_beli" id="harga_beli"
                                       class="form-control @error('harga_beli') is-invalid @enderror"
                                       value="{{ old('harga_beli', (int) $barang->harga_beli) }}" required>
                                @error('harga_beli')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label">Harga Jual (Rp) *</label>
                                <input type="number" min="0" step="100" name="harga_jual" id="harga_jual"
                                       class="form-control @error('harga_jual') is-invalid @enderror"
                                       value="{{ old('harga_jual', (int) $barang->harga_jual) }}" required>
                                @error('harga_jual')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label">Stok Minimum *</label>
                                <input type="number" min="0" name="stok_minimum"
                                       class="form-control @error('stok_minimum') is-invalid @enderror"
                                       value="{{ old('stok_minimum', $barang->stok_minimum) }}" required>
                                @error('stok_minimum')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label">Stok Saat Ini</label>
                                <input type="text" class="form-control" value="{{ $barang->stok }} {{ $barang->satuan }}" disabled>
                                <div class="form-text">Stok hanya berubah melalui penerimaan, penjualan, dan retur.</div>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Alasan Perubahan *</label>
                                <textarea name="alasan" rows="3" class="form-control @error('alasan') is-invalid @enderror"
                                          placeholder="Contoh: menyesuaikan harga pasar menjelang akhir tahun." required>{{ old('alasan') }}</textarea>
                                @error('alasan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <div class="form-text">Minimal 5 karakter. Alasan disimpan agar perubahan harga dapat diaudit.</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-xl-5">
                <div class="card mb-3">
                    <div class="card-header"><div><h2>Simulasi Margin</h2></div></div>
                    <div class="card-body">
                        <div class="summary-line"><span>Harga beli</span><strong id="sim-beli">Rp{{ number_format((float) $barang->harga_beli, 0, ',', '.') }}</strong></div>
                        <div class="summary-line"><span>Harga jual</span><strong id="sim-jual">Rp{{ number_format((float) $barang->harga_jual, 0, ',', '.') }}</strong></div>
                        <div class="summary-line"><span>Margin per unit</span><strong id="sim-margin">Rp{{ number_format($barang->margin(), 0, ',', '.') }}</strong></div>
                        <div class="summary-line total"><span>Status</span><span id="sim-status" class="soft-badge green">Sehat</span></div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body d-grid gap-2">
                        <button type="submit" class="btn btn-primary"> Simpan Perubahan</button>
                        <a href="{{ route('pemilik.barang.index') }}" class="btn btn-outline-secondary">Batal</a>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    const rupiah = (n) => 'Rp' + new Intl.NumberFormat('id-ID').format(Math.round(n || 0));
    const beli = document.getElementById('harga_beli');
    const jual = document.getElementById('harga_jual');

    function simulasi() {
        const b = parseFloat(beli.value || 0);
        const j = parseFloat(jual.value || 0);
        document.getElementById('sim-beli').textContent = rupiah(b);
        document.getElementById('sim-jual').textContent = rupiah(j);
        document.getElementById('sim-margin').textContent = rupiah(j - b);

        const status = document.getElementById('sim-status');
        if (j < b) {
            status.className = 'soft-badge red';
            status.textContent = 'Rugi — tidak diizinkan';
        } else {
            status.className = 'soft-badge green';
            status.textContent = 'Sehat';
        }
    }

    beli.addEventListener('input', simulasi);
    jual.addEventListener('input', simulasi);
</script>
@endpush
