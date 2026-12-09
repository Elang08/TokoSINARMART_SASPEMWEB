<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use App\Models\JejakPerubahan;
use App\Models\Pemasok;
use App\Models\Pengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PenggunaController extends Controller
{
    public function index(Request $request): View
    {
        $pengguna = Pengguna::query()
            ->with('pemasok')
            ->when($request->filled('q'), function ($q) use ($request) {
                $cari = $request->string('q');
                $q->where(fn ($x) => $x->where('nama', 'like', "%{$cari}%")
                    ->orWhere('username', 'like', "%{$cari}%")
                    ->orWhere('email', 'like', "%{$cari}%")
                    ->orWhereHas('pemasok', fn ($p) => $p->where('nama', 'like', "%{$cari}%")));
            })
            ->when($request->filled('peran'), fn ($q) => $q->where('peran', $request->peran))
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        return view('pemilik.pengguna.index', compact('pengguna'));
    }

    public function create(): View
    {
        return view('pemilik.pengguna.form', [
            'pengguna' => new Pengguna(['aktif' => true, 'peran' => 'kasir']),
            'mode' => 'create',
            'pemasok' => Pemasok::orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->aturan(), $this->pesan());

        $data['password_hash'] = Hash::make($data['password']);
        unset($data['password'], $data['password_confirmation']);
        $data['aktif'] = $request->boolean('aktif');
        $data['pemasok_id'] = $data['peran'] === 'pemasok' ? ($data['pemasok_id'] ?? null) : null;

        $pengguna = Pengguna::create($data);

        JejakPerubahan::catat('pengguna', 'TAMBAH', null, json_encode([
            'username' => $pengguna->username,
            'peran' => $pengguna->peran,
        ]), 'Pemilik menambahkan pengguna baru.');

        return redirect()->route('pemilik.pengguna.index')
            ->with('success', 'Pengguna '.$pengguna->nama.' berhasil ditambahkan.');
    }

    public function edit(Pengguna $pengguna): View
    {
        return view('pemilik.pengguna.form', [
            'pengguna' => $pengguna,
            'mode' => 'edit',
            'pemasok' => Pemasok::orderBy('nama')->get(),
        ]);
    }

    public function update(Request $request, Pengguna $pengguna): RedirectResponse
    {
        $data = $request->validate($this->aturan($pengguna), $this->pesan());

        $lama = $pengguna->only(['nama', 'username', 'email', 'peran', 'pemasok_id', 'aktif']);

        $isSelf = $pengguna->id === auth()->id();
        if ($isSelf && $data['peran'] !== 'pemilik') {
            return back()->withInput()->with('error', 'Anda tidak dapat menonaktifkan atau mengubah peran akun sendiri.');
        }

        $data['aktif'] = $isSelf ? $pengguna->aktif : $request->boolean('aktif');
        $data['pemasok_id'] = $data['peran'] === 'pemasok' ? ($data['pemasok_id'] ?? null) : null;

        if (! empty($data['password'])) {
            $data['password_hash'] = Hash::make($data['password']);
        }

        unset($data['password'], $data['password_confirmation']);
        $pengguna->update($data);

        JejakPerubahan::catat('pengguna', 'UBAH', json_encode($lama), json_encode($pengguna->only(array_keys($lama))), 'Pemilik memperbarui data pengguna.');

        return redirect()->route('pemilik.pengguna.index')
            ->with('success', 'Data pengguna '.$pengguna->nama.' berhasil diperbarui.');
    }

    public function toggle(Pengguna $pengguna): RedirectResponse
    {
        if ($pengguna->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        if ($pengguna->aktif && $pengguna->isPemilik()) {
            $pemilikAktif = Pengguna::where('peran', 'pemilik')->where('aktif', true)->count();

            if ($pemilikAktif <= 1) {
                return back()->with('error', 'Minimal harus ada satu akun pemilik yang aktif.');
            }
        }

        $pengguna->update(['aktif' => ! $pengguna->aktif]);

        JejakPerubahan::catat('pengguna', $pengguna->aktif ? 'AKTIFKAN' : 'NONAKTIFKAN', null, $pengguna->username, 'Pemilik mengubah status akun.');

        return back()->with('success', 'Akun '.$pengguna->nama.' berhasil '.($pengguna->aktif ? 'diaktifkan' : 'dinonaktifkan').'.');
    }

    private function aturan(?Pengguna $pengguna = null): array
    {
        $pemasokUnique = Rule::unique('pengguna', 'pemasok_id');
        if ($pengguna) {
            $pemasokUnique->ignore($pengguna->id);
        }

        return [
            'nama' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('pengguna', 'username')->ignore($pengguna?->id)],
            'email' => ['nullable', 'email', 'max:120', Rule::unique('pengguna', 'email')->ignore($pengguna?->id)],
            'peran' => ['required', Rule::in(['pemilik', 'admin_gudang', 'kasir', 'pemasok'])],
            'pemasok_id' => ['nullable', 'required_if:peran,pemasok', 'exists:pemasok,id', $pemasokUnique],
            'password' => [$pengguna ? 'nullable' : 'required', 'string', 'min:6', 'confirmed'],
        ];
    }

    private function pesan(): array
    {
        return [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah digunakan.',
            'username.alpha_dash' => 'Username hanya boleh huruf, angka, strip, dan garis bawah.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan.',
            'peran.required' => 'Peran wajib dipilih.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
        ];
    }
}
