@extends('layouts.app')

@section('title', 'Serahkan Faktur')
@section('crumb', 'Serahkan Faktur')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Serahkan Faktur</h1>
            <p>Kirim nomor faktur dan jumlah barang setelah pesanan dikirim. Admin Gudang akan mencocokkannya saat penerimaan.</p>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><div><h2>Pesanan Dikirim</h2></div></div>
        <div class="card-body p-0">
            @if ($pesanan->isEmpty())
                <div class="empty-state"><p>Belum ada pesanan yang dapat dikirimi faktur.</p></div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead><tr><th>No. Pesanan</th><th>Tanggal</th><th>Barang</th><th>Jumlah Pesanan</th><th>Pengiriman</th><th>Faktur</th><th>Aksi</th></tr></thead>
                        <tbody>
                        @foreach ($pesanan as $order)
                            <tr>
                                <td class="fw-semibold">{{ $order->no_pesanan }}</td>
                                <td>{{ $order->tanggal_pesanan->format('d/m/Y') }}</td>
                                <td>{{ $order->barang->nama }}</td>
                                <td>{{ $order->jumlah }} {{ $order->barang->satuan }}</td>
                                <td>{{ $order->labelPengiriman() }}</td>
                                <td>
                                    @if ($order->no_faktur)
                                        <div class="fw-semibold">{{ $order->no_faktur }}</div>
                                        <small class="text-muted">{{ $order->tanggal_faktur?->format('d/m/Y') }} · {{ $order->jumlah_faktur }} unit</small>
                                    @else
                                        <span class="text-muted">Belum diserahkan</span>
                                    @endif
                                </td>
                                <td>
                                    @if (! $order->no_faktur)
                                        <a href="{{ route('pemasok.faktur.form', $order->id) }}" class="btn btn-sm btn-primary">Isi Faktur</a>
                                    @else
                                        <span class="text-muted">Sudah diserahkan</span>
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
