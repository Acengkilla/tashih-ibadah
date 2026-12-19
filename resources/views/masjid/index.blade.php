@extends('layouts.app')

@section('title', 'Pencari Masjid Terdekat (Google Maps) — Tashih Ibadah')

@push('styles')
<style>
    .maps-layout {
        display: grid;
        grid-template-columns: 1.25fr 0.95fr;
        gap: 20px;
        align-items: start;
    }

    .map-frame-card {
        background: var(--bg-surface);
        border: 1px solid var(--border-soft);
        border-radius: 22px;
        padding: 14px;
        box-shadow: var(--shadow-soft);
        position: sticky;
        top: 86px;
    }

    .map-iframe {
        width: 100%;
        height: 490px;
        border: 0;
        border-radius: 16px;
        background: var(--bg-sand);
    }

    .mosque-card {
        background: var(--bg-surface);
        border: 1px solid var(--border-soft);
        border-radius: var(--radius-md);
        padding: 16px 18px;
        margin-bottom: 12px;
        transition: all 0.18s ease;
    }

    .mosque-card:hover, .mosque-card.focused {
        border-color: var(--gold-600);
        box-shadow: var(--shadow-hover);
    }

    @media (max-width: 960px) {
        .maps-layout { grid-template-columns: 1fr; }
        .map-frame-card { position: static; }
        .map-iframe { height: 360px; }
    }
</style>
@endpush

@section('content')
    <div style="display:flex; align-items:flex-end; justify-content:space-between; gap:16px; margin-bottom:20px; flex-wrap:wrap;">
        <div>
            <span class="badge badge-emerald" style="margin-bottom:8px;">Integrasi Google Maps &amp; GPS</span>
            <h1 style="font-size:1.85rem; color:var(--emerald-900);">Pencari Masjid Terdekat</h1>
            <p style="color:var(--ink-500); font-size:0.92rem;">Temukan masjid di sekitar titik GPS Anda beserta jarak tempuh, fasilitas terverifikasi, dan petunjuk rute Google Maps.</p>
        </div>

        <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
            <select id="pilihKotaMasjid" class="select" style="width:auto; min-width:170px;">
                @foreach($daftarKota as $kota)
                    <option value="{{ $kota }}" {{ $kotaDefault === $kota ? 'selected' : '' }}>{{ $kota }}</option>
                @endforeach
            </select>
            <select id="pilihRadius" class="select" style="width:auto;">
                <option value="2000">Radius 2 km</option>
                <option value="3500" selected>Radius 3,5 km</option>
                <option value="6000">Radius 6 km</option>
            </select>
            <button type="button" id="btnDeteksiGps" class="btn btn-primary btn-sm">
                &#128205; Deteksi Lokasi Saya
            </button>
        </div>
    </div>

    <div class="maps-layout">
        <!-- Peta Google Maps -->
        <div class="map-frame-card">
            <iframe
                id="googleMapFrame"
                class="map-iframe"
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"
                src="https://maps.google.com/maps?q={{ urlencode('Masjid') }}&sll={{ $latAwal }},{{ $lngAwal }}&ll={{ $latAwal }},{{ $lngAwal }}&z=15&output=embed"
                allowfullscreen>
            </iframe>

            <div style="display:flex; align-items:center; justify-content:space-between; gap:10px; padding:10px 6px 2px; font-size:0.82rem; color:var(--ink-500); flex-wrap:wrap;">
                <span id="infoKoordinat">Pusat pencarian: {{ $kotaDefault }} ({{ $latAwal }}, {{ $lngAwal }})</span>
                <a id="linkBukaGoogleMaps"
                   href="https://www.google.com/maps/search/Masjid/@{{ $latAwal }},{{ $lngAwal }},15z"
                   target="_blank"
                   rel="noopener"
                   style="color:var(--emerald-800); font-weight:700;">
                    Buka Penuh di Google Maps &nearr;
                </a>
            </div>
        </div>

        <!-- Daftar Masjid Terdekat -->
        <div>
            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:12px;">
                <strong style="color:var(--emerald-900); font-size:0.98rem;" id="judulDaftarMasjid">Memuat daftar masjid terdekat...</strong>
                @auth
                    @if(auth()->user()->isAdmin())
                        <a href="{{ route('admin.masjid') }}" class="btn btn-outline btn-sm">+ Kelola Masjid</a>
                    @endif
                @endauth
            </div>

            <div id="wadahDaftarMasjid"></div>

            @if(session('sukses'))
                <div class="card" style="padding:12px 16px; margin-top:12px; background:var(--success-bg); color:var(--success); font-size:0.86rem; font-weight:600;">
                    {{ session('sukses') }}
                </div>
            @endif

            <details class="card" style="margin-top:14px; padding:16px 18px;">
                <summary style="cursor:pointer; font-weight:700; color:var(--emerald-900); font-size:0.92rem;">
                    + Masjid sekitar Anda belum terdaftar? Usulkan ke Customer Service
                </summary>
                <form action="{{ route('masjid.usulkan') }}" method="POST" style="display:flex; flex-direction:column; gap:10px; margin-top:12px;">
                    @csrf
                    <div class="grid-2" style="gap:8px;">
                        <input type="text" name="nama" class="input" placeholder="Nama Masjid" required>
                        <input type="text" name="kota" value="{{ $kotaDefault }}" class="input" placeholder="Kota" required>
                    </div>
                    <input type="text" name="alamat" class="input" placeholder="Alamat lengkap masjid" required>
                    <div class="grid-2" style="gap:8px;">
                        <input type="number" step="any" id="usulLat" name="latitude" value="{{ $latAwal }}" class="input" placeholder="Latitude" required>
                        <input type="number" step="any" id="usulLng" name="longitude" value="{{ $lngAwal }}" class="input" placeholder="Longitude" required>
                    </div>
                    <input type="text" name="fasilitas" class="input" placeholder="Fasilitas (mis. Parkir, Wudhu, Akses Difabel)">
                    <button type="submit" class="btn btn-primary btn-sm">Kirim Usulan Masjid</button>
                </form>
            </details>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const citiesMeta = @json($citiesMeta);
        const googleMapsKey = @json($googleMapsKey);
        let centerLat = {{ (float) $latAwal }};
        let centerLng = {{ (float) $lngAwal }};

        const mapFrame = document.getElementById('googleMapFrame');
        const pilihKota = document.getElementById('pilihKotaMasjid');
        const pilihRadius = document.getElementById('pilihRadius');
        const btnGps = document.getElementById('btnDeteksiGps');
        const infoKoordinat = document.getElementById('infoKoordinat');
        const linkPenuh = document.getElementById('linkBukaGoogleMaps');
        const judulDaftar = document.getElementById('judulDaftarMasjid');
        const wadahDaftar = document.getElementById('wadahDaftarMasjid');

        function updateGoogleMapArea(lat, lng, queryText = 'Masjid') {
            if (googleMapsKey) {
                mapFrame.src = `https://www.google.com/maps/embed/v1/search?key=${encodeURIComponent(googleMapsKey)}&q=${encodeURIComponent(queryText)}&center=${lat},${lng}&zoom=15`;
            } else {
                mapFrame.src = `https://maps.google.com/maps?q=${encodeURIComponent(queryText)}&sll=${lat},${lng}&ll=${lat},${lng}&z=15&output=embed`;
            }
            linkPenuh.href = `https://www.google.com/maps/search/Masjid/@${lat},${lng},15z`;
        }

        function focusSpecificMosque(nama, lat, lng) {
            if (googleMapsKey) {
                mapFrame.src = `https://www.google.com/maps/embed/v1/place?key=${encodeURIComponent(googleMapsKey)}&q=${encodeURIComponent(nama)}&center=${lat},${lng}&zoom=17`;
            } else {
                mapFrame.src = `https://maps.google.com/maps?q=${lat},${lng}+(${encodeURIComponent(nama)})&ll=${lat},${lng}&z=17&output=embed`;
            }
        }

        function escapeHtml(s) {
            const d = document.createElement('div');
            d.textContent = s || '';
            return d.innerHTML;
        }

        async function loadNearby(lat, lng, label) {
            centerLat = lat;
            centerLng = lng;
            infoKoordinat.textContent = `Pusat pencarian: ${label} (${Number(lat).toFixed(4)}, ${Number(lng).toFixed(4)})`;
            updateGoogleMapArea(lat, lng, 'Masjid');

            judulDaftar.textContent = 'Mencari masjid di sekitar...';
            wadahDaftar.innerHTML = '<div class="card" style="color:var(--ink-500); font-size:0.9rem;">Memindai masjid terdekat...</div>';

            try {
                const radius = pilihRadius.value;
                const res = await fetch(`/api/masjid-terdekat?lat=${lat}&lng=${lng}&radius=${radius}`);
                const json = await res.json();
                const list = json.masjid || [];

                judulDaftar.textContent = `Ditemukan ${list.length} Masjid Terdekat`;

                if (list.length === 0) {
                    wadahDaftar.innerHTML = `
                        <div class="card" style="color:var(--ink-500); font-size:0.9rem;">
                            Daftar masjid belum termuat — Anda tetap dapat melihat seluruh pin masjid langsung pada peta Google Maps di samping.
                        </div>
                    `;
                    return;
                }

                wadahDaftar.innerHTML = list.map((m, idx) => {
                    const jarakLabel = m.jarak_km < 1
                        ? `${Math.round(m.jarak_km * 1000)} m`
                        : `${m.jarak_km} km`;
                    const verifBadge = m.terverifikasi
                        ? '<span class="badge badge-emerald">Terverifikasi</span>'
                        : '<span class="badge badge-sand">Sekitar Anda</span>';
                    const fasHtml = m.fasilitas
                        ? `<div style="font-size:0.79rem; color:var(--gold-700); margin-top:4px;">Fasilitas: ${escapeHtml(m.fasilitas)}</div>`
                        : '';
                    const ketHtml = m.keterangan
                        ? `<div style="font-size:0.79rem; color:var(--ink-500); margin-top:2px;">${escapeHtml(m.keterangan)}</div>`
                        : '';
                    const ruteUrl = `https://www.google.com/maps/dir/?api=1&origin=${centerLat},${centerLng}&destination=${m.latitude},${m.longitude}&travelmode=driving`;

                    return `
                        <article class="mosque-card" data-idx="${idx}">
                            <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:10px; margin-bottom:4px;">
                                <strong style="color:var(--emerald-900); font-size:0.98rem;">${escapeHtml(m.nama)}</strong>
                                <span class="badge badge-gold" style="flex-shrink:0;">${jarakLabel}</span>
                            </div>
                            <div style="margin-bottom:6px;">${verifBadge}</div>
                            <div style="font-size:0.85rem; color:var(--ink-700);">${escapeHtml(m.alamat)}</div>
                            ${fasHtml}
                            ${ketHtml}
                            <div style="display:flex; gap:8px; margin-top:11px; flex-wrap:wrap;">
                                <button type="button"
                                        class="btn btn-outline btn-sm btn-fokus-peta"
                                        data-nama="${escapeHtml(m.nama)}"
                                        data-lat="${m.latitude}"
                                        data-lng="${m.longitude}">
                                    Lihat di Peta
                                </button>
                                <a href="${ruteUrl}" target="_blank" rel="noopener" class="btn btn-primary btn-sm">
                                    Rute Google Maps &nearr;
                                </a>
                            </div>
                        </article>
                    `;
                }).join('');

                document.querySelectorAll('.btn-fokus-peta').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        document.querySelectorAll('.mosque-card').forEach((c) => c.classList.remove('focused'));
                        btn.closest('.mosque-card')?.classList.add('focused');
                        focusSpecificMosque(btn.dataset.nama, btn.dataset.lat, btn.dataset.lng);
                    });
                });
            } catch (e) {
                judulDaftar.textContent = 'Peta Google Maps Siap';
                wadahDaftar.innerHTML = '<div class="card" style="font-size:0.88rem; color:var(--ink-500);">Silakan gunakan peta Google Maps di samping untuk melihat masjid terdekat.</div>';
            }
        }

        pilihKota.addEventListener('change', () => {
            const c = citiesMeta[pilihKota.value];
            if (c) loadNearby(c.lat, c.lng, pilihKota.value);
        });

        pilihRadius.addEventListener('change', () => {
            loadNearby(centerLat, centerLng, 'Radius Diperbarui');
        });

        btnGps.addEventListener('click', () => {
            if (!navigator.geolocation) {
                alert('Browser Anda tidak mendukung GPS.');
                return;
            }
            btnGps.disabled = true;
            btnGps.textContent = 'Mencari GPS...';
            navigator.geolocation.getCurrentPosition((pos) => {
                btnGps.disabled = false;
                btnGps.innerHTML = '&#128205; Deteksi Lokasi Saya';
                loadNearby(pos.coords.latitude, pos.coords.longitude, 'Lokasi GPS Anda');
            }, (err) => {
                btnGps.disabled = false;
                btnGps.innerHTML = '&#128205; Deteksi Lokasi Saya';
                alert('Izin lokasi belum diberikan: ' + err.message);
            }, { enableHighAccuracy: true, timeout: 10000 });
        });

        loadNearby(centerLat, centerLng, '{{ $kotaDefault }}');
    })();
</script>
@endpush
