<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Akun;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AuthApiController extends Controller
{
    // ── LOGIN ─────────────────────────────────────────────────────────────

    public function login(Request $request): JsonResponse
    {
        $body     = self::getBody($request);
        $username = $body['username'] ?? '';
        $password = $body['password'] ?? '';

        if (empty($username) || empty($password)) {
            return response()->json(['status' => 'error', 'message' => 'Username dan password wajib diisi.'], 422);
        }

        $akun = Akun::where('username', $username)->first();

        if (!$akun || !self::checkPassword($password, $akun->password)) {
            return response()->json(['status' => 'error', 'message' => 'Username atau password salah.'], 401);
        }

        if ($akun->status !== 'aktif') {
            return response()->json(['status' => 'error', 'message' => 'Akun belum aktif. Silakan verifikasi email Anda.'], 403);
        }

        $token = Str::random(60);
        cache()->put('token_' . $token, $akun->id, now()->addDays(7));

        return response()->json([
            'status'  => 'success',
            'message' => 'Login berhasil.',
            'token'   => $token,
            'data'    => [
                'id'        => $akun->id,
                'nama'      => $akun->nama,
                'username'  => $akun->username,
                'email'     => $akun->email,
                'no_telpon' => $akun->no_telpon,
                'role'      => $akun->role,
                'gambar'    => $akun->gambar_url,
            ],
        ]);
    }

    // ── LOGOUT ────────────────────────────────────────────────────────────

    public function logout(Request $request): JsonResponse
    {
        $token = $request->bearerToken();
        if ($token) cache()->forget('token_' . $token);
        return response()->json(['status' => 'success', 'message' => 'Logout berhasil.']);
    }

    // ── ME ────────────────────────────────────────────────────────────────

    public function me(Request $request): JsonResponse
    {
        $akun = $this->getAkunFromToken($request);
        if (!$akun) {
            return response()->json(['status' => 'error', 'message' => 'Tidak terautentikasi.'], 401);
        }

        return response()->json([
            'status' => 'success',
            'data'   => [
                'id'        => $akun->id,
                'nama'      => $akun->nama,
                'username'  => $akun->username,
                'email'     => $akun->email,
                'no_telpon' => $akun->no_telpon,
                'role'      => $akun->role,
                'gambar'    => $akun->gambar_url,
            ],
        ]);
    }

    // ── UPDATE PROFIL ─────────────────────────────────────────────────────

    public function updateMe(Request $request): JsonResponse
    {
        $akun = $this->getAkunFromToken($request);
        if (!$akun) {
            return response()->json(['status' => 'error', 'message' => 'Tidak terautentikasi.'], 401);
        }

        $body     = self::getBody($request);
        $nama     = $body['nama']      ?? $akun->nama;
        $email    = $body['email']     ?? $akun->email;
        $noTelpon = $body['no_telpon'] ?? $akun->no_telpon;

        $akun->update(['nama' => $nama, 'email' => $email, 'no_telpon' => $noTelpon]);

        // ── Update profil masjid jika ada field terkait ──────────────────
        $hasMasjidField = isset($body['nama_masjid']) || isset($body['deskripsi'])
            || isset($body['alamat']) || isset($body['telepon_masjid'])
            || isset($body['email_masjid']) || $request->hasFile('gambar_sampul');

        if ($hasMasjidField) {
            $profil = \App\Models\ProfilMasjid::first();
            if (!$profil) $profil = new \App\Models\ProfilMasjid();

            if (isset($body['nama_masjid']))    $profil->nama_masjid = $body['nama_masjid'];
            if (isset($body['deskripsi']))       $profil->deskripsi   = $body['deskripsi'];
            if (isset($body['alamat']))          $profil->alamat      = $body['alamat'];
            if (isset($body['telepon_masjid']))  $profil->telepon     = $body['telepon_masjid'];
            if (isset($body['email_masjid']))    $profil->email       = $body['email_masjid'];

            if ($request->hasFile('gambar_sampul') && $request->file('gambar_sampul')->isValid()) {
                $file     = $request->file('gambar_sampul');
                $filename = time() . '_sampul.' . $file->getClientOriginalExtension();
                $file->storeAs('profil_masjid', $filename, 'public');
                $profil->gambar_sampul = $filename;
            }

            $profil->save();

            return response()->json([
                'status'  => 'success',
                'message' => 'Profil masjid berhasil diperbarui.',
            ]);
        }

        return response()->json(['status' => 'success', 'message' => 'Profil berhasil diperbarui.']);
    }

    // ── GANTI NAMA (mobile) ───────────────────────────────────────────────

    public function gantiNama(Request $request, string $username): JsonResponse
    {
        $akun = $this->getAkunFromToken($request);
        if (!$akun) {
            return response()->json(['status' => 'error', 'message' => 'Tidak terautentikasi.'], 401);
        }
        $body = self::getBody($request);
        $nama = $body['nama'] ?? '';
        if (empty(trim($nama))) {
            return response()->json(['status' => 'error', 'message' => 'Nama wajib diisi.'], 422);
        }
        $akun->update(['nama' => trim($nama)]);
        return response()->json(['status' => 'success', 'message' => 'Nama berhasil diubah.']);
    }

    // ── GANTI PASSWORD (mobile) ───────────────────────────────────────────

    public function gantiPassword(Request $request, string $username): JsonResponse
    {
        $akun = $this->getAkunFromToken($request);
        if (!$akun) {
            return response()->json(['status' => 'error', 'message' => 'Tidak terautentikasi.'], 401);
        }

        $body            = self::getBody($request);
        $currentPassword = $body['current_password'] ?? '';
        $newPassword     = $body['new_password']     ?? '';

        if (empty($currentPassword) || empty($newPassword)) {
            return response()->json(['status' => 'error', 'message' => 'Password lama dan baru wajib diisi.'], 422);
        }

        if (!self::checkPassword($currentPassword, $akun->password)) {
            return response()->json(['status' => 'error', 'message' => 'Password lama tidak sesuai.'], 422);
        }

        if (strlen($newPassword) < 6) {
            return response()->json(['status' => 'error', 'message' => 'Password baru minimal 6 karakter.'], 422);
        }

        $akun->update(['password' => Hash::make($newPassword)]);

        return response()->json(['status' => 'success', 'message' => 'Password berhasil diubah.']);
    }

    // ── PROFIL (publik) ───────────────────────────────────────────────────

    public function profil(string $username): JsonResponse
    {
        $akun = Akun::where('username', $username)->first();
        if (!$akun) {
            return response()->json(['status' => 'error', 'message' => 'User tidak ditemukan.'], 404);
        }

        return response()->json([
            'status' => 'success',
            'data'   => [
                'id'        => $akun->id,
                'nama'      => $akun->nama,
                'username'  => $akun->username,
                'email'     => $akun->email,
                'no_telpon' => $akun->no_telpon,
                'role'      => $akun->role,
                'gambar'    => $akun->gambar_url,
            ],
        ]);
    }

    // ── LUPA PASSWORD — STEP 1: Kirim OTP ────────────────────────────────

    public function lupaPasswordRequest(Request $request): JsonResponse
    {
        $body  = self::getBody($request);
        $email = $body['email'] ?? '';

        if (empty($email)) {
            return response()->json(['status' => 'error', 'message' => 'Email wajib diisi.'], 422);
        }

        $akun = Akun::where('email', $email)->first();
        if (!$akun) {
            return response()->json(['status' => 'error', 'message' => 'Email tidak terdaftar.'], 422);
        }

        $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $akun->update(['otp' => $otp, 'otp_expired' => now()->addMinutes(10)]);

        try {
            Mail::send([], [], function ($message) use ($akun, $otp) {
                $message->to($akun->email, $akun->nama)
                    ->subject('Kode OTP Reset Password - Masjid Nurul Huda')
                    ->html('<div style="font-family:Arial;padding:20px;max-width:480px;margin:0 auto;background:#fff;border-radius:12px"><h2 style="color:#0277BD">Masjid Nurul Huda</h2><p>Assalamualaikum, <b>' . $akun->nama . '</b></p><p>Kode OTP reset password Anda:</p><div style="text-align:center;margin:20px 0"><span style="font-size:36px;font-weight:bold;letter-spacing:10px;color:#0277BD;background:#E3F2FD;padding:12px 20px;border-radius:8px">' . $otp . '</span></div><p style="color:#888;font-size:13px">Berlaku 10 menit. Jangan bagikan ke siapapun.</p></div>');
            });
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Gagal kirim OTP: ' . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => 'Gagal mengirim email OTP. Coba lagi.'], 500);
        }

        return response()->json(['status' => 'success', 'message' => 'Kode OTP telah dikirim ke email Anda.']);
    }

    // ── LUPA PASSWORD — STEP 2: Verifikasi OTP ───────────────────────────

    public function verifikasiOtp(Request $request): JsonResponse
    {
        $body  = self::getBody($request);
        $email = $body['email'] ?? '';
        $otp   = $body['otp']   ?? '';

        if (empty($email) || empty($otp)) {
            return response()->json(['status' => 'error', 'message' => 'Email dan OTP wajib diisi.'], 422);
        }

        $akun = Akun::where('email', $email)->first();
        if (!$akun) return response()->json(['status' => 'error', 'message' => 'Email tidak terdaftar.'], 422);
        if ($akun->otp !== $otp) return response()->json(['status' => 'error', 'message' => 'Kode OTP tidak valid.'], 422);
        if (!$akun->otp_expired || now()->isAfter($akun->otp_expired)) {
            return response()->json(['status' => 'error', 'message' => 'Kode OTP sudah kadaluarsa.'], 422);
        }

        cache()->put('otp_verified_' . md5($email), $otp, now()->addMinutes(10));
        return response()->json(['status' => 'success', 'message' => 'OTP valid.']);
    }

    // ── LUPA PASSWORD — STEP 3: Reset Password ───────────────────────────

    public function lupaPasswordReset(Request $request): JsonResponse
    {
        $body     = self::getBody($request);
        $email    = $body['email']    ?? '';
        $password = $body['password'] ?? '';

        if (empty($email) || empty($password)) {
            return response()->json(['status' => 'error', 'message' => 'Data tidak lengkap.'], 422);
        }

        $cacheKey = 'otp_verified_' . md5($email);
        if (!cache()->has($cacheKey)) {
            return response()->json(['status' => 'error', 'message' => 'Sesi OTP kadaluarsa. Ulangi dari awal.'], 422);
        }

        $akun = Akun::where('email', $email)->first();
        if (!$akun) return response()->json(['status' => 'error', 'message' => 'Email tidak terdaftar.'], 422);

        $akun->update(['password' => Hash::make($password), 'otp' => null, 'otp_expired' => null]);
        cache()->forget($cacheKey);

        return response()->json(['status' => 'success', 'message' => 'Password berhasil diubah.']);
    }

    // ── REGISTER ──────────────────────────────────────────────────────────

    public function register(Request $request): JsonResponse
    {
        return response()->json(['status' => 'error', 'message' => 'Registrasi hanya tersedia di web.'], 403);
    }

    // ── HELPER ────────────────────────────────────────────────────────────

    private function getAkunFromToken(Request $request): ?Akun
    {
        $token = $request->bearerToken();
        if (!$token) return null;
        $akunId = cache()->get('token_' . $token);
        if (!$akunId) return null;
        return Akun::find($akunId);
    }

    private static function getBody(Request $request): array
    {
        $body = $request->all();
        if (empty($body)) {
            $body = json_decode($request->getContent(), true) ?? [];
        }
        return $body;
    }

    private static function checkPassword(string $plain, string $hashed): bool
    {
        try {
            if (Hash::check($plain, $hashed)) return true;
        } catch (\Exception $e) {}
        if (md5($plain) === $hashed) return true;
        if (sha1($plain) === $hashed) return true;
        return false;
    }
}
