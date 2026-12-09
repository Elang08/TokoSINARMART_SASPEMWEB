<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Struk {{ $transaksi->no_transaksi }} &middot; Toko Sinar Mart</title>
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
</head>
<body>
<div class="receipt-page">
    <div class="receipt-paper">
        <div class="r-center">
            <div class="r-title">SINAR MART</div>
            <div>Jl. Raya Utama No. 88, Tangerang</div>
            <div>Telp. 0812-3456-7890</div>
        </div>
        <hr>
        <table>
            <tr><td>No. Transaksi</td><td class="r-right">{{ $transaksi->no_transaksi }}</td></tr>
            <tr><td>Waktu</td><td class="r-right">{{ $transaksi->waktu->format('d/m/Y H:i:s') }}</td></tr>
            <tr><td>Kasir</td><td class="r-right">{{ $transaksi->kasir?->nama }}</td></tr>
            <tr><td>Metode</td><td class="r-right">{{ $transaksi->labelMetode() }}</td></tr>
        </table>
        <hr>
        <table>
            @foreach ($transaksi->detail as $d)
                <tr>
                    <td colspan="2" style="padding-top:6px">{{ $d->barang?->nama ?? $d->kode_barang }}</td>
                </tr>
                <tr>
                    <td>&nbsp;&nbsp;{{ $d->jumlah }} x {{ number_format((float) $d->harga_satuan, 0, ',', '.') }}</td>
                    <td class="r-right">{{ number_format($d->subtotal(), 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </table>
        <hr>
        <table>
            <tr><td>Subtotal</td><td class="r-right">{{ number_format((float) $transaksi->subtotal, 0, ',', '.') }}</td></tr>
            @if ((float) $transaksi->diskon > 0)
                <tr><td>Diskon</td><td class="r-right">-{{ number_format((float) $transaksi->diskon, 0, ',', '.') }}</td></tr>
            @endif
            <tr style="font-weight:bold;font-size:13px">
                <td>TOTAL</td><td class="r-right">{{ number_format((float) $transaksi->total, 0, ',', '.') }}</td>
            </tr>
            <tr><td>Bayar</td><td class="r-right">{{ number_format((float) $transaksi->nominal_bayar, 0, ',', '.') }}</td></tr>
            <tr><td>Kembali</td><td class="r-right">{{ number_format((float) $transaksi->kembalian, 0, ',', '.') }}</td></tr>
        </table>
        <hr>
        <div class="r-center">
            <div>Terima kasih telah berbelanja</div>
            <div>Barang yang sudah dibeli dapat diretur</div>
            <div>maksimal 2 hari dengan struk ini.</div>
            <div style="margin-top:8px">*** LUNAS ***</div>
        </div>
    </div>

    <div class="receipt-actions no-print">
        <button class="btn btn-primary" data-print><i class="bi bi-printer me-1"></i> Cetak Struk</button>
        <a href="{{ route('kasir.transaksi.index') }}" class="btn btn-outline-secondary"><i class="bi bi-plus-lg me-1"></i> Transaksi Baru</a>
        <a href="{{ route('kasir.transaksi.riwayat') }}" class="btn btn-outline-secondary">Riwayat</a>
        @if (auth()->user()->isPemilik())
            <a href="{{ route('pemilik.transaksi.show', $transaksi) }}" class="btn btn-outline-secondary">Detail Pemilik</a>
        @endif
    </div>
</div>

<script src="{{ asset('assets/vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('assets/js/app.js') }}"></script>
</body>
</html>
