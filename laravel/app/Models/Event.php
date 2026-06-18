<?php

namespace App\Models;

use App\Support\MediaUrl;
use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    protected $table = 'event';

    protected $fillable = [
        'nama_event',
        'gambar_event',
        'deskripsi_event',
        'lokasi_event',
        'tanggal_event',
        'dokumentasi',
        'video_urls',
    ];

    protected $casts = [
        'tanggal_event' => 'datetime',
        'video_urls' => 'array',
    ];

    public function getGambarUrlAttribute(): string
    {
        return MediaUrl::resolve($this->gambar_event, 'kegiatan');
    }

    public function getDokumentasiListAttribute(): array
    {
        if (empty($this->dokumentasi)) {
            return [];
        }

        $items = array_filter(array_map('trim', explode(',', $this->dokumentasi)));

        return array_values(array_filter(array_map(function (string $file) {
            if (str_starts_with($file, 'http://') || str_starts_with($file, 'https://')) {
                return $file;
            }

            return MediaUrl::resolve($file, 'kegiatan');
        }, $items)));
    }
}
