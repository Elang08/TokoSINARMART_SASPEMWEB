@extends('layouts.app')

@section('title', 'Pesanan Restok')
@section('crumb', 'Pesanan Restok')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Pesanan Restok</h1>
            <p>Buat pesanan untuk pemasok dan perbarui status penerimaan serta pembayaran.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('gudang.pesanan-restok.create') }}" class="btn btn-primary">Buat Pesanan</a>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div><h2>Daftar Pesanan</h2></div>
            <form method="GET" class="table-toolbar">
                <div class="search-box">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari pesanan, pemasok, barang">
                </div>
                <select name="status_pengiriman" class="form-select" style="width:auto">
                    <option value="">Semua status pengiriman</option>
                    @foreach (['menunggu_pengiriman' => 'Menunggu Pengiriman', 'dikirim' => 'Dikirim', 'diterima' => 'Diterima', 'dibatalkan' => 'Dibatalkan'] as $status => $label)
                        <option value="{{ $status }}" @selected(request('status_pengiriman') === $status)>{{ $label }}</option>
                    @endforeach
                </select>
                <button class="btn btn-outline-primary btn-sm" type="submit">Filter</button>
            </form>
        </div>
        <div class="card-body p-0">
            @if ($pesanan->isEmpty())
                <div class="empty-state"><p>Belum ada pesanan restok.</p></div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead><tr><th>No. Pesanan</th><th>Tanggal</th><th>Pemasok</th><th>Barang</th><th>Jumlah</th><th>Nilai</th><th>Pengiriman</th><th>Faktur Pemasok</th><th>Pembayaran</th><th class="text-end">Aksi</th></tr></thead>
                        <tbody>
                        @foreach ($pesanan as $order)
                            <tr>
                                <td class="fw-semibold">{{ $order->no_pesanan }}</td>
                                <td>{{ $order->tanggal_pesanan->format('d/m/Y') }}</td>
                                <td>{{ $order->pemasok->nama }}</td>
                                <td>{{ $order->barang->nama }}</td>
                                <td>{{ $order->jumlah }} {{ $order->barang->satuan }}</td>
                                <td>Rp{{ number_format($order->totalNilai(), 0, ',', '.') }}</td>
                                <td>
                                    <span class="soft-badge {{ $order->status_pengiriman === 'diterima' ? 'green' : ($order->status_pengiriman === 'dibatalkan' ? 'red' : 'amber') }}">
                                        {{ $order->labelPengiriman() }}
                                    </span>
                                </td>
                                <td>
                                    @if ($order->no_faktur)
                                        <div>{{ $order->no_faktur }}</div>
                                        <small class="text-muted">{{ $order->tanggal_faktur?->format('d/m/Y') }} · {{ $order->jumlah_faktur }} unit</small>
                                    @else
                                        <span class="text-muted">Belum diserahkan</span>
                                    @endif
                                </td>
                                <td><span class="soft-badge {{ $order->status_pembayaran === 'lunas' ? 'green' : 'amber' }}">{{ $order->labelPembayaran() }}</span></td>
                                <td class="text-end text-nowrap">
                                    @if ($order->status_pengiriman === 'dikirim')
                                        @if ($order->no_faktur)
                                            <form method="POST" action="{{ route('gudang.pesanan-restok.terima', $order) }}" class="d-inline" data-confirm="Tandai pesanan ini sudah diterima? Catat Penerimaan secara terpisah untuk mengubah stok.">
                                                @csrf
                                                <button class="btn btn-sm btn-outline-primary" type="submit">Terima</button>
                                            </form>
                                        @else
                                            <span class="text-muted">Menunggu faktur pemasok</span>
                                        @endif
                                    @else
                                        @if ($order->status_pengiriman === 'diterima')
                                            @if ($order->no_faktur && ! in_array($order->no_faktur, $fakturTercatat, true))
                                                <a href="{{ route('gudang.penerimaan.create', ['pesanan_restok_id' => $order->id]) }}" class="btn btn-sm btn-outline-primary">Catat Penerimaan</a>
                                            @elseif ($order->no_faktur)
                                                <span class="text-muted">Penerimaan tercatat</span>
                                            @endif
                                            @if ($order->status_pembayaran === 'belum_lunas')
                                                <form method="POST" action="{{ route('gudang.pesanan-restok.bayar', $order) }}" class="d-inline" data-confirm="Tandai pembayaran pesanan ini lunas?">
                                                    @csrf
                                                    <button class="btn btn-sm btn-outline-primary" type="submit">Tandai Lunas</button>
                                                </form>
                                            @endif
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        @if ($pesanan->hasPages())
            <div class="card-body pt-0">{{ $pesanan->links() }}</div>
        @endif
    </div>
@endsection
