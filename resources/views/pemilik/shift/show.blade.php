@extends('layouts.app')

@section('title', 'Detail Shift')
@section('crumb', 'Laporan Shift / Detail')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Shift {{ $shift->kasir?->nama }}</h1>
            <p>{{ $shift->waktu_buka?->format('d/m/Y H:i') }} &mdash; {{ $shift->waktu_tutup?->format('d/m/Y H:i') ?? 'masih berjalan' }}</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('pemilik.shift.index') }}" class="btn btn-outline-secondary"> Kembali</a>
        </div>
    </div>

    @if ((float) ($shift->selisih ?? 0) !== 0.0)
        <div class="alert alert-warning d-flex align-items-start gap-2">
            
            <div>
                <strong>Shift memiliki selisih Rp{{ number_format((float) $shift->selisih, 0, ',', '.') }}.</strong>
                Catatan klarifikasi kasir: {{ $shift->catatan_klarifikasi ?? '—' }}
            </div>
        </div>
    @endif

    <div class="row g-3">
        <div class="col-12">
            <div class="card">
                <div class="card-header"><div><h2>Transaksi dalam Shift</h2></div></div>
                <div class="card-body p-0">
                    @if ($shift->transaksi->isEmpty())
                        <div class="empty-state"><p>Belum ada transaksi pada shift ini.</p></div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead><tr><th>No. Transaksi</th><th>Waktu</th><th>Metode</th><th>Total</th><th>Status</th></tr></thead>
                                <tbody>
                                @foreach ($shift->transaksi as $t)
                                    <tr>
                                        <td class="fw-semibold">{{ $t->no_transaksi }}</td>
                                        <td>{{ $t->waktu->format('H:i') }}</td>
                                        <td>{{ $t->labelMetode() }}</td>
                                        <td>Rp{{ number_format((float) $t->total, 0, ',', '.') }}</td>
                                        <td>
                                            @if ($t->status === 'lunas')<span class="soft-badge green">Lunas</span>
                                            @else<span class="soft-badge amber">Diduga Duplikat</span>@endif
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
