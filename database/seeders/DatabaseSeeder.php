<?php

namespace Database\Seeders;

use App\Models\Faq;
use App\Models\Mosque;
use App\Models\PracticeSession;
use App\Models\SupportMessage;
use App\Models\SupportTicket;
use App\Models\TajwidMaterial;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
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

        $faqs = [
            [
                'kategori' => 'Kamera Sholat',
                'pertanyaan' => 'Apakah video kamera saya direkam atau disimpan ke server?',
                'jawaban' => 'Tidak sama sekali. Seluruh deteksi titik sendi gerakan sholat diproses 100% langsung di browser perangkat Anda menggunakan MediaPipe Pose AI demi menjaga privasi Anda.',
                'urutan' => 1,
            ],
            [
                'kategori' => 'Kamera Sholat',
                'pertanyaan' => 'Bagaimana posisi kamera terbaik agar gerakan ruku\' dan sujud terbaca akurat?',
                'jawaban' => 'Letakkan laptop atau ponsel sekitar 1,8 hingga 2,5 meter di sebelah samping/serong sajadah (sudut ± 45°–90°) dengan pencahayaan ruangan yang cukup sehingga bahu, pinggul, hingga lutut terlihat utuh.',
                'urutan' => 2,
            ],
            [
                'kategori' => 'Mic Tajwid',
                'pertanyaan' => 'Mengapa izin mikrofon gagal terbuka di browser saya?',
                'jawaban' => 'Pastikan Anda mengklik tombol "Allow / Izinkan" saat pop-up mikrofon muncul di pojok kiri atas address bar browser, serta mengakses website melalui koneksi aman (HTTPS atau localhost).',
                'urutan' => 3,
            ],
            [
                'kategori' => 'Akun & Nilai',
                'pertanyaan' => 'Bagaimana cara agar skor latihan sholat dan tajwid saya tersimpan tertulis?',
                'jawaban' => 'Cukup daftar dan masuk ke akun gratis Anda sebelum berlatih. Setiap kali Anda menekan Simpan Hasil Latihan di Kamera Sholat atau menyelesaikan evaluasi di Mic Tajwid, nilai dan predikatnya otomatis tercatat di halaman Akun.',
                'urutan' => 4,
            ],
        ];

        foreach ($faqs as $fq) {
            Faq::updateOrCreate(['pertanyaan' => $fq['pertanyaan']], $fq + ['aktif' => true]);
        }

        $materiData = [
            [
                'nama_hukum' => 'Ghunnah Musyaddadah',
                'kategori' => 'Nun & Mim Tasydid',
                'huruf_arab' => 'نّ ، مّ',
                'contoh_arab' => 'إِنَّا أَعْطَيْنَاكَ',
                'contoh_surat' => 'QS. Al-Kautsar: 1',
                'penjelasan' => 'Mendengungkan suara ke pangkal hidung (khaisyum) selama ± 2 harakat setiap bertemu Nun atau Mim bertasydid.',
                'warna_hex' => '#D97706',
                'urutan' => 1,
            ],
            [
                'nama_hukum' => 'Idgham Bighunnah',
                'kategori' => 'Nun Sukun & Tanwin',
                'huruf_arab' => 'ي ن م و',
                'contoh_arab' => 'مَنْ يَقُولُ',
                'contoh_surat' => 'QS. Al-Baqarah: 8',
                'penjelasan' => 'Meleburkan Nun Sukun atau Tanwin ke huruf berikutnya disertai dengung halus selama 2 harakat.',
                'warna_hex' => '#7C3AED',
                'urutan' => 2,
            ],
            [
                'nama_hukum' => 'Ikhfa Haqiqi',
                'kategori' => 'Nun Sukun & Tanwin',
                'huruf_arab' => 'ت ث ج د ذ ز س ش ص ض ط ظ ف ق ك',
                'contoh_arab' => 'مِنْ شَرِّ مَا خَلَقَ',
                'contoh_surat' => 'QS. Al-Falaq: 2',
                'penjelasan' => 'Menyamarkan bunyi Nun Sukun/Tanwin di antara Idzhar dan Idgham sambil berdengung 2 harakat.',
                'warna_hex' => '#059669',
                'urutan' => 3,
            ],
            [
                'nama_hukum' => 'Iqlab',
                'kategori' => 'Nun Sukun & Tanwin',
                'huruf_arab' => 'ب',
                'contoh_arab' => 'مِنْ بَعْدِ',
                'contoh_surat' => 'QS. Al-Baqarah: 27',
                'penjelasan' => 'Mengubah bunyi Nun Sukun atau Tanwin menjadi Mim samar di bibir disertai dengung 2 harakat saat bertemu Ba.',
                'warna_hex' => '#0284C7',
                'urutan' => 4,
            ],
            [
                'nama_hukum' => 'Qalqalah Sugra & Kubra',
                'kategori' => 'Pantulan Makhraj',
                'huruf_arab' => 'ق ط ب ج د',
                'contoh_arab' => 'لَمْ يَلِدْ وَلَمْ يُولَدْ',
                'contoh_surat' => 'QS. Al-Ikhlas: 3',
                'penjelasan' => 'Memantulkan bunyi huruf Qalqalah saat bersukun di tengah kata (Sugra) atau diwaqafkan di akhir ayat (Kubra).',
                'warna_hex' => '#DC2626',
                'urutan' => 5,
            ],
            [
                'nama_hukum' => 'Mad Wajib & Lazim',
                'kategori' => 'Hukum Mad Far\'i',
                'huruf_arab' => 'آ ، ـٰٓ',
                'contoh_arab' => 'وَلَا الضَّالِّينَ',
                'contoh_surat' => 'QS. Al-Fatihah: 7',
                'penjelasan' => 'Memanjangkan bacaan 4–5 harakat pada Mad Wajib/Jaiz, serta 6 harakat penuh pada Mad Lazim yang bertemu huruf bertasydid.',
                'warna_hex' => '#B45309',
                'urutan' => 6,
            ],
        ];

        foreach ($materiData as $m) {
            TajwidMaterial::updateOrCreate(['nama_hukum' => $m['nama_hukum']], $m + ['aktif' => true]);
        }

        $masjidData = [
            [
                'nama' => 'Masjid Raya Bogor',
                'kota' => 'Bogor',
                'alamat' => 'Jl. Raya Pajajaran No. 10, Baranangsiang, Kec. Bogor Timur, Kota Bogor',
                'latitude' => -6.605139,
                'longitude' => 106.808778,
                'fasilitas' => 'Parkir Luas, Tempat Wudhu, Perpustakaan Islam',
                'keterangan' => 'Terbuka untuk jamaah umum sepanjang hari.',
                'terverifikasi' => true,
            ],
            [
                'nama' => 'Masjid Agung Kota Bogor',
                'kota' => 'Bogor',
                'alamat' => 'Jl. Nyi Raja Permas No. 1, Cibogor, Kec. Bogor Tengah, Kota Bogor',
                'latitude' => -6.595712,
                'longitude' => 106.790514,
                'fasilitas' => 'Dekat Stasiun Bogor, Area Wudhu Nyaman, Akses Difabel',
                'keterangan' => 'Terbuka 24 jam untuk jamaah umum.',
                'terverifikasi' => true,
            ],
            [
                'nama' => 'Masjid Alumni IPB',
                'kota' => 'Bogor',
                'alamat' => 'Kompleks Botani Square, Jl. Cidangiang, Tegallega, Kec. Bogor Tengah, Kota Bogor',
                'latitude' => -6.601521,
                'longitude' => 106.806942,
                'fasilitas' => 'AC, Ruang Utama Nyaman, Area Parkir Terpadu',
                'keterangan' => 'Akses mudah di pusat Kota Bogor.',
                'terverifikasi' => true,
            ],
            [
                'nama' => 'Masjid Istiqlal',
                'kota' => 'Jakarta',
                'alamat' => 'Jl. Taman Wijaya Kusuma, Pasar Baru, Kec. Sawah Besar, Jakarta Pusat',
                'latitude' => -6.170170,
                'longitude' => 106.831390,
                'fasilitas' => 'Parkir Basement, Akses Ramah Difabel, Pelataran Luas',
                'keterangan' => 'Masjid nasional terbesar di Asia Tenggara.',
                'terverifikasi' => true,
            ],
            [
                'nama' => 'Masjid Al-Muttaqin Bantarjati',
                'kota' => 'Bogor',
                'alamat' => 'Jl. Ceremai Ujung, Bantarjati, Kec. Bogor Utara, Kota Bogor',
                'latitude' => -6.578420,
                'longitude' => 106.809310,
                'fasilitas' => 'Parkir Motor & Mobil, Tempat Wudhu Bersih',
                'keterangan' => 'Diusulkan oleh pengguna publik (menunggu verifikasi CS).',
                'terverifikasi' => false,
            ],
        ];

        foreach ($masjidData as $ms) {
            Mosque::updateOrCreate(['nama' => $ms['nama']], $ms);
        }
    }
}
