<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TajwidMaterial extends Model
{
    protected $fillable = [
        'nama_hukum',
        'kategori',
        'huruf_arab',
        'penjelasan',
        'contoh_arab',
        'contoh_surat',
        'warna_hex',
        'urutan',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'aktif' => 'boolean',
        ];
    }
}
