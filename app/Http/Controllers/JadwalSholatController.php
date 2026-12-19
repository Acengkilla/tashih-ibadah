<?php

namespace App\Http\Controllers;

use App\Services\PrayerTimeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JadwalSholatController extends Controller
{
    public function __construct(private readonly PrayerTimeService $prayerTimeService) {}

    public function index(Request $request): View
    {
        $kotaDefault = $request->query('kota')
            ?: ($request->user()?->kota_default ?: 'Bogor');

        $daftarKota = array_keys(PrayerTimeService::cities());
        $dataJadwal = $this->prayerTimeService->getScheduleByCity($kotaDefault);

        return view('jadwal.index', compact('dataJadwal', 'daftarKota', 'kotaDefault'));
    }

    public function api(Request $request): JsonResponse
    {
        if ($request->filled(['lat', 'lng'])) {
            $lat = max(-90, min(90, (float) $request->query('lat')));
            $lng = max(-180, min(180, (float) $request->query('lng')));
            $label = (string) $request->query('label', 'Lokasi GPS Anda');

            return response()->json([
                'ok' => true,
                'data' => $this->prayerTimeService->getScheduleByCoords($lat, $lng, $label),
            ]);
        }

        $kota = (string) $request->query('kota', $request->user()?->kota_default ?: 'Bogor');

        return response()->json([
            'ok' => true,
            'data' => $this->prayerTimeService->getScheduleByCity($kota),
        ]);
    }
}
