@extends('layouts.app')

@section('title', 'Monitoring Transaksi')
@section('crumb', 'Monitoring Transaksi')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Monitoring Transaksi</h1>
            <p>Pantau semua transaksi, termasuk transaksi yang diduga duplikat. Transaksi lunas tidak dapat diubah, hanya dapat ditandai untuk pemeriksaan.</p>
        </div>
        <div class="page-actions">
            @if ($pasangan->isNotEmpty())
                <span class="soft-badge amber">Perlu pemeriksaan duplikat</span>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div><h2>Daftar Transaksi</h2></div>
            <form method="GET" class="table-toolbar">
                <div class="search-box">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari no. transaksi / kasir">
                </div>
                <input type="date" name="tanggal" value="{{ request('tanggal') }}" class="form-control" style="width:auto">
                <select name="metode" class="form-select" style="width:auto" onchange="this.form.submit()">
                    <option value="">Semua metode</option>
                    <option value="tunai" @selected(request('metode') === 'tunai')>Tunai</option>
                    <option value="qris" @selected(request('metode') === 'qris')>QRIS</option>
                    <option value="transfer" @selected(request('metode') === 'transfer')>Transfer</option>
                </select>
                <select name="status" class="form-select" style="width:auto" onchange="this.form.submit()">
                    <option value="">Semua status</option>
                    <option value="lunas" @selected(request('status') === 'lunas')>Lunas</option>
                    <option value="diduga_duplikat" @selected(request('status') === 'diduga_duplikat')>Diduga Duplikat</option>
                </select>
                <button class="btn btn-outline-primary btn-sm" type="submit">Filter</button>
            </form>
        </div>
        <div class="card-body p-0">
            @if ($transaksi->isEmpty())
                <div class="empty-state"><p>Tidak ada transaksi yang cocok.</p></div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead><tr><th>No. Transaksi</th><th>Waktu</th><th>Kasir</th><th>Metode</th><th>Item</th><th>Diskon</th><th>Total</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                        <tbody>
                        @foreach ($transaksi as $t)
                            <tr>
                                <td class="fw-semibold">{{ $t->no_transaksi }}</td>
                                <td>{{ $t->waktu->format('d/m/Y H:i') }}</td>
                                <td>{{ $t->kasir?->nama }}</td>
                                <td>{{ $t->labelMetode() }}</td>
                                <td>{{ $t->detail->sum('jumlah') }}</td>
                                <td>Rp{{ number_format((float) $t->diskon, 0, ',', '.') }}</td>
                                <td class="fw-semibold">Rp{{ number_format((float) $t->total, 0, ',', '.') }}</td>
                                <td>
                                    @if ($t->status === 'lunas')<span class="soft-badge green">Lunas</span>
                                    @else<span class="soft-badge amber">Diduga Duplikat</span>@endif
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('pemilik.transaksi.show', $t) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        @if ($transaksi->hasPages())
            <div class="card-body pt-0">{{ $transaksi->links() }}</div>
        @endif
    </div>

    @if ($pasangan->isNotEmpty())
        <div class="card mt-3">
            <div class="card-header"><div><h2>Deteksi Transaksi Ganda</h2><div class="sub">Rincian identik, total sama, selisih waktu maksimal 2 menit, salah satu tanpa kunci idempoten</div></div></div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead><tr><th>Transaksi A</th><th>Transaksi B</th><th>Kasir</th><th>Total</th><th>Jeda</th><th class="text-end">Tindakan</th></tr></thead>
                        <tbody>
                        @foreach ($pasangan as $pair)
                            <tr>
                                <td>
                                    <a href="{{ route('pemilik.transaksi.show', $pair['utama']) }}" class="fw-semibold text-reset">{{ $pair['utama']->no_transaksi }}</a>
                                    <div class="text-muted" style="font-size:.71rem">{{ $pair['utama']->waktu->format('H:i:s') }}</div>
                                </td>
                                <td>
                                    <a href="{{ route('pemilik.transaksi.show', $pair['duplikat']) }}" class="fw-semibold text-reset">{{ $pair['duplikat']->no_transaksi }}</a>
                                    <div class="text-muted" style="font-size:.71rem">{{ $pair['duplikat']->waktu->format('H:i:s') }}</div>
                                </td>
                                <td>{{ $pair['duplikat']->kasir?->nama }}</td>
                                <td>Rp{{ number_format((float) $pair['duplikat']->total, 0, ',', '.') }}</td>
                                <td><span class="soft-badge amber">{{ $pair['selisih_detik'] }} detik</span></td>
                                <td class="text-end">
                                    <a href="{{ route('pemilik.transaksi.show', $pair['duplikat']) }}" class="btn btn-sm btn-outline-primary">Periksa</a>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
@endsection
