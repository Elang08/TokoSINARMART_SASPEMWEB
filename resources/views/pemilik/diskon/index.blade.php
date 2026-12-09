@extends('layouts.app')

@section('title', 'Kelola Diskon')
@section('crumb', 'Kelola Diskon')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Kelola Aturan Diskon</h1>
            <p>Atur diskon otomatis yang diterapkan pada transaksi kasir. Setiap perubahan aturan dicatat pada jejak perubahan.</p>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-12 col-xl-7">
            <form method="POST" action="{{ route('pemilik.diskon.update') }}">
                @csrf
                @method('PUT')
                <div class="card">
                    <div class="card-header"><div><h2>Aturan Diskon Otomatis</h2><div class="sub">Aturan bisnis No. 3</div></div></div>
                    <div class="card-body">
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" role="switch" id="aktif" name="aktif" value="1" @checked(old('aktif', $pengaturan['aktif']))>
                            <label class="form-check-label" for="aktif">Aktifkan diskon otomatis</label>
                        </div>

                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label class="form-label">Persentase Diskon (%) *</label>
                                <input type="number" step="0.01" min="0" max="100" name="persen"
                                       class="form-control @error('persen') is-invalid @enderror"
                                       value="{{ old('persen', (float) $pengaturan['persen']) }}" required>
                                @error('persen')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label">Minimum Belanja (Rp) *</label>
                                <input type="number" step="1000" min="0" name="min_belanja"
                                       class="form-control @error('min_belanja') is-invalid @enderror"
                                       value="{{ old('min_belanja', (int) $pengaturan['min_belanja']) }}" required>
                                @error('min_belanja')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <label class="form-label">Catatan</label>
                                <textarea name="catatan" rows="3" class="form-control">{{ old('catatan', $pengaturan['catatan']) }}</textarea>
                                <div class="form-text">Catatan ini ditampilkan sebagai penjelasan aturan pada halaman ini.</div>
                            </div>
                        </div>
                    </div>
                    <div class="card-body border-top d-flex gap-2">
                        <button type="submit" class="btn btn-primary"> Simpan Aturan</button>
                        <a href="{{ route('pemilik.diskon.index') }}" class="btn btn-outline-secondary">Muat Ulang</a>
                    </div>
                </div>
            </form>
        </div>

        <div class="col-12 col-xl-5">
            <div class="card mb-3">
                <div class="card-header"><div><h2>Simulasi Diskon</h2><div class="sub">Contoh perhitungan</div></div></div>
                <div class="card-body">
                    <label class="form-label">Subtotal Belanja (Rp)</label>
                    <input type="number" id="sim-subtotal" class="form-control mb-3" value="119000" step="1000" min="0">
                    <div class="summary-line"><span>Subtotal</span><strong id="sim-sub">Rp119.000</strong></div>
                    <div class="summary-line"><span>Diskon</span><strong id="sim-disk">Rp5.950</strong></div>
                    <div class="summary-line total"><span>Total Bayar</span><span id="sim-total">Rp113.050</span></div>
                    <p class="text-muted mb-0 mt-2" style="font-size:.74rem">
                        Diskon dihitung dari subtotal, bukan dari total setelah diskon. Berlaku bila subtotal <strong>lebih besar</strong> dari minimum belanja.
                    </p>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><div><h2>Aturan Aktif</h2></div></div>
                <div class="card-body">
                    <span class="soft-badge {{ $pengaturan['aktif'] ? 'green' : 'red' }}">
                        {{ $pengaturan['aktif'] ? 'Diskon aktif' : 'Diskon nonaktif' }}
                    </span>
                    <p class="mt-3 mb-0" style="font-size:.85rem">
                        {{ $pengaturan['catatan'] ?: 'Belum ada catatan.' }}
                    </p>
                    <hr>
                    <p class="text-muted mb-0" style="font-size:.74rem">
                        Perubahan disimpan dan dicatat pada tabel <code>jejak_perubahan</code> karena aplikasi dibatasi 10 tabel.
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const rupiah = (n) => 'Rp' + new Intl.NumberFormat('id-ID').format(Math.round(n || 0));
    const persen = {{ (float) $pengaturan['persen'] }};
    const min = {{ (float) $pengaturan['min_belanja'] }};
    const aktif = {{ $pengaturan['aktif'] ? 'true' : 'false' }};
    const input = document.getElementById('sim-subtotal');

    function hitung() {
        const sub = parseFloat(input.value || 0);
        const diskon = aktif && sub > min ? sub * (persen / 100) : 0;
        document.getElementById('sim-sub').textContent = rupiah(sub);
        document.getElementById('sim-disk').textContent = rupiah(diskon);
        document.getElementById('sim-total').textContent = rupiah(sub - diskon);
    }

    input.addEventListener('input', hitung);
    hitung();
</script>
@endpush
