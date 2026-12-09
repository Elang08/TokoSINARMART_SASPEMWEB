@extends('layouts.app')

@section('title', 'Status Penerimaan')
@section('crumb', 'Status Penerimaan')

@section('content')
    <div class="page-heading">
        <div><h1>Status Penerimaan</h1><p>Catatan penerimaan barang untuk pemasok Anda.</p></div>
    </div>

    <div class="card">
        <div class="card-header"><div><h2>Riwayat Penerimaan</h2></div></div>
        <div class="card-body p-0">
            @if ($penerimaan->isEmpty())
                <div class="empty-state"><p>Belum ada penerimaan barang.</p></div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead><tr><th>No. Faktur</th><th>Tanggal</th><th>Barang</th><th>Jumlah Baik</th><th>Rusak</th><th>Status Verifikasi</th><th>Pembayaran</th></tr></thead>
                        <tbody>
                        @foreach ($penerimaan as $row)
                            @foreach ($row->detail as $detail)
                                <tr>
                                    <td class="fw-semibold">{{ $row->no_faktur }}</td>
                                    <td>{{ $row->tanggal->format('d/m/Y') }}</td>
                                    <td>{{ $detail->barang?->nama ?? $detail->kode_barang }}</td>
                                    <td>{{ $detail->jumlah_baik }}</td>
                                    <td>{{ $detail->jumlah_rusak }}</td>
                                    <td>{{ $row->labelStatus() }}</td>
                                    <td>{{ ucfirst($row->status_bayar) }}{{ $row->jatuh_tempo ? ' · '.$row->jatuh_tempo->format('d/m/Y') : '' }}</td>
                                </tr>
                            @endforeach
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        @if ($penerimaan->hasPages())<div class="card-body pt-0">{{ $penerimaan->links() }}</div>@endif
    </div>
@endsection
