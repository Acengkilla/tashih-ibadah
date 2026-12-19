<?php

namespace App\Http\Controllers;

use App\Models\PracticeSession;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\PrayerTimeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function loginForm(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            if ($request->user()?->isAdmin()) {
                return redirect()->intended(route('admin.dashboard'))
                    ->with('sukses', 'Selamat bertugas di Dashboard Customer Service, '.$request->user()->name.'.');
            }

            return redirect()->intended(route('profil.show'))
                ->with('sukses', 'Assalamu\'alaikum, '.$request->user()->name.'!');
        }

        return back()->withErrors([
            'email' => 'Email atau kata sandi tidak sesuai.',
        ])->onlyInput('email');
    }

    public function registerForm(): View
    {
        $daftarKota = array_keys(PrayerTimeService::cities());

        return view('auth.register', compact('daftarKota'));
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'kota_default' => ['required', 'string', 'max:80'],
            'password' => ['required', 'confirmed', Password::min(6)],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => strtolower($validated['email']),
            'role' => 'pengguna',
            'kota_default' => $validated['kota_default'],
            'target_harian' => 5,
            'password' => $validated['password'],
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('profil.show')
            ->with('sukses', 'Akun berhasil dibuat! Semua skor latihan sholat & tajwid Anda kini tersimpan otomatis secara tertulis.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('beranda');
    }

    public function profil(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $daftarKota = array_keys(PrayerTimeService::cities());

        $semuaSesi = $user->practiceSessions()->latest()->paginate(12);

        $totalLatihan = $user->practiceSessions()->count();
        $jumlahSholat = $user->practiceSessions()->where('tipe', 'sholat')->count();
        $jumlahTajwid = $user->practiceSessions()->where('tipe', 'tajwid')->count();
        $rataSholat = (int) round((float) $user->practiceSessions()->where('tipe', 'sholat')->avg('skor'));
        $rataTajwid = (int) round((float) $user->practiceSessions()->where('tipe', 'tajwid')->avg('skor'));

        $pembagi = ($jumlahSholat > 0 ? 1 : 0) + ($jumlahTajwid > 0 ? 1 : 0);
        $nilaiAkhir = $pembagi > 0
            ? (int) round((($jumlahSholat > 0 ? $rataSholat : 0) + ($jumlahTajwid > 0 ? $rataTajwid : 0)) / $pembagi)
            : 0;

        $predikatAkhir = $totalLatihan > 0
            ? PracticeSession::hitungPredikat($nilaiAkhir)
            : 'Belum Ada Latihan';

        $tiketSaya = SupportTicket::where('user_id', $user->id)->latest()->take(5)->get();

        return view('auth.profil', compact(
            'user',
            'daftarKota',
            'semuaSesi',
            'totalLatihan',
            'jumlahSholat',
            'jumlahTajwid',
            'rataSholat',
            'rataTajwid',
            'nilaiAkhir',
            'predikatAkhir',
            'tiketSaya'
        ));
    }

    public function updateProfil(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'kota_default' => ['required', 'string', 'max:80'],
            'target_harian' => ['required', 'integer', 'min:1', 'max:50'],
        ]);

        $user->update($validated);

        return back()->with('sukses', 'Pengaturan akun & kota jadwal sholat berhasil diperbarui.');
    }
}
