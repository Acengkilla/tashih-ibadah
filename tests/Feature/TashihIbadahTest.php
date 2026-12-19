<?php

namespace Tests\Feature;

use App\Models\Mosque;
use App\Models\PracticeSession;
use App\Models\SupportTicket;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TashihIbadahTest extends TestCase
{
    use RefreshDatabase;

    public function test_semua_halaman_publik_jadwal_sholat_masjid_dan_bantuan_cs_berjalan(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            '*' => Http::response([], 500),
        ]);

        $this->seed(DatabaseSeeder::class);

        $this->get('/')->assertOk()->assertSee('Waktu Sholat Realtime');
        $this->get('/jadwal-sholat')->assertOk()->assertSee('Jadwal Waktu Sholat Realtime');
        $this->getJson('/api/jadwal-sholat?kota=Bogor')
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->get('/masjid')->assertOk()->assertSee('Pencari Masjid Terdekat');
        $this->getJson('/api/masjid-terdekat?lat=-6.5971&lng=106.8060&radius=5000')
            ->assertOk()
            ->assertSee('Masjid Raya Bogor');

        $this->get('/bantuan')->assertOk()->assertSee('Hubungi Customer Service');
        $this->get('/quran')->assertOk()->assertSee('Al-Fatihah');
        $this->get('/quran/1')->assertOk()->assertSee('Warna Hukum Tajwid');
        $this->get('/tajwid?surah=1&ayat=1')->assertOk()->assertSee('Mikrofon Tashih');
        $this->get('/sholat')->assertOk()->assertSee('Studio Tashih Gerakan Sholat');
    }

    public function test_pengguna_publik_menyimpan_nilai_kirim_tiket_dan_admin_cs_menangani(): void
    {
        $this->seed(DatabaseSeeder::class);

        $pengguna = User::where('email', 'pengguna@tashih.id')->firstOrFail();
        $cs = User::where('email', 'cs@tashih.id')->firstOrFail();

        // 1. Pengguna publik login & menyimpan skor latihan tajwid ke akunnya
        $tajwidResp = $this->actingAs($pengguna)->postJson('/tajwid/evaluasi', [
            'surah_nomor' => 1,
            'surah_nama' => 'Al-Fatihah',
            'ayat_nomor' => 1,
            'teks_arab' => 'بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ',
            'durasi_detik' => 6,
            'transkripsi_browser' => 'بسم الله الرحمن الرحيم',
        ]);

        $tajwidResp->assertOk()->assertJsonPath('ok', true);
        $sesi = PracticeSession::findOrFail($tajwidResp->json('sesi_id'));
        $this->assertEquals($pengguna->id, $sesi->user_id);

        // Catatan nilai tertulis muncul di halaman Akun pengguna
        $this->actingAs($pengguna)->get('/profil')
            ->assertOk()
            ->assertSee('Catatan Nilai Latihan Tertulis')
            ->assertSee('QS. Al-Fatihah : 1');

        // 2. Pengguna publik mengirim tiket kendala ke Customer Service
        $this->actingAs($pengguna)->post('/bantuan/tiket', [
            'kategori' => 'mic_tajwid',
            'prioritas' => 'tinggi',
            'subjek' => 'Suara mikrofon agak kecil di browser',
            'pesan' => 'Mohon bantuannya kak CS, indikator gelombang suara kecil.',
        ])->assertRedirect();

        $tiket = SupportTicket::where('subjek', 'Suara mikrofon agak kecil di browser')->firstOrFail();
        $this->assertEquals('terbuka', $tiket->status);

        // 3. Pengguna biasa tidak boleh masuk ke Dashboard CS
        $this->actingAs($pengguna)->get('/admin')->assertForbidden();

        // 4. Admin Customer Service membuka Dashboard CS, membalas tiket, dan memverifikasi usulan masjid publik
        $this->actingAs($cs)->get('/admin')->assertOk()->assertSee('Dashboard Customer Service');
        $this->actingAs($cs)->get("/admin/tiket/{$tiket->id}")
            ->assertOk()
            ->assertSee('5 Log Nilai Latihan Terakhir Pengguna');

        $this->actingAs($cs)->post("/admin/tiket/{$tiket->id}/balas", [
            'pesan' => 'Silakan naikkan input volume mikrofon di pengaturan perangkat Anda ya Kak.',
            'status_baru' => 'selesai',
        ])->assertRedirect();

        $tiket->refresh();
        $this->assertEquals('selesai', $tiket->status);
        $this->assertEquals($cs->id, $tiket->handled_by);

        // Pengguna dapat membaca balasan CS pada halaman tiketnya
        $this->actingAs($pengguna)->get("/bantuan/tiket/{$tiket->kode_tiket}")
            ->assertOk()
            ->assertSee('Silakan naikkan input volume mikrofon');

        // CS menyetujui usulan lokasi masjid dari publik
        $masjidPending = Mosque::where('terverifikasi', false)->firstOrFail();
        $this->actingAs($cs)->put("/admin/masjid/{$masjidPending->id}/verifikasi")->assertRedirect();
        $this->assertTrue($masjidPending->fresh()->terverifikasi);
    }
}
