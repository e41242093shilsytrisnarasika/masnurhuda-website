<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FcmToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FcmTokenApiController extends Controller
{
    /**
     * POST /api/v1/fcm-token
     * Simpan atau update FCM token dari device Flutter.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'username' => 'required|string',
            'token'    => 'required|string',
        ]);

        // Upsert: kalau token sudah ada update username-nya,
        // kalau belum ada buat baru
        FcmToken::updateOrCreate(
            ['token'    => $request->token],
            [
                'username' => $request->username,
                'device'   => $request->device ?? 'android',
            ]
        );

        return response()->json([
            'status'  => 'success',
            'message' => 'FCM token berhasil disimpan.',
        ]);
    }
}
