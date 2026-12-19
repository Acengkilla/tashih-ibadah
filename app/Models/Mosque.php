<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Mosque extends Model
{
    protected $fillable = [
        'nama',
        'alamat',
        'kota',
        'latitude',
        'longitude',
        'fasilitas',
        'keterangan',
        'terverifikasi',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'terverifikasi' => 'boolean',
        ];
    }
}
