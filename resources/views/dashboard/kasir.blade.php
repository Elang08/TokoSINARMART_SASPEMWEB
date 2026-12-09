@extends('layouts.app')

@section('title', 'Dashboard Kasir')
@section('crumb', 'Dashboard Kasir')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Halo, {{ $kasir->nama }}</h1>
            <p>Pastikan shift dibuka sebelum membuat transaksi.</p>
        </div>
        <div class="page-actions">
            @if ($shiftAktif)
                <a href="{{ route('kasir.transaksi.index') }}" class="btn btn-primary">
                     Transaksi Baru
                </a>
                <a href="{{ route('kasir.shift.index') }}" class="btn btn-outline-primary">
                     Tutup Shift
                </a>
            @else
                <a href="{{ route('kasir.shift.index') }}" class="btn btn-warning">
                     Buka Shift Dulu
                </a>
            @endif
        </div>
    </div>

    @if (! $shiftAktif)
        <div class="alert alert-warning d-flex align-items-start gap-2">
            
            <div>
                <strong>Shift belum dibuka.</strong>
                Kasir wajib membuka shift dan mengisi modal awal sebelum bisa membuat transaksi.
                <a href="{{ route('kasir.shift.index') }}" class="alert-link">Buka shift sekarang</a>.
            </div>
        </div>
    @endif

    <div class="row g-3">
        <div class="col-12 col-xl-8">
            <div class="card h-100">
                <div class="card-header">
                    <div><h2>Transaksi Terakhir Saya</h2><div class="sub">6 transaksi terbaru</div></div>
                    <a href="{{ route('kasir.transaksi.riwayat') }}" class="btn btn-sm btn-outline-primary ms-auto">Riwayat</a>
                </div>
                <div class="card-body p-0">
                    @if ($riwayatTerakhir->isEmpty())
                        <div class="empty-state"><p>Belum ada transaksi. Mulai dengan membuka shift.</p></div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead><tr><th>No. Transaksi</th><th>Waktu</th><th>Item</th><th>Total</th><th>Status</th></tr></thead>
                                <tbody>
                                @foreach ($riwayatTerakhir as $t)
                                    <tr>
                                        <td>
                                            <a href="{{ route('kasir.transaksi.struk', $t) }}" class="fw-semibold text-reset">{{ $t->no_transaksi }}</a>
                                        </td>
                                        <td>{{ $t->waktu->format('d/m H:i') }}</td>
                                        <td>{{ $t->detail->sum('jumlah') }} item</td>
                                        <td class="fw-semibold">Rp{{ number_format((float) $t->total, 0, ',', '.') }}</td>
                                        <td>
                                            @if ($t->status === 'lunas')
                                                <span class="soft-badge green">Lunas</span>
                                            @else
                                                <span class="soft-badge amber">Diduga Duplikat</span>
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

        <div class="col-12 col-xl-4">
            <div class="card">
                <div class="card-header">
                    <div><h2>Barang Menipis</h2><div class="sub">Sampaikan ke admin gudang</div></div>
                </div>
                <div class="card-body">
                    @forelse ($stokMenipis as $b)
                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                            <div>
                                <div class="fw-semibold" style="font-size:.82rem">{{ $b->nama }}</div>
                                <div class="text-muted" style="font-size:.71rem">minimum {{ $b->stok_minimum }}</div>
                            </div>
                            <span class="soft-badge {{ $b->stok == 0 ? 'red' : 'amber' }}">stok {{ $b->stok }}</span>
                        </div>
                    @empty
                        <div class="empty-state"><p>Stok aman.</p></div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div><h2>Pengajuan Retur Terakhir</h2><div class="sub">Menunggu keputusan pemilik</div></div>
                    <a href="{{ route('kasir.retur.index') }}" class="btn btn-sm btn-outline-primary ms-auto">Ajukan retur</a>
                </div>
                <div class="card-body p-0">
                    @if ($returTerbaru->isEmpty())
                        <div class="empty-state"><p>Belum ada pengajuan retur.</p></div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead><tr><th>No. Retur</th><th>Transaksi</th><th>Barang</th><th>Jumlah</th><th>Status</th></tr></thead>
                                <tbody>
                                @foreach ($returTerbaru as $r)
                                    <tr>
                                        <td class="fw-semibold">{{ $r->no_retur }}</td>
                                        <td>{{ $r->transaksi?->no_transaksi }}</td>
                                        <td>{{ $r->barang?->nama ?? $r->kode_barang }}</td>
                                        <td>{{ $r->jumlah }} unit</td>
                                        <td>
                                            @if ($r->status === 'menunggu')
                                                <span class="soft-badge amber">Menunggu</span>
                                            @elseif ($r->status === 'disetujui')
                                                <span class="soft-badge green">Disetujui</span>
                                            @else
                                                <span class="soft-badge red">Ditolak</span>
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
