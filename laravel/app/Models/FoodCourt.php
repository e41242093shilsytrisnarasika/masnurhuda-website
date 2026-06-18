<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FoodCourt extends Model
{
    protected $table = 'food_court';
    protected $primaryKey = 'id_food';

    protected $fillable = [
        'nama_menu',
        'deskripsi',
        'gambar',
    ];

    /**
     * Mendapatkan URL gambar menu.
     */
    public function getGambarUrlAttribute(): string
    {
        return \App\Support\MediaUrl::resolve($this->gambar, 'food_court');
    }
}
