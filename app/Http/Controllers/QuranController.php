<?php

namespace App\Http\Controllers;

use App\Services\QuranService;
use App\Services\TajwidRuleEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class QuranController extends Controller
{
    public function __construct(private readonly QuranService $quranService) {}

    public function index(): View
    {
        $surahs = $this->quranService->listSurahs();

        return view('quran.index', compact('surahs'));
    }

    public function show(int $nomor): View
    {
        $nomor = max(1, min(114, $nomor));
        $surah = $this->quranService->getSurah($nomor);
        $legend = TajwidRuleEngine::legend();

        $prevNomor = $nomor > 1 ? $nomor - 1 : null;
        $nextNomor = $nomor < 114 ? $nomor + 1 : null;

        return view('quran.show', compact('surah', 'legend', 'prevNomor', 'nextNomor'));
    }

    public function apiSurah(int $nomor): JsonResponse
    {
        $surah = $this->quranService->getSurah(max(1, min(114, $nomor)));

        return response()->json([
            'ok' => true,
            'surah' => $surah,
        ]);
    }
}
