@extends('layouts.app')

@section('title', 'Status Pembayaran')
@section('crumb', 'Status Pembayaran')

@section('content')
    <div class="page-heading">
        <div><h1>Status Pembayaran</h1><p>Status pembayaran pesanan restok Anda.</p></div>
    </div>

    <div class="card">
        <div class="card-header"><div><h2>Daftar Pembayaran</h2></div></div>
        <div class="card-body p-0">
            @if ($pesanan->isEmpty())
                <div class="empty-state"><p>Belum ada informasi pembayaran.</p></div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead><tr><th>No. Pesanan</th><th>Tanggal</th><th>Barang</th><th>Total</th><th>Status Pengiriman</th><th>Status Pembayaran</th><th>Tanggal Dibayar</th></tr></thead>
                        <tbody>
                        @foreach ($pesanan as $order)
                            <tr>
                                <td class="fw-semibold">{{ $order->no_pesanan }}</td>
                                <td>{{ $order->tanggal_pesanan->format('d/m/Y') }}</td>
                                <td>{{ $order->barang->nama }}</td>
                                <td>Rp{{ number_format($order->totalNilai(), 0, ',', '.') }}</td>
                                <td>{{ $order->labelPengiriman() }}</td>
                                <td>{{ $order->labelPembayaran() }}</td>
                                <td>{{ $order->dibayar_pada?->format('d/m/Y') ?? '—' }}</td>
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
