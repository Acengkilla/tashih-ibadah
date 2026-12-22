<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class PrayerTimeService
{
    /**
     * Daftar kota di Indonesia beserta koordinat & zona waktu.
     */
    public static function cities(): array
    {
        return [
            'Bogor' => ['lat' => -6.5971, 'lng' => 106.8060, 'tz' => 'Asia/Jakarta', 'label_tz' => 'WIB', 'offset' => 7],
            'Jakarta' => ['lat' => -6.2088, 'lng' => 106.8456, 'tz' => 'Asia/Jakarta', 'label_tz' => 'WIB', 'offset' => 7],
            'Depok' => ['lat' => -6.4025, 'lng' => 106.7942, 'tz' => 'Asia/Jakarta', 'label_tz' => 'WIB', 'offset' => 7],
            'Tangerang' => ['lat' => -6.1783, 'lng' => 106.6319, 'tz' => 'Asia/Jakarta', 'label_tz' => 'WIB', 'offset' => 7],
            'Bekasi' => ['lat' => -6.2383, 'lng' => 106.9756, 'tz' => 'Asia/Jakarta', 'label_tz' => 'WIB', 'offset' => 7],
            'Bandung' => ['lat' => -6.9175, 'lng' => 107.6191, 'tz' => 'Asia/Jakarta', 'label_tz' => 'WIB', 'offset' => 7],
            'Semarang' => ['lat' => -6.9667, 'lng' => 110.4167, 'tz' => 'Asia/Jakarta', 'label_tz' => 'WIB', 'offset' => 7],
            'Yogyakarta' => ['lat' => -7.7956, 'lng' => 110.3695, 'tz' => 'Asia/Jakarta', 'label_tz' => 'WIB', 'offset' => 7],
            'Surabaya' => ['lat' => -7.2575, 'lng' => 112.7521, 'tz' => 'Asia/Jakarta', 'label_tz' => 'WIB', 'offset' => 7],
            'Malang' => ['lat' => -7.9666, 'lng' => 112.6326, 'tz' => 'Asia/Jakarta', 'label_tz' => 'WIB', 'offset' => 7],
            'Medan' => ['lat' => 3.5952, 'lng' => 98.6722, 'tz' => 'Asia/Jakarta', 'label_tz' => 'WIB', 'offset' => 7],
            'Padang' => ['lat' => -0.9471, 'lng' => 100.4172, 'tz' => 'Asia/Jakarta', 'label_tz' => 'WIB', 'offset' => 7],
            'Palembang' => ['lat' => -2.9761, 'lng' => 104.7754, 'tz' => 'Asia/Jakarta', 'label_tz' => 'WIB', 'offset' => 7],
            'Bandar Lampung' => ['lat' => -5.3971, 'lng' => 105.2668, 'tz' => 'Asia/Jakarta', 'label_tz' => 'WIB', 'offset' => 7],
            'Pontianak' => ['lat' => -0.0263, 'lng' => 109.3425, 'tz' => 'Asia/Jakarta', 'label_tz' => 'WIB', 'offset' => 7],
            'Banjarmasin' => ['lat' => -3.3194, 'lng' => 114.5908, 'tz' => 'Asia/Makassar', 'label_tz' => 'WITA', 'offset' => 8],
            'Samarinda' => ['lat' => -0.5022, 'lng' => 117.1536, 'tz' => 'Asia/Makassar', 'label_tz' => 'WITA', 'offset' => 8],
            'Denpasar' => ['lat' => -8.6705, 'lng' => 115.2126, 'tz' => 'Asia/Makassar', 'label_tz' => 'WITA', 'offset' => 8],
            'Mataram' => ['lat' => -8.5833, 'lng' => 116.1167, 'tz' => 'Asia/Makassar', 'label_tz' => 'WITA', 'offset' => 8],
            'Makassar' => ['lat' => -5.1477, 'lng' => 119.4327, 'tz' => 'Asia/Makassar', 'label_tz' => 'WITA', 'offset' => 8],
        ];
    }

    public function getScheduleByCity(string $cityName): array
    {
        $cities = self::cities();
        $meta = $cities[$cityName] ?? $cities['Bogor'];
        $resolvedCity = isset($cities[$cityName]) ? $cityName : 'Bogor';

        return $this->getScheduleByCoords(
            $meta['lat'],
            $meta['lng'],
            $resolvedCity,
            $meta['tz'],
            $meta['label_tz'],
            $meta['offset']
        );
    }

    public function getScheduleByCoords(
        float $lat,
        float $lng,
        string $lokasiLabel = 'Lokasi GPS Anda',
        ?string $tz = null,
        ?string $labelTz = null,
        ?int $offset = null
    ): array {
        // Deteksi otomatis WIB / WITA / WIT dari bujur bila tidak ditentukan
        if ($tz === null || $labelTz === null || $offset === null) {
            if ($lng >= 127.5) {
                $tz = 'Asia/Jayapura';
                $labelTz = 'WIT';
                $offset = 9;
            } elseif ($lng >= 114.0) {
                $tz = 'Asia/Makassar';
                $labelTz = 'WITA';
                $offset = 8;
            } else {
                $tz = 'Asia/Jakarta';
                $labelTz = 'WIB';
                $offset = 7;
            }
        }

        $now = Carbon::now($tz)->locale('id');
        $dateKey = $now->format('d-m-Y');
        $cacheKey = sprintf('tashih_prayertimes_%s_%.2f_%.2f', $now->format('Ymd'), $lat, $lng);

        $data = Cache::get($cacheKey);
        if (! is_array($data)) {
            try {
                // Method 20 = Kementerian Agama Republik Indonesia (Subuh 20°, Isya 18°)
                $resp = Http::connectTimeout(4)->timeout(6)->acceptJson()->get("https://api.aladhan.com/v1/timings/{$dateKey}", [
                    'latitude' => $lat,
                    'longitude' => $lng,
                    'method' => 20,
                ]);

                if ($resp->successful() && is_array($resp->json('data.timings'))) {
                    $t = $resp->json('data.timings');
                    $hijri = $resp->json('data.date.hijri', []);

                    $clean = fn (string $v) => substr(trim(explode(' ', $v)[0]), 0, 5);
                    $sunrise = $clean((string) ($t['Sunrise'] ?? '05:52'));
                    $dhuha = Carbon::createFromFormat('H:i', $sunrise)->addMinutes(20)->format('H:i');
                    $monthNum = (int) ($hijri['month']['number'] ?? 0);
                    $monthLabel = $this->hijriMonthName($monthNum, (string) ($hijri['month']['en'] ?? ''));

                    $data = [
                        'jadwal' => [
                            'Imsak' => $clean((string) ($t['Imsak'] ?? '04:22')),
                            'Subuh' => $clean((string) ($t['Fajr'] ?? '04:32')),
                            'Terbit' => $sunrise,
                            'Dhuha' => $dhuha,
                            'Dzuhur' => $clean((string) ($t['Dhuhr'] ?? '11:55')),
                            'Ashar' => $clean((string) ($t['Asr'] ?? '15:18')),
                            'Maghrib' => $clean((string) ($t['Maghrib'] ?? '18:02')),
                            'Isya' => $clean((string) ($t['Isha'] ?? '19:15')),
                        ],
                        'hijriah' => trim(sprintf(
                            '%s %s %s H',
                            $hijri['day'] ?? '',
                            $monthLabel,
                            $hijri['year'] ?? ''
                        )),
                        'sumber' => 'Aladhan Kemenag RI Live',
                    ];

                    Cache::put($cacheKey, $data, now()->addHours(12));
                }
            } catch (\Throwable) {
                // Gunakan kalkulasi astronomis lokal di bawah tanpa mengunci cache 12 jam
            }

            if (! is_array($data)) {
                $data = [
                    'jadwal' => $this->calculateAstronomicalTimes($lat, $lng, $now, $offset),
                    'hijriah' => $this->approximateHijriDate($now),
                    'sumber' => 'Hisab Astronomis Kemenag RI (Lokal)',
                ];
            }
        }

        // Hitung arah kiblat dari koordinat pengguna ke Ka'bah (21.4225° N, 39.8262° E)
        $qiblaDeg = $this->calculateQiblaBearing($lat, $lng);

        return [
            'lokasi' => $lokasiLabel,
            'latitude' => round($lat, 5),
            'longitude' => round($lng, 5),
            'zona_waktu' => $tz,
            'label_zona' => $labelTz,
            'tanggal_masehi' => $now->translatedFormat('l, d F Y'),
            'tanggal_hijriah' => $data['hijriah'],
            'waktu_sekarang' => $now->format('H:i:s'),
            'arah_kiblat_derajat' => $qiblaDeg,
            'jadwal' => $data['jadwal'],
            'sumber' => $data['sumber'],
        ];
    }

    /**
     * Perhitungan waktu sholat astronomis standar Kemenag RI (Subuh -20°, Isya -18°, Ihtiyat +2 menit).
     */
    private function calculateAstronomicalTimes(float $lat, float $lng, Carbon $date, int $tzOffset): array
    {
        $dayOfYear = (int) $date->dayOfYear;
        $gamma = 2.0 * M_PI / 365.0 * ($dayOfYear - 1);

        // Equation of time (menit) & Solar declination (radian)
        $eqTime = 229.18 * (
            0.000075
            + 0.001868 * cos($gamma)
            - 0.032077 * sin($gamma)
            - 0.014615 * cos(2 * $gamma)
            - 0.040849 * sin(2 * $gamma)
        );

        $decl = 0.006918
            - 0.399912 * cos($gamma)
            + 0.070257 * sin($gamma)
            - 0.006758 * cos(2 * $gamma)
            + 0.000907 * sin(2 * $gamma)
            - 0.002697 * cos(3 * $gamma)
            + 0.00148 * sin(3 * $gamma);

        $latRad = deg2rad($lat);
        $noonHours = 12.0 + $tzOffset - ($lng / 15.0) - ($eqTime / 60.0);

        $hourAngle = function (float $altitudeDeg) use ($latRad, $decl): float {
            $altRad = deg2rad($altitudeDeg);
            $cosH = (sin($altRad) - sin($latRad) * sin($decl)) / (cos($latRad) * cos($decl));
            $cosH = max(-1.0, min(1.0, $cosH));

            return rad2deg(acos($cosH)) / 15.0;
        };

        // Sudut Ashar Syafi'i (panjang bayangan = tinggi benda + bayangan dzuhur)
        $asrAltRad = atan(1.0 / (1.0 + tan(abs($latRad - $decl))));
        $asrH = $hourAngle(rad2deg($asrAltRad));

        $fajrH = $hourAngle(-20.0);
        $sunriseH = $hourAngle(-0.833);
        $ishaH = $hourAngle(-18.0);

        $fmt = function (float $hours, int $ihtiyatMinutes = 2): string {
            $totalMin = (int) round($hours * 60) + $ihtiyatMinutes;
            $totalMin = (($totalMin % 1440) + 1440) % 1440;

            return sprintf('%02d:%02d', intdiv($totalMin, 60), $totalMin % 60);
        };

        $fajrHours = $noonHours - $fajrH;

        return [
            'Imsak' => $fmt($fajrHours, -8),
            'Subuh' => $fmt($fajrHours, 2),
            'Terbit' => $fmt($noonHours - $sunriseH, 0),
            'Dhuha' => $fmt($noonHours - $sunriseH, 20),
            'Dzuhur' => $fmt($noonHours, 3),
            'Ashar' => $fmt($noonHours + $asrH, 2),
            'Maghrib' => $fmt($noonHours + $sunriseH, 2),
            'Isya' => $fmt($noonHours + $ishaH, 2),
        ];
    }

    private function calculateQiblaBearing(float $lat, float $lng): float
    {
        $kaabaLat = deg2rad(21.422487);
        $kaabaLng = deg2rad(39.826206);
        $phi = deg2rad($lat);
        $dLambda = $kaabaLng - deg2rad($lng);

        $y = sin($dLambda);
        $x = cos($phi) * tan($kaabaLat) - sin($phi) * cos($dLambda);
        $bearing = fmod(rad2deg(atan2($y, $x)) + 360.0, 360.0);

        return round($bearing, 1);
    }

    private function approximateHijriDate(Carbon $date): string
    {
        $jd = gregoriantojd((int) $date->month, (int) $date->day, (int) $date->year);
        $l = $jd - 1948440 + 10632;
        $n = intdiv($l - 1, 10631);
        $l = $l - 10631 * $n + 354;
        $j = intdiv(10985 - $l, 5316) * intdiv(50 * $l, 17719) + intdiv($l, 5670) * intdiv(43 * $l, 15238);
        $l = $l - intdiv(30 - $j, 15) * intdiv(17719 * $j, 50) - intdiv($j, 16) * intdiv(15238 * $j, 43) + 29;
        $month = intdiv(24 * $l, 709);
        $day = $l - intdiv(709 * $month, 24);
        $year = 30 * $n + $j - 30;

        return sprintf('%d %s %d H', $day, $this->hijriMonthName($month, 'Hijriah'), $year);
    }

    private function hijriMonthName(int $month, string $fallback = 'Hijriah'): string
    {
        $bulan = [
            1 => 'Muharram', 2 => 'Safar', 3 => 'Rabiul Awal', 4 => 'Rabiul Akhir',
            5 => 'Jumadil Awal', 6 => 'Jumadil Akhir', 7 => 'Rajab', 8 => 'Sya\'ban',
            9 => 'Ramadhan', 10 => 'Syawal', 11 => 'Dzulqa\'dah', 12 => 'Dzulhijjah',
        ];

        return $bulan[$month] ?? ($fallback !== '' ? $fallback : 'Hijriah');
    }
}
