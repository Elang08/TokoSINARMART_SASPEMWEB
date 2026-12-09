@extends('layouts.app')

@section('title', 'Dashboard Pemasok')
@section('crumb', 'Dashboard Pemasok')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Dashboard Pemasok</h1>
            <p>Informasi pesanan dan pengiriman untuk pemasok Anda.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('pemasok.pesanan') }}" class="btn btn-primary">Lihat Pesanan</a>
            <a href="{{ route('pemasok.faktur') }}" class="btn btn-outline-primary">Serahkan Faktur</a>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div><h2>Pesanan Terbaru</h2><div class="sub">Pesanan yang ditujukan untuk akun pemasok Anda</div></div>
            <a href="{{ route('pemasok.pesanan') }}" class="btn btn-sm btn-outline-primary ms-auto">Semua pesanan</a>
        </div>
        <div class="card-body p-0">
            @if ($pesananTerbaru->isEmpty())
                <div class="empty-state"><p>Belum ada pesanan untuk pemasok Anda.</p></div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead><tr><th>No. Pesanan</th><th>Tanggal</th><th>Barang</th><th>Jumlah</th><th>Pengiriman</th><th>Pembayaran</th></tr></thead>
                        <tbody>
                        @foreach ($pesananTerbaru as $pesanan)
                            <tr>
                                <td class="fw-semibold">{{ $pesanan->no_pesanan }}</td>
                                <td>{{ $pesanan->tanggal_pesanan->format('d/m/Y') }}</td>
                                <td>{{ $pesanan->barang->nama }}</td>
                                <td>{{ $pesanan->jumlah }} {{ $pesanan->barang->satuan }}</td>
                                <td>{{ $pesanan->labelPengiriman() }}</td>
                                <td>{{ $pesanan->labelPembayaran() }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
