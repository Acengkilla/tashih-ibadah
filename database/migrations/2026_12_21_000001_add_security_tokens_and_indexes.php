<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('practice_sessions', function (Blueprint $table) {
            $table->string('guest_token', 64)->nullable()->after('user_id')->index();
            $table->index(['user_id', 'tipe', 'created_at'], 'practice_sessions_user_tipe_created_idx');
        });

        Schema::table('support_tickets', function (Blueprint $table) {
            $table->string('access_token', 64)->nullable()->after('kode_tiket');
        });

        Schema::table('mosques', function (Blueprint $table) {
            $table->index(['terverifikasi', 'latitude', 'longitude'], 'mosques_verif_coords_idx');
        });
    }

    public function down(): void
    {
        Schema::table('mosques', function (Blueprint $table) {
            $table->dropIndex('mosques_verif_coords_idx');
        });

        Schema::table('support_tickets', function (Blueprint $table) {
            $table->dropColumn('access_token');
        });

        Schema::table('practice_sessions', function (Blueprint $table) {
            $table->dropIndex('practice_sessions_user_tipe_created_idx');
            $table->dropIndex(['guest_token']);
            $table->dropColumn('guest_token');
        });
    }
};
