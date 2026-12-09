@extends('layouts.app')

@section('title', 'Ajukan Retur')
@section('crumb', 'Ajukan Retur')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Ajukan Retur</h1>
            <p>Cari nomor transaksi, pilih barang, dan ajukan retur. Retur hanya dapat diajukan maksimal 2 hari setelah transaksi dan wajib disetujui pemilik.</p>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-12 col-xl-7">
            <div class="card mb-3">
                <div class="card-header"><div><h2>Cari Transaksi</h2><div class="sub">Masukkan nomor transaksi pada struk</div></div></div>
                <div class="card-body">
                    <form method="GET" class="d-flex gap-2">
                        <div class="search-box flex-grow-1">
                            
                            <input type="text" name="no_transaksi" value="{{ $noTransaksi }}" class="form-control" placeholder="Contoh: TRX-20261204-0001" required>
                        </div>
                        <button class="btn btn-primary"> Cari</button>
                    </form>

                    @if ($noTransaksi !== '' && ! $transaksi)
                        <div class="alert alert-warning mt-3 mb-0">Transaksi dengan nomor <strong>{{ $noTransaksi }}</strong> tidak ditemukan.</div>
                    @endif
                </div>
            </div>

            @if ($transaksi)
                @php
                    $lewat = now()->greaterThan($transaksi->waktu->copy()->addDays(2));
                @endphp

                <div class="card mb-3">
                    <div class="card-header">
                        <div><h2>Transaksi {{ $transaksi->no_transaksi }}</h2><div class="sub">{{ $transaksi->waktu->format('d/m/Y H:i') }} &middot; {{ $transaksi->kasir?->nama }}</div></div>
                        <span class="soft-badge {{ $lewat ? 'red' : 'green' }} ms-auto">{{ $lewat ? 'Lewat 2 hari' : 'Dalam batas retur' }}</span>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table">
                                <thead><tr><th>Barang</th><th>Jumlah Beli</th><th>Sudah Diretur</th><th>Sisa Bisa Retur</th><th>Harga</th></tr></thead>
                                <tbody>
                                @foreach ($itemTersedia as $item)
                                    <tr>
                                        <td class="fw-semibold">{{ $item['nama'] }}</td>
                                        <td>{{ $item['jumlah_beli'] }}</td>
                                        <td>{{ $item['sudah_retur'] }}</td>
                                        <td><span class="soft-badge {{ $item['tersisa'] > 0 ? 'green' : 'gray' }}">{{ $item['tersisa'] }}</span></td>
                                        <td>Rp{{ number_format($item['harga'], 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                @if ($lewat)
                    <div class="alert alert-danger d-flex align-items-start gap-2">
                        
                        <div>Transaksi ini sudah melewati batas 2 hari. Retur tidak dapat diajukan.</div>
                    </div>
                @elseif ($itemTersedia->sum('tersisa') <= 0)
                    <div class="alert alert-warning">Semua barang pada transaksi ini sudah diretur atau sedang menunggu persetujuan.</div>
                @else
                    <div class="card">
                        <div class="card-header"><div><h2>Form Pengajuan Retur</h2></div></div>
                        <div class="card-body">
                            <form method="POST" action="{{ route('kasir.retur.store') }}">
                                @csrf
                                <input type="hidden" name="no_transaksi" value="{{ $transaksi->no_transaksi }}">

                                <div class="row g-3">
                                    <div class="col-12 col-md-7">
                                        <label class="form-label">Barang yang Diretur *</label>
                                        <select name="kode_barang" class="form-select @error('kode_barang') is-invalid @enderror" required>
                                            <option value="">— Pilih barang —</option>
                                            @foreach ($itemTersedia->where('tersisa', '>', 0) as $item)
                                                <option value="{{ $item['kode'] }}" @selected(old('kode_barang') === $item['kode'])>
                                                    {{ $item['nama'] }} (sisa {{ $item['tersisa'] }})
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('kode_barang')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-12 col-md-5">
                                        <label class="form-label">Jumlah Retur *</label>
                                        <input type="number" name="jumlah" min="1" class="form-control @error('jumlah') is-invalid @enderror"
                                               value="{{ old('jumlah', 1) }}" required>
                                        @error('jumlah')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label class="form-label">Tindakan *</label>
                                        <select name="tindakan" class="form-select" required>
                                            <option value="kembalikan_uang" @selected(old('tindakan') === 'kembalikan_uang')>Kembalikan uang</option>
                                            <option value="tukar_barang" @selected(old('tindakan') === 'tukar_barang')>Tukar barang</option>
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label class="form-label">Kondisi Barang</label>
                                        <div class="form-check form-switch mt-2">
                                            <input class="form-check-input" type="checkbox" role="switch" id="layak_jual" name="layak_jual" value="1" @checked(old('layak_jual'))>
                                            <label class="form-check-label" for="layak_jual">Barang masih layak jual (menambah stok)</label>
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Alasan Retur *</label>
                                        <textarea name="alasan" rows="3" class="form-control @error('alasan') is-invalid @enderror"
                                                  placeholder="Contoh: kemasan bocor saat dibuka pembeli." required>{{ old('alasan') }}</textarea>
                                        @error('alasan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        <div class="form-text">Minimal 5 karakter. Jelaskan kondisi barang dengan jelas.</div>
                                    </div>
                                </div>

                                <div class="d-flex gap-2 justify-content-end mt-3">
                                    <a href="{{ route('kasir.retur.index') }}" class="btn btn-outline-secondary">Batal</a>
                                    <button type="submit" class="btn btn-primary" data-confirm="Ajukan retur ini? Stok belum berubah sampai disetujui pemilik.">
                                         Ajukan Retur
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                @endif
            @endif
        </div>

        <div class="col-12 col-xl-5">
            <div class="card">
                <div class="card-header"><div><h2>Retur Terakhir Saya</h2><div class="sub">10 pengajuan terakhir</div></div></div>
                <div class="card-body p-0">
                    @if ($riwayat->isEmpty())
                        <div class="empty-state"><p>Belum ada pengajuan retur.</p></div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead><tr><th>No. Retur</th><th>Barang</th><th>Jumlah</th><th>Status</th></tr></thead>
                                <tbody>
                                @foreach ($riwayat as $r)
                                    <tr>
                                        <td>
                                            <div class="fw-semibold">{{ $r->no_retur }}</div>
                                            <div class="text-muted" style="font-size:.71rem">{{ $r->transaksi?->no_transaksi }}</div>
                                        </td>
                                        <td>{{ $r->barang?->nama }}</td>
                                        <td>{{ $r->jumlah }}</td>
                                        <td>
                                            @if ($r->status === 'menunggu')<span class="soft-badge amber">Menunggu</span>
                                            @elseif ($r->status === 'disetujui')<span class="soft-badge green">Disetujui</span>
                                            @else<span class="soft-badge red">Ditolak</span>@endif
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
