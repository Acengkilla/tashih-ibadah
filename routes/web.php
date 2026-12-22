<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BantuanController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\JadwalSholatController;
use App\Http\Controllers\MasjidController;
use App\Http\Controllers\QuranController;
use App\Http\Controllers\SholatController;
use App\Http\Controllers\TajwidController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('beranda');

// Jadwal Waktu Sholat Realtime (Kemenag RI + GPS)
Route::get('/jadwal-sholat', [JadwalSholatController::class, 'index'])->name('jadwal.index');
Route::get('/api/jadwal-sholat', [JadwalSholatController::class, 'api'])
    ->middleware('throttle:public-api')
    ->name('jadwal.api');

// Pencari Masjid Terdekat (Google Maps + GPS + Usulan Publik)
Route::get('/masjid', [MasjidController::class, 'index'])->name('masjid.index');
Route::get('/api/masjid-terdekat', [MasjidController::class, 'apiTerdekat'])
    ->middleware('throttle:public-api')
    ->name('masjid.api');
Route::post('/masjid/usulkan', [MasjidController::class, 'usulkan'])
    ->middleware('throttle:public-write')
    ->name('masjid.usulkan');

// Pusat Bantuan Publik & Tiket Customer Service
Route::get('/bantuan', [BantuanController::class, 'index'])->name('bantuan.index');
Route::post('/bantuan/tiket', [BantuanController::class, 'buatTiket'])
    ->middleware('throttle:public-write')
    ->name('bantuan.store');
Route::get('/bantuan/tiket/{kode}', [BantuanController::class, 'lihatTiket'])
    ->middleware('throttle:public-api')
    ->name('bantuan.tiket');
Route::post('/bantuan/tiket/{kode}/balas', [BantuanController::class, 'balasTiket'])
    ->middleware('throttle:public-write')
    ->name('bantuan.balas');

// Mushaf Al-Qur'an Digital + Warna Tajwid + Audio Murottal
Route::get('/quran', [QuranController::class, 'index'])->name('quran.index');
Route::get('/quran/{nomor}', [QuranController::class, 'show'])->whereNumber('nomor')->name('quran.show');
Route::get('/api/quran/surah/{nomor}', [QuranController::class, 'apiSurah'])
    ->whereNumber('nomor')
    ->middleware('throttle:public-api')
    ->name('quran.api.surah');

// Studio Tashih Bacaan & Tajwid (Mikrofon AI)
Route::get('/tajwid', [TajwidController::class, 'index'])->name('tajwid.index');
Route::post('/tajwid/evaluasi', [TajwidController::class, 'evaluasi'])
    ->middleware('throttle:tajwid-ai')
    ->name('tajwid.evaluasi');

// Studio Tashih Gerakan Sholat (Kamera Pose AI)
Route::get('/sholat', [SholatController::class, 'index'])->name('sholat.index');
Route::post('/sholat/simpan-sesi', [SholatController::class, 'simpanSesi'])
    ->middleware('throttle:public-write')
    ->name('sholat.simpan');

// Riwayat Latihan
Route::get('/riwayat', [HomeController::class, 'riwayat'])->name('riwayat.index');
Route::delete('/riwayat/{session}', [HomeController::class, 'hapusRiwayat'])
    ->middleware('throttle:public-write')
    ->name('riwayat.destroy');

// Autentikasi Akun Pengguna Publik & Catatan Nilai
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'loginForm'])->name('auth.login');
    Route::post('/masuk', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('auth.login.submit');
    Route::get('/daftar', [AuthController::class, 'registerForm'])->name('auth.register');
    Route::post('/daftar', [AuthController::class, 'register'])
        ->middleware('throttle:register')
        ->name('auth.register.submit');
});

Route::middleware('auth')->group(function () {
    Route::post('/keluar', [AuthController::class, 'logout'])->name('auth.logout');
    Route::get('/profil', [AuthController::class, 'profil'])->name('profil.show');
    Route::put('/profil', [AuthController::class, 'updateProfil'])->name('profil.update');
});

// Panel Backend Admin (Customer Service & Operasional Layanan Publik)
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');

    Route::get('/tiket', [AdminController::class, 'tiket'])->name('tiket');
    Route::get('/tiket/{ticket}', [AdminController::class, 'lihatTiket'])->name('tiket.show');
    Route::post('/tiket/{ticket}/balas', [AdminController::class, 'balasTiket'])->name('tiket.balas');
    Route::put('/tiket/{ticket}/status', [AdminController::class, 'ubahStatusTiket'])->name('tiket.status');

    Route::get('/faq', [AdminController::class, 'faq'])->name('faq');
    Route::post('/faq', [AdminController::class, 'simpanFaq'])->name('faq.store');
    Route::delete('/faq/{faq}', [AdminController::class, 'hapusFaq'])->name('faq.destroy');

    Route::get('/masjid', [AdminController::class, 'masjid'])->name('masjid');
    Route::post('/masjid', [AdminController::class, 'simpanMasjid'])->name('masjid.store');
    Route::put('/masjid/{mosque}/verifikasi', [AdminController::class, 'verifikasiMasjid'])->name('masjid.verifikasi');
    Route::delete('/masjid/{mosque}', [AdminController::class, 'hapusMasjid'])->name('masjid.destroy');

    Route::get('/pengguna', [AdminController::class, 'pengguna'])->name('pengguna');
    Route::post('/pengguna', [AdminController::class, 'simpanPengguna'])->name('pengguna.store');
    Route::put('/pengguna/{user}/role', [AdminController::class, 'ubahRolePengguna'])->name('pengguna.role');
    Route::post('/pengguna/{user}/reset-password', [AdminController::class, 'resetPasswordPengguna'])->name('pengguna.reset');
    Route::delete('/pengguna/{user}', [AdminController::class, 'hapusPengguna'])->name('pengguna.destroy');

    Route::get('/materi', [AdminController::class, 'materi'])->name('materi');
    Route::post('/materi', [AdminController::class, 'simpanMateri'])->name('materi.store');
    Route::delete('/materi/{materi}', [AdminController::class, 'hapusMateri'])->name('materi.destroy');
});
