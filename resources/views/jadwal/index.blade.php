@extends('layouts.app')

@section('title', 'Waktu Sholat Realtime — Tashih Ibadah')

@push('styles')
<style>
    .clock-hero {
        background: linear-gradient(135deg, var(--emerald-950), var(--emerald-800));
        color: #FFFFFF;
        border-radius: 24px;
        padding: 36px 34px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 24px;
        flex-wrap: wrap;
        margin-bottom: 22px;
        box-shadow: 0 18px 40px rgba(8, 41, 31, 0.16);
    }

    .live-clock {
        font-size: clamp(2.2rem, 4.5vw, 3.3rem);
        font-weight: 700;
        font-variant-numeric: tabular-nums;
        letter-spacing: -0.02em;
        line-height: 1.1;
    }

    .countdown-box {
        background: rgba(201, 162, 85, 0.18);
        border: 1px solid rgba(201, 162, 85, 0.45);
        border-radius: 18px;
        padding: 18px 24px;
        min-width: 260px;
    }

    .prayer-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
    }

    .prayer-card {
        background: var(--bg-surface);
        border: 1px solid var(--border-soft);
        border-radius: var(--radius-lg);
        padding: 20px;
        text-align: center;
        transition: all 0.2s ease;
        position: relative;
    }

    .prayer-card.next-active {
        background: var(--emerald-900);
        color: #FFFFFF;
        border-color: var(--gold-500);
        transform: translateY(-3px);
        box-shadow: 0 12px 28px rgba(13, 59, 46, 0.22);
    }

    .prayer-card .p-name {
        font-size: 0.85rem;
        font-weight: 600;
        opacity: 0.8;
        margin-bottom: 6px;
        text-transform: uppercase;
        letter-spacing: 0.06em;
    }

    .prayer-card .p-time {
        font-size: 1.7rem;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
        color: var(--emerald-900);
    }

    .prayer-card.next-active .p-time {
        color: var(--gold-500);
    }

    @media (max-width: 900px) {
        .prayer-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
</style>
@endpush

@section('content')
    <div style="display:flex; align-items:flex-end; justify-content:space-between; gap:16px; margin-bottom:18px; flex-wrap:wrap;">
        <div>
            <span class="badge badge-gold" style="margin-bottom:8px;" id="badgeSumber">{{ $dataJadwal['sumber'] }}</span>
            <h1 style="font-size:1.85rem; color:var(--emerald-900);">Jadwal Waktu Sholat Realtime</h1>
            <p style="color:var(--ink-500); font-size:0.92rem;">Standar hisab Kementerian Agama RI (Subuh 20&deg;, Isya 18&deg;) diperbarui otomatis berdasarkan kota atau titik GPS Anda.</p>
        </div>

        <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
            <select id="selectKota" class="select" style="width:auto; min-width:190px;">
                @foreach($daftarKota as $kota)
                    <option value="{{ $kota }}" {{ $kotaDefault === $kota ? 'selected' : '' }}>{{ $kota }}</option>
                @endforeach
            </select>
            <button type="button" id="btnGpsJadwal" class="btn btn-primary btn-sm">
                &#128205; Gunakan GPS Saya
            </button>
        </div>
    </div>

    <section class="clock-hero">
        <div>
            <div style="font-size:0.88rem; color:var(--gold-500); font-weight:600; margin-bottom:4px;">
                <span id="teksLokasi">{{ $dataJadwal['lokasi'] }}</span> &bull;
                <span id="teksHijriah">{{ $dataJadwal['tanggal_hijriah'] }}</span>
            </div>
            <div class="live-clock">
                <span id="jamRealtime">{{ $dataJadwal['waktu_sekarang'] }}</span>
                <span id="zonaLabel" style="font-size:1.1rem; font-weight:600; color:rgba(255,255,255,0.7);">{{ $dataJadwal['label_zona'] }}</span>
            </div>
            <div style="font-size:0.88rem; color:rgba(255,255,255,0.78); margin-top:6px;">
                <span id="teksMasehi">{{ $dataJadwal['tanggal_masehi'] }}</span> &bull;
                Arah Kiblat: <strong id="teksKiblat">{{ $dataJadwal['arah_kiblat_derajat'] }}&deg;</strong> dari Utara
            </div>
        </div>

        <div class="countdown-box">
            <div style="font-size:0.78rem; text-transform:uppercase; letter-spacing:0.07em; color:#FDE68A; margin-bottom:4px;">
                Waktu Sholat Berikutnya
            </div>
            <div style="font-size:1.35rem; font-weight:700;" id="namaBerikutnya">Memuat...</div>
            <div style="font-size:1.65rem; font-weight:700; color:var(--gold-500); font-variant-numeric:tabular-nums;" id="hitungMundur">--:--:--</div>
        </div>
    </section>

    <div class="prayer-grid" id="gridWaktuSholat">
        @foreach($dataJadwal['jadwal'] as $nama => $jam)
            <div class="prayer-card" data-prayer="{{ $nama }}" data-time="{{ $jam }}">
                <div class="p-name">{{ $nama }}</div>
                <div class="p-time">{{ $jam }}</div>
            </div>
        @endforeach
    </div>

    <div class="card" style="margin-top:22px; display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap;">
        <div>
            <strong style="color:var(--emerald-900);">Ingin mencari masjid terdekat untuk sholat berjamaah?</strong>
            <p style="font-size:0.88rem; color:var(--ink-500);">Lihat lokasi masjid di sekitar Anda lengkap dengan jarak dan navigasi rute Google Maps.</p>
        </div>
        <a href="{{ route('masjid.index') }}" class="btn btn-gold btn-sm">Cari Masjid Terdekat &rarr;</a>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        let state = @json($dataJadwal);

        const selectKota = document.getElementById('selectKota');
        const btnGps = document.getElementById('btnGpsJadwal');
        const jamEl = document.getElementById('jamRealtime');
        const zonaEl = document.getElementById('zonaLabel');
        const lokasiEl = document.getElementById('teksLokasi');
        const hijriahEl = document.getElementById('teksHijriah');
        const masehiEl = document.getElementById('teksMasehi');
        const kiblatEl = document.getElementById('teksKiblat');
        const sumberEl = document.getElementById('badgeSumber');
        const namaNextEl = document.getElementById('namaBerikutnya');
        const mundurEl = document.getElementById('hitungMundur');
        const gridEl = document.getElementById('gridWaktuSholat');

        const wajibOrder = ['Subuh', 'Dzuhur', 'Ashar', 'Maghrib', 'Isya'];

        function getNowInZone(tz) {
            try {
                const parts = new Intl.DateTimeFormat('en-GB', {
                    timeZone: tz,
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: false,
                }).formatToParts(new Date());
                const get = (t) => Number(parts.find((p) => p.type === t)?.value || 0);
                return { h: get('hour'), m: get('minute'), s: get('second') };
            } catch (e) {
                const d = new Date();
                return { h: d.getHours(), m: d.getMinutes(), s: d.getSeconds() };
            }
        }

        function pad(n) { return String(n).padStart(2, '0'); }

        function tick() {
            const now = getNowInZone(state.zona_waktu || 'Asia/Jakarta');
            jamEl.textContent = `${pad(now.h)}:${pad(now.m)}:${pad(now.s)}`;
            const nowSec = now.h * 3600 + now.m * 60 + now.s;

            let nextName = null;
            let nextDiff = null;

            for (const name of wajibOrder) {
                const str = state.jadwal[name];
                if (!str) continue;
                const [ph, pm] = str.split(':').map(Number);
                const pSec = ph * 3600 + pm * 60;
                if (pSec > nowSec) {
                    nextName = name;
                    nextDiff = pSec - nowSec;
                    break;
                }
            }

            if (!nextName) {
                nextName = 'Subuh';
                const [fh, fm] = (state.jadwal['Subuh'] || '04:35').split(':').map(Number);
                nextDiff = (86400 - nowSec) + (fh * 3600 + fm * 60);
            }

            const dh = Math.floor(nextDiff / 3600);
            const dm = Math.floor((nextDiff % 3600) / 60);
            const ds = nextDiff % 60;

            namaNextEl.textContent = `${nextName} (${state.jadwal[nextName]})`;
            mundurEl.textContent = `-${pad(dh)}:${pad(dm)}:${pad(ds)}`;

            document.querySelectorAll('.prayer-card').forEach((card) => {
                card.classList.toggle('next-active', card.dataset.prayer === nextName);
            });
        }

        function applySchedule(newData) {
            state = newData;
            lokasiEl.textContent = state.lokasi;
            hijriahEl.textContent = state.tanggal_hijriah;
            masehiEl.textContent = state.tanggal_masehi;
            zonaEl.textContent = state.label_zona;
            kiblatEl.innerHTML = `${state.arah_kiblat_derajat}&deg;`;
            sumberEl.textContent = state.sumber;

            gridEl.innerHTML = Object.entries(state.jadwal).map(([nama, jam]) => `
                <div class="prayer-card" data-prayer="${nama}" data-time="${jam}">
                    <div class="p-name">${nama}</div>
                    <div class="p-time">${jam}</div>
                </div>
            `).join('');

            tick();
        }

        selectKota.addEventListener('change', async () => {
            const kota = selectKota.value;
            const res = await fetch(`/api/jadwal-sholat?kota=${encodeURIComponent(kota)}`);
            const json = await res.json();
            if (json.ok) applySchedule(json.data);
        });

        btnGps.addEventListener('click', () => {
            if (!navigator.geolocation) {
                alert('Browser Anda tidak mendukung deteksi GPS.');
                return;
            }
            btnGps.disabled = true;
            btnGps.textContent = 'Mendeteksi GPS...';
            navigator.geolocation.getCurrentPosition(async (pos) => {
                try {
                    const lat = pos.coords.latitude.toFixed(5);
                    const lng = pos.coords.longitude.toFixed(5);
                    const res = await fetch(`/api/jadwal-sholat?lat=${lat}&lng=${lng}&label=${encodeURIComponent(`Titik GPS (${lat}, ${lng})`)}`);
                    const json = await res.json();
                    if (json.ok) applySchedule(json.data);
                } finally {
                    btnGps.disabled = false;
                    btnGps.innerHTML = '&#128205; Gunakan GPS Saya';
                }
            }, (err) => {
                alert('Gagal membaca lokasi GPS: ' + err.message);
                btnGps.disabled = false;
                btnGps.innerHTML = '&#128205; Gunakan GPS Saya';
            }, { enableHighAccuracy: true, timeout: 10000 });
        });

        tick();
        setInterval(tick, 1000);
    })();
</script>
@endpush
