<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CachedSurah extends Model
{
    protected $fillable = [
        'nomor',
        'nama_arab',
        'nama_latin',
        'arti',
        'jumlah_ayat',
        'tempat_turun',
        'audio_full',
        'ayat_json',
    ];

    protected function casts(): array
    {
        return [
            'nomor' => 'integer',
            'jumlah_ayat' => 'integer',
            'ayat_json' => 'array',
        ];
    }
}
