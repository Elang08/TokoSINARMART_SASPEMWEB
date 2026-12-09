@extends('layouts.app')

@section('title', 'Isi Faktur')
@section('crumb', 'Serahkan Faktur / Isi')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Isi Faktur Pemasok</h1>
            <p>Masukkan informasi faktur untuk pesanan yang sudah dikirim.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('pemasok.faktur') }}" class="btn btn-outline-secondary">Kembali</a>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><div><h2>Rincian Pesanan</h2></div></div>
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">Nomor Pesanan</dt><dd class="col-sm-9">{{ $pesanan->no_pesanan }}</dd>
                <dt class="col-sm-3">Barang</dt><dd class="col-sm-9">{{ $pesanan->barang->nama }}</dd>
                <dt class="col-sm-3">Jumlah Pesanan</dt><dd class="col-sm-9">{{ $pesanan->jumlah }} {{ $pesanan->barang->satuan }}</dd>
                <dt class="col-sm-3">Status Pengiriman</dt><dd class="col-sm-9">{{ $pesanan->labelPengiriman() }}</dd>
            </dl>
        </div>
    </div>

    <form method="POST" action="{{ route('pemasok.faktur.store', $pesanan->id) }}" class="card mt-3">
        @csrf
        <div class="card-header"><div><h2>Informasi Faktur</h2></div></div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label for="no_faktur" class="form-label">Nomor Faktur *</label>
                    <input id="no_faktur" name="no_faktur" class="form-control @error('no_faktur') is-invalid @enderror" value="{{ old('no_faktur') }}" maxlength="50" required>
                    @error('no_faktur')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12 col-md-6">
                    <label for="tanggal_faktur" class="form-label">Tanggal Faktur *</label>
                    <input id="tanggal_faktur" type="date" name="tanggal_faktur" class="form-control @error('tanggal_faktur') is-invalid @enderror" value="{{ old('tanggal_faktur', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>
                    @error('tanggal_faktur')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12 col-md-6">
                    <label for="jumlah_faktur" class="form-label">Jumlah Barang pada Faktur *</label>
                    <input id="jumlah_faktur" type="number" min="1" name="jumlah_faktur" class="form-control @error('jumlah_faktur') is-invalid @enderror" value="{{ old('jumlah_faktur', $pesanan->jumlah) }}" required>
                    @error('jumlah_faktur')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">Admin Gudang akan mengisi jumlah barang baik dan rusak saat penerimaan.</div>
                </div>
            </div>
        </div>
        <div class="card-body border-top d-flex justify-content-end gap-2">
            <a href="{{ route('pemasok.faktur') }}" class="btn btn-outline-secondary">Batal</a>
            <button type="submit" class="btn btn-primary" data-confirm="Serahkan faktur ini kepada Toko Sinar Mart?">Serahkan Faktur</button>
        </div>
    </form>
@endsection
