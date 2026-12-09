@extends('layouts.app')

@section('title', 'Persetujuan Retur')
@section('crumb', 'Persetujuan Retur')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Persetujuan Retur</h1>
            <p>Retur hanya dapat diajukan maksimal 2 hari setelah transaksi. Stok hanya bertambah bila barang dinyatakan layak jual.</p>
        </div>
        @if ($jumlahMenunggu > 0)
            <div class="page-actions"><span class="soft-badge amber"> {{ $jumlahMenunggu }} menunggu</span></div>
        @endif
    </div>

    <div class="card">
        <div class="card-header">
            <div><h2>Daftar Retur</h2></div>
            <form method="GET" class="table-toolbar">
                <div class="search-box">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari no. retur / transaksi">
                </div>
                <select name="status" class="form-select" style="width:auto" onchange="this.form.submit()">
                    <option value="">Semua status</option>
                    <option value="menunggu" @selected(request('status') === 'menunggu')>Menunggu</option>
                    <option value="disetujui" @selected(request('status') === 'disetujui')>Disetujui</option>
                    <option value="ditolak" @selected(request('status') === 'ditolak')>Ditolak</option>
                </select>
            </form>
        </div>
        <div class="card-body p-0">
            @if ($retur->isEmpty())
                <div class="empty-state"><p>Tidak ada pengajuan retur.</p></div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead><tr><th>No. Retur</th><th>Transaksi</th><th>Barang</th><th>Jumlah</th><th>Tindakan</th><th>Layak Jual</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                        <tbody>
                        @foreach ($retur as $r)
                            <tr>
                                <td class="fw-semibold">{{ $r->no_retur }}</td>
                                <td>
                                    <div>{{ $r->transaksi?->no_transaksi }}</div>
                                    <div class="text-muted" style="font-size:.71rem">{{ $r->transaksi?->waktu?->format('d/m/Y H:i') }}</div>
                                </td>
                                <td>{{ $r->barang?->nama ?? $r->kode_barang }}</td>
                                <td>{{ $r->jumlah }} unit</td>
                                <td>{{ $r->tindakan === 'kembalikan_uang' ? 'Kembalikan uang' : 'Tukar barang' }}</td>
                                <td>
                                    @if ($r->layak_jual)<span class="soft-badge green">Ya (+stok)</span>
                                    @else<span class="soft-badge gray">Tidak</span>@endif
                                </td>
                                <td>
                                    @if ($r->status === 'menunggu')<span class="soft-badge amber">Menunggu</span>
                                    @elseif ($r->status === 'disetujui')<span class="soft-badge green">Disetujui</span>
                                    @else<span class="soft-badge red">Ditolak</span>@endif
                                </td>
                                <td class="text-end">
                                    @if ($r->status === 'menunggu')
                                        <button type="button" class="btn btn-sm btn-primary text-nowrap" data-bs-toggle="modal" data-bs-target="#modalSetuju{{ $r->id }}">
                                            Setuju
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-danger text-nowrap" data-bs-toggle="modal" data-bs-target="#modalTolak{{ $r->id }}">
                                            Tolak
                                        </button>
                                    @else
                                        <button type="button" class="btn btn-sm btn-outline-secondary text-nowrap" data-bs-toggle="modal" data-bs-target="#modalDetail{{ $r->id }}">
                                            Detail
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        @if ($retur->hasPages())
            <div class="card-body pt-0">{{ $retur->links() }}</div>
        @endif
    </div>

    @foreach ($retur as $r)
        <div class="modal fade" id="modalSetuju{{ $r->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" action="{{ route('pemilik.retur.setujui', $r) }}" class="modal-content">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Setujui Retur {{ $r->no_retur }}</h5>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
                    </div>
                    <div class="modal-body">
                        <div class="summary-line"><span>Barang</span><strong>{{ $r->barang?->nama }}</strong></div>
                        <div class="summary-line"><span>Jumlah</span><strong>{{ $r->jumlah }} unit</strong></div>
                        <div class="summary-line"><span>Layak jual</span><strong>{{ $r->layak_jual ? 'Ya' : 'Tidak' }}</strong></div>
                        <div class="summary-line"><span>Alasan kasir</span><strong style="max-width:60%;text-align:right">{{ $r->alasan }}</strong></div>
                        <hr>
                        <p class="mb-2" style="font-size:.82rem">
                            @if ($r->layak_jual)
                                Stok <strong>{{ $r->barang?->nama }}</strong> akan bertambah <strong>{{ $r->jumlah }}</strong> unit.
                            @else
                                Barang tidak layak jual, sehingga <strong>stok tidak bertambah</strong> dan dicatat sebagai kerugian.
                            @endif
                        </p>
                        <label class="form-label">Catatan Pemilik (opsional)</label>
                        <textarea name="catatan_pemilik" rows="2" class="form-control"></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Setujui Retur</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="modal fade" id="modalTolak{{ $r->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" action="{{ route('pemilik.retur.tolak', $r) }}" class="modal-content">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Tolak Retur {{ $r->no_retur }}</h5>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label">Alasan Penolakan *</label>
                        <textarea name="catatan_pemilik" rows="3" class="form-control" required placeholder="Minimal 5 karakter"></textarea>
                        <p class="text-muted mt-2 mb-0" style="font-size:.76rem">Menolak retur tidak mengubah stok.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger">Tolak Retur</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="modal fade" id="modalDetail{{ $r->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Detail Retur {{ $r->no_retur }}</h5>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
                    </div>
                    <div class="modal-body">
                        <div class="summary-line"><span>Barang</span><strong>{{ $r->barang?->nama }}</strong></div>
                        <div class="summary-line"><span>Jumlah</span><strong>{{ $r->jumlah }} unit</strong></div>
                        <div class="summary-line"><span>Tindakan</span><strong>{{ $r->tindakan === 'kembalikan_uang' ? 'Kembalikan uang' : 'Tukar barang' }}</strong></div>
                        <div class="summary-line"><span>Layak jual</span><strong>{{ $r->layak_jual ? 'Ya' : 'Tidak' }}</strong></div>
                        <div class="summary-line"><span>Alasan kasir</span><strong style="max-width:60%;text-align:right">{{ $r->alasan }}</strong></div>
                        <div class="summary-line"><span>Diputuskan oleh</span><strong>{{ $r->penyetuju?->nama ?? '-' }}</strong></div>
                        <div class="summary-line"><span>Waktu keputusan</span><strong>{{ $r->disetujui_pada?->format('d/m/Y H:i') ?? '-' }}</strong></div>
                        @if ($r->catatan_pemilik)
                            <hr><div class="text-muted small">Catatan pemilik: {{ $r->catatan_pemilik }}</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endforeach
@endsection
