<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class SupportTicket extends Model
{
    protected $fillable = [
        'kode_tiket',
        'access_token',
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

    protected $hidden = [
        'access_token',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'handled_by' => 'integer',
            'closed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $ticket) {
            if (empty($ticket->access_token)) {
                $ticket->access_token = Str::random(40);
            }
        });
    }

    public function canBeAccessedBy(?User $user, ?string $providedToken = null, array $sessionTicketCodes = []): bool
    {
        if ($user?->isAdmin()) {
            return true;
        }

        if ($this->user_id !== null) {
            return $user !== null && $user->id === $this->user_id;
        }

        if (in_array($this->kode_tiket, $sessionTicketCodes, true)) {
            return true;
        }

        return is_string($this->access_token)
            && $this->access_token !== ''
            && is_string($providedToken)
            && $providedToken !== ''
            && hash_equals($this->access_token, $providedToken);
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
