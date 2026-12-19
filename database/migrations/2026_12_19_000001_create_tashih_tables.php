<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('practice_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('tipe', 20)->index(); // 'sholat' | 'tajwid'
            $table->string('judul');
            $table->unsignedSmallInteger('surah_nomor')->nullable();
            $table->unsignedSmallInteger('ayat_nomor')->nullable();
            $table->string('gerakan', 40)->nullable();
            $table->unsignedTinyInteger('skor')->default(0);
            $table->unsignedInteger('durasi_detik')->default(0);
            $table->string('mode_analisis', 40)->nullable();
            $table->text('ringkasan')->nullable();
            $table->json('detail')->nullable();
            $table->timestamps();
        });

        Schema::create('cached_surahs', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('nomor')->unique();
            $table->string('nama_arab');
            $table->string('nama_latin');
            $table->string('arti');
            $table->unsignedSmallInteger('jumlah_ayat');
            $table->string('tempat_turun', 30);
            $table->string('audio_full')->nullable();
            $table->longText('ayat_json');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cached_surahs');
        Schema::dropIfExists('practice_sessions');
    }
};
