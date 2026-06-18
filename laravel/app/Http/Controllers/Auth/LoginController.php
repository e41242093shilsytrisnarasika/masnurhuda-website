<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Akun;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        if (Session::has('user')) {
            return redirect()->route('home');
        }
        
        // Mengembalikan tampilan login dengan instruksi anti-cache server yang ketat
        return response()->view('auth.login')
            ->header('Cache-Control', 'no-cache, no-store, max-age=0, must-revalidate')
            ->header('Pragma', 'no-cache')
            ->header('Expires', 'Sat, 01 Jan 1990 00:00:00 GMT');
    }

    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ], [
            'username.required' => 'Username wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $akun = Akun::where('username', $request->username)->first();

        if (!$akun || !$this->checkPassword($request->password, $akun->password)) {
            return back()->withErrors([
                'username' => 'Username atau password salah.',
            ])->withInput();
        }

        if ($akun->status !== 'aktif') {
            return back()->withErrors([
                'username' => 'Akun belum diverifikasi. Silakan cek email kamu.',
            ])->withInput();
        }

        $role = strtolower(trim((string) $akun->role));

        Session::put('user', [
            'username'  => $akun->username,
            'nama'      => $akun->nama,
            'email'     => $akun->email,
            'role'      => $role,
            'foto'      => $akun->gambar ?? '',
            'no_telpon' => $akun->no_telpon ?? '',
        ]);

        $request->session()->regenerate();

        if ($role === 'admin') {
            return redirect()->route('admin.berita.index')
                ->with('success', 'Selamat datang, Admin!');
        }

        return redirect()->intended(route('home'));
    }

    public function logout(Request $request)
    {
        Session::forget('user');
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }

    /**
     * Cek password — support MD5 lama dan Bcrypt baru.
     * Otomatis upgrade ke Bcrypt saat login berhasil.
     */
    private function checkPassword(string $plain, string $hashed): bool
    {
        // Coba Bcrypt dulu
        if (Hash::check($plain, $hashed)) {
            return true;
        }
        // Fallback ke MD5 (password lama)
        if (md5($plain) === $hashed) {
            return true;
        }
        // Fallback ke SHA1
        if (sha1($plain) === $hashed) {
            return true;
        }
        return false;
    }
}
