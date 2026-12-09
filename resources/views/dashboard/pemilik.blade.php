@extends('layouts.app')

@section('title', 'Dashboard Pemilik')
@section('crumb', 'Dashboard Pemilik')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Dashboard Pemilik</h1>
            <p>Transaksi, persediaan, dan pekerjaan yang perlu diperiksa.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('pemilik.laporan.index') }}" class="btn btn-outline-primary">
                 Buka Laporan
            </a>
            <a href="{{ route('pemilik.transaksi.index') }}" class="btn btn-primary">
                 Monitoring Transaksi
            </a>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-12 col-xl-6">
            <div class="card h-100">
                <div class="card-header">
                    <div><h2>Perlu Persetujuan</h2><div class="sub">Penerimaan &amp; retur</div></div>
                </div>
                <div class="card-body">
                    <h6 class="text-uppercase small fw-bold text-muted mb-2" style="font-size:.68rem;letter-spacing:.06em">Penerimaan</h6>
                    @forelse ($penerimaanMenunggu as $p)
                        <a href="{{ route('pemilik.penerimaan.show', $p) }}" class="d-flex align-items-center gap-2 py-2 border-bottom text-reset">
                            
                            <div class="flex-grow-1">
                                <div class="fw-semibold" style="font-size:.82rem">{{ $p->no_faktur }}</div>
                                <div class="text-muted" style="font-size:.72rem">{{ $p->pemasok?->nama ?? '-' }} &middot; {{ $p->tanggal->format('d/m/Y') }}</div>
                            </div>
                            
                        </a>
                    @empty
                        <p class="text-muted small mb-3">Tidak ada penerimaan menunggu.</p>
                    @endforelse

                    <h6 class="text-uppercase small fw-bold text-muted mt-3 mb-2" style="font-size:.68rem;letter-spacing:.06em">Retur</h6>
                    @forelse ($returMenunggu as $r)
                        <div class="d-flex align-items-center gap-2 py-2 border-bottom">
                            
                            <div class="flex-grow-1">
                                <div class="fw-semibold" style="font-size:.82rem">{{ $r->no_retur }}</div>
                                <div class="text-muted" style="font-size:.72rem">{{ $r->barang?->nama ?? '-' }} &middot; {{ $r->jumlah }} unit</div>
                            </div>
                            <a href="{{ route('pemilik.retur.index') }}" class="btn btn-sm btn-outline-primary">Tinjau</a>
                        </div>
                    @empty
                        <p class="text-muted small mb-0">Tidak ada retur menunggu.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-6">
            <div class="card h-100">
                <div class="card-header">
                    <div><h2>Stok Menipis</h2><div class="sub">Segera lakukan pemesanan</div></div>
                </div>
                <div class="card-body">
                    @forelse ($stokMenipis as $b)
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-semibold" style="font-size:.82rem">{{ $b->nama }}</div>
                                    <div class="text-muted" style="font-size:.71rem">{{ $b->kode }} &middot; minimum {{ $b->stok_minimum }}</div>
                                </div>
                                <span class="soft-badge {{ $b->stok == 0 ? 'red' : 'amber' }}">stok {{ $b->stok }}</span>
                            </div>
                        </div>
                    @empty
                        <div class="empty-state"><p>Semua stok aman.</p></div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-6">
            <div class="card h-100">
                <div class="card-header">
                    <div><h2>Transaksi Perlu Diperiksa</h2><div class="sub">Deteksi otomatis transaksi ganda</div></div>
                    <a href="{{ route('pemilik.transaksi.index') }}" class="btn btn-sm btn-outline-primary ms-auto">Lihat semua</a>
                </div>
                <div class="card-body p-0">
                    @if ($transaksiCuriga->isEmpty())
                        <div class="empty-state"><p>Tidak ada transaksi mencurigakan.</p></div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead><tr><th>Transaksi</th><th>Kasir</th><th>Total</th><th>Jeda</th></tr></thead>
                                <tbody>
                                @foreach ($transaksiCuriga as $pair)
                                    <tr>
                                        <td>
                                            <a href="{{ route('pemilik.transaksi.show', $pair['duplikat']) }}" class="fw-semibold text-reset">
                                                {{ $pair['duplikat']->no_transaksi }}
                                            </a>
                                            <div class="text-muted" style="font-size:.71rem">mirip {{ $pair['utama']->no_transaksi }}</div>
                                        </td>
                                        <td>{{ $pair['duplikat']->kasir?->nama }}</td>
                                        <td>Rp{{ number_format((float) $pair['duplikat']->total, 0, ',', '.') }}</td>
                                        <td><span class="soft-badge amber">{{ $pair['selisih_detik'] }} dtk</span></td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div><h2>Transaksi Terbaru</h2><div class="sub">Transaksi lunas terakhir</div></div>
                    <a href="{{ route('pemilik.transaksi.index') }}" class="btn btn-sm btn-outline-primary ms-auto">Semua transaksi</a>
                </div>
                <div class="card-body p-0">
                    @if ($transaksiTerbaru->isEmpty())
                        <div class="empty-state"><p>Belum ada transaksi.</p></div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead><tr><th>No. Transaksi</th><th>Waktu</th><th>Kasir</th><th>Jumlah Item</th><th>Total</th></tr></thead>
                                <tbody>
                                @foreach ($transaksiTerbaru as $transaksi)
                                    <tr>
                                        <td><a href="{{ route('pemilik.transaksi.show', $transaksi) }}" class="fw-semibold">{{ $transaksi->no_transaksi }}</a></td>
                                        <td>{{ $transaksi->waktu->format('d/m/Y H:i') }}</td>
                                        <td>{{ $transaksi->kasir?->nama ?? '—' }}</td>
                                        <td>{{ $transaksi->totalItem() }}</td>
                                        <td>Rp{{ number_format((float) $transaksi->total, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-6">
            <div class="card h-100">
                <div class="card-header">
                    <div><h2>Shift Hari Ini</h2><div class="sub">Termasuk shift yang masih berjalan</div></div>
                    <a href="{{ route('pemilik.shift.index') }}" class="btn btn-sm btn-outline-primary ms-auto">Laporan shift</a>
                </div>
                <div class="card-body p-0">
                    @if ($shiftHariIni->isEmpty() && $shiftAktif->isEmpty())
                        <div class="empty-state"><p>Belum ada shift hari ini.</p></div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead><tr><th>Kasir</th><th>Buka</th><th>Tutup</th><th>Status</th></tr></thead>
                                <tbody>
                                @foreach ($shiftHariIni->concat($shiftAktif)->unique('id')->sortByDesc('waktu_buka') as $s)
                                    <tr>
                                        <td class="fw-semibold">{{ $s->kasir?->nama }}</td>
                                        <td>{{ $s->waktu_buka?->format('H:i') }}</td>
                                        <td>{{ $s->waktu_tutup?->format('H:i') ?? '—' }}</td>
                                        <td>
                                            @if ($s->terkunci)
                                                <span class="soft-badge gray">Terkunci</span>
                                            @else
                                                <span class="soft-badge green">Aktif</span>
                                            @endif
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


