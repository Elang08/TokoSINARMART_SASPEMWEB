@extends('layouts.app')

@section('title', 'Jejak Perubahan')
@section('crumb', 'Jejak Perubahan')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Jejak Perubahan</h1>
            <p>Catatan audit untuk perubahan harga, stok, verifikasi penerimaan, retur, shift, dan transaksi yang ditandai.</p>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div><h2>Riwayat Audit</h2></div>
            <form method="GET" class="table-toolbar">
                <div class="search-box">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari tabel / aksi / alasan">
                </div>
                <select name="tabel" class="form-select" style="width:auto" onchange="this.form.submit()">
                    <option value="">Semua tabel</option>
                    @foreach ($daftarTabel as $t)
                        <option value="{{ $t }}" @selected(request('tabel') === $t)>{{ $t }}</option>
                    @endforeach
                </select>
                <button class="btn btn-outline-primary btn-sm" type="submit">Filter</button>
            </form>
        </div>
        <div class="card-body p-0">
            @if ($jejak->isEmpty())
                <div class="empty-state"><p>Tidak ada catatan perubahan.</p></div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead><tr><th>Waktu</th><th>Pengguna</th><th>Tabel</th><th>Aksi</th><th>Nilai Lama</th><th>Nilai Baru</th><th>Alasan</th></tr></thead>
                        <tbody>
                        @foreach ($jejak as $j)
                            <tr>
                                <td style="white-space:nowrap">{{ $j->waktu?->format('d/m/Y H:i') }}</td>
                                <td>
                                    <div class="fw-semibold">{{ $j->pengguna?->nama ?? 'Sistem' }}</div>
                                    <div class="text-muted" style="font-size:.71rem">{{ $j->pengguna?->labelPeran() }}</div>
                                </td>
                                <td><span class="soft-badge gray">{{ $j->tabel }}</span></td>
                                <td><span class="soft-badge blue">{{ $j->aksi }}</span></td>
                                <td style="max-width:200px"><span class="text-muted" style="font-size:.72rem;word-break:break-word">{{ \Illuminate\Support\Str::limit($j->nilai_lama, 70) ?? '—' }}</span></td>
                                <td style="max-width:200px"><span style="font-size:.72rem;word-break:break-word">{{ \Illuminate\Support\Str::limit($j->nilai_baru, 70) ?? '—' }}</span></td>
                                <td style="max-width:260px"><span style="font-size:.75rem">{{ $j->alasan ?? '—' }}</span></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        @if ($jejak->hasPages())
            <div class="card-body pt-0">{{ $jejak->links() }}</div>
        @endif
    </div>
@endsection
