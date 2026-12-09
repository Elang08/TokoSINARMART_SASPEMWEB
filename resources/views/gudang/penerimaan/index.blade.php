@extends('layouts.app')

@section('title', 'Riwayat Penerimaan')
@section('crumb', 'Riwayat Penerimaan')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Riwayat Penerimaan</h1>
            <p>Catatan penerimaan barang dari pemasok. Stok baru bertambah setelah pemilik menyetujui.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('gudang.penerimaan.create') }}" class="btn btn-primary"> Catat Penerimaan</a>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div><h2>Daftar Faktur</h2></div>
            <form method="GET" class="table-toolbar">
                <div class="search-box">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari faktur / pemasok">
                </div>
                <select name="status" class="form-select" style="width:auto" onchange="this.form.submit()">
                    <option value="">Semua status</option>
                    <option value="menunggu" @selected(request('status') === 'menunggu')>Menunggu</option>
                    <option value="disetujui" @selected(request('status') === 'disetujui')>Disetujui</option>
                    <option value="ditolak" @selected(request('status') === 'ditolak')>Ditolak</option>
                </select>
            </form>
        </div>
        <div class="card-body p-0">
            @if ($penerimaan->isEmpty())
                <div class="empty-state"><p>Belum ada penerimaan.</p></div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead><tr><th>No. Faktur</th><th>Pemasok</th><th>Tanggal</th><th>Item</th><th>Baik / Rusak</th><th>Pembayaran</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                        <tbody>
                        @foreach ($penerimaan as $p)
                            <tr>
                                <td class="fw-semibold">{{ $p->no_faktur }}</td>
                                <td>{{ $p->pemasok?->nama ?? '-' }}</td>
                                <td>{{ $p->tanggal->format('d/m/Y') }}</td>
                                <td>{{ $p->detail->count() }} jenis</td>
                                <td>
                                    <span class="soft-badge green">{{ $p->detail->sum('jumlah_baik') }}</span>
                                    @if ($p->detail->sum('jumlah_rusak') > 0)
                                        <span class="soft-badge red">{{ $p->detail->sum('jumlah_rusak') }}</span>
                                    @endif
                                </td>
                                <td>{{ ucfirst($p->status_bayar) }}</td>
                                <td>
                                    @if ($p->status_verifikasi === 'menunggu')<span class="soft-badge amber">Menunggu</span>
                                    @elseif ($p->status_verifikasi === 'disetujui')<span class="soft-badge green">Disetujui</span>
                                    @else<span class="soft-badge red">Ditolak</span>@endif
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('gudang.penerimaan.show', $p) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        @if ($penerimaan->hasPages())
            <div class="card-body pt-0">{{ $penerimaan->links() }}</div>
        @endif
    </div>
@endsection
