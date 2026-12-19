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
    public function index(Request $request): View
    {
        if ($request->filled('kode')) {
            $kode = strtoupper(trim((string) $request->query('kode')));
            $found = SupportTicket::where('kode_tiket', $kode)->first();
            if ($found) {
                return view('bantuan.show', [
                    'tiket' => $found->load(['messages.user', 'handler']),
                ]);
            }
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
            $kode = 'CS-'.now()->format('ym').'-'.strtoupper(Str::random(4));
        } while (SupportTicket::where('kode_tiket', $kode)->exists());

        $tiket = SupportTicket::create([
            'kode_tiket' => $kode,
            'user_id' => $user?->id,
            'nama_pengirim' => $user?->name ?? (string) $validated['nama_pengirim'],
            'email_pengirim' => $user?->email ?? strtolower((string) $validated['email_pengirim']),
            'kategori' => $validated['kategori'],
            'subjek' => $validated['subjek'],
            'prioritas' => $validated['prioritas'] ?? 'normal',
            'status' => 'terbuka',
        ]);

        SupportMessage::create([
            'support_ticket_id' => $tiket->id,
            'user_id' => $user?->id,
            'pengirim_tipe' => 'pengguna',
            'pesan' => $validated['pesan'],
        ]);

        return redirect()->route('bantuan.tiket', $tiket->kode_tiket)
            ->with('sukses', 'Tiket bantuan '.$tiket->kode_tiket.' berhasil dikirim! Tim Customer Service kami akan segera merespons.');
    }

    public function lihatTiket(string $kode): View
    {
        $tiket = SupportTicket::where('kode_tiket', strtoupper($kode))
            ->with(['messages.user', 'handler'])
            ->firstOrFail();

        return view('bantuan.show', compact('tiket'));
    }

    public function balasTiket(Request $request, string $kode): RedirectResponse
    {
        $tiket = SupportTicket::where('kode_tiket', strtoupper($kode))->firstOrFail();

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
