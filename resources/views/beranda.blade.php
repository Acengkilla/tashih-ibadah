@extends('layouts.app')

@section('title', 'Tashih Ibadah — Penyempurna Gerakan Sholat & Tajwid Al-Qur\'an')

@push('styles')
<style>
    .hero {
        position: relative;
        background: linear-gradient(135deg, var(--emerald-950) 0%, var(--emerald-800) 100%);
        color: #FFFFFF;
        border-radius: 26px;
        padding: 46px 42px;
        overflow: hidden;
        box-shadow: 0 20px 44px rgba(8, 41, 31, 0.16);
    }

    .hero::after {
        content: '';
        position: absolute;
        inset: 0;
        background-image: radial-gradient(rgba(201, 162, 85, 0.18) 1.2px, transparent 1.2px);
        background-size: 24px 24px;
        pointer-events: none;
    }

    .hero-arch {
        position: absolute;
        right: -50px;
        bottom: -70px;
        width: 320px;
        height: 360px;
        border: 1.5px solid rgba(201, 162, 85, 0.28);
        border-radius: 160px 160px 24px 24px;
        pointer-events: none;
    }

    .hero-content {
        position: relative;
        z-index: 2;
        max-width: 680px;
    }

    .hero-bismillah {
        font-size: 1.75rem;
        color: var(--gold-500);
        margin-bottom: 10px;
        line-height: 1.7;
    }

    .hero h1 {
        font-size: clamp(1.75rem, 3.3vw, 2.55rem);
        line-height: 1.24;
        font-weight: 700;
        letter-spacing: -0.02em;
        margin-bottom: 14px;
    }

    .hero p {
        color: rgba(255, 255, 255, 0.82);
        font-size: 1rem;
        max-width: 580px;
        margin-bottom: 26px;
    }

    .hero-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
    }

    .btn-hero-light {
        background: #FFFFFF;
        color: var(--emerald-900);
    }

    .btn-hero-light:hover {
        background: var(--gold-100);
    }

    .btn-hero-ghost {
        background: rgba(255, 255, 255, 0.11);
        color: #FFFFFF;
        border-color: rgba(255, 255, 255, 0.24);
    }

    .btn-hero-ghost:hover {
        background: rgba(255, 255, 255, 0.19);
    }

    .feature-card {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 16px;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .feature-card:hover {
        transform: translateY(-3px);
        box-shadow: var(--shadow-hover);
    }

    .feature-icon {
        width: 46px;
        height: 46px;
        border-radius: 13px;
        display: grid;
        place-items: center;
        background: var(--emerald-50);
        color: var(--emerald-800);
        border: 1px solid var(--emerald-100);
        margin-bottom: 14px;
    }

    .feature-card h3 {
        font-size: 1.12rem;
        color: var(--emerald-900);
        margin-bottom: 6px;
    }

    .feature-card p {
        font-size: 0.91rem;
        color: var(--ink-500);
    }

    .stat-strip {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 16px;
        margin-top: 22px;
    }

    .stat-box {
        background: var(--bg-surface);
        border: 1px solid var(--border-soft);
        border-radius: var(--radius-md);
        padding: 18px 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .stat-label {
        font-size: 0.82rem;
        color: var(--ink-500);
        font-weight: 500;
    }

    .stat-value {
        font-size: 1.55rem;
        font-weight: 700;
        color: var(--emerald-900);
    }

    .surah-mini-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
    }

    .surah-mini {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 16px 18px;
        border-radius: var(--radius-md);
        background: var(--bg-surface);
        border: 1px solid var(--border-soft);
        transition: all 0.18s ease;
    }

    .surah-mini:hover {
        border-color: var(--gold-600);
        box-shadow: var(--shadow-soft);
        transform: translateY(-2px);
    }

    .surah-num {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        background: var(--bg-sand);
        color: var(--emerald-900);
        font-weight: 700;
        font-size: 0.84rem;
        display: grid;
        place-items: center;
        flex-shrink: 0;
    }

    @media (max-width: 900px) {
        .hero { padding: 32px 24px; }
        .stat-strip, .surah-mini-grid { grid-template-columns: 1fr; }
    }
</style>
@endpush

@section('content')
    <section class="hero">
        <div class="hero-arch" aria-hidden="true"></div>
        <div class="hero-content">
            <div class="font-arab hero-bismillah" style="direction: ltr; text-align: left;">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</div>
            <h1>Sempurnakan Thuma'ninah Sholat &amp; Tartil Tajwid Al-Qur'an</h1>
            <p>
                Pendamping ibadah interaktif dengan deteksi postur tubuh kamera secara <em>real-time</em>, mushaf Al-Qur'an digital bertajwid warna, serta koreksi bacaan melalui mikrofon.
            </p>
            <div class="hero-actions">
                <a href="{{ route('sholat.index') }}" class="btn btn-hero-light">
                    Mulai Kamera Sholat
                </a>
                <a href="{{ route('tajwid.index') }}" class="btn btn-gold">
                    Latih Mic Tajwid
                </a>
                <a href="{{ route('quran.index') }}" class="btn btn-hero-ghost">
                    Buka Mushaf Al-Qur'an
                </a>
            </div>
        </div>
    </section>

    <!-- Strip Jadwal Waktu Sholat Realtime -->
    <div class="card card-arch" style="margin-top:20px; padding:18px 22px;">
        <div style="display:flex; align-items:center; justify-content:space-between; gap:14px; flex-wrap:wrap; margin-bottom:12px;">
            <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                <span class="badge badge-emerald">Waktu Sholat Realtime &bull; {{ $jadwalHariIni['lokasi'] }}</span>
                <span style="font-size:0.84rem; color:var(--ink-500);">{{ $jadwalHariIni['tanggal_hijriah'] }}</span>
                <strong id="berandaJam" style="font-size:0.95rem; color:var(--emerald-900); font-variant-numeric:tabular-nums;">{{ $jadwalHariIni['waktu_sekarang'] }} {{ $jadwalHariIni['label_zona'] }}</strong>
            </div>
            <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                <span id="berandaNextAdzan" class="badge badge-gold">Memuat hitung mundur...</span>
                <a href="{{ route('jadwal.index') }}" style="font-size:0.83rem; font-weight:700; color:var(--emerald-800);">Jadwal Lengkap &rarr;</a>
                <a href="{{ route('masjid.index') }}" style="font-size:0.83rem; font-weight:700; color:var(--gold-700);">Masjid Terdekat &rarr;</a>
            </div>
        </div>
        <div style="display:grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap:8px;">
            @foreach(['Imsak', 'Subuh', 'Dzuhur', 'Ashar', 'Maghrib', 'Isya'] as $w)
                <div class="beranda-waktu-pill" data-nama="{{ $w }}" style="background:var(--bg-ivory); border:1px solid var(--border-soft); border-radius:10px; padding:9px 10px; text-align:center;">
                    <div style="font-size:0.74rem; color:var(--ink-500); font-weight:600;">{{ $w }}</div>
                    <div style="font-size:1.08rem; font-weight:700; color:var(--emerald-900); font-variant-numeric:tabular-nums;">{{ $jadwalHariIni['jadwal'][$w] ?? '--:--' }}</div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="stat-strip">
        <div class="stat-box">
            <div>
                <div class="stat-label">Total Sesi Latihan</div>
                <div class="stat-value">{{ $totalSesi }}</div>
            </div>
            <span class="badge badge-sand">Tersimpan</span>
        </div>
        <div class="stat-box">
            <div>
                <div class="stat-label">Rata-rata Postur Sholat</div>
                <div class="stat-value">{{ $rataSholat }}%</div>
            </div>
            <span class="badge badge-emerald">MediaPipe AI</span>
        </div>
        <div class="stat-box">
            <div>
                <div class="stat-label">Rata-rata Bacaan Tajwid</div>
                <div class="stat-value">{{ $rataTajwid }}%</div>
            </div>
            <span class="badge badge-gold">{{ Str::limit($aiStatus, 22) }}</span>
        </div>
    </div>

    <div class="section-divider"><span>&#1758; Tiga Ruang Ibadah Utama</span></div>

    <div class="grid-3">
        <div class="card card-arch feature-card">
            <div>
                <div class="feature-icon" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                        <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/>
                        <circle cx="12" cy="13" r="4"/>
                    </svg>
                </div>
                <h3>Tashih Gerakan Sholat (Kamera)</h3>
                <p>Mendeteksi 33 titik sendi tubuh untuk memandu ketegakan qiyam, sudut ruku' 90&deg;, i'tidal, sujud 7 anggota tubuh, dan duduk beserta timer thuma'ninah.</p>
            </div>
            <div>
                <a href="{{ route('sholat.index') }}" class="btn btn-outline btn-sm">Buka Studio Kamera &rarr;</a>
            </div>
        </div>

        <div class="card card-arch feature-card">
            <div>
                <div class="feature-icon" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                        <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
                        <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
                    </svg>
                </div>
                <h3>Mushaf Al-Qur'an Bertajwid</h3>
                <p>114 surat lengkap dengan rasm Utsmani, penanda warna hukum tajwid interaktif, transliterasi, terjemahan Kemenag RI, dan audio murottal per ayat.</p>
            </div>
            <div>
                <a href="{{ route('quran.index') }}" class="btn btn-outline btn-sm">Baca Al-Qur'an &rarr;</a>
            </div>
        </div>

        <div class="card card-arch feature-card">
            <div>
                <div class="feature-icon" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                        <path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"/>
                        <path d="M19 10v2a7 7 0 0 1-14 0v-2"/>
                        <line x1="12" y1="19" x2="12" y2="23"/>
                        <line x1="8" y1="23" x2="16" y2="23"/>
                    </svg>
                </div>
                <h3>Tashih Bacaan &amp; Tajwid (Mic)</h3>
                <p>Rekam bacaan ayat melalui mikrofon, lihat visualisasi gelombang suara, dan dapatkan evaluasi kelancaran lafaz, ghunnah, mad, serta qalqalah.</p>
            </div>
            <div>
                <a href="{{ route('tajwid.index') }}" class="btn btn-outline btn-sm">Mulai Tes Bacaan &rarr;</a>
            </div>
        </div>
    </div>

    <div class="section-divider"><span>&#1758; Surat Pilihan untuk Latihan Sholat</span></div>

    <div class="surah-mini-grid">
        @foreach($suratPilihan as $s)
            <a href="{{ route('quran.show', $s['nomor']) }}" class="surah-mini">
                <div style="display:flex; align-items:center; gap:12px;">
                    <span class="surah-num">{{ $s['nomor'] }}</span>
                    <div>
                        <div style="font-weight:600; color:var(--emerald-900); font-size:0.95rem;">{{ $s['latin'] }}</div>
                        <div style="font-size:0.78rem; color:var(--ink-500);">{{ $s['arti'] }} &bull; {{ $s['ayat'] }} Ayat</div>
                    </div>
                </div>
                <div class="font-arab" style="font-size:1.35rem; color:var(--gold-700); line-height:1.4;">{{ $s['nama'] }}</div>
            </a>
        @endforeach
    </div>

    @if($riwayatTerbaru->isNotEmpty())
        <div class="section-divider"><span>&#1758; Aktivitas Latihan Terakhir</span></div>
        <div class="card" style="padding:18px 22px;">
            @foreach($riwayatTerbaru as $item)
                <div style="display:flex; align-items:center; justify-content:space-between; gap:12px; padding:11px 0; {{ !$loop->last ? 'border-bottom:1px solid var(--border-soft);' : '' }}">
                    <div>
                        <span class="badge {{ $item->tipe === 'sholat' ? 'badge-emerald' : 'badge-gold' }}" style="margin-right:8px;">
                            {{ $item->tipe === 'sholat' ? 'Sholat' : 'Tajwid' }}
                        </span>
                        <strong>{{ $item->judul }}</strong>
                        <span style="font-size:0.82rem; color:var(--ink-500); margin-left:6px;">{{ $item->created_at->diffForHumans() }}</span>
                    </div>
                    <span class="badge {{ $item->skor >= 80 ? 'badge-success' : 'badge-warning' }}">
                        Skor {{ $item->skor }}%
                    </span>
                </div>
            @endforeach
        </div>
    @endif
@endsection

@push('scripts')
<script>
    (function () {
        const jadwal = @json($jadwalHariIni['jadwal']);
        const tz = @json($jadwalHariIni['zona_waktu']);
        const labelTz = @json($jadwalHariIni['label_zona']);
        const jamEl = document.getElementById('berandaJam');
        const nextEl = document.getElementById('berandaNextAdzan');
        const wajib = ['Subuh', 'Dzuhur', 'Ashar', 'Maghrib', 'Isya'];

        function pad(n) { return String(n).padStart(2, '0'); }

        function updateHomeClock() {
            let h, m, s;
            try {
                const parts = new Intl.DateTimeFormat('en-GB', {
                    timeZone: tz, hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false
                }).formatToParts(new Date());
                const g = (t) => Number(parts.find((p) => p.type === t)?.value || 0);
                h = g('hour'); m = g('minute'); s = g('second');
            } catch (e) {
                const d = new Date();
                h = d.getHours(); m = d.getMinutes(); s = d.getSeconds();
            }

            if (jamEl) jamEl.textContent = `${pad(h)}:${pad(m)}:${pad(s)} ${labelTz}`;
            const nowSec = h * 3600 + m * 60 + s;
            let nextName = null;
            let diff = 0;

            for (const w of wajib) {
                const [ph, pm] = (jadwal[w] || '00:00').split(':').map(Number);
                const pSec = ph * 3600 + pm * 60;
                if (pSec > nowSec) {
                    nextName = w;
                    diff = pSec - nowSec;
                    break;
                }
            }
            if (!nextName) {
                nextName = 'Subuh';
                const [fh, fm] = (jadwal['Subuh'] || '04:35').split(':').map(Number);
                diff = (86400 - nowSec) + (fh * 3600 + fm * 60);
            }

            const dh = Math.floor(diff / 3600);
            const dm = Math.floor((diff % 3600) / 60);
            const ds = diff % 60;
            if (nextEl) nextEl.textContent = `Menuju ${nextName} (-${pad(dh)}:${pad(dm)}:${pad(ds)})`;

            document.querySelectorAll('.beranda-waktu-pill').forEach((el) => {
                const active = el.dataset.nama === nextName;
                el.style.background = active ? 'var(--emerald-900)' : 'var(--bg-ivory)';
                el.style.color = active ? '#FFFFFF' : '';
                const nums = el.querySelectorAll('div');
                if (nums[0]) nums[0].style.color = active ? '#FDE68A' : 'var(--ink-500)';
                if (nums[1]) nums[1].style.color = active ? '#FFFFFF' : 'var(--emerald-900)';
            });
        }

        updateHomeClock();
        setInterval(updateHomeClock, 1000);
    })();
</script>
@endpush
