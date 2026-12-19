<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PracticeSession extends Model
{
    protected $fillable = [
        'user_id',
        'tipe',
        'judul',
        'surah_nomor',
        'ayat_nomor',
        'gerakan',
        'skor',
        'predikat',
        'durasi_detik',
        'mode_analisis',
        'ringkasan',
        'status_review',
        'catatan_pembimbing',
        'reviewed_by',
        'reviewed_at',
        'detail',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'skor' => 'integer',
            'durasi_detik' => 'integer',
            'surah_nomor' => 'integer',
            'ayat_nomor' => 'integer',
            'reviewed_by' => 'integer',
            'reviewed_at' => 'datetime',
            'detail' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $session) {
            $session->predikat = self::hitungPredikat((int) $session->skor);
        });
    }

    public static function hitungPredikat(int $skor): string
    {
        if ($skor >= 90) {
            return 'Mumtaz (Istimewa)';
        }
        if ($skor >= 80) {
            return 'Jayyid Jiddan (Sangat Baik)';
        }
        if ($skor >= 70) {
            return 'Jayyid (Baik)';
        }

        return 'Maqbul (Perlu Latihan)';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
