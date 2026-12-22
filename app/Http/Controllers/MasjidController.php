<?php

namespace App\Http\Controllers;

use App\Models\Mosque;
use App\Services\PrayerTimeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

class MasjidController extends Controller
{
    public function index(Request $request): View
    {
        $cities = PrayerTimeService::cities();
        $kotaDefault = $request->query('kota') ?: ($request->user()?->kota_default ?: 'Bogor');
        $coord = $cities[$kotaDefault] ?? $cities['Bogor'];
        if (! isset($cities[$kotaDefault])) {
            $kotaDefault = 'Bogor';
        }

        $googleMapsKey = trim((string) config('services.google_maps.key', ''));

        return view('masjid.index', [
            'daftarKota' => array_keys($cities),
            'citiesMeta' => $cities,
            'kotaDefault' => $kotaDefault,
            'latAwal' => $coord['lat'],
            'lngAwal' => $coord['lng'],
            'googleMapsKey' => $googleMapsKey,
        ]);
    }

    public function usulkan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'kota' => ['required', 'string', 'max:80'],
            'alamat' => ['required', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'fasilitas' => ['nullable', 'string', 'max:255'],
        ]);

        Mosque::create($validated + [
            'keterangan' => 'Diusulkan oleh pengguna publik (menunggu verifikasi CS).',
            'terverifikasi' => false,
        ]);

        return back()->with('sukses', 'Terima kasih! Usulan lokasi masjid Anda sudah terkirim dan akan diverifikasi oleh tim Customer Service.');
    }

    public function apiTerdekat(Request $request): JsonResponse
    {
        $lat = max(-90, min(90, (float) $request->query('lat', -6.5971)));
        $lng = max(-180, min(180, (float) $request->query('lng', 106.8060)));
        $radiusMeter = max(1000, min(10000, (int) $request->query('radius', 3500)));
        $searchRadiusKm = ($radiusMeter / 1000) * 3.5;

        // Filter bounding-box di SQL agar tidak memuat seluruh tabel mosques ke memori PHP
        $latDelta = $searchRadiusKm / 111.0;
        $cosLat = max(0.01, abs(cos(deg2rad($lat))));
        $lngDelta = $searchRadiusKm / (111.0 * $cosLat);

        $results = [];

        $nearbyCandidates = Mosque::where('terverifikasi', true)
            ->whereBetween('latitude', [$lat - $latDelta, $lat + $latDelta])
            ->whereBetween('longitude', [$lng - $lngDelta, $lng + $lngDelta])
            ->get();

        foreach ($nearbyCandidates as $m) {
            $distKm = $this->haversineKm($lat, $lng, (float) $m->latitude, (float) $m->longitude);
            if ($distKm <= $searchRadiusKm) {
                $results[] = [
                    'nama' => $m->nama,
                    'alamat' => $m->alamat.' ('.$m->kota.')',
                    'latitude' => (float) $m->latitude,
                    'longitude' => (float) $m->longitude,
                    'fasilitas' => $m->fasilitas,
                    'keterangan' => $m->keterangan,
                    'jarak_km' => round($distKm, 2),
                    'terverifikasi' => true,
                ];
            }
        }

        // 2. Cari masjid nyata di sekitar koordinat GPS (gratis via Overpass OSM, dicache hanya jika berhasil)
        $cacheKey = sprintf('tashih_nearby_mosques_%.3f_%.3f_%d', $lat, $lng, $radiusMeter);
        $osmMosques = Cache::get($cacheKey);
        if (! is_array($osmMosques)) {
            $osmMosques = [];
            try {
                $overpassQuery = sprintf(
                    '[out:json][timeout:8];(node["amenity"="place_of_worship"]["religion"="muslim"](around:%d,%.5f,%.5f);way["amenity"="place_of_worship"]["religion"="muslim"](around:%d,%.5f,%.5f););out center 25;',
                    $radiusMeter,
                    $lat,
                    $lng,
                    $radiusMeter,
                    $lat,
                    $lng
                );

                $resp = Http::connectTimeout(4)
                    ->timeout(8)
                    ->asForm()
                    ->post('https://overpass-api.de/api/interpreter', [
                        'data' => $overpassQuery,
                    ]);

                if ($resp->successful()) {
                    $items = [];
                    foreach ((array) $resp->json('elements', []) as $el) {
                        $mLat = $el['lat'] ?? ($el['center']['lat'] ?? null);
                        $mLng = $el['lon'] ?? ($el['center']['lon'] ?? null);
                        $tags = (array) ($el['tags'] ?? []);
                        $name = trim((string) ($tags['name'] ?? ($tags['name:id'] ?? '')));

                        if ($mLat === null || $mLng === null || $name === '') {
                            continue;
                        }

                        $addrParts = array_filter([
                            $tags['addr:street'] ?? null,
                            $tags['addr:housenumber'] ?? null,
                            $tags['addr:suburb'] ?? ($tags['addr:village'] ?? null),
                            $tags['addr:city'] ?? null,
                        ]);

                        $items[] = [
                            'nama' => str_starts_with(strtolower($name), 'masjid') || str_starts_with(strtolower($name), 'mush')
                                ? $name
                                : 'Masjid '.$name,
                            'alamat' => $addrParts !== [] ? implode(', ', $addrParts) : 'Sekitar titik lokasi Anda',
                            'latitude' => (float) $mLat,
                            'longitude' => (float) $mLng,
                            'fasilitas' => null,
                            'keterangan' => null,
                            'terverifikasi' => false,
                        ];
                    }

                    $osmMosques = $items;
                    Cache::put($cacheKey, $osmMosques, now()->addHours(6));
                }
            } catch (\Throwable) {
                $osmMosques = [];
            }
        }

        foreach ($osmMosques as $om) {
            // Hindari duplikasi dengan masjid database yang sangat berdekatan (< 60 meter)
            $isDuplicate = false;
            foreach ($results as $existing) {
                if ($this->haversineKm($existing['latitude'], $existing['longitude'], $om['latitude'], $om['longitude']) < 0.06) {
                    $isDuplicate = true;
                    break;
                }
            }
            if ($isDuplicate) {
                continue;
            }

            $om['jarak_km'] = round($this->haversineKm($lat, $lng, $om['latitude'], $om['longitude']), 2);
            $results[] = $om;
        }

        // Jika di luar area & sedang offline, tampilkan masjid terverifikasi terdekat (dibatasi 30 baris)
        if ($results === []) {
            $fallbackMosques = Mosque::where('terverifikasi', true)
                ->orderByRaw('ABS(latitude - ?) + ABS(longitude - ?) ASC', [$lat, $lng])
                ->limit(30)
                ->get();

            foreach ($fallbackMosques as $m) {
                $distKm = $this->haversineKm($lat, $lng, (float) $m->latitude, (float) $m->longitude);
                $results[] = [
                    'nama' => $m->nama,
                    'alamat' => $m->alamat.' ('.$m->kota.')',
                    'latitude' => (float) $m->latitude,
                    'longitude' => (float) $m->longitude,
                    'fasilitas' => $m->fasilitas,
                    'keterangan' => $m->keterangan,
                    'jarak_km' => round($distKm, 2),
                    'terverifikasi' => true,
                ];
            }
        }

        usort($results, fn (array $a, array $b) => $a['jarak_km'] <=> $b['jarak_km']);
        $results = array_slice($results, 0, 20);

        return response()->json([
            'ok' => true,
            'pusat' => ['lat' => $lat, 'lng' => $lng],
            'jumlah' => count($results),
            'masjid' => $results,
        ]);
    }

    private function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * (sin($dLng / 2) ** 2);

        return 2 * $earthRadius * asin(min(1.0, sqrt($a)));
    }
}
