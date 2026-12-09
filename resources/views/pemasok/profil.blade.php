@extends('layouts.app')

@section('title', 'Profil Saya')
@section('crumb', 'Profil Saya')

@section('content')
    <div class="page-heading">
        <div><h1>Profil Pemasok</h1><p>Informasi akun dan data pemasok yang terhubung.</p></div>
    </div>

    <div class="card">
        <div class="card-header"><div><h2>Informasi Akun</h2></div></div>
        <div class="card-body">
            <div class="summary-line"><span>Nama Pengguna</span><strong>{{ $akun->nama }}</strong></div>
            <div class="summary-line"><span>Username</span><strong>{{ $akun->username }}</strong></div>
            <div class="summary-line"><span>Email</span><strong>{{ $akun->email ?: 'Belum diisi' }}</strong></div>
            <div class="summary-line"><span>Nama Pemasok</span><strong>{{ $akun->pemasok->nama }}</strong></div>
            <div class="summary-line"><span>Kontak</span><strong>{{ $akun->pemasok->kontak ?: '—' }}</strong></div>
            <div class="summary-line"><span>Alamat</span><strong>{{ $akun->pemasok->alamat ?: '—' }}</strong></div>
        </div>
    </div>
@endsection
