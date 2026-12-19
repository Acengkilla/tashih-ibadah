@extends('layouts.app')

@section('title', 'Akun & Catatan Nilai Latihan — Tashih Ibadah')

@push('styles')
<style>
    .rapor-banner {
        background: linear-gradient(135deg, var(--emerald-950), var(--emerald-800));
        color: #FFFFFF;
        border-radius: 22px;
        padding: 30px 32px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        flex-wrap: wrap;
        margin-bottom: 22px;
    }

    .grade-pill {
        background: rgba(201, 162, 85, 0.2);
        border: 1px solid rgba(201, 162, 85, 0.5);
        border-radius: 18px;
        padding: 16px 24px;
        text-align: center;
        min-width: 195px;
    }

    .table-wrap { width: 100%; overflow-x: auto; }

    .rapor-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.9rem;
    }

    .rapor-table th {
        text-align: left;
        padding: 12px 14px;
        background: var(--bg-ivory);
        color: var(--ink-500);
        font-size: 0.78rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        border-bottom: 1px solid var(--border-soft);
    }

    .rapor-table td {
        padding: 14px;
        border-bottom: 1px solid var(--border-soft);
        vertical-align: top;
    }

    @media print {
        .navbar, footer, .no-print { display: none !important; }
        body { background: #FFFFFF; }
        .card { box-shadow: none; border-color: #CCC; }
    }
</style>
@endpush

@section('content')
    @if(session('sukses'))
        <div class="card no-print" style="padding:13px 18px; margin-bottom:16px; background:var(--success-bg); color:var(--success); border-color:#B7E1C7; font-weight:600; font-size:0.9rem;">
            {{ session('sukses') }}
        </div>
    @endif

    <div class="rapor-banner">
        <div>
            <span class="badge badge-gold" style="margin-bottom:8px;">
                {{ $user->isAdmin() ? 'Tim Customer Service' : 'Akun Pengguna & Rekap Nilai Pribadi' }}
            </span>
            <h1 style="font-size:1.85rem; margin-bottom:4px;">{{ $user->name }}</h1>
            <p style="color:rgba(255,255,255,0.8); font-size:0.9rem;">
                {{ $user->email }} &bull; Kota Jadwal Sholat: <strong>{{ $user->kota_default }}</strong> &bull; Total {{ $totalLatihan }} sesi latihan tercatat
            </p>
        </div>

        <div class="grade-pill">
            <div style="font-size:0.75rem; color:var(--gold-500); text-transform:uppercase; letter-spacing:0.06em;">Rata-rata Skor Anda</div>
            <div style="font-size:2.1rem; font-weight:700; line-height:1.2;">{{ $nilaiAkhir }}</div>
            <div style="font-size:0.84rem; font-weight:600; color:#FDE68A;">{{ $predikatAkhir }}</div>
        </div>
    </div>

    <div class="grid-3" style="margin-bottom:24px;">
        <div class="card">
            <div style="font-size:0.82rem; color:var(--ink-500);">Skor Rata-rata Gerakan Sholat</div>
            <div style="font-size:1.75rem; font-weight:700; color:var(--emerald-900); margin:4px 0;">{{ $rataSholat }} / 100</div>
            <div style="font-size:0.8rem; color:var(--ink-500);">{{ $jumlahSholat }} sesi kamera tercatat</div>
        </div>
        <div class="card">
            <div style="font-size:0.82rem; color:var(--ink-500);">Skor Rata-rata Bacaan Tajwid</div>
            <div style="font-size:1.75rem; font-weight:700; color:var(--emerald-900); margin:4px 0;">{{ $rataTajwid }} / 100</div>
            <div style="font-size:0.8rem; color:var(--ink-500);">{{ $jumlahTajwid }} sesi mikrofon tercatat</div>
        </div>
        <div class="card no-print" style="display:flex; flex-direction:column; justify-content:space-between; gap:10px;">
            <div style="font-size:0.85rem; font-weight:600; color:var(--emerald-900);">Menu Cepat</div>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <button type="button" onclick="window.print()" class="btn btn-outline btn-sm">Cetak Rekap Nilai</button>
                @if($user->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="btn btn-primary btn-sm">Dashboard CS &rarr;</a>
                @else
                    <a href="{{ route('bantuan.index') }}" class="btn btn-outline btn-sm">Hubungi CS</a>
                    <a href="{{ route('sholat.index') }}" class="btn btn-primary btn-sm">Latih Sholat</a>
                @endif
            </div>
        </div>
    </div>

    <!-- Tabel Catatan Nilai Latihan Tertulis -->
    <div class="card" style="margin-bottom:24px;">
        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:14px; flex-wrap:wrap; gap:10px;">
            <h2 style="font-size:1.18rem; color:var(--emerald-900);">Catatan Nilai Latihan Tertulis</h2>
            <span class="badge badge-sand">{{ $totalLatihan }} Sesi Tersimpan</span>
        </div>

        @if($semuaSesi->isEmpty())
            <p style="color:var(--ink-500); font-size:0.92rem; padding:18px 0;">
                Belum ada catatan latihan di akun Anda. Mulai latihan di menu <strong>Kamera Sholat</strong> atau <strong>Mic Tajwid</strong> untuk menyimpan skor perkembangan Anda secara otomatis.
            </p>
        @else
            <div class="table-wrap">
                <table class="rapor-table">
                    <thead>
                        <tr>
                            <th>Waktu Latihan</th>
                            <th>Fitur</th>
                            <th>Gerakan / Ayat yang Dilatih</th>
                            <th>Evaluasi Sistem</th>
                            <th>Nilai Tertulis</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($semuaSesi as $s)
                            <tr>
                                <td style="white-space:nowrap; color:var(--ink-500); font-size:0.83rem;">
                                    {{ $s->created_at->format('d M Y') }}<br>
                                    <span>{{ $s->created_at->format('H:i') }}</span>
                                </td>
                                <td>
                                    <span class="badge {{ $s->tipe === 'sholat' ? 'badge-emerald' : 'badge-gold' }}">
                                        {{ $s->tipe === 'sholat' ? 'Kamera Sholat' : 'Mic Tajwid' }}
                                    </span>
                                </td>
                                <td>
                                    <strong style="color:var(--emerald-900);">{{ $s->judul }}</strong>
                                    @if($s->durasi_detik > 0)
                                        <div style="font-size:0.78rem; color:var(--ink-400);">Durasi {{ $s->durasi_detik }} detik</div>
                                    @endif
                                </td>
                                <td style="font-size:0.85rem; color:var(--ink-700); max-width:380px;">
                                    {{ $s->ringkasan ?: 'Latihan selesai.' }}
                                </td>
                                <td style="white-space:nowrap;">
                                    <div style="font-size:1.15rem; font-weight:700; color:var(--emerald-900);">{{ $s->skor }} / 100</div>
                                    <span style="font-size:0.78rem; color:var(--gold-700); font-weight:600;">{{ $s->predikat }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="margin-top:16px;" class="no-print">
                {{ $semuaSesi->links() }}
            </div>
        @endif
    </div>

    <!-- Tiket Bantuan CS Milik Akun -->
    <div class="card no-print" style="margin-bottom:24px;">
        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:12px;">
            <h3 style="font-size:1.08rem; color:var(--emerald-900);">Riwayat Tiket Bantuan Customer Service</h3>
            <a href="{{ route('bantuan.index') }}" class="btn btn-outline btn-sm">+ Buat Tiket Bantuan</a>
        </div>

        @if($tiketSaya->isEmpty())
            <p style="font-size:0.88rem; color:var(--ink-500);">Belum ada tiket laporan kendala. Jika kamera, mikrofon, atau fitur lain terkendala, hubungi Customer Service kami.</p>
        @else
            <div style="display:flex; flex-direction:column; gap:8px;">
                @foreach($tiketSaya as $tk)
                    <a href="{{ route('bantuan.tiket', $tk->kode_tiket) }}" style="display:flex; align-items:center; justify-content:space-between; padding:11px 14px; border-radius:var(--radius-sm); background:var(--bg-ivory); border:1px solid var(--border-soft);">
                        <div>
                            <strong style="color:var(--emerald-900); font-size:0.92rem;">[{{ $tk->kode_tiket }}] {{ $tk->subjek }}</strong>
                            <span style="font-size:0.8rem; color:var(--ink-500); margin-left:8px;">{{ $tk->labelKategori() }} &bull; {{ $tk->created_at->diffForHumans() }}</span>
                        </div>
                        <span class="badge {{ $tk->status === 'selesai' ? 'badge-success' : ($tk->status === 'diproses' ? 'badge-gold' : 'badge-warning') }}">
                            {{ ucfirst($tk->status) }}
                        </span>
                    </a>
                @endforeach
            </div>
        @endif
    </div>

    <div class="card no-print">
        <h3 style="font-size:1.08rem; color:var(--emerald-900); margin-bottom:14px;">Pengaturan Profil &amp; Kota Jadwal Sholat</h3>
        <form action="{{ route('profil.update') }}" method="POST" style="display:grid; grid-template-columns: 1.2fr 1fr 0.7fr auto; gap:12px; align-items:end;">
            @csrf
            @method('PUT')
            <div>
                <label style="display:block; font-size:0.8rem; font-weight:600; color:var(--ink-500); margin-bottom:5px;">Nama Lengkap</label>
                <input type="text" name="name" value="{{ $user->name }}" class="input" required>
            </div>
            <div>
                <label style="display:block; font-size:0.8rem; font-weight:600; color:var(--ink-500); margin-bottom:5px;">Kota Default Waktu Sholat</label>
                <select name="kota_default" class="select">
                    @foreach($daftarKota as $kota)
                        <option value="{{ $kota }}" {{ $user->kota_default === $kota ? 'selected' : '' }}>{{ $kota }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label style="display:block; font-size:0.8rem; font-weight:600; color:var(--ink-500); margin-bottom:5px;">Target Latihan/Hari</label>
                <input type="number" name="target_harian" value="{{ $user->target_harian }}" min="1" max="50" class="input" required>
            </div>
            <button type="submit" class="btn btn-primary">Simpan</button>
        </form>
    </div>
@endsection
