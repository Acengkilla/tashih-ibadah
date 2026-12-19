<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('kode_tiket', 24)->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nama_pengirim', 120);
            $table->string('email_pengirim', 150);
            $table->string('kategori', 40)->index(); // kamera_sholat | mic_tajwid | jadwal_masjid | akun_nilai | lainnya
            $table->string('subjek', 180);
            $table->string('prioritas', 20)->default('normal'); // normal | tinggi
            $table->string('status', 20)->default('terbuka')->index(); // terbuka | diproses | selesai
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('support_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('support_ticket_id')->constrained('support_tickets')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('pengirim_tipe', 20); // 'pengguna' | 'cs'
            $table->text('pesan');
            $table->timestamps();
        });

        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->string('kategori', 60);
            $table->string('pertanyaan');
            $table->text('jawaban');
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('faqs');
        Schema::dropIfExists('support_messages');
        Schema::dropIfExists('support_tickets');
    }
};
