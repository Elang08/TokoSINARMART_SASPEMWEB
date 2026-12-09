@extends('layouts.app')

@section('title', 'Laporan Shift')
@section('crumb', 'Laporan Shift')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Laporan Shift Kasir</h1>
            <p>Rekap kas awal, penjualan tunai, uang fisik, dan selisih setiap shift. Shift yang sudah ditutup terkunci dan tidak dapat diubah.</p>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div><h2>Daftar Shift</h2></div>
            <form method="GET" class="table-toolbar">
                <input type="date" name="dari" value="{{ $dari->toDateString() }}" class="form-control" style="width:auto">
                <input type="date" name="sampai" value="{{ $sampai->toDateString() }}" class="form-control" style="width:auto">
                <select name="kasir" class="form-select" style="width:auto">
                    <option value="">Semua kasir</option>
                    @foreach ($kasir as $k)
                        <option value="{{ $k->id }}" @selected((string) request('kasir') === (string) $k->id)>{{ $k->nama }}</option>
                    @endforeach
                </select>
                <button class="btn btn-outline-primary btn-sm" type="submit">Filter</button>
            </form>
        </div>
        <div class="card-body p-0">
            @if ($shift->isEmpty())
                <div class="empty-state"><p>Tidak ada shift pada rentang ini.</p></div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead><tr><th>Kasir</th><th>Waktu Buka</th><th>Waktu Tutup</th><th>Modal Awal</th><th>Uang Fisik</th><th>Selisih</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                        <tbody>
                        @foreach ($shift as $s)
                            <tr>
                                <td class="fw-semibold">{{ $s->kasir?->nama }}</td>
                                <td>{{ $s->waktu_buka?->format('d/m/Y H:i') }}</td>
                                <td>{{ $s->waktu_tutup?->format('d/m/Y H:i') ?? '—' }}</td>
                                <td>Rp{{ number_format((float) $s->modal_awal, 0, ',', '.') }}</td>
                                <td>{{ $s->uang_fisik !== null ? 'Rp'.number_format((float) $s->uang_fisik, 0, ',', '.') : '—' }}</td>
                                <td>
                                    @if ($s->selisih === null)
                                        <span class="text-muted">—</span>
                                    @else
                                        <span class="soft-badge {{ (float) $s->selisih == 0 ? 'green' : 'red' }}">
                                            Rp{{ number_format((float) $s->selisih, 0, ',', '.') }}
                                        </span>
                                    @endif
                                </td>
                                <td>{{ $s->terkunci ? 'Terkunci' : 'Aktif' }}</td>
                                <td class="text-end">
                                    <a href="{{ route('pemilik.shift.show', $s) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        @if ($shift->hasPages())
            <div class="card-body pt-0">{{ $shift->links() }}</div>
        @endif
    </div>
@endsection
