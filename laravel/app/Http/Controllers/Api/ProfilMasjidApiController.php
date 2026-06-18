<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ProfilMasjid;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfilMasjidApiController extends Controller
{
    public function index(): JsonResponse
    {
        $profil = ProfilMasjid::first();

        if (!$profil) {
            return response()->json(['status' => 'success', 'data' => null]);
        }

        return response()->json(['status' => 'success', 'data' => [
            'nama_masjid'            => $profil->nama_masjid,
            'deskripsi'              => $profil->deskripsi,
            'sejarah_masjid'         => $profil->sejarah_masjid,
            'alamat'                 => $profil->alamat,
            'telepon'                => $profil->telepon,
            'email'                  => $profil->email,
            'website'                => $profil->website,
            'gambar_sampul_url'      => $profil->gambar_sampul_url,
            'gambar_sejarah_url'     => $profil->gambar_sejarah_url,
        ]]);
    }

    public function struktur(): JsonResponse
    {
        $profil = ProfilMasjid::first();

        return response()->json(['status' => 'success', 'data' => [
            'gambar_struktur_organisasi_url' => $profil?->gambar_sampul_url        ?? null,
            'gambar_struktur_remas_url'      => $profil?->gambar_struktur_url      ?? null,
            'deskripsi_remas'                => $profil?->deskripsi_remas          ?? '',
        ]]);
    }

    /**
     * Update gambar struktur organisasi (admin only).
     * POST /api/v1/admin/profil-masjid/struktur
     */
    public function updateStruktur(Request $request): JsonResponse
    {
        $profil = ProfilMasjid::first();
        if (!$profil) {
            $profil = new ProfilMasjid();
        }

        $updated = false;

        // Upload gambar struktur pengurus
        if ($request->hasFile('gambar_pengurus') && $request->file('gambar_pengurus')->isValid()) {
            if ($profil->gambar_sampul) {
                Storage::disk('public')->delete('profil_masjid/' . $profil->gambar_sampul);
            }
            $file     = $request->file('gambar_pengurus');
            $filename = time() . '_pengurus.' . $file->getClientOriginalExtension();
            $file->storeAs('profil_masjid', $filename, 'public');
            $profil->gambar_sampul = $filename;
            $updated = true;
        }

        // Upload gambar struktur remas
        if ($request->hasFile('gambar_remas') && $request->file('gambar_remas')->isValid()) {
            if ($profil->gambar_struktur_remas) {
                Storage::disk('public')->delete('profil_masjid/' . $profil->gambar_struktur_remas);
            }
            $file     = $request->file('gambar_remas');
            $filename = time() . '_remas.' . $file->getClientOriginalExtension();
            $file->storeAs('profil_masjid', $filename, 'public');
            $profil->gambar_struktur_remas = $filename;
            $updated = true;
        }

        if (!$updated) {
            return response()->json(['status' => 'error', 'message' => 'Pilih minimal satu gambar untuk diubah.'], 422);
        }

        $profil->save();

        return response()->json([
            'status'  => 'success',
            'message' => 'Struktur organisasi berhasil diperbarui',
        ]);
    }

    /**
     * Update profil masjid (admin only — butuh token).
     * POST /api/v1/admin/profil-masjid
     */
    public function update(Request $request): JsonResponse
    {
        $profil = ProfilMasjid::first();

        if (!$profil) {
            $profil = new ProfilMasjid();
        }

        // Update field teks
        if ($request->filled('nama_masjid'))  $profil->nama_masjid   = $request->input('nama_masjid');
        if ($request->filled('deskripsi'))    $profil->deskripsi     = $request->input('deskripsi');
        if ($request->filled('alamat'))       $profil->alamat        = $request->input('alamat');
        if ($request->filled('telepon'))      $profil->telepon       = $request->input('telepon');
        if ($request->filled('email'))        $profil->email         = $request->input('email');
        if ($request->filled('website'))      $profil->website       = $request->input('website');

        // Upload gambar sampul jika ada
        if ($request->hasFile('gambar_sampul') && $request->file('gambar_sampul')->isValid()) {
            // Hapus file lama jika ada
            if ($profil->gambar_sampul) {
                Storage::disk('public')->delete('profil_masjid/' . $profil->gambar_sampul);
            }
            $file     = $request->file('gambar_sampul');
            $filename = time() . '_sampul.' . $file->getClientOriginalExtension();
            $file->storeAs('profil_masjid', $filename, 'public');
            $profil->gambar_sampul = $filename;
        }

        $profil->save();

        return response()->json([
            'status'  => 'success',
            'message' => 'Profil masjid berhasil diperbarui',
            'data'    => [
                'nama_masjid'       => $profil->nama_masjid,
                'deskripsi'         => $profil->deskripsi,
                'alamat'            => $profil->alamat,
                'telepon'           => $profil->telepon,
                'email'             => $profil->email,
                'gambar_sampul_url' => $profil->gambar_sampul_url,
            ],
        ]);
    }
}
