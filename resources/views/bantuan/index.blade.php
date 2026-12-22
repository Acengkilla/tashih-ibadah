@extends('layouts.app')

@section('title', 'Pusat Bantuan & Customer Service — Tashih Ibadah')

@push('styles')
<style>
    .help-grid {
        display: grid;
        grid-template-columns: 1.05fr 1.15fr;
        gap: 22px;
        align-items: start;
    }

    details.faq-item {
        background: var(--bg-surface);
        border: 1px solid var(--border-soft);
        border-radius: var(--radius-md);
        padding: 15px 18px;
        margin-bottom: 10px;
    }

    details.faq-item summary {
        font-weight: 700;
        color: var(--emerald-900);
        cursor: pointer;
        list-style: none;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        font-size: 0.94rem;
    }

    details.faq-item p {
        margin-top: 10px;
        padding-top: 10px;
        border-top: 1px dashed var(--border-soft);
        font-size: 0.89rem;
        color: var(--ink-700);
    }

    @media (max-width: 960px) {
        .help-grid { grid-template-columns: 1fr; }
    }
</style>
@endpush

@section('content')
    <div style="display:flex; align-items:flex-end; justify-content:space-between; gap:16px; margin-bottom:22px; flex-wrap:wrap;">
        <div>
            <span class="badge badge-gold" style="margin-bottom:8px;">Layanan Pengguna &amp; Customer Service</span>
            <h1 style="font-size:1.85rem; color:var(--emerald-900);">Pusat Bantuan Tashih Ibadah</h1>
            <p style="color:var(--ink-500); font-size:0.92rem;">Mengalami kendala izin kamera, mikrofon, lokasi masjid, atau akun? Temukan panduan cepat atau hubungi tim Customer Service kami.</p>
        </div>

        <form action="{{ route('bantuan.index') }}" method="GET" style="display:flex; gap:8px; flex-wrap:wrap;">
            <input type="text" name="kode" class="input" placeholder="Kode Tiket (mis. CS-2612-XXXXXXXX)" style="min-width:210px;" required>
            @guest
                <input type="text" name="token" class="input" placeholder="Token Akses Tamu" style="min-width:170px;">
            @endguest
            <button type="submit" class="btn btn-outline btn-sm">Cek Tiket</button>
        </form>
    </div>

    <div class="help-grid">
        <!-- Kolom Kiri: Form Hubungi Customer Service -->
        <div class="card card-arch">
            <h2 style="font-size:1.15rem; color:var(--emerald-900); margin-bottom:4px;">Hubungi Customer Service</h2>
            <p style="font-size:0.86rem; color:var(--ink-500); margin-bottom:16px;">Kirim laporan kendala teknis, pertanyaan akun, atau masukan pengembangan fitur.</p>

            @if($errors->any())
                <div style="background:var(--danger-bg); color:var(--danger); padding:10px 14px; border-radius:var(--radius-sm); font-size:0.85rem; margin-bottom:14px;">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('bantuan.store') }}" method="POST" style="display:flex; flex-direction:column; gap:13px;">
                @csrf
                @guest
                    <div class="grid-2" style="gap:10px;">
                        <div>
                            <label style="display:block; font-size:0.8rem; font-weight:600; color:var(--ink-700); margin-bottom:4px;">Nama Anda</label>
                            <input type="text" name="nama_pengirim" value="{{ old('nama_pengirim') }}" class="input" placeholder="Nama lengkap" required>
                        </div>
                        <div>
                            <label style="display:block; font-size:0.8rem; font-weight:600; color:var(--ink-700); margin-bottom:4px;">Email Aktif</label>
                            <input type="email" name="email_pengirim" value="{{ old('email_pengirim') }}" class="input" placeholder="nama@email.com" required>
                        </div>
                    </div>
                @else
                    <div style="background:var(--emerald-50); border:1px solid var(--emerald-100); border-radius:var(--radius-sm); padding:10px 14px; font-size:0.84rem; color:var(--emerald-900);">
                        Mengirim sebagai akun: <strong>{{ auth()->user()->name }}</strong> ({{ auth()->user()->email }})
                    </div>
                @endguest

                <div class="grid-2" style="gap:10px;">
                    <div>
                        <label style="display:block; font-size:0.8rem; font-weight:600; color:var(--ink-700); margin-bottom:4px;">Kategori Bantuan</label>
                        <select name="kategori" class="select" required>
                            @foreach($kategoriTiket as $k => $label)
                                <option value="{{ $k }}" {{ old('kategori') === $k ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label style="display:block; font-size:0.8rem; font-weight:600; color:var(--ink-700); margin-bottom:4px;">Prioritas</label>
                        <select name="prioritas" class="select">
                            <option value="normal">Normal</option>
                            <option value="tinggi">Tinggi (Fitur Tidak Jalan)</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label style="display:block; font-size:0.8rem; font-weight:600; color:var(--ink-700); margin-bottom:4px;">Subjek / Judul Kendala</label>
                    <input type="text" name="subjek" value="{{ old('subjek') }}" class="input" placeholder="Contoh: Kamera tidak mendeteksi gerakan saat sujud" required>
                </div>

                <div>
                    <label style="display:block; font-size:0.8rem; font-weight:600; color:var(--ink-700); margin-bottom:4px;">Detail Kendala atau Pertanyaan</label>
                    <textarea name="pesan" rows="4" class="input" placeholder="Ceritakan perangkat/browser yang dipakai dan kendala yang dialami..." required>{{ old('pesan') }}</textarea>
                </div>

                <button type="submit" class="btn btn-primary">
                    Kirim Tiket ke Customer Service
                </button>
            </form>
        </div>

        <!-- Kolom Kanan: Tiket Saya & FAQ -->
        <div>
            @auth
                <div class="card" style="margin-bottom:20px;">
                    <h3 style="font-size:1.05rem; color:var(--emerald-900); margin-bottom:12px;">Tiket Bantuan Akun Saya</h3>
                    @if($tiketSaya->isEmpty())
                        <p style="font-size:0.88rem; color:var(--ink-500);">Anda belum memiliki tiket bantuan aktif.</p>
                    @else
                        <div style="display:flex; flex-direction:column; gap:9px;">
                            @foreach($tiketSaya as $tk)
                                <a href="{{ route('bantuan.tiket', $tk->kode_tiket) }}" style="display:flex; align-items:center; justify-content:space-between; gap:10px; padding:11px 14px; border-radius:var(--radius-sm); background:var(--bg-ivory); border:1px solid var(--border-soft);">
                                    <div>
                                        <div style="font-size:0.78rem; color:var(--gold-700); font-weight:700;">{{ $tk->kode_tiket }} &bull; {{ $tk->labelKategori() }}</div>
                                        <div style="font-weight:600; color:var(--emerald-900); font-size:0.92rem;">{{ $tk->subjek }}</div>
                                    </div>
                                    <span class="badge {{ $tk->status === 'selesai' ? 'badge-success' : ($tk->status === 'diproses' ? 'badge-gold' : 'badge-warning') }}">
                                        {{ ucfirst($tk->status) }}
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endauth

            <div style="font-size:0.82rem; font-weight:700; color:var(--gold-700); text-transform:uppercase; letter-spacing:0.07em; margin-bottom:10px;">
                Pertanyaan yang Sering Diajukan (FAQ)
            </div>

            @forelse($faqs as $faq)
                <details class="faq-item" {{ $loop->first ? 'open' : '' }}>
                    <summary>
                        <span>{{ $faq->pertanyaan }}</span>
                        <span class="badge badge-sand">{{ $faq->kategori }}</span>
                    </summary>
                    <p>{{ $faq->jawaban }}</p>
                </details>
            @empty
                <div class="card" style="font-size:0.88rem; color:var(--ink-500);">Belum ada daftar FAQ.</div>
            @endforelse
        </div>
    </div>
@endsection
