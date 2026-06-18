<?php

namespace App\Support;

class MediaUrl
{
    public static function noImage(): string
    {
        return asset('img/no-image.svg');
    }

    /**
     * Resolve URL gambar: file lokal (/media/) atau legacy API (/uploads/).
     */
    public static function resolve(?string $filename, string $folder): string
    {
        if ($filename === null || trim($filename) === '') {
            return self::noImage();
        }

        $filename = trim($filename);

        if (str_starts_with($filename, 'http://') || str_starts_with($filename, 'https://')) {
            if (str_contains($filename, '/uploads/') || str_contains($filename, '/media/') || str_contains($filename, '/storage/')) {
                return $filename;
            }
            $filename = basename(parse_url($filename, PHP_URL_PATH) ?: $filename);
        }

        $relative = $folder . '/' . $filename;
        $fullPath = storage_path('app/public/' . $relative);

        if (is_file($fullPath)) {
            return url('media/' . $relative);
        }

        if (file_exists(public_path('storage/' . $relative))) {
            return asset('storage/' . $relative);
        }

        $legacyBase = rtrim((string) config('app.api_base_url'), '/');

        return $legacyBase . '/uploads/' . $folder . '/' . $filename;
    }
}
