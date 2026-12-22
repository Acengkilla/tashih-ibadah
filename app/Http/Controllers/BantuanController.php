<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use App\Models\SupportMessage;
use App\Models\SupportTicket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BantuanController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        if ($request->filled('kode')) {
            $kode = strtoupper(trim((string) $request->query('kode')));
            $token = trim((string) $request->query('token', ''));
            $found = SupportTicket::where('kode_tiket', $kode)->first();
            $sessionCodes = (array) $request->session()->get('tiket_akses', []);

            if ($found && $found->canBeAccessedBy($request->user(), $token, $sessionCodes)) {
                return redirect()->route(
                    'bantuan.tiket',
                    $token !== '' ? ['kode' => $found->kode_tiket, 'token' => $token] : ['kode' => $found->kode_tiket]
                );
            }

            return redirect()->route('bantuan.index')
                ->withErrors(['kode' => 'Tiket tidak ditemukan atau memerlukan akun pemilik / token akses yang valid.']);
        }

        $faqs = Faq::where('aktif', true)->orderBy('urutan')->orderBy('id')->get();
        $kategoriTiket = SupportTicket::kategoriList();

        $tiketSaya = $request->user()
            ? SupportTicket::where('user_id', $request->user()->id)->latest()->get()
            : collect();

        return view('bantuan.index', compact('faqs', 'kategoriTiket', 'tiketSaya'));
    }

    public function buatTiket(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'nama_pengirim' => [$user ? 'nullable' : 'required', 'string', 'max:120'],
            'email_pengirim' => [$user ? 'nullable' : 'required', 'email', 'max:150'],
            'kategori' => ['required', 'string', 'in:'.implode(',', array_keys(SupportTicket::kategoriList()))],
            'prioritas' => ['nullable', 'in:normal,tinggi'],
            'subjek' => ['required', 'string', 'max:180'],
            'pesan' => ['required', 'string', 'max:3000'],
        ]);

        do {
            $kode = 'CS-'.now()->format('ym').'-'.strtoupper(Str::random(8));
        } while (SupportTicket::where('kode_tiket', $kode)->exists());

        $accessToken = Str::random(40);
        // Hanya pengguna terautentikasi yang dapat mengajukan prioritas tinggi; tamu default ke normal
        $prioritas = $user !== null ? ($validated['prioritas'] ?? 'normal') : 'normal';

        $tiket = SupportTicket::create([
            'kode_tiket' => $kode,
            'access_token' => $accessToken,
            'user_id' => $user?->id,
            'nama_pengirim' => $user?->name ?? (string) $validated['nama_pengirim'],
            'email_pengirim' => $user?->email ?? strtolower((string) $validated['email_pengirim']),
            'kategori' => $validated['kategori'],
            'subjek' => $validated['subjek'],
            'prioritas' => $prioritas,
            'status' => 'terbuka',
        ]);

        SupportMessage::create([
            'support_ticket_id' => $tiket->id,
            'user_id' => $user?->id,
            'pengirim_tipe' => 'pengguna',
            'pesan' => $validated['pesan'],
        ]);

        $request->session()->push('tiket_akses', $tiket->kode_tiket);

        $routeParams = $user !== null
            ? ['kode' => $tiket->kode_tiket]
            : ['kode' => $tiket->kode_tiket, 'token' => $accessToken];

        return redirect()->route('bantuan.tiket', $routeParams)
            ->with('sukses', 'Tiket bantuan '.$tiket->kode_tiket.' berhasil dikirim! Tim Customer Service kami akan segera merespons.');
    }

    public function lihatTiket(Request $request, string $kode): View
    {
        $tiket = SupportTicket::where('kode_tiket', strtoupper($kode))
            ->with(['messages.user', 'handler'])
            ->firstOrFail();

        $token = (string) $request->query('token', '');
        $sessionCodes = (array) $request->session()->get('tiket_akses', []);

        if (! $tiket->canBeAccessedBy($request->user(), $token, $sessionCodes)) {
            abort(403, 'Anda tidak memiliki akses untuk membuka tiket bantuan ini.');
        }

        $aksesTokenTamu = ($tiket->user_id === null) ? $tiket->access_token : null;

        return view('bantuan.show', compact('tiket', 'aksesTokenTamu'));
    }

    public function balasTiket(Request $request, string $kode): RedirectResponse
    {
        $tiket = SupportTicket::where('kode_tiket', strtoupper($kode))->firstOrFail();

        $token = (string) ($request->input('token') ?: $request->query('token', ''));
        $sessionCodes = (array) $request->session()->get('tiket_akses', []);

        if (! $tiket->canBeAccessedBy($request->user(), $token, $sessionCodes)) {
            abort(403, 'Anda tidak memiliki akses untuk membalas tiket bantuan ini.');
        }

        $validated = $request->validate([
            'pesan' => ['required', 'string', 'max:3000'],
        ]);

        SupportMessage::create([
            'support_ticket_id' => $tiket->id,
            'user_id' => $request->user()?->id,
            'pengirim_tipe' => 'pengguna',
            'pesan' => $validated['pesan'],
        ]);

        if ($tiket->status === 'selesai') {
            $tiket->update([
                'status' => 'terbuka',
                'closed_at' => null,
            ]);
        }

        return back()->with('sukses', 'Pesan balasan Anda berhasil dikirim ke Customer Service.');
    }
}
