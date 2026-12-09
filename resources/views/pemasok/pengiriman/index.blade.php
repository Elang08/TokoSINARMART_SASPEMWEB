@extends('layouts.app')

@section('title', 'Konfirmasi Pengiriman')
@section('crumb', 'Konfirmasi Pengiriman')

@section('content')
    <div class="page-heading">
        <div><h1>Konfirmasi Pengiriman</h1><p>Konfirmasikan pesanan setelah barang benar-benar dikirim.</p></div>
    </div>

    <div class="card">
        <div class="card-header"><div><h2>Daftar Pengiriman</h2></div></div>
        <div class="card-body p-0">
            @if ($pesanan->isEmpty())
                <div class="empty-state"><p>Belum ada pesanan pengiriman.</p></div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead><tr><th>No. Pesanan</th><th>Tanggal Pesanan</th><th>Barang</th><th>Jumlah</th><th>Status</th><th>Tanggal Dikirim</th><th class="text-end">Aksi</th></tr></thead>
                        <tbody>
                        @foreach ($pesanan as $order)
                            <tr>
                                <td class="fw-semibold">{{ $order->no_pesanan }}</td>
                                <td>{{ $order->tanggal_pesanan->format('d/m/Y') }}</td>
                                <td>{{ $order->barang->nama }}</td>
                                <td>{{ $order->jumlah }} {{ $order->barang->satuan }}</td>
                                <td>{{ $order->labelPengiriman() }}</td>
                                <td>{{ $order->dikirim_pada?->format('d/m/Y H:i') ?? '—' }}</td>
                                <td class="text-end">
                                    @if ($order->status_pengiriman === 'menunggu_pengiriman')
                                        <form method="POST" action="{{ route('pemasok.pengiriman.konfirmasi', $order->id) }}" class="d-inline" data-confirm="Konfirmasi bahwa pesanan ini sudah dikirim?">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-primary">Konfirmasi Kirim</button>
                                        </form>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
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
