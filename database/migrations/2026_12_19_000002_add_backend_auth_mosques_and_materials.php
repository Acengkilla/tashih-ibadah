<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('pengguna')->after('email'); // 'admin' | 'pengguna'
            $table->string('kota_default', 80)->default('Bogor')->after('role');
            $table->unsignedTinyInteger('target_harian')->default(5)->after('kota_default');
        });

        Schema::table('practice_sessions', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            $table->string('predikat', 30)->nullable()->after('skor');
            $table->string('status_review', 25)->default('menunggu')->after('ringkasan'); // 'menunggu' | 'divalidasi'
            $table->text('catatan_pembimbing')->nullable()->after('status_review');
            $table->foreignId('reviewed_by')->nullable()->after('catatan_pembimbing')->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable()->after('reviewed_by');
        });

        Schema::create('tajwid_materials', function (Blueprint $table) {
            $table->id();
            $table->string('nama_hukum');
            $table->string('kategori', 80);
            $table->string('huruf_arab')->nullable();
            $table->text('penjelasan');
            $table->string('contoh_arab');
            $table->string('contoh_surat', 100)->nullable();
            $table->string('warna_hex', 16)->default('#165B46');
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('mosques', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('alamat');
            $table->string('kota', 80)->index();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->string('fasilitas')->nullable();
            $table->text('keterangan')->nullable();
            $table->boolean('terverifikasi')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mosques');
        Schema::dropIfExists('tajwid_materials');

        Schema::table('practice_sessions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn(['predikat', 'status_review', 'catatan_pembimbing', 'reviewed_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'kota_default', 'target_harian']);
        });
    }
};
