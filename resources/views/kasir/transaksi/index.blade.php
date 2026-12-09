@extends('layouts.app')

@section('title', 'Transaksi Baru')
@section('crumb', 'Transaksi Baru (POS)')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Transaksi Baru</h1>
            <p>Shift aktif: dibuka {{ $shiftAktif->waktu_buka->format('d/m/Y H:i') }}. Pilih barang, masukkan jumlah, lalu proses pembayaran.</p>
        </div>
        <div class="page-actions">
            <span class="soft-badge green"> {{ $diskon['aktif'] ? 'Diskon '.rtrim(rtrim(number_format((float) $diskon['persen'], 2, ',', '.'), '0'), ',').'% > Rp'.number_format((float) $diskon['min_belanja'], 0, ',', '.') : 'Diskon nonaktif' }}</span>
            <a href="{{ route('kasir.shift.index') }}" class="btn btn-outline-primary"> Shift</a>
        </div>
    </div>

    <div id="pos-app"
         data-diskon-aktif="{{ $diskon['aktif'] ? 1 : 0 }}"
         data-diskon-persen="{{ (float) $diskon['persen'] }}"
         data-diskon-min="{{ (float) $diskon['min_belanja'] }}">

        <form method="POST" action="{{ route('kasir.transaksi.store') }}" id="form-transaksi">
            @csrf
            <input type="hidden" name="kunci_idempoten" value="">

            <div class="pos-grid">
                <div>
                    <div class="card mb-3">
                        <div class="card-body">
                            <div class="search-box">
                                <i class="bi bi-search" aria-hidden="true"></i>
                                <input type="search" id="pos-search" class="form-control" placeholder="Cari nama atau kode barang, lalu tekan Enter..." autocomplete="off">
                            </div>
                        </div>
                    </div>

                    <div class="pos-products" id="product-grid">
                        @foreach ($barang as $b)
                            <div class="product-card" data-add
                                 data-kode="{{ $b->kode }}"
                                 data-nama="{{ $b->nama }}"
                                 data-harga="{{ (float) $b->harga_jual }}"
                                 data-stok="{{ $b->stok }}"
                                 data-satuan="{{ $b->satuan }}">
                                <div class="p-code">{{ $b->kode }}</div>
                                <div class="p-name">{{ $b->nama }}</div>
                                <div class="d-flex justify-content-between align-items-end mt-1">
                                    <div>
                                        <div class="p-price">Rp{{ number_format((float) $b->harga_jual, 0, ',', '.') }}</div>
                                        <div class="p-stock">stok {{ $b->stok }} {{ $b->satuan }}</div>
                                    </div>
                                    <span class="soft-badge {{ $b->isStokMenipis() ? 'amber' : 'gray' }}" style="font-size:.62rem">{{ $b->kategori }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="empty-state" id="search-empty" style="display:none">
                        
                        <p>Tidak ada barang yang cocok.</p>
                    </div>
                </div>

                <div class="pos-cart">
                    <div class="card">
                        <div class="card-header">
                            <div><h2>Keranjang</h2><div class="sub"><span id="cart-count">0</span> item</div></div>
                            <span class="soft-badge blue ms-auto">{{ $kasir->nama }}</span>
                        </div>
                        <div class="card-body">
                            <div class="cart-items" id="cart-items"></div>

                            <div class="mt-3">
                                <div class="summary-line"><span>Subtotal</span><strong id="sum-subtotal">Rp0</strong></div>
                                <div class="summary-line"><span>Diskon otomatis</span><strong id="sum-diskon">-Rp0</strong></div>
                                <div class="summary-line total"><span>Total Bayar</span><span id="sum-total">Rp0</span></div>
                                <input type="hidden" id="total-hidden" value="0">
                            </div>

                            <hr>

                            <label class="form-label">Metode Pembayaran *</label>
                            <div class="pay-method mb-3">
                                <input type="radio" name="metode_bayar" id="metode-tunai" value="tunai" @checked(old('metode_bayar', 'tunai') === 'tunai')>
                                <label for="metode-tunai">Tunai</label>
                                <input type="radio" name="metode_bayar" id="metode-qris" value="qris" @checked(old('metode_bayar') === 'qris')>
                                <label for="metode-qris">QRIS</label>
                                <input type="radio" name="metode_bayar" id="metode-transfer" value="transfer" @checked(old('metode_bayar') === 'transfer')>
                                <label for="metode-transfer">Transfer</label>
                            </div>

                            <div id="qris-panel" class="qris-payment mb-3" hidden>
                                <h3 class="h6 text-center mb-2">Pindai QRIS untuk Membayar</h3>
                                <img src="{{ asset('assets/images/qris-toko-sinar-mart.png') }}" class="qris-code" alt="Kode QRIS Toko Sinar Mart">
                                <div class="text-center fw-semibold">Total: <span id="qris-total">Rp0</span></div>
                                <p class="text-muted text-center small mb-0 mt-1">Pastikan pembayaran berhasil sebelum memproses transaksi.</p>
                            </div>

                            <label for="nominal_bayar" class="form-label" id="nominal-bayar-label">Uang Diterima (Rp) *</label>
                            <input type="number" min="0" step="100" name="nominal_bayar" id="nominal_bayar"
                                   class="form-control @error('nominal_bayar') is-invalid @enderror" value="{{ old('nominal_bayar') }}" placeholder="0" required>
                            @error('nominal_bayar')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror

                            <div class="quick-cash">
                                @foreach ([50000, 100000, 150000, 200000] as $nominal)
                                    <button type="button" data-quick-cash="{{ $nominal }}">Rp{{ number_format($nominal, 0, ',', '.') }}</button>
                                @endforeach
                            </div>

                            <div class="summary-line mt-2"><span>Kembalian</span><strong id="kembalian">Rp0</strong></div>

                            <button type="submit" class="btn btn-primary w-100 mt-3" id="btn-bayar" disabled>
                                 Proses Pembayaran
                            </button>
                            <p class="text-muted text-center mt-2 mb-0" style="font-size:.71rem">
                                Uang diterima kurang dari total akan ditolak sistem.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
<script src="{{ asset('assets/js/kasir.js') }}"></script>
@endpush
