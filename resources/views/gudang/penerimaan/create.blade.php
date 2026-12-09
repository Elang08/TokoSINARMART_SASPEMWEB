@extends('layouts.app')

@section('title', 'Catat Penerimaan')
@section('crumb', 'Riwayat Penerimaan / Catat')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Catat Penerimaan Barang</h1>
            <p>Masukkan faktur dari pemasok. Penerimaan akan berstatus <strong>menunggu verifikasi</strong> dan stok belum bertambah sampai pemilik menyetujui.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('gudang.penerimaan.index') }}" class="btn btn-outline-secondary"> Kembali</a>
        </div>
    </div>

    <form method="POST" action="{{ route('gudang.penerimaan.store') }}" id="form-penerimaan">
        @csrf
        @if ($pesananRestok)
            <input type="hidden" name="pesanan_restok_id" value="{{ $pesananRestok->id }}">
        @endif
        <div class="row g-3">
            <div class="col-12 col-xl-4">
                <div class="card">
                    <div class="card-header"><div><h2>Informasi Faktur</h2></div></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">No. Faktur *</label>
                            <input type="text" name="no_faktur" class="form-control @error('no_faktur') is-invalid @enderror"
                                   value="{{ old('no_faktur', $pesananRestok?->no_faktur) }}" placeholder="FKT-20261204-001" @readonly($pesananRestok) required>
                            @error('no_faktur')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Pemasok</label>
                            @if ($pesananRestok)
                                <input type="hidden" name="pemasok_id" value="{{ $pesananRestok->pemasok_id }}">
                                <input type="text" class="form-control" value="{{ $pesananRestok->pemasok->nama }}" readonly>
                            @else
                                <select name="pemasok_id" class="form-select @error('pemasok_id') is-invalid @enderror">
                                    <option value="">— Pilih pemasok —</option>
                                    @foreach ($pemasok as $p)
                                        <option value="{{ $p->id }}" @selected((string) old('pemasok_id') === (string) $p->id)>{{ $p->nama }}</option>
                                    @endforeach
                                </select>
                            @endif
                            @error('pemasok_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Atau Pemasok Baru</label>
                            <input type="text" name="pemasok_baru" class="form-control" value="{{ old('pemasok_baru') }}" placeholder="Nama pemasok baru (opsional)">
                            <div class="form-text">Diisi bila pemasok belum terdaftar.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Tanggal Penerimaan *</label>
                            <input type="date" name="tanggal" class="form-control @error('tanggal') is-invalid @enderror"
                                   value="{{ old('tanggal', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>
                            @error('tanggal')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status Pembayaran *</label>
                            <select name="status_bayar" id="status_bayar" class="form-select" required>
                                <option value="tunai" @selected(old('status_bayar') === 'tunai')>Tunai</option>
                                <option value="utang" @selected(old('status_bayar') === 'utang')>Utang</option>
                            </select>
                        </div>
                        <div class="mb-3 d-none" id="wrap-jatuh-tempo">
                            <label class="form-label">Jatuh Tempo *</label>
                            <input type="date" name="jatuh_tempo" class="form-control @error('jatuh_tempo') is-invalid @enderror" value="{{ old('jatuh_tempo') }}">
                            @error('jatuh_tempo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div>
                            <label class="form-label">Catatan</label>
                            <textarea name="catatan" rows="2" class="form-control" placeholder="Opsional">{{ old('catatan') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-xl-8">
                <div class="card">
                    <div class="card-header">
                        <div><h2>Rincian Barang</h2><div class="sub">Jumlah baik + jumlah rusak harus sama dengan jumlah faktur</div></div>
                        <button type="button" class="btn btn-sm btn-outline-primary ms-auto" id="tambah-baris"> Tambah Baris</button>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table" id="tabel-items">
                                <thead><tr><th style="min-width:190px">Barang</th><th>Faktur</th><th>Baik</th><th>Rusak</th><th style="min-width:150px">Catatan</th><th></th></tr></thead>
                                <tbody id="items-body">
                                @php
                                    $defaultItem = $pesananRestok
                                        ? [
                                            'kode_barang' => $pesananRestok->kode_barang,
                                            'jumlah_faktur' => $pesananRestok->jumlah_faktur,
                                            'jumlah_baik' => $pesananRestok->jumlah_faktur,
                                            'jumlah_rusak' => 0,
                                            'catatan' => '',
                                        ]
                                        : ['kode_barang' => '', 'jumlah_faktur' => 1, 'jumlah_baik' => 1, 'jumlah_rusak' => 0, 'catatan' => ''];
                                    $oldItems = old('items', [$defaultItem]);
                                @endphp
                                @foreach ($oldItems as $i => $item)
                                    <tr class="item-row">
                                        <td>
                                            <select name="items[{{ $i }}][kode_barang]" class="form-select form-select-sm" required>
                                                <option value="">— Pilih —</option>
                                                @foreach ($barang as $b)
                                                    <option value="{{ $b->kode }}" @selected(($item['kode_barang'] ?? '') === $b->kode)>
                                                        {{ $b->kode }} — {{ $b->nama }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td><input type="number" min="1" name="items[{{ $i }}][jumlah_faktur]" class="form-control form-control-sm qty-faktur" value="{{ $item['jumlah_faktur'] ?? 1 }}" required></td>
                                        <td><input type="number" min="0" name="items[{{ $i }}][jumlah_baik]" class="form-control form-control-sm qty-baik" value="{{ $item['jumlah_baik'] ?? 0 }}" required></td>
                                        <td><input type="number" min="0" name="items[{{ $i }}][jumlah_rusak]" class="form-control form-control-sm qty-rusak" value="{{ $item['jumlah_rusak'] ?? 0 }}" required></td>
                                        <td><input type="text" name="items[{{ $i }}][catatan]" class="form-control form-control-sm" value="{{ $item['catatan'] ?? '' }}" placeholder="Opsional"></td>
                                        <td><button type="button" class="btn btn-sm btn-outline-danger hapus-baris" title="Hapus">Hapus</button></td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="card-body border-top">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="soft-badge blue" id="ringkasan-baik">0 baik</span>
                            <span class="soft-badge red" id="ringkasan-rusak">0 rusak</span>
                            <span class="soft-badge gray" id="ringkasan-faktur">0 faktur</span>
                            <span class="text-muted ms-auto" style="font-size:.76rem">Stok bertambah hanya dari jumlah baik setelah disetujui pemilik.</span>
                        </div>
                    </div>
                </div>

                <div class="card mt-3">
                    <div class="card-body d-flex gap-2 justify-content-end">
                        <a href="{{ route('gudang.penerimaan.index') }}" class="btn btn-outline-secondary">Batal</a>
                        <button type="submit" class="btn btn-primary" data-confirm="Simpan penerimaan ini? Stok belum bertambah sampai pemilik menyetujui.">
                             Simpan &amp; Ajukan Verifikasi
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <template id="template-baris">
        <tr class="item-row">
            <td>
                <select name="items[__INDEX__][kode_barang]" class="form-select form-select-sm" required>
                    <option value="">— Pilih —</option>
                    @foreach ($barang as $b)
                        <option value="{{ $b->kode }}">{{ $b->kode }} — {{ $b->nama }}</option>
                    @endforeach
                </select>
            </td>
            <td><input type="number" min="1" name="items[__INDEX__][jumlah_faktur]" class="form-control form-control-sm qty-faktur" value="1" required></td>
            <td><input type="number" min="0" name="items[__INDEX__][jumlah_baik]" class="form-control form-control-sm qty-baik" value="1" required></td>
            <td><input type="number" min="0" name="items[__INDEX__][jumlah_rusak]" class="form-control form-control-sm qty-rusak" value="0" required></td>
            <td><input type="text" name="items[__INDEX__][catatan]" class="form-control form-control-sm" placeholder="Opsional"></td>
            <td><button type="button" class="btn btn-sm btn-outline-danger hapus-baris" title="Hapus">Hapus</button></td>
        </tr>
    </template>
@endsection

@push('scripts')
<script>
    (function () {
        const body = document.getElementById('items-body');
        const template = document.getElementById('template-baris');
        let index = body.querySelectorAll('.item-row').length;

        function reindex() {
            body.querySelectorAll('.item-row').forEach((row, i) => {
                row.querySelectorAll('select, input').forEach((el) => {
                    el.name = el.name.replace(/items\[\d+\]/, `items[${i}]`);
                });
            });
            index = body.querySelectorAll('.item-row').length;
        }

        function ringkasan() {
            let faktur = 0, baik = 0, rusak = 0;
            body.querySelectorAll('.item-row').forEach((row) => {
                faktur += parseInt(row.querySelector('.qty-faktur').value || 0, 10);
                const b = parseInt(row.querySelector('.qty-baik').value || 0, 10);
                const r = parseInt(row.querySelector('.qty-rusak').value || 0, 10);
                baik += b; rusak += r;

                const total = parseInt(row.querySelector('.qty-faktur').value || 0, 10);
                const cocok = b + r === total;
                row.querySelector('.qty-baik').classList.toggle('is-invalid', !cocok);
                row.querySelector('.qty-rusak').classList.toggle('is-invalid', !cocok);
            });

            document.getElementById('ringkasan-baik').textContent = baik + ' baik';
            document.getElementById('ringkasan-rusak').textContent = rusak + ' rusak';
            document.getElementById('ringkasan-faktur').textContent = faktur + ' faktur';
        }

        document.getElementById('tambah-baris').addEventListener('click', () => {
            const html = template.innerHTML.replaceAll('__INDEX__', index);
            body.insertAdjacentHTML('beforeend', html);
            index++;
            ringkasan();
        });

        body.addEventListener('click', (event) => {
            const btn = event.target.closest('.hapus-baris');
            if (!btn) return;
            if (body.querySelectorAll('.item-row').length <= 1) {
                alert('Minimal satu baris barang harus diisi.');
                return;
            }
            btn.closest('.item-row').remove();
            reindex();
            ringkasan();
        });

        body.addEventListener('input', ringkasan);

        const statusBayar = document.getElementById('status_bayar');
        const wrapJatuhTempo = document.getElementById('wrap-jatuh-tempo');
        function toggleJatuhTempo() {
            wrapJatuhTempo.classList.toggle('d-none', statusBayar.value !== 'utang');
        }
        statusBayar.addEventListener('change', toggleJatuhTempo);
        toggleJatuhTempo();
        ringkasan();
    })();
</script>
@endpush
