<?php

namespace Database\Seeders;

use App\Models\Mosque;
use App\Models\PracticeSession;
use App\Models\SupportMessage;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $cs = User::updateOrCreate(
            ['email' => 'cs@tashih.id'],
            [
                'name' => 'Nadia Putri (Customer Service)',
                'role' => 'admin',
                'kota_default' => 'Bogor',
                'target_harian' => 5,
                'password' => 'password123',
            ]
        );

        $user1 = User::updateOrCreate(
            ['email' => 'pengguna@tashih.id'],
            [
                'name' => 'Rizky Pratama',
                'role' => 'pengguna',
                'kota_default' => 'Bogor',
                'target_harian' => 5,
                'password' => 'password123',
            ]
        );

        $user2 = User::updateOrCreate(
            ['email' => 'aisyah@tashih.id'],
            [
                'name' => 'Aisyah Halimah',
                'role' => 'pengguna',
                'kota_default' => 'Jakarta',
                'target_harian' => 6,
                'password' => 'password123',
            ]
        );

        if (PracticeSession::count() === 0) {
            PracticeSession::create([
                'user_id' => $user1->id,
                'tipe' => 'sholat',
                'judul' => 'Latihan Ruku\' dengan Thuma\'ninah',
                'gerakan' => 'ruku',
                'skor' => 92,
                'durasi_detik' => 24,
                'mode_analisis' => 'mediapipe_pose',
                'ringkasan' => 'Sudut kemiringan punggung rata 90° dan lutut lurus stabil selama 3 detik.',
            ]);

            PracticeSession::create([
                'user_id' => $user1->id,
                'tipe' => 'tajwid',
                'judul' => 'QS. Al-Fatihah : 7',
                'surah_nomor' => 1,
                'ayat_nomor' => 7,
                'skor' => 86,
                'durasi_detik' => 14,
                'mode_analisis' => 'lokal',
                'ringkasan' => 'Lafaz sesuai (9/9 kata cocok). Perhatikan panjang Mad Lazim pada وَلَا الضَّالِّينَ.',
            ]);

            PracticeSession::create([
                'user_id' => $user1->id,
                'tipe' => 'sholat',
                'judul' => 'Latihan Sujud 7 Anggota Tubuh',
                'gerakan' => 'sujud',
                'skor' => 85,
                'durasi_detik' => 19,
                'mode_analisis' => 'mediapipe_pose',
                'ringkasan' => 'Posisi sujud stabil, kedua siku terangkat tidak menghampar di lantai.',
            ]);

            PracticeSession::create([
                'user_id' => $user2->id,
                'tipe' => 'tajwid',
                'judul' => 'QS. Al-Ikhlas : 1',
                'surah_nomor' => 112,
                'ayat_nomor' => 1,
                'skor' => 94,
                'durasi_detik' => 6,
                'mode_analisis' => 'lokal',
                'ringkasan' => 'Pantulan Qalqalah Kubra pada huruf Dal di akhir ayat terdengar jelas.',
            ]);
        }

        if (SupportTicket::count() === 0) {
            $t1 = SupportTicket::create([
                'kode_tiket' => 'CS-2612-1042',
                'user_id' => $user1->id,
                'nama_pengirim' => $user1->name,
                'email_pengirim' => $user1->email,
                'kategori' => 'kamera_sholat',
                'subjek' => 'Garis kerangka tubuh belum muncul saat posisi sujud',
                'prioritas' => 'tinggi',
                'status' => 'terbuka',
            ]);

            SupportMessage::create([
                'support_ticket_id' => $t1->id,
                'user_id' => $user1->id,
                'pengirim_tipe' => 'pengguna',
                'pesan' => 'Assalamu\'alaikum kak CS, saat saya ruku\' deteksinya lancar, tapi waktu turun sujud kadang titik lututnya hilang. Sebaiknya posisi kamera ditaruh di jarak berapa ya?',
            ]);

            $t2 = SupportTicket::create([
                'kode_tiket' => 'CS-2612-0891',
                'user_id' => $user2->id,
                'nama_pengirim' => $user2->name,
                'email_pengirim' => $user2->email,
                'kategori' => 'mic_tajwid',
                'subjek' => 'Tanya cara meningkatkan akurasi mikrofon saat membaca surat pendek',
                'prioritas' => 'normal',
                'status' => 'selesai',
                'handled_by' => $cs->id,
                'closed_at' => now()->subHour(),
            ]);

            SupportMessage::create([
                'support_ticket_id' => $t2->id,
                'user_id' => $user2->id,
                'pengirim_tipe' => 'pengguna',
                'pesan' => 'Halo CS, apakah untuk fitur Mic Tajwid lebih disarankan pakai browser Google Chrome atau Safari?',
            ]);

            SupportMessage::create([
                'support_ticket_id' => $t2->id,
                'user_id' => $cs->id,
                'pengirim_tipe' => 'cs',
                'pesan' => 'Wa\'alaikumussalam Kak Aisyah! Untuk deteksi suara Bahasa Arab yang paling optimal dan responsif, kami menyarankan menggunakan Google Chrome atau Microsoft Edge dengan jarak mikrofon sekitar 15-20 cm di ruangan yang tenang. Silakan kabari kembali jika masih ada kendala ya!',
            ]);
        }

        Mosque::updateOrCreate(
            ['nama' => 'Masjid Al-Muttaqin Bantarjati'],
            [
                'kota' => 'Bogor',
                'alamat' => 'Jl. Ceremai Ujung, Bantarjati, Kec. Bogor Utara, Kota Bogor',
                'latitude' => -6.578420,
                'longitude' => 106.809310,
                'fasilitas' => 'Parkir Motor & Mobil, Tempat Wudhu Bersih',
                'keterangan' => 'Diusulkan oleh pengguna publik (menunggu verifikasi CS).',
                'terverifikasi' => false,
            ]
        );
    }
}
