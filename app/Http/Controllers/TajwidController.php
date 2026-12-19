<?php

namespace App\Http\Controllers;

use App\Models\PracticeSession;
use App\Models\TajwidMaterial;
use App\Services\QuranService;
use App\Services\TajwidEvaluatorService;
use App\Services\TajwidRuleEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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
            'surah_nama' => ['required', 'string', 'max:100'],
            'ayat_nomor' => ['required', 'integer', 'min:1', 'max:300'],
            'teks_arab' => ['required', 'string'],
            'durasi_detik' => ['nullable', 'integer', 'min:0', 'max:120'],
            'transkripsi_browser' => ['nullable', 'string', 'max:2000'],
            'audio' => ['nullable', 'file', 'max:10240'], // max 10 MB
        ]);

        $hasil = $this->evaluator->evaluate(
            $request->file('audio'),
            $validated['teks_arab'],
            $validated['surah_nama'],
            (int) $validated['ayat_nomor'],
            $validated['transkripsi_browser'] ?? null
        );

        $sesi = PracticeSession::create([
            'user_id' => $request->user()?->id,
            'tipe' => 'tajwid',
            'judul' => sprintf('QS. %s : %d', $validated['surah_nama'], (int) $validated['ayat_nomor']),
            'surah_nomor' => (int) $validated['surah_nomor'],
            'ayat_nomor' => (int) $validated['ayat_nomor'],
            'skor' => (int) $hasil['skor'],
            'durasi_detik' => (int) ($validated['durasi_detik'] ?? 0),
            'mode_analisis' => (string) ($hasil['mode'] ?? 'lokal'),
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
