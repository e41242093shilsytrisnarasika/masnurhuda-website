<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Persewaan extends Model
{
    protected $table = 'persewaan';

    protected $fillable = [
        'nama_barang',
        'Jenis',
        'harga',
        'jumlah',
        'deskripsi',
        'spesifikasi',
        'fasilitas',
        'gambar',
    ];

    protected $casts = [
        'harga' => 'decimal:2',
    ];

    public function getGambarUrlAttribute(): string
    {
        return \App\Support\MediaUrl::resolve($this->gambar, 'persewaan');
    }

    public function reservasi()
    {
        return $this->hasMany(Reservasi::class, 'nama_barang', 'nama_barang');
    }
}
