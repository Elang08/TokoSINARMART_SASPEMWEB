@extends('layouts.app')

@section('title', 'Pesanan Restok')
@section('crumb', 'Pesanan Restok')

@section('content')
    <div class="page-heading">
        <div><h1>Pesanan Restok</h1><p>Daftar pesanan yang terhubung dengan akun pemasok Anda.</p></div>
        <div class="page-actions"><a href="{{ route('pemasok.faktur') }}" class="btn btn-outline-primary">Serahkan Faktur</a></div>
    </div>

    <div class="card">
        <div class="card-header"><div><h2>Daftar Pesanan</h2></div></div>
        <div class="card-body p-0">
            @if ($pesanan->isEmpty())
                <div class="empty-state"><p>Belum ada pesanan.</p></div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead><tr><th>No. Pesanan</th><th>Tanggal</th><th>Barang</th><th>Jumlah</th><th>Harga Satuan</th><th>Total</th><th>Catatan</th><th>Pengiriman</th><th>Pembayaran</th></tr></thead>
                        <tbody>
                        @foreach ($pesanan as $order)
                            <tr>
                                <td class="fw-semibold">{{ $order->no_pesanan }}</td>
                                <td>{{ $order->tanggal_pesanan->format('d/m/Y') }}</td>
                                <td>{{ $order->barang->nama }}</td>
                                <td>{{ $order->jumlah }} {{ $order->barang->satuan }}</td>
                                <td>Rp{{ number_format((float) $order->harga_satuan, 0, ',', '.') }}</td>
                                <td>Rp{{ number_format($order->totalNilai(), 0, ',', '.') }}</td>
                                <td>{{ $order->catatan ?: '—' }}</td>
                                <td>{{ $order->labelPengiriman() }}</td>
                                <td>{{ $order->labelPembayaran() }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        @if ($pesanan->hasPages())<div class="card-body pt-0">{{ $pesanan->links() }}</div>@endif
    </div>
@endsection
