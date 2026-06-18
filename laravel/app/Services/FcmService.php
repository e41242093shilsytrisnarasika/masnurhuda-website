<?php

namespace App\Services;

use App\Models\FcmToken;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FcmService
{
    /**
     * Kirim notifikasi ke semua device milik username tertentu.
     */
    public static function sendToUser(
        string $username,
        string $title,
        string $body,
        array $data = []
    ): void {
        $tokens = FcmToken::where('username', $username)
            ->pluck('token')
            ->toArray();

        if (empty($tokens)) {
            Log::info("FCM: Tidak ada token untuk username={$username}");
            return;
        }

        foreach ($tokens as $token) {
            self::sendToToken($token, $title, $body, $data);
        }
    }

    /**
     * Kirim notifikasi ke semua admin.
     */
    public static function sendToAdmins(
        string $title,
        string $body,
        array $data = []
    ): void {
        $adminUsernames = \App\Models\Akun::where('role', 'admin')
            ->pluck('username')
            ->toArray();

        foreach ($adminUsernames as $username) {
            self::sendToUser($username, $title, $body, $data);
        }
    }

    /**
     * Kirim ke satu FCM token via Firebase HTTP V1 API.
     */
    public static function sendToToken(
        string $token,
        string $title,
        string $body,
        array $data = []
    ): bool {
        try {
            $accessToken = self::getAccessToken();
            if (!$accessToken) return false;

            $projectId = self::getProjectId();
            if (!$projectId) return false;

            $stringData = [];
            foreach ($data as $k => $v) {
                $stringData[(string)$k] = (string)$v;
            }

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $accessToken,
                'Content-Type'  => 'application/json',
            ])->post("https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send", [
                'message' => [
                    'token'        => $token,
                    'notification' => [
                        'title' => $title,
                        'body'  => $body,
                    ],
                    'data'         => array_merge($stringData, [
                        'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                    ]),
                    'android' => [
                        'priority' => 'high',
                        'notification' => [
                            'channel_id'  => 'mas_nur_high_importance',
                            'sound'       => 'default',
                            'click_action'=> 'FLUTTER_NOTIFICATION_CLICK',
                        ],
                    ],
                    'apns' => [
                        'payload' => [
                            'aps' => [
                                'sound' => 'default',
                                'badge' => 1,
                            ],
                        ],
                    ],
                ],
            ]);

            if ($response->successful()) {
                return true;
            }

            $error = $response->json('error.details.0.errorCode') ?? $response->json('error.message') ?? '';
            Log::warning("FCM V1 error untuk token={$token}: {$error}");

            // Hapus token tidak valid
            if (str_contains($error, 'UNREGISTERED') || str_contains($error, 'INVALID_ARGUMENT')) {
                FcmToken::where('token', $token)->delete();
                Log::info("FCM: Token dihapus karena tidak valid");
            }

            return false;
        } catch (\Exception $e) {
            Log::error('FCM sendToToken error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Ambil OAuth2 access token dari service account credentials.
     */
    private static function getAccessToken(): ?string
    {
        try {
            $credentialsPath = config('services.fcm.credentials_path');

            if (empty($credentialsPath)) {
                Log::warning('FCM: FIREBASE_CREDENTIALS belum diisi di .env');
                return null;
            }

            $fullPath = storage_path('app/' . basename($credentialsPath));
            if (!file_exists($fullPath)) {
                // Coba path langsung
                $fullPath = base_path($credentialsPath);
            }

            if (!file_exists($fullPath)) {
                Log::warning("FCM: File credentials tidak ditemukan di {$fullPath}");
                return null;
            }

            $credentials = json_decode(file_get_contents($fullPath), true);

            // Buat JWT untuk request access token
            $now       = time();
            $header    = base64_encode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
            $claimSet  = base64_encode(json_encode([
                'iss'   => $credentials['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud'   => 'https://oauth2.googleapis.com/token',
                'iat'   => $now,
                'exp'   => $now + 3600,
            ]));

            $header   = rtrim(strtr($header, '+/', '-_'), '=');
            $claimSet = rtrim(strtr($claimSet, '+/', '-_'), '=');

            $signInput = $header . '.' . $claimSet;
            $privateKey = openssl_pkey_get_private($credentials['private_key']);
            openssl_sign($signInput, $signature, $privateKey, 'SHA256');
            $signature = rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');

            $jwt = $signInput . '.' . $signature;

            // Tukar JWT dengan access token
            $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion'  => $jwt,
            ]);

            return $response->json('access_token');
        } catch (\Exception $e) {
            Log::error('FCM getAccessToken error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Ambil project ID dari credentials file.
     */
    private static function getProjectId(): ?string
    {
        try {
            $credentialsPath = config('services.fcm.credentials_path');
            if (empty($credentialsPath)) return null;

            $fullPath = storage_path('app/' . basename($credentialsPath));
            if (!file_exists($fullPath)) {
                $fullPath = base_path($credentialsPath);
            }
            if (!file_exists($fullPath)) return null;

            $credentials = json_decode(file_get_contents($fullPath), true);
            return $credentials['project_id'] ?? null;
        } catch (\Exception $e) {
            return null;
        }
    }
}
