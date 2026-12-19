@extends('layouts.app')

@section('title', 'Dashboard Customer Service — Tashih Ibadah')

@section('content')
    @include('admin._nav')

    <div style="display:grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap:14px; margin-bottom:22px;">
        <div class="card" style="padding:18px 20px;">
            <div style="font-size:0.8rem; color:var(--ink-500);">Tiket Menunggu Respons</div>
            <div style="font-size:1.8rem; font-weight:700; color:{{ $stats['tiket_terbuka'] > 0 ? 'var(--warning)' : 'var(--emerald-900)' }};">{{ $stats['tiket_terbuka'] }}</div>
            <div style="font-size:0.77rem; color:var(--ink-400);">{{ $stats['tiket_diproses'] }} sedang diproses</div>
        </div>
        <div class="card" style="padding:18px 20px;">
            <div style="font-size:0.8rem; color:var(--ink-500);">Tiket Selesai Ditangani</div>
            <div style="font-size:1.8rem; font-weight:700; color:var(--success);">{{ $stats['tiket_selesai'] }}</div>
            <div style="font-size:0.77rem; color:var(--ink-400);">{{ $stats['total_faq'] }} artikel FAQ aktif</div>
        </div>
        <div class="card" style="padding:18px 20px;">
            <div style="font-size:0.8rem; color:var(--ink-500);">Usulan Masjid Publik</div>
            <div style="font-size:1.8rem; font-weight:700; color:var(--emerald-900);">{{ $stats['masjid_pending'] }}</div>
            <div style="font-size:0.77rem; color:var(--ink-400);">{{ $stats['total_masjid'] }} masjid terverifikasi di peta</div>
        </div>
        <div class="card" style="padding:18px 20px;">
            <div style="font-size:0.8rem; color:var(--ink-500);">Pengguna Publik &amp; Latihan</div>
            <div style="font-size:1.55rem; font-weight:700; color:var(--emerald-900);">{{ $stats['total_pengguna'] }} Akun</div>
            <div style="font-size:0.77rem; color:var(--ink-400);">{{ $stats['total_latihan'] }} sesi latihan tersimpan</div>
        </div>
    </div>

    <div class="grid-2" style="align-items:start; grid-template-columns: 1.25fr 0.95fr;">
        <!-- Antrean Tiket Bantuan Masuk -->
        <div class="card">
            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:14px;">
                <h2 style="font-size:1.08rem; color:var(--emerald-900);">Antrean Tiket Bantuan Pengguna</h2>
                <a href="{{ route('admin.tiket') }}" class="btn btn-primary btn-sm">Semua Tiket &rarr;</a>
            </div>

            @forelse($tiketAntrean as $tk)
                <a href="{{ route('admin.tiket.show', $tk) }}" style="display:flex; align-items:center; justify-content:space-between; gap:12px; padding:12px 0; {{ !$loop->last ? 'border-bottom:1px solid var(--border-soft);' : '' }}">
                    <div>
                        <div style="display:flex; align-items:center; gap:6px; margin-bottom:3px; flex-wrap:wrap;">
                            <span style="font-size:0.76rem; font-weight:700; color:var(--gold-700);">{{ $tk->kode_tiket }}</span>
                            <span class="badge badge-sand" style="font-size:0.72rem; padding:2px 8px;">{{ $tk->labelKategori() }}</span>
                            @if($tk->prioritas === 'tinggi')
                                <span class="badge badge-warning" style="font-size:0.72rem; padding:2px 8px;">Prioritas Tinggi</span>
                            @endif
                        </div>
                        <div style="font-weight:700; font-size:0.93rem; color:var(--emerald-900);">{{ $tk->subjek }}</div>
                        <div style="font-size:0.78rem; color:var(--ink-500);">
                            {{ $tk->nama_pengirim }} ({{ $tk->email_pengirim }}) &bull; {{ $tk->created_at->diffForHumans() }}
                        </div>
                    </div>
                    <span class="badge {{ $tk->status === 'selesai' ? 'badge-success' : ($tk->status === 'diproses' ? 'badge-gold' : 'badge-warning') }}">
                        {{ ucfirst($tk->status) }}
                    </span>
                </a>
            @empty
                <p style="font-size:0.9rem; color:var(--ink-500);">Tidak ada tiket bantuan dalam antrean.</p>
            @endforelse
        </div>

        <!-- Moderasi Usulan Masjid dari Pengguna Publik -->
        <div class="card">
            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:14px;">
                <h2 style="font-size:1.08rem; color:var(--emerald-900);">Usulan Masjid dari Publik</h2>
                <a href="{{ route('admin.masjid') }}" class="btn btn-outline btn-sm">Kelola Masjid</a>
            </div>

            @forelse($usulanMasjid as $ms)
                <div style="padding:12px 0; {{ !$loop->last ? 'border-bottom:1px solid var(--border-soft);' : '' }}">
                    <div style="font-weight:700; color:var(--emerald-900); font-size:0.94rem;">{{ $ms->nama }} ({{ $ms->kota }})</div>
                    <div style="font-size:0.82rem; color:var(--ink-500); margin-bottom:8px;">{{ $ms->alamat }}</div>
                    <div style="display:flex; gap:8px;">
                        <form action="{{ route('admin.masjid.verifikasi', $ms) }}" method="POST">
                            @csrf
                            @method('PUT')
                            <button type="submit" class="btn btn-primary btn-sm">Setujui &amp; Terbitkan</button>
                        </form>
                        <form action="{{ route('admin.masjid.destroy', $ms) }}" method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline btn-sm" style="color:var(--danger);">Tolak</button>
                        </form>
                    </div>
                </div>
            @empty
                <p style="font-size:0.88rem; color:var(--ink-500);">Belum ada usulan lokasi masjid baru yang menunggu verifikasi CS.</p>
            @endforelse
        </div>
    </div>
@endsection
