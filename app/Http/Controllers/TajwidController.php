<?php

namespace App\Http\Controllers;

use App\Models\PracticeSession;
use App\Models\TajwidMaterial;
use App\Services\QuranService;
use App\Services\TajwidEvaluatorService;
use App\Services\TajwidRuleEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TajwidController extends Controller
{
    public function __construct(
        private readonly QuranService $quranService,
        private readonly TajwidEvaluatorService $evaluator
    ) {}

    public function index(Request $request): View
    {
        $surahNomor = max(1, min(114, (int) $request->query('surah', 1)));
        $ayatNomor = max(1, (int) $request->query('ayat', 1));

        $surahs = $this->quranService->listSurahs();
        $data = $this->quranService->getAyah($surahNomor, $ayatNomor);
        $surahAktif = $data['surah'];
        $ayatAktif = $data['ayat'];
        $legend = TajwidRuleEngine::legend();
        $kaidahAwal = TajwidRuleEngine::detectRulesInAyah((string) ($ayatAktif['teksArab'] ?? ''));
        $materiTajwid = TajwidMaterial::where('aktif', true)->orderBy('urutan')->get();

        $modeAi = 'lokal';
        $labelAi = 'Web Speech Arab + Mesin Kaidah Tajwid Lokal (Rp 0 — Tanpa API Key)';
        if (trim((string) config('tashih.gemini.api_key')) !== '') {
            $modeAi = 'gemini';
            $labelAi = 'Gemini Multimodal Audio AI (Free Tier Aktif)';
        } elseif (trim((string) config('tashih.groq.api_key')) !== '') {
            $modeAi = 'groq';
            $labelAi = 'Groq Whisper v3 + Llama AI (Free Tier Aktif)';
        }

        return view('tajwid.index', compact(
            'surahs',
            'surahAktif',
            'ayatAktif',
            'legend',
            'kaidahAwal',
            'materiTajwid',
            'modeAi',
            'labelAi'
        ));
    }

    public function evaluasi(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'surah_nomor' => ['required', 'integer', 'min:1', 'max:114'],
            'surah_nama' => ['nullable', 'string', 'max:100'],
            'ayat_nomor' => ['required', 'integer', 'min:1', 'max:286'],
            'teks_arab' => ['nullable', 'string', 'max:5000'],
            'durasi_detik' => ['nullable', 'integer', 'min:0', 'max:120'],
            'transkripsi_browser' => ['nullable', 'string', 'max:2000'],
            'audio' => [
                'nullable',
                'file',
                'max:10240',
                'mimetypes:audio/webm,video/webm,audio/ogg,application/ogg,audio/mp4,video/mp4,audio/mpeg,audio/mp3,audio/wav,audio/x-wav,audio/aac,audio/x-m4a',
            ],
        ]);

        $surahNomor = (int) $validated['surah_nomor'];
        $ayatNomor = (int) $validated['ayat_nomor'];

        // Selalu ambil teks Arab & nama surat resmi dari server (anti-spoofing & anti-prompt-injection)
        $surah = $this->quranService->getSurah($surahNomor);
        $jumlahAyat = (int) ($surah['jumlahAyat'] ?? count($surah['ayat'] ?? []));

        if ($jumlahAyat > 0 && $ayatNomor > $jumlahAyat) {
            throw ValidationException::withMessages([
                'ayat_nomor' => "Surat {$surah['namaLatin']} hanya memiliki {$jumlahAyat} ayat.",
            ]);
        }

        $ayatResmi = null;
        foreach ((array) ($surah['ayat'] ?? []) as $item) {
            if ((int) ($item['nomorAyat'] ?? 0) === $ayatNomor) {
                $ayatResmi = $item;
                break;
            }
        }

        if ($ayatResmi === null || trim((string) ($ayatResmi['teksArab'] ?? '')) === '') {
            throw ValidationException::withMessages([
                'surah_nomor' => 'Teks ayat untuk surat ini belum tersedia secara offline. Sambungkan internet terlebih dahulu.',
            ]);
        }

        $teksArabResmi = (string) $ayatResmi['teksArab'];
        $surahNamaResmi = (string) ($surah['namaLatin'] ?: ($validated['surah_nama'] ?? "Surat {$surahNomor}"));

        $hasil = $this->evaluator->evaluate(
            $request->file('audio'),
            $teksArabResmi,
            $surahNamaResmi,
            $ayatNomor,
            $validated['transkripsi_browser'] ?? null
        );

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
            'tipe' => 'tajwid',
            'judul' => sprintf('QS. %s : %d', $surahNamaResmi, $ayatNomor),
            'surah_nomor' => $surahNomor,
            'ayat_nomor' => $ayatNomor,
            'skor' => (int) $hasil['skor'],
            'durasi_detik' => (int) ($validated['durasi_detik'] ?? 0),
            'mode_analisis' => (string) ($hasil['mode'] ?? 'lokal'),
            'status_review' => 'menunggu',
            'ringkasan' => (string) ($hasil['ringkasan'] ?? ''),
            'detail' => [
                'transkripsi' => $hasil['transkripsi'] ?? '',
                'hukum_tajwid' => $hasil['hukum_tajwid'] ?? [],
                'saran_perbaikan' => $hasil['saran_perbaikan'] ?? [],
            ],
        ]);

        return response()->json([
            'ok' => true,
            'sesi_id' => $sesi->id,
            'hasil' => $hasil,
        ]);
    }
}
