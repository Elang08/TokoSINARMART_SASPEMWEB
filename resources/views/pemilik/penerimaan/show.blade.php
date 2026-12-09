@extends('layouts.app')

@section('title', 'Detail Penerimaan')
@section('crumb', 'Verifikasi Penerimaan / Detail')

@section('content')
    <div class="page-heading">
        <div>
            <h1>{{ $penerimaan->no_faktur }}</h1>
            <p>{{ $penerimaan->pemasok?->nama ?? 'Tanpa pemasok' }} &middot; dicatat {{ $penerimaan->tanggal->format('d/m/Y') }} oleh {{ $penerimaan->pembuat?->nama ?? '-' }}</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('pemilik.penerimaan.index') }}" class="btn btn-outline-secondary"> Kembali</a>
            @if ($penerimaan->status_bayar === 'utang')
                <form method="POST" action="{{ route('pemilik.penerimaan.tandai-lunas', $penerimaan) }}">
                    @csrf
                    <button type="submit" class="btn btn-success" data-confirm="Tandai pembayaran faktur ini sebagai lunas?">
                        Tandai Lunas
                    </button>
                </form>
            @endif
            @if ($penerimaan->status_verifikasi === 'menunggu')
                <button type="submit" form="form-setujui" class="btn btn-primary"> Setujui</button>
                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalTolak"> Tolak</button>
            @endif
        </div>
    </div>

    @if ($penerimaan->status_verifikasi === 'menunggu')
        <div class="alert alert-warning d-flex align-items-start gap-2">
            
            <div>
                <strong>Stok belum bertambah.</strong>
                Setelah disetujui, stok hanya bertambah dari <strong>jumlah baik</strong>. Barang rusak dicatat sebagai kerugian dan tidak menambah stok.
            </div>
        </div>
    @endif

    <div class="row g-3">
        <div class="col-12 col-xl-8">
            <div class="card">
                <div class="card-header"><div><h2>Rincian Barang</h2><div class="sub">{{ $penerimaan->detail->count() }} jenis barang</div></div></div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table">
                            <thead><tr><th>Barang</th><th>Jumlah Faktur</th><th>Baik</th><th>Rusak</th><th>Nilai Kerugian</th><th>Catatan</th></tr></thead>
                            <tbody>
                            @foreach ($penerimaan->detail as $d)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $d->barang?->nama ?? $d->kode_barang }}</div>
                                        <div class="text-muted" style="font-size:.71rem">{{ $d->kode_barang }} &middot; Rp{{ number_format((float) $d->barang?->harga_beli, 0, ',', '.') }} / unit</div>
                                    </td>
                                    <td class="fw-semibold">{{ $d->jumlah_faktur }}</td>
                                    <td><span class="soft-badge green">{{ $d->jumlah_baik }}</span></td>
                                    <td>
                                        @if ($d->jumlah_rusak > 0)
                                            <span class="soft-badge red">{{ $d->jumlah_rusak }}</span>
                                        @else
                                            <span class="soft-badge gray">0</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($d->jumlah_rusak > 0)
                                            Rp{{ number_format((float) $d->barang?->harga_beli * (int) $d->jumlah_rusak, 0, ',', '.') }}
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td>{{ $d->catatan ?? '—' }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                            <tfoot>
                            <tr class="fw-bold">
                                <td>Total</td>
                                <td>{{ $penerimaan->totalFaktur() }}</td>
                                <td>{{ $penerimaan->totalBaik() }}</td>
                                <td>{{ $penerimaan->totalRusak() }}</td>
                                <td colspan="2">Rp{{ number_format($penerimaan->nilaiKerugian(), 0, ',', '.') }}</td>
                            </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-4">
            <div class="card mb-3">
                <div class="card-header"><div><h2>Informasi Faktur</h2></div></div>
                <div class="card-body">
                    <div class="summary-line"><span>Status</span>
                        <strong>
                            @if ($penerimaan->status_verifikasi === 'menunggu')<span class="soft-badge amber">Menunggu</span>
                            @elseif ($penerimaan->status_verifikasi === 'disetujui')<span class="soft-badge green">Disetujui</span>
                            @else<span class="soft-badge red">Ditolak</span>@endif
                        </strong>
                    </div>
                    <div class="summary-line"><span>Pembayaran</span><strong>{{ ucfirst($penerimaan->status_bayar) }}</strong></div>
                    @if ($penerimaan->jatuh_tempo)
                        <div class="summary-line"><span>Jatuh Tempo</span><strong>{{ $penerimaan->jatuh_tempo->format('d/m/Y') }}</strong></div>
                    @endif
                    <div class="summary-line"><span>Dicatat oleh</span><strong>{{ $penerimaan->pembuat?->nama ?? '-' }}</strong></div>
                    @if ($penerimaan->verifikator)
                        <div class="summary-line"><span>Diverifikasi oleh</span><strong>{{ $penerimaan->verifikator->nama }}</strong></div>
                        <div class="summary-line"><span>Waktu verifikasi</span><strong>{{ $penerimaan->diverifikasi_pada?->format('d/m/Y H:i') }}</strong></div>
                    @endif
                    @if ($penerimaan->catatan)
                        <hr>
                        <div class="text-muted small">{{ $penerimaan->catatan }}</div>
                    @endif
                </div>
            </div>

            @if ($penerimaan->status_verifikasi === 'menunggu')
                <div class="card">
                    <div class="card-header"><div><h2>Keputusan Pemilik</h2></div></div>
                    <div class="card-body">
                        <form id="form-setujui" method="POST" action="{{ route('pemilik.penerimaan.setujui', $penerimaan) }}">
                            @csrf
                            <label class="form-label">Catatan (opsional)</label>
                            <textarea name="catatan" rows="3" class="form-control mb-3" placeholder="Contoh: sudah dicek, barang baik sesuai."></textarea>
                            <button class="btn btn-primary w-100" data-confirm="Setujui penerimaan ini? Stok akan bertambah sesuai jumlah barang baik.">
                                 Setujui &amp; Tambah Stok
                            </button>
                        </form>
                        <p class="text-muted mt-2 mb-0" style="font-size:.73rem">Stok bertambah: <strong>{{ $penerimaan->totalBaik() }} unit</strong>. Barang rusak: {{ $penerimaan->totalRusak() }} unit.</p>
                    </div>
                </div>
            @endif
        </div>
    </div>

    @if ($penerimaan->status_verifikasi === 'menunggu')
        <div class="modal fade" id="modalTolak" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" action="{{ route('pemilik.penerimaan.tolak', $penerimaan) }}" class="modal-content">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Tolak Penerimaan {{ $penerimaan->no_faktur }}</h5>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label">Alasan Penolakan *</label>
                        <textarea name="alasan" rows="3" class="form-control" placeholder="Minimal 5 karakter" required></textarea>
                        <p class="text-muted mt-2 mb-0" style="font-size:.76rem">Menolak penerimaan tidak mengubah stok.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger">Tolak Penerimaan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection
