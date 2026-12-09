@extends('layouts.app')

@section('title', 'Profil Saya')
@section('crumb', 'Profil Saya')

@section('content')
    <div class="page-heading">
        <div><h1>Profil Saya</h1><p>Informasi akun yang sedang digunakan.</p></div>
    </div>

    <div class="row g-3">
        <div class="col-12 col-xl-8">
            <div class="card">
                <div class="card-header"><div><h2>Informasi Akun</h2></div></div>
                <div class="card-body">
                    <div class="summary-line"><span>Nama</span><strong>{{ $pengguna->nama }}</strong></div>
                    <div class="summary-line"><span>Username</span><strong>{{ $pengguna->username }}</strong></div>
                    <div class="summary-line"><span>Email</span><strong>{{ $pengguna->email ?: 'Belum diisi' }}</strong></div>
                    <div class="summary-line"><span>Peran</span><strong>{{ $pengguna->labelPeran() }}</strong></div>
                    @if ($pengguna->isPemasok())
                        <div class="summary-line"><span>Data Pemasok</span><strong>{{ $pengguna->pemasok?->nama ?? 'Belum terhubung' }}</strong></div>
                        <div class="summary-line"><span>Kontak</span><strong>{{ $pengguna->pemasok?->kontak ?: '—' }}</strong></div>
                        <div class="summary-line"><span>Alamat</span><strong>{{ $pengguna->pemasok?->alamat ?: '—' }}</strong></div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
