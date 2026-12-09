<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AkunController extends Controller
{
    public function profil(): View
    {
        $pengguna = Auth::user()->load('pemasok');

        return view('akun.profil', compact('pengguna'));
    }
}
