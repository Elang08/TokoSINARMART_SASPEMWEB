@extends('layouts.app')

@section('title', 'Detail Transaksi')
@section('crumb', 'Monitoring Transaksi / Detail')

@section('content')
    <div class="page-heading">
        <div>
            <h1>{{ $transaksi->no_transaksi }}</h1>
            <p>{{ $transaksi->waktu->format('d/m/Y H:i') }} &middot; Kasir {{ $transaksi->kasir?->nama }} &middot; Shift #{{ $transaksi->shift_id }}</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('pemilik.transaksi.index') }}" class="btn btn-outline-secondary"> Kembali</a>
            @if ($transaksi->status === 'lunas' && $pasangan)
                <button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalTandai"> Tandai Diduga Duplikat</button>
            @elseif ($transaksi->status === 'diduga_duplikat')
                <button class="btn btn-outline-success" data-bs-toggle="modal" data-bs-target="#modalBersihkan"> Bersihkan Tanda</button>
            @endif
        </div>
    </div>

    @if ($transaksi->status === 'diduga_duplikat')
        <div class="alert alert-warning d-flex align-items-start gap-2">
            
            <div>
                <strong>Transaksi ditandai diduga duplikat.</strong>
                {{ $transaksi->catatan_pemeriksaan }}
                <div class="mt-1" style="font-size:.76rem">Diperiksa oleh {{ $transaksi->pemeriksa?->nama ?? '-' }} pada {{ $transaksi->diperiksa_pada?->format('d/m/Y H:i') }}.</div>
            </div>
        </div>
    @endif

    @if ($pasangan)
        <div class="alert alert-info d-flex align-items-start gap-2">
            
            <div>
                Sistem menemukan transaksi lain dengan rincian dan total identik dalam {{ $pasangan['selisih_detik'] }} detik:
                <a href="{{ route('pemilik.transaksi.show', $pasangan['utama']->id === $transaksi->id ? $pasangan['duplikat'] : $pasangan['utama']) }}" class="alert-link">
                    {{ $pasangan['utama']->id === $transaksi->id ? $pasangan['duplikat']->no_transaksi : $pasangan['utama']->no_transaksi }}
                </a>.
            </div>
        </div>
    @endif

    <div class="row g-3">
        <div class="col-12 col-xl-8">
            <div class="card">
                <div class="card-header"><div><h2>Rincian Belanja</h2><div class="sub">{{ $transaksi->detail->sum('jumlah') }} item</div></div></div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table">
                            <thead><tr><th>Barang</th><th>Harga Satuan</th><th>Jumlah</th><th>Subtotal</th><th>Laba</th></tr></thead>
                            <tbody>
                            @foreach ($transaksi->detail as $d)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $d->barang?->nama ?? $d->kode_barang }}</div>
                                        <div class="text-muted" style="font-size:.71rem">{{ $d->kode_barang }}</div>
                                    </td>
                                    <td>Rp{{ number_format((float) $d->harga_satuan, 0, ',', '.') }}</td>
                                    <td>{{ $d->jumlah }}</td>
                                    <td class="fw-semibold">Rp{{ number_format($d->subtotal(), 0, ',', '.') }}</td>
                                    <td>Rp{{ number_format(((float) $d->harga_satuan - (float) $d->harga_beli) * (int) $d->jumlah, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                            <tfoot>
                            <tr><td colspan="3" class="text-end">Subtotal</td><td colspan="2" class="fw-semibold">Rp{{ number_format((float) $transaksi->subtotal, 0, ',', '.') }}</td></tr>
                            <tr><td colspan="3" class="text-end">Diskon</td><td colspan="2">-Rp{{ number_format((float) $transaksi->diskon, 0, ',', '.') }}</td></tr>
                            <tr class="fw-bold"><td colspan="3" class="text-end">Total</td><td colspan="2">Rp{{ number_format((float) $transaksi->total, 0, ',', '.') }}</td></tr>
                            <tr><td colspan="3" class="text-end">Laba Kotor</td><td colspan="2">Rp{{ number_format($transaksi->labaKotor(), 0, ',', '.') }}</td></tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            @if ($transaksi->retur->isNotEmpty())
                <div class="card mt-3">
                    <div class="card-header"><div><h2>Retur Terkait</h2></div></div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table">
                                <thead><tr><th>No. Retur</th><th>Barang</th><th>Jumlah</th><th>Status</th></tr></thead>
                                <tbody>
                                @foreach ($transaksi->retur as $r)
                                    <tr>
                                        <td class="fw-semibold">{{ $r->no_retur }}</td>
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
                    </div>
                </div>
            @endif
        </div>

        <div class="col-12 col-xl-4">
            <div class="card">
                <div class="card-header"><div><h2>Pembayaran</h2></div></div>
                <div class="card-body">
                    <div class="summary-line"><span>Metode</span><strong>{{ $transaksi->labelMetode() }}</strong></div>
                    <div class="summary-line"><span>Nominal Diterima</span><strong>Rp{{ number_format((float) $transaksi->nominal_bayar, 0, ',', '.') }}</strong></div>
                    <div class="summary-line"><span>Kembalian</span><strong>Rp{{ number_format((float) $transaksi->kembalian, 0, ',', '.') }}</strong></div>
                    <div class="summary-line"><span>Status</span>
                        <strong>
                            @if ($transaksi->status === 'lunas')<span class="soft-badge green">Lunas</span>
                            @else<span class="soft-badge amber">Diduga Duplikat</span>@endif
                        </strong>
                    </div>
                    <hr>
                    <div class="summary-line"><span>Kunci Idempoten</span><strong style="font-size:.68rem;max-width:60%;text-align:right;word-break:break-all">{{ $transaksi->kunci_idempoten ?? 'Tidak ada' }}</strong></div>
                    <div class="summary-line"><span>Shift</span><strong>#{{ $transaksi->shift_id }} ({{ $transaksi->shift?->terkunci ? 'terkunci' : 'aktif' }})</strong></div>
                    <p class="text-muted mt-3 mb-0" style="font-size:.74rem">
                        Transaksi yang sudah lunas tidak dapat diubah atau dihapus. Gunakan fitur retur untuk mengembalikan barang.
                    </p>
                </div>
            </div>
        </div>
    </div>

    @if ($transaksi->status === 'lunas' && $pasangan)
        <div class="modal fade" id="modalTandai" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" action="{{ route('pemilik.transaksi.tandai', $transaksi) }}" class="modal-content">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Tandai Diduga Duplikat</h5>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
                    </div>
                    <div class="modal-body">
                        <label for="alasan-tandai" class="form-label">Alasan Pemeriksaan *</label>
                        <textarea id="alasan-tandai" name="alasan" rows="3" class="form-control @error('alasan', 'tandaiDuplikat') is-invalid @enderror" required placeholder="Contoh: rincian dan total sama dengan transaksi sebelumnya.">{{ old('alasan') }}</textarea>
                        @error('alasan', 'tandaiDuplikat')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-warning">Tandai Transaksi</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($errors->getBag('tandaiDuplikat')->any())
        @push('scripts')
            <script>
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalTandai')).show();
            </script>
        @endpush
    @endif

    <div class="modal fade" id="modalBersihkan" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="{{ route('pemilik.transaksi.bersihkan', $transaksi) }}" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Bersihkan Tanda Pemeriksaan</h5>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
                <div class="modal-body">
                    <label class="form-label">Alasan *</label>
                    <textarea name="alasan" rows="3" class="form-control" required placeholder="Contoh: sudah dikonfirmasi bukan transaksi ganda."></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success">Bersihkan Tanda</button>
                </div>
            </form>
        </div>
    </div>
@endsection
