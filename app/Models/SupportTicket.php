<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupportTicket extends Model
{
    protected $fillable = [
        'kode_tiket',
        'user_id',
        'nama_pengirim',
        'email_pengirim',
        'kategori',
        'subjek',
        'prioritas',
        'status',
        'handled_by',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'handled_by' => 'integer',
            'closed_at' => 'datetime',
        ];
    }

    public static function kategoriList(): array
    {
        return [
            'kamera_sholat' => 'Kendala Kamera & Deteksi Sholat',
            'mic_tajwid' => 'Kendala Mikrofon & Deteksi Tajwid',
            'jadwal_masjid' => 'Data Masjid & Waktu Sholat',
            'akun_nilai' => 'Akun & Catatan Nilai Latihan',
            'lainnya' => 'Masukan & Pertanyaan Umum',
        ];
    }

    public function labelKategori(): string
    {
        return self::kategoriList()[$this->kategori] ?? ucfirst($this->kategori);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(SupportMessage::class)->orderBy('created_at');
    }
}
