@extends('layouts.app')

@section('title', 'Stok & Peringatan')
@section('crumb', 'Stok & Peringatan')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Stok &amp; Peringatan</h1>
            <p>Pantau seluruh persediaan, nilai inventori, dan barang yang berada di bawah stok minimum.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('gudang.penerimaan.create') }}" class="btn btn-primary"> Catat Penerimaan</a>
        </div>
    </div>

    @if ($stokMenipis->isNotEmpty())
        <div class="alert alert-warning d-flex align-items-start gap-2">
            
            <div>
                <strong>Barang yang perlu segera dipesan:</strong>
                {{ $stokMenipis->take(6)->pluck('nama')->implode(', ') }}{{ $stokMenipis->count() > 6 ? ' dan lainnya.' : '.' }}
            </div>
        </div>
    @endif

    <div class="card">
        <div class="card-header">
            <div><h2>Daftar Stok</h2><div class="sub">Diurutkan dari stok terendah</div></div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead><tr><th>Barang</th><th>Kategori</th><th>Stok</th><th>Minimum</th><th>Kondisi</th><th>Nilai Stok</th><th class="text-end">Aksi</th></tr></thead>
                    <tbody>
                    @foreach ($barang as $b)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $b->nama }}</div>
                                <div class="text-muted" style="font-size:.71rem">{{ $b->kode }} &middot; Rp{{ number_format((float) $b->harga_beli, 0, ',', '.') }} / {{ $b->satuan }}</div>
                            </td>
                            <td>{{ $b->kategori }}</td>
                            <td class="fw-bold">{{ $b->stok }}</td>
                            <td>{{ $b->stok_minimum }}</td>
                            <td>
                                @if ($b->stok == 0)
                                    <span class="soft-badge red">Habis</span>
                                @elseif ($b->isStokMenipis())
                                    <span class="soft-badge amber">Menipis</span>
                                @else
                                    <span class="soft-badge green">Aman</span>
                                @endif
                            </td>
                            <td>Rp{{ number_format((float) $b->harga_beli * (int) $b->stok, 0, ',', '.') }}</td>
                            <td class="text-end">
                                <a href="{{ route('gudang.barang.show', $b) }}" class="btn btn-sm btn-outline-primary">Lihat</a>
                                <a href="{{ route('gudang.barang.edit', $b) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
