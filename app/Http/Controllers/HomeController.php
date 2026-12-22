<?php

namespace App\Http\Controllers;

use App\Models\PracticeSession;
use App\Policies\PracticeSessionPolicy;
use App\Services\PrayerTimeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(private readonly PrayerTimeService $prayerTimeService) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $guestToken = (string) $request->session()->get('tashih_guest_token', '');
        $baseQuery = PracticeSession::query()->visibleTo($user, $guestToken);

        $stats = (clone $baseQuery)
            ->selectRaw("COUNT(*) as total, AVG(CASE WHEN tipe = 'sholat' THEN skor END) as rata_sholat, AVG(CASE WHEN tipe = 'tajwid' THEN skor END) as rata_tajwid")
            ->first();

        $totalSesi = (int) ($stats->total ?? 0);
        $rataSholat = (int) round((float) ($stats->rata_sholat ?? 0));
        $rataTajwid = (int) round((float) ($stats->rata_tajwid ?? 0));
        $riwayatTerbaru = (clone $baseQuery)->with('user')->latest()->take(5)->get();

        $kotaJadwal = $user?->kota_default ?: 'Bogor';
        $jadwalHariIni = $this->prayerTimeService->getScheduleByCity($kotaJadwal);

        $aiStatus = $this->resolveAiModeLabel();

        $suratPilihan = [
            ['nomor' => 1, 'nama' => 'الفاتحة', 'latin' => 'Al-Fatihah', 'arti' => 'Pembukaan', 'ayat' => 7],
            ['nomor' => 112, 'nama' => 'الإخلاص', 'latin' => 'Al-Ikhlas', 'arti' => 'Ikhlas', 'ayat' => 4],
            ['nomor' => 113, 'nama' => 'الفلق', 'latin' => 'Al-Falaq', 'arti' => 'Subuh', 'ayat' => 5],
            ['nomor' => 114, 'nama' => 'الناس', 'latin' => 'An-Nas', 'arti' => 'Manusia', 'ayat' => 6],
            ['nomor' => 109, 'nama' => 'الكافرون', 'latin' => 'Al-Kafirun', 'arti' => 'Orang-Orang Kafir', 'ayat' => 6],
            ['nomor' => 110, 'nama' => 'النصر', 'latin' => 'An-Nashr', 'arti' => 'Pertolongan', 'ayat' => 3],
        ];

        return view('beranda', compact(
            'totalSesi',
            'rataSholat',
            'rataTajwid',
            'riwayatTerbaru',
            'jadwalHariIni',
            'aiStatus',
            'suratPilihan'
        ));
    }

    public function riwayat(Request $request): View
    {
        $tipe = $request->query('tipe');
        $user = $request->user();
        $guestToken = (string) $request->session()->get('tashih_guest_token', '');

        $baseQuery = PracticeSession::query()->visibleTo($user, $guestToken);

        $query = (clone $baseQuery)->latest();
        if (in_array($tipe, ['sholat', 'tajwid'], true)) {
            $query->where('tipe', $tipe);
        }

        $sesiList = $query->paginate(15)->withQueryString();

        $stats = (clone $baseQuery)
            ->selectRaw("
                COUNT(*) as total,
                SUM(CASE WHEN tipe = 'sholat' THEN 1 ELSE 0 END) as sholat_count,
                SUM(CASE WHEN tipe = 'tajwid' THEN 1 ELSE 0 END) as tajwid_count,
                AVG(CASE WHEN tipe = 'sholat' THEN skor END) as rata_sholat,
                AVG(CASE WHEN tipe = 'tajwid' THEN skor END) as rata_tajwid
            ")
            ->first();

        $ringkasan = [
            'total' => (int) ($stats->total ?? 0),
            'sholat_count' => (int) ($stats->sholat_count ?? 0),
            'tajwid_count' => (int) ($stats->tajwid_count ?? 0),
            'rata_sholat' => (int) round((float) ($stats->rata_sholat ?? 0)),
            'rata_tajwid' => (int) round((float) ($stats->rata_tajwid ?? 0)),
        ];

        return view('riwayat', compact('sesiList', 'ringkasan', 'tipe'));
    }

    public function hapusRiwayat(Request $request, PracticeSession $session): RedirectResponse
    {
        $user = $request->user();
        $guestToken = (string) $request->session()->get('tashih_guest_token', '');
        $policy = new PracticeSessionPolicy;

        if (! $policy->delete($user, $session, $guestToken)) {
            abort(403, 'Anda tidak memiliki izin untuk menghapus catatan latihan ini.');
        }

        $session->delete();

        return back()->with('sukses', 'Catatan latihan berhasil dihapus.');
    }

    private function resolveAiModeLabel(): string
    {
        if (trim((string) config('tashih.gemini.api_key')) !== '') {
            return 'Gemini Audio AI (Free Tier Aktif)';
        }
        if (trim((string) config('tashih.groq.api_key')) !== '') {
            return 'Groq Whisper AI (Free Tier Aktif)';
        }

        return 'Web Speech Arab + Mesin Tajwid Lokal (Rp 0)';
    }
}
