<?php

namespace App\Models;

use App\Support\MediaUrl;
use Illuminate\Database\Eloquent\Model;

class Berita extends Model
{
    protected $table = 'berita';

    protected $fillable = [
        'judul_berita',
        'isi_berita',
        'foto_berita',
        'username',
        'tanggal_berita',
    ];

    protected $casts = [
        'tanggal_berita' => 'datetime',
    ];

    public function getFotoUrlAttribute(): string
    {
        return MediaUrl::resolve($this->foto_berita, 'berita');
    }

    public function scopeLatest3($query)
    {
        return $query->orderBy('tanggal_berita', 'desc')->limit(3);
    }
}
