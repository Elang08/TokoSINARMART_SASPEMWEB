@extends('layouts.app')

@section('title', 'Riwayat Transaksi')
@section('crumb', 'Riwayat Transaksi')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Riwayat Transaksi Saya</h1>
            <p>Seluruh transaksi yang pernah Anda proses. Klik struk untuk mencetak ulang.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('kasir.transaksi.index') }}" class="btn btn-primary"> Transaksi Baru</a>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div><h2>Daftar Transaksi</h2></div>
            <form method="GET" class="table-toolbar">
                <div class="search-box">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari no. transaksi">
                </div>
                <input type="date" name="tanggal" value="{{ request('tanggal') }}" class="form-control" style="width:auto">
                <button class="btn btn-outline-primary btn-sm" type="submit">Terapkan</button>
            </form>
        </div>
        <div class="card-body p-0">
            @if ($transaksi->isEmpty())
                <div class="empty-state"><p>Belum ada transaksi.</p></div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead><tr><th>No. Transaksi</th><th>Waktu</th><th>Metode</th><th>Item</th><th>Diskon</th><th>Total</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                        <tbody>
                        @foreach ($transaksi as $t)
                            <tr>
                                <td class="fw-semibold">{{ $t->no_transaksi }}</td>
                                <td>{{ $t->waktu->format('d/m/Y H:i') }}</td>
                                <td>{{ $t->labelMetode() }}</td>
                                <td>{{ $t->detail->sum('jumlah') }}</td>
                                <td>Rp{{ number_format((float) $t->diskon, 0, ',', '.') }}</td>
                                <td class="fw-semibold">Rp{{ number_format((float) $t->total, 0, ',', '.') }}</td>
                                <td>
                                    @if ($t->status === 'lunas')<span class="soft-badge green">Lunas</span>
                                    @else<span class="soft-badge amber">Diduga Duplikat</span>@endif
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('kasir.transaksi.struk', $t) }}" class="btn btn-sm btn-outline-primary">
                                         Struk
                                    </a>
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
@endsection
