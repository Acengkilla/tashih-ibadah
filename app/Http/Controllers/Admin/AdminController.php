<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\Mosque;
use App\Models\PracticeSession;
use App\Models\SupportMessage;
use App\Models\SupportTicket;
use App\Models\TajwidMaterial;
use App\Models\User;
use App\Services\PrayerTimeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function dashboard(): View
    {
        $stats = [
            'tiket_terbuka' => SupportTicket::where('status', 'terbuka')->count(),
            'tiket_diproses' => SupportTicket::where('status', 'diproses')->count(),
            'tiket_selesai' => SupportTicket::where('status', 'selesai')->count(),
            'masjid_pending' => Mosque::where('terverifikasi', false)->count(),
            'total_pengguna' => User::where('role', 'pengguna')->count(),
            'total_latihan' => PracticeSession::count(),
            'total_faq' => Faq::count(),
            'total_masjid' => Mosque::where('terverifikasi', true)->count(),
        ];

        $tiketAntrean = SupportTicket::with('handler')
            ->orderByRaw("CASE status WHEN 'terbuka' THEN 1 WHEN 'diproses' THEN 2 ELSE 3 END")
            ->orderByRaw("CASE prioritas WHEN 'tinggi' THEN 1 ELSE 2 END")
            ->latest()
            ->take(8)
            ->get();

        $usulanMasjid = Mosque::where('terverifikasi', false)->latest()->take(6)->get();

        return view('admin.dashboard', compact('stats', 'tiketAntrean', 'usulanMasjid'));
    }

    // ── 1. Helpdesk & Tiket Bantuan Customer Service ─────────────

    public function tiket(Request $request): View
    {
        $query = SupportTicket::with(['user', 'handler'])->withCount('messages');

        if (in_array($request->query('status'), ['terbuka', 'diproses', 'selesai'], true)) {
            $query->where('status', $request->query('status'));
        }
        if ($request->filled('kategori') && array_key_exists((string) $request->query('kategori'), SupportTicket::kategoriList())) {
            $query->where('kategori', $request->query('kategori'));
        }
        if (in_array($request->query('prioritas'), ['normal', 'tinggi'], true)) {
            $query->where('prioritas', $request->query('prioritas'));
        }

        $tiketList = $query
            ->orderByRaw("CASE status WHEN 'terbuka' THEN 1 WHEN 'diproses' THEN 2 ELSE 3 END")
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $kategoriList = SupportTicket::kategoriList();

        return view('admin.tiket', compact('tiketList', 'kategoriList'));
    }

    public function lihatTiket(SupportTicket $ticket): View
    {
        $ticket->load(['messages.user', 'user', 'handler']);

        $logLatihanUser = $ticket->user_id
            ? PracticeSession::where('user_id', $ticket->user_id)->latest()->take(5)->get()
            : collect();

        return view('admin.tiket_show', [
            'tiket' => $ticket,
            'logLatihanUser' => $logLatihanUser,
        ]);
    }

    public function balasTiket(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $validated = $request->validate([
            'pesan' => ['required', 'string', 'max:3000'],
            'status_baru' => ['required', 'in:diproses,selesai,terbuka'],
        ]);

        SupportMessage::create([
            'support_ticket_id' => $ticket->id,
            'user_id' => $request->user()?->id,
            'pengirim_tipe' => 'cs',
            'pesan' => $validated['pesan'],
        ]);

        $ticket->update([
            'status' => $validated['status_baru'],
            'handled_by' => $request->user()?->id,
            'closed_at' => $validated['status_baru'] === 'selesai' ? now() : null,
        ]);

        return back()->with('sukses', 'Balasan Customer Service terkirim & status tiket diperbarui.');
    }

    public function ubahStatusTiket(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:terbuka,diproses,selesai'],
        ]);

        $ticket->update([
            'status' => $validated['status'],
            'handled_by' => $request->user()?->id,
            'closed_at' => $validated['status'] === 'selesai' ? now() : null,
        ]);

        return back()->with('sukses', 'Status tiket '.$ticket->kode_tiket.' diubah menjadi '.$validated['status'].'.');
    }

    // ── 2. Pusat FAQ Bantuan Mandiri ─────────────────────────────

    public function faq(): View
    {
        $faqList = Faq::orderBy('urutan')->orderBy('id')->get();

        return view('admin.faq', compact('faqList'));
    }

    public function simpanFaq(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kategori' => ['required', 'string', 'max:60'],
            'pertanyaan' => ['required', 'string', 'max:255'],
            'jawaban' => ['required', 'string', 'max:2000'],
            'urutan' => ['nullable', 'integer', 'min:1', 'max:999'],
        ]);

        Faq::create([
            'kategori' => $validated['kategori'],
            'pertanyaan' => $validated['pertanyaan'],
            'jawaban' => $validated['jawaban'],
            'urutan' => (int) ($validated['urutan'] ?? 10),
            'aktif' => true,
        ]);

        return back()->with('sukses', 'Artikel FAQ baru berhasil diterbitkan di Pusat Bantuan.');
    }

    public function hapusFaq(Faq $faq): RedirectResponse
    {
        $faq->delete();

        return back()->with('sukses', 'Artikel FAQ berhasil dihapus.');
    }

    // ── 3. Moderasi & Data Masjid Publik ─────────────────────────

    public function masjid(): View
    {
        $masjidList = Mosque::orderBy('terverifikasi')->orderBy('kota')->orderBy('nama')->get();

        return view('admin.masjid', compact('masjidList'));
    }

    public function simpanMasjid(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'kota' => ['required', 'string', 'max:80'],
            'alamat' => ['required', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'fasilitas' => ['nullable', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ]);

        Mosque::create($validated + ['terverifikasi' => true]);

        return back()->with('sukses', 'Data masjid berhasil ditambahkan ke peta publik.');
    }

    public function verifikasiMasjid(Mosque $mosque): RedirectResponse
    {
        $mosque->update([
            'terverifikasi' => true,
            'keterangan' => 'Telah diverifikasi oleh tim Customer Service.',
        ]);

        return back()->with('sukses', 'Usulan masjid "'.$mosque->nama.'" telah disetujui dan tampil di peta publik.');
    }

    public function hapusMasjid(Mosque $mosque): RedirectResponse
    {
        $mosque->delete();

        return back()->with('sukses', 'Data masjid berhasil dihapus.');
    }

    // ── 4. Dukungan Akun Pengguna Publik ─────────────────────────

    public function pengguna(Request $request): View
    {
        $query = User::withCount(['practiceSessions', 'supportTickets'])
            ->withAvg('practiceSessions as rata_skor', 'skor')
            ->latest();

        if ($request->filled('q')) {
            $q = trim((string) $request->query('q'));
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%");
            });
        }

        $users = $query->paginate(20)->withQueryString();

        return view('admin.pengguna', compact('users'));
    }

    public function simpanPengguna(Request $request): RedirectResponse
    {
        $daftarKota = array_keys(PrayerTimeService::cities());

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'role' => ['required', 'in:admin,pengguna'],
            'kota_default' => ['required', 'string', Rule::in($daftarKota)],
            'password' => ['required', 'string', Password::min(8)->letters()->numbers()],
        ]);

        $newUser = User::create([
            'name' => $validated['name'],
            'email' => strtolower($validated['email']),
            'role' => $validated['role'],
            'kota_default' => $validated['kota_default'],
            'target_harian' => 5,
            'password' => $validated['password'],
        ]);

        Log::info('Admin membuat akun pengguna baru', [
            'actor_id' => $request->user()?->id,
            'target_user_id' => $newUser->id,
            'role' => $newUser->role,
        ]);

        return back()->with('sukses', 'Akun baru berhasil dibuat.');
    }

    public function ubahRolePengguna(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'in:admin,pengguna'],
        ]);

        if ($user->id === $request->user()?->id && $validated['role'] !== 'admin') {
            return back()->with('galat', 'Anda tidak dapat menurunkan akses CS akun Anda sendiri.');
        }

        $oldRole = $user->role;
        $user->update(['role' => $validated['role']]);

        Log::info('Admin mengubah role pengguna', [
            'actor_id' => $request->user()?->id,
            'target_user_id' => $user->id,
            'old_role' => $oldRole,
            'new_role' => $validated['role'],
        ]);

        return back()->with('sukses', 'Peran akun '.$user->name.' diperbarui.');
    }

    public function resetPasswordPengguna(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'password_baru' => ['required', 'string', Password::min(8)->letters()->numbers()],
        ]);

        $user->update(['password' => $validated['password_baru']]);

        Log::info('Admin mereset kata sandi pengguna', [
            'actor_id' => $request->user()?->id,
            'target_user_id' => $user->id,
        ]);

        return back()->with('sukses', 'Kata sandi akun '.$user->email.' berhasil direset oleh Customer Service.');
    }

    public function hapusPengguna(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()?->id) {
            return back()->with('galat', 'Tidak dapat menghapus akun yang sedang aktif login.');
        }

        $deletedId = $user->id;
        $deletedEmail = $user->email;

        DB::transaction(function () use ($user) {
            $user->practiceSessions()->delete();
            $user->delete();
        });

        Log::info('Admin menghapus akun pengguna beserta riwayat latihannya', [
            'actor_id' => $request->user()?->id,
            'deleted_user_id' => $deletedId,
            'deleted_email' => $deletedEmail,
        ]);

        return back()->with('sukses', 'Akun pengguna berhasil dihapus.');
    }

    // ── 5. Konten Panduan Tajwid Publik ──────────────────────────

    public function materi(): View
    {
        $materiList = TajwidMaterial::orderBy('urutan')->orderBy('id')->get();

        return view('admin.materi', compact('materiList'));
    }

    public function simpanMateri(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_hukum' => ['required', 'string', 'max:100'],
            'kategori' => ['required', 'string', 'max:80'],
            'huruf_arab' => ['nullable', 'string', 'max:120'],
            'contoh_arab' => ['required', 'string', 'max:255'],
            'contoh_surat' => ['nullable', 'string', 'max:100'],
            'penjelasan' => ['required', 'string', 'max:1500'],
            'warna_hex' => ['nullable', 'string', 'max:16'],
            'urutan' => ['nullable', 'integer', 'min:1', 'max:999'],
        ]);

        TajwidMaterial::create([
            'nama_hukum' => $validated['nama_hukum'],
            'kategori' => $validated['kategori'],
            'huruf_arab' => $validated['huruf_arab'] ?? null,
            'contoh_arab' => $validated['contoh_arab'],
            'contoh_surat' => $validated['contoh_surat'] ?? null,
            'penjelasan' => $validated['penjelasan'],
            'warna_hex' => $validated['warna_hex'] ?: '#165B46',
            'urutan' => (int) ($validated['urutan'] ?? 10),
            'aktif' => true,
        ]);

        return back()->with('sukses', 'Konten panduan tajwid publik berhasil ditambahkan.');
    }

    public function hapusMateri(TajwidMaterial $materi): RedirectResponse
    {
        $materi->delete();

        return back()->with('sukses', 'Konten panduan tajwid berhasil dihapus.');
    }
}
