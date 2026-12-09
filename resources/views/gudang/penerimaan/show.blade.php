@extends('layouts.app')

@section('title', 'Detail Penerimaan')
@section('crumb', 'Riwayat Penerimaan / Detail')

@section('content')
    <div class="page-heading">
        <div>
            <h1>{{ $penerimaan->no_faktur }}</h1>
            <p>{{ $penerimaan->pemasok?->nama ?? 'Tanpa pemasok' }} &middot; {{ $penerimaan->tanggal->format('d/m/Y') }}</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('gudang.penerimaan.index') }}" class="btn btn-outline-secondary"> Kembali</a>
        </div>
    </div>

    <div class="alert {{ $penerimaan->status_verifikasi === 'menunggu' ? 'alert-warning' : ($penerimaan->status_verifikasi === 'disetujui' ? 'alert-success' : 'alert-danger') }} d-flex align-items-start gap-2">
        <div>
            @if ($penerimaan->status_verifikasi === 'menunggu')
                <strong>Menunggu verifikasi pemilik.</strong> Stok belum bertambah. Pemilik akan menyetujui atau menolak penerimaan ini.
            @elseif ($penerimaan->status_verifikasi === 'disetujui')
                <strong>Disetujui.</strong> Stok sudah bertambah sebesar jumlah barang baik ({{ $penerimaan->totalBaik() }} unit). Barang rusak tidak menambah stok.
            @else
                <strong>Ditolak.</strong> Stok tidak berubah. {{ $penerimaan->catatan }}
            @endif
        </div>
    </div>

    <div class="row g-3">
        <div class="col-12 col-xl-8">
            <div class="card">
                <div class="card-header"><div><h2>Rincian Barang</h2></div></div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table">
                            <thead><tr><th>Barang</th><th>Faktur</th><th>Baik</th><th>Rusak</th><th>Catatan</th></tr></thead>
                            <tbody>
                            @foreach ($penerimaan->detail as $d)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $d->barang?->nama ?? $d->kode_barang }}</div>
                                        <div class="text-muted" style="font-size:.71rem">{{ $d->kode_barang }}</div>
                                    </td>
                                    <td>{{ $d->jumlah_faktur }}</td>
                                    <td><span class="soft-badge green">{{ $d->jumlah_baik }}</span></td>
                                    <td>
                                        @if ($d->jumlah_rusak > 0)<span class="soft-badge red">{{ $d->jumlah_rusak }}</span>
                                        @else<span class="soft-badge gray">0</span>@endif
                                    </td>
                                    <td>{{ $d->catatan ?? '—' }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-4">
            <div class="card">
                <div class="card-header"><div><h2>Informasi</h2></div></div>
                <div class="card-body">
                    <div class="summary-line"><span>Status</span><strong>{{ $penerimaan->labelStatus() }}</strong></div>
                    <div class="summary-line"><span>Pembayaran</span><strong>{{ ucfirst($penerimaan->status_bayar) }}</strong></div>
                    @if ($penerimaan->jatuh_tempo)
                        <div class="summary-line"><span>Jatuh Tempo</span><strong>{{ $penerimaan->jatuh_tempo->format('d/m/Y') }}</strong></div>
                    @endif
                    <div class="summary-line"><span>Total Faktur</span><strong>{{ $penerimaan->totalFaktur() }} unit</strong></div>
                    <div class="summary-line"><span>Barang Baik</span><strong>{{ $penerimaan->totalBaik() }} unit</strong></div>
                    <div class="summary-line"><span>Barang Rusak</span><strong>{{ $penerimaan->totalRusak() }} unit</strong></div>
                    <div class="summary-line"><span>Nilai Kerugian</span><strong>Rp{{ number_format($penerimaan->nilaiKerugian(), 0, ',', '.') }}</strong></div>
                    <hr>
                    <div class="summary-line"><span>Dicatat oleh</span><strong>{{ $penerimaan->pembuat?->nama ?? '-' }}</strong></div>
                    @if ($penerimaan->verifikator)
                        <div class="summary-line"><span>Diverifikasi</span><strong>{{ $penerimaan->verifikator->nama }}</strong></div>
                        <div class="summary-line"><span>Pada</span><strong>{{ $penerimaan->diverifikasi_pada?->format('d/m/Y H:i') }}</strong></div>
                    @endif
                    @if ($penerimaan->catatan)
                        <hr><div class="text-muted small">{{ $penerimaan->catatan }}</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
