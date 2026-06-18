<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicStorageController extends Controller
{
    private const ALLOWED_FOLDERS = [
        'berita',
        'kegiatan',
        'food_court',
        'persewaan',
        'profil_masjid',
        'publikasi',
        'profil_user',
        'infaq',
    ];

    /**
     * Serve file dari storage/app/public (tanpa symlink public/storage).
     */
    public function show(string $path): BinaryFileResponse|StreamedResponse
    {
        $path = $this->sanitizePath($path);

        if ($path === '' || !Storage::disk('public')->exists($path)) {
            abort(404);
        }

        return $this->fileResponse($path);
    }

    /**
     * Kompatibilitas URL lama: /API/uploads/{folder}/{filename}
     */
    public function legacyUpload(string $folder, string $filename): BinaryFileResponse|StreamedResponse
    {
        if (!in_array($folder, self::ALLOWED_FOLDERS, true)) {
            abort(404);
        }

        $path = $this->sanitizePath($folder . '/' . $filename);

        if (!Storage::disk('public')->exists($path)) {
            abort(404);
        }

        return $this->fileResponse($path);
    }

    private function fileResponse(string $path): BinaryFileResponse|StreamedResponse
    {
        $fullPath = Storage::disk('public')->path($path);

        if (!is_file($fullPath)) {
            abort(404);
        }

        $mime = mime_content_type($fullPath) ?: 'application/octet-stream';

        return response()->file($fullPath, [
            'Content-Type' => $mime,
            'Cache-Control' => 'public, max-age=604800',
        ]);
    }

    private function sanitizePath(string $path): string
    {
        $path = str_replace('\\', '/', $path);
        $path = preg_replace('#/+#', '/', $path) ?? $path;

        if (str_contains($path, '..')) {
            abort(404);
        }

        return ltrim($path, '/');
    }
}
