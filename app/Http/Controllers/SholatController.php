<?php

namespace App\Http\Controllers;

use App\Models\PracticeSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SholatController extends Controller
{
    public const GERAKAN_VALID = ['qiyam', 'ruku', 'itidal', 'sujud', 'duduk', 'rakaat'];

    public function index(): View
    {
        $gerakanList = [
            [
                'kode' => 'qiyam',
                'nama' => 'Berdiri Tegak & Bersedekap (Qiyam)',
                'arab' => 'القيام',
                'target_punggung' => '165° – 180° (Tegak lurus)',
                'target_lutut' => '165° – 180° (Kaki lurus stabil)',
                'target_tangan' => 'Pergelangan tangan bersedekap di antara dada & pusar',
                'panduan' => 'Berdiri tegak menghadap kiblat, pandangan ke tempat sujud, bahu rileks sejajar, dan tangan kanan memegang pergelangan tangan kiri di dada/atas pusar.',
                'dalil' => 'Berdirilah karena Allah dengan khusyuk (QS. Al-Baqarah: 238).',
            ],
            [
                'kode' => 'ruku',
                'nama' => 'Ruku\' dengan Thuma\'ninah',
                'arab' => 'الركوع',
                'target_punggung' => '75° – 108° (Membungkuk ± 90° rata)',
                'target_lutut' => '155° – 180° (Lutut tidak menekuk berlebihan)',
                'target_tangan' => 'Telapak tangan menggenggam kedua lutut dengan siku lurus',
                'panduan' => 'Bungkukkan badan hingga punggung dan kepala membentuk garis datar (± 90°), telapak tangan memegang lutut, jari-jari direnggangkan, dan tahan dengan thuma\'ninah.',
                'dalil' => 'Rasulullah ﷺ bila ruku\' meluruskan dan meratakan punggungnya (HR. Bukhari & Muslim).',
            ],
            [
                'kode' => 'itidal',
                'nama' => 'I\'tidal (Bangkit Tegak Sempurna)',
                'arab' => 'الاعتدال',
                'target_punggung' => '165° – 180° (Kembali berdiri tegak penuh)',
                'target_lutut' => '165° – 180° (Kaki lurus)',
                'target_tangan' => 'Kedua tangan lurus tenang di samping badan setelah mengangkat tangan',
                'panduan' => 'Bangkit dari ruku\' hingga seluruh ruas tulang belakang kembali tegak sempurna dan berhenti sejenak (thuma\'ninah) sebelum turun untuk sujud.',
                'dalil' => 'Kemudian bangkitlah hingga engkau berdiri tegak lurus (HR. Bukhari).',
            ],
            [
                'kode' => 'sujud',
                'nama' => 'Sujud 7 Anggota Tubuh',
                'arab' => 'السجود',
                'target_punggung' => '40° – 85° (Pinggul lebih tinggi dari kepala)',
                'target_lutut' => '45° – 95° (Lutut bertumpu di lantai)',
                'target_tangan' => 'Telapak tangan di lantai sejajar bahu/telinga, siku diangkat tidak menempel lantai',
                'panduan' => 'Bertumpu pada 7 anggota sujud (dahi+hidung, dua telapak tangan, dua lutut, dan ujung jari dua kaki). Angkat kedua siku agar tidak menghampar di lantai.',
                'dalil' => 'Aku diperintahkan bersujud di atas tujuh tulang anggota tubuh (HR. Bukhari & Muslim).',
            ],
            [
                'kode' => 'duduk',
                'nama' => 'Duduk di Antara Dua Sujud / Tasyahud',
                'arab' => 'الجلوس',
                'target_punggung' => '75° – 108° (Punggung duduk tegak)',
                'target_lutut' => '30° – 85° (Kaki terlipat duduk di lantai)',
                'target_tangan' => 'Telapak tangan diletakkan tenang di atas kedua paha dekat lutut',
                'panduan' => 'Duduk iftirasy/tawarruk dengan punggung tegak tidak membungkuk, kedua tangan di atas paha, pandangan tertuju ke jari telunjuk/tempat sujud.',
                'dalil' => 'Kemudian angkatlah kepalamu dan duduklah hingga tenang dalam dudukmu (HR. Bukhari).',
            ],
        ];

        return view('sholat.index', compact('gerakanList'));
    }

    public function simpanSesi(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'gerakan' => ['required', 'string', Rule::in(self::GERAKAN_VALID)],
            'judul' => ['required', 'string', 'max:120'],
            'skor' => ['required', 'integer', 'min:0', 'max:100'],
            'durasi_detik' => ['nullable', 'integer', 'min:0', 'max:3600'],
            'ringkasan' => ['nullable', 'string', 'max:1000'],
            'detail' => ['nullable', 'array'],
            'detail.gerakan_selesai' => ['nullable', 'array', 'max:10'],
            'detail.gerakan_selesai.*' => ['string', Rule::in(self::GERAKAN_VALID)],
            'detail.sampel_skor' => ['nullable', 'array', 'max:240'],
            'detail.sampel_skor.*' => ['integer', 'min:0', 'max:100'],
        ]);

        $skor = (int) $validated['skor'];
        if (array_key_exists('sampel_skor', $validated['detail'] ?? [])) {
            $samples = $validated['detail']['sampel_skor'] ?? [];
            $skor = count($samples) > 0
                ? max(0, min(100, (int) round(array_sum($samples) / count($samples))))
                : 0;
        }

        $user = $request->user();
        $guestToken = null;
        if ($user === null) {
            $guestToken = (string) $request->session()->get('tashih_guest_token', '');
            if ($guestToken === '') {
                $guestToken = Str::random(40);
                $request->session()->put('tashih_guest_token', $guestToken);
            }
        }

        $sesi = PracticeSession::create([
            'user_id' => $user?->id,
            'guest_token' => $guestToken,
            'tipe' => 'sholat',
            'judul' => $validated['judul'],
            'gerakan' => $validated['gerakan'],
            'skor' => $skor,
            'durasi_detik' => (int) ($validated['durasi_detik'] ?? 0),
            'mode_analisis' => 'mediapipe_pose',
            'status_review' => 'menunggu',
            'ringkasan' => $validated['ringkasan'] ?? 'Sesi latihan gerakan sholat selesai dengan thuma\'ninah.',
            'detail' => [
                'gerakan_selesai' => $validated['detail']['gerakan_selesai'] ?? [],
                'jumlah_sampel' => isset($validated['detail']['sampel_skor']) ? count($validated['detail']['sampel_skor']) : null,
            ],
        ]);

        return response()->json([
            'ok' => true,
            'sesi_id' => $sesi->id,
            'skor' => $sesi->skor,
        ]);
    }
}
