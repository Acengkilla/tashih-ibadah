# Tashih Ibadah — Penyempurna Gerakan Sholat & Tajwid Al-Qur'an

Aplikasi web publik berbasis **Laravel 12** dengan bahasa desain Islami minimalis untuk membantu masyarakat menyempurnakan gerakan sholat, membaca Al-Qur'an bertajwid, melatih bacaan melalui mikrofon, melihat waktu sholat *realtime*, serta mencari masjid terdekat.

## Fitur Utama

1. **Studio Tashih Gerakan Sholat (Kamera Pose AI)**
   - Deteksi 33 titik sendi tubuh secara *real-time* di browser menggunakan **MediaPipe Pose Landmarker** (privasi aman, video tidak dikirim ke server).
   - Evaluasi sudut punggung, lutut, dan posisi tangan untuk *Qiyam & Bersedekap, Ruku' 90°, I'tidal, Sujud 7 Anggota Tubuh,* dan *Duduk*, lengkap **Timer Thuma'ninah 3 detik** serta **Mode Urutan 1 Rakaat**.
2. **Mushaf Al-Qur'an Digital Bertajwid Warna & Murottal**
   - 114 surat lengkap rasm Utsmani, penanda warna hukum tajwid interaktif (*Ghunnah, Ikhfa, Idgham, Iqlab, Qalqalah, Mad*), transliterasi Latin, terjemahan Kemenag RI, dan pemutar audio murottal per ayat/satu surat.
3. **Studio Tashih Bacaan & Tajwid (Mikrofon AI)**
   - Perekam suara per ayat dengan visualisasi gelombang audio langsung (*waveform*) dan putar ulang rekaman.
   - Mendukung evaluasi tiga lapis: **Gemini Multimodal Audio AI (Free Tier)**, **Groq Whisper v3 (Free Tier)**, serta **Web Speech Arab (`ar-SA`) + Mesin Kaidah Tajwid Lokal** (berjalan tanpa API key).
4. **Jadwal Waktu Sholat Realtime & Hitung Mundur Adzan**
   - Standar hisab Kemenag RI (Subuh 20°, Isya 18°), jam digital hidup per detik, hitung mundur waktu sholat berikutnya, kalender Hijriah, arah Kiblat, pilihan 20 kota Indonesia, dan deteksi titik GPS.
5. **Pencari Masjid Terdekat (Integrasi Google Maps & GPS)**
   - Peta Google Maps interaktif, pemindaian masjid sekitar koordinat GPS pengguna beserta jarak (`m`/`km`), petunjuk rute Google Maps, dan fitur usulan lokasi masjid dari publik.
6. **Akun Pengguna & Catatan Nilai Latihan Tertulis**
   - Menyimpan riwayat skor latihan gerakan sholat & bacaan tajwid secara tertulis di akun pengguna lengkap dengan rata-rata skor, predikat, dan cetak rekap nilai.
7. **Pusat Bantuan & Dashboard Backend Customer Service (`/bantuan` & `/admin`)**
   - Pengiriman tiket kendala pengguna (`CS-XXXX`), ruang percakapan dua arah antara Pengguna & Agen Customer Service, panel diagnostik log latihan pengguna, manajemen FAQ publik, bantuan reset kata sandi, dan moderasi usulan lokasi masjid publik.

## Instalasi & Menjalankan Lokal

```bash
git clone https://github.com/Acengkilla/tashih-ibadah.git
cd tashih-ibadah
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

Buka **`http://127.0.0.1:8000`** di browser (disarankan Google Chrome / Microsoft Edge).

### Akun Demo (Hasil Seeder)

- **Pengguna Publik:** `pengguna@tashih.id` | Sandi: `password123`
- **Admin Customer Service (`/admin`):** `cs@tashih.id` | Sandi: `password123`

### Konfigurasi AI Audio Gratis (Opsional di `.env`)

```env
# Gratis dari https://aistudio.google.com/apikey
GEMINI_API_KEY=
GEMINI_MODEL=gemini-2.5-flash

# Opsional cadangan dari https://console.groq.com/keys
GROQ_API_KEY=
```
