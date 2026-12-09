@extends('layouts.app')

@section('title', 'Shift Kasir')
@section('crumb', 'Shift Kasir')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Buka / Tutup Shift</h1>
            <p>Satu kasir hanya boleh memiliki satu shift aktif. Shift yang sudah ditutup akan terkunci dan tidak dapat diubah.</p>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-12 col-xl-5">
            @if ($shiftAktif)
                <div class="card mb-3">
                    <div class="card-header">
                        <div><h2>Shift Aktif</h2><div class="sub">Dibuka {{ $shiftAktif->waktu_buka->format('d/m/Y H:i') }}</div></div>
                        <span class="soft-badge green ms-auto">Berjalan</span>
                    </div>
                    <div class="card-body">
                        <div class="summary-line"><span>Modal awal</span><strong>Rp{{ number_format((float) $shiftAktif->modal_awal, 0, ',', '.') }}</strong></div>
                        <div class="summary-line"><span>Transaksi lunas</span><strong>{{ $rekap['jumlah'] }}</strong></div>
                        <div class="summary-line"><span>Penjualan tunai</span><strong>Rp{{ number_format($rekap['tunai'], 0, ',', '.') }}</strong></div>
                        <div class="summary-line"><span>Penjualan QRIS</span><strong>Rp{{ number_format($rekap['qris'], 0, ',', '.') }}</strong></div>
                        <div class="summary-line"><span>Penjualan transfer</span><strong>Rp{{ number_format($rekap['transfer'], 0, ',', '.') }}</strong></div>
                        <div class="summary-line total"><span>Kas seharusnya</span><span>Rp{{ number_format($rekap['seharusnya'], 0, ',', '.') }}</span></div>
                    </div>
                    <div class="card-body border-top">
                        <button class="btn btn-danger w-100" data-bs-toggle="modal" data-bs-target="#modalTutup">
                             Tutup Shift
                        </button>
                    </div>
                </div>

                <div class="alert alert-info d-flex align-items-start gap-2">
                    
                    <div style="font-size:.82rem">
                        Saat menutup shift, masukkan uang fisik di laci. Bila ada selisih, isi catatan klarifikasi.
                        Setelah ditutup, shift terkunci dan tidak dapat diedit.
                    </div>
                </div>
            @else
                <div class="card">
                    <div class="card-header"><div><h2>Buka Shift Baru</h2><div class="sub">Isi modal awal kas di laci</div></div></div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('kasir.shift.buka') }}">
                            @csrf
                            <label class="form-label">Modal Awal (Rp) *</label>
                            <div class="input-group mb-3">
                                <span class="input-group-text">Rp</span>
                                <input type="number" min="0" step="1000" name="modal_awal" class="form-control" value="{{ old('modal_awal', 150000) }}" required>
                            </div>
                            <button class="btn btn-primary w-100"> Buka Shift</button>
                        </form>
                        <p class="text-muted mt-3 mb-0" style="font-size:.76rem">
                            Setelah shift dibuka, Anda dapat membuat transaksi penjualan.
                        </p>
                    </div>
                </div>
            @endif
        </div>

        <div class="col-12 col-xl-7">
            <div class="card">
                <div class="card-header"><div><h2>Riwayat Shift Saya</h2><div class="sub">8 shift terakhir</div></div></div>
                <div class="card-body p-0">
                    @if ($riwayat->isEmpty())
                        <div class="empty-state"><p>Belum ada riwayat shift.</p></div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead><tr><th>Buka</th><th>Tutup</th><th>Modal</th><th>Uang Fisik</th><th>Selisih</th><th>Status</th></tr></thead>
                                <tbody>
                                @foreach ($riwayat as $s)
                                    <tr>
                                        <td>{{ $s->waktu_buka?->format('d/m/Y H:i') }}</td>
                                        <td>{{ $s->waktu_tutup?->format('d/m/Y H:i') ?? '—' }}</td>
                                        <td>Rp{{ number_format((float) $s->modal_awal, 0, ',', '.') }}</td>
                                        <td>{{ $s->uang_fisik !== null ? 'Rp'.number_format((float) $s->uang_fisik, 0, ',', '.') : '—' }}</td>
                                        <td>
                                            @if ($s->selisih === null)
                                                <span class="text-muted">—</span>
                                            @else
                                                <span class="soft-badge {{ (float) $s->selisih == 0 ? 'green' : 'red' }}">Rp{{ number_format((float) $s->selisih, 0, ',', '.') }}</span>
                                            @endif
                                        </td>
                                        <td>{{ $s->terkunci ? 'Terkunci' : 'Aktif' }}</td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
                @if ($riwayat->hasPages())
                    <div class="card-body pt-0">{{ $riwayat->links() }}</div>
                @endif
            </div>
        </div>
    </div>

    @if ($shiftAktif)
        <div class="modal fade" id="modalTutup" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" action="{{ route('kasir.shift.tutup') }}" class="modal-content">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Tutup Shift</h5>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
                    </div>
                    <div class="modal-body">
                        <div class="summary-line"><span>Kas seharusnya</span><strong>Rp{{ number_format($rekap['seharusnya'], 0, ',', '.') }}</strong></div>
                        <hr>
                        <label class="form-label">Uang Fisik di Laci (Rp) *</label>
                        <input type="number" min="0" step="100" name="uang_fisik" id="uang_fisik" class="form-control mb-2"
                               value="{{ (int) $rekap['seharusnya'] }}" required>
                        <div class="summary-line"><span>Selisih</span><strong id="selisih-teks">Rp0</strong></div>
                        <div class="mt-2">
                            <label class="form-label">Catatan Klarifikasi</label>
                            <textarea name="catatan_klarifikasi" rows="2" class="form-control" placeholder="Wajib diisi bila ada selisih"></textarea>
                        </div>
                        <p class="text-muted mt-2 mb-0" style="font-size:.75rem">
                            Shift akan terkunci setelah ditutup. Selisih wajib dijelaskan.
                        </p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger" data-confirm="Tutup shift sekarang? Shift akan terkunci dan tidak dapat diubah.">
                             Tutup &amp; Kunci Shift
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
@if ($shiftAktif)
<script>
    (function () {
        const seharusnya = {{ (float) $rekap['seharusnya'] }};
        const input = document.getElementById('uang_fisik');
        const teks = document.getElementById('selisih-teks');

        function hitung() {
            const selisih = parseFloat(input.value || 0) - seharusnya;
            teks.textContent = 'Rp' + new Intl.NumberFormat('id-ID').format(Math.round(selisih));
            teks.className = Math.abs(selisih) < 0.01 ? 'text-success' : 'text-danger';
        }

        input.addEventListener('input', hitung);
        hitung();
    })();
</script>
@endif
@endpush
