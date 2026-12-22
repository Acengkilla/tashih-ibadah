@extends('layouts.app')

@section('title', 'QS. '.$surah['namaLatin'].' — Mushaf Al-Qur\'an')

@push('styles')
<style>
    .surah-banner {
        background: linear-gradient(135deg, var(--emerald-900), var(--emerald-800));
        color: #FFFFFF;
        border-radius: 22px;
        padding: 30px 32px;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        flex-wrap: wrap;
    }

    .toolbar-card {
        position: sticky;
        top: 80px;
        z-index: 30;
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(10px);
        margin-bottom: 20px;
        padding: 16px 20px;
    }

    .toolbar-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        flex-wrap: wrap;
    }

    .legend-bar {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 12px;
        padding-top: 12px;
        border-top: 1px solid var(--border-soft);
    }

    .legend-chip {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 4px 11px;
        border-radius: 999px;
        font-size: 0.77rem;
        font-weight: 600;
        border: 1px solid var(--border-soft);
        background: var(--bg-ivory);
    }

    .legend-dot {
        width: 9px;
        height: 9px;
        border-radius: 50%;
    }

    .ayah-card {
        background: var(--bg-surface);
        border: 1px solid var(--border-soft);
        border-radius: var(--radius-lg);
        padding: 26px 28px;
        margin-bottom: 16px;
        transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }

    .ayah-card.playing {
        border-color: var(--gold-600);
        box-shadow: 0 0 0 3px rgba(182, 141, 64, 0.16);
    }

    .ayah-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 18px;
        padding-bottom: 12px;
        border-bottom: 1px dashed var(--border-soft);
        flex-wrap: wrap;
    }

    .ayah-badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 5px 13px;
        border-radius: 999px;
        background: var(--bg-sand);
        color: var(--emerald-900);
        font-weight: 700;
        font-size: 0.83rem;
    }

    .ayah-arab {
        font-size: var(--arab-size, 2.05rem);
        text-align: right;
        color: var(--ink-900);
        margin-bottom: 16px;
        word-spacing: 3px;
    }

    .ayah-latin {
        font-size: 0.91rem;
        color: var(--emerald-700);
        font-style: italic;
        margin-bottom: 6px;
    }

    .ayah-indo {
        font-size: 0.95rem;
        color: var(--ink-700);
    }
</style>
@endpush

@section('content')
    <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:14px; flex-wrap:wrap; gap:10px;">
        <a href="{{ route('quran.index') }}" class="btn btn-outline btn-sm">&larr; Daftar 114 Surat</a>
        <div style="display:flex; gap:8px;">
            @if($prevNomor)
                <a href="{{ route('quran.show', $prevNomor) }}" class="btn btn-outline btn-sm">&larr; Surat Sebelumnya</a>
            @endif
            @if($nextNomor)
                <a href="{{ route('quran.show', $nextNomor) }}" class="btn btn-outline btn-sm">Surat Berikutnya &rarr;</a>
            @endif
        </div>
    </div>

    <div class="surah-banner">
        <div>
            <span class="badge badge-gold" style="margin-bottom:8px;">
                Surat ke-{{ $surah['nomor'] }} &bull; {{ $surah['tempatTurun'] === 'Mekah' ? 'Makkiyah' : 'Madaniyah' }} &bull; {{ $surah['jumlahAyat'] }} Ayat
            </span>
            <h1 style="font-size:1.95rem; margin-bottom:4px;">{{ $surah['namaLatin'] }} ({{ $surah['arti'] }})</h1>
            <p style="color:rgba(255,255,255,0.8); font-size:0.9rem;">
                Arahkan kursor pada huruf bergaris warna untuk melihat nama hukum tajwidnya, atau klik <strong>Latih Tajwid</strong> di tiap ayat.
            </p>
        </div>
        <div class="font-arab" style="font-size:2.7rem; color:var(--gold-500); line-height:1.2;">
            {{ $surah['nama'] }}
        </div>
    </div>

    <div class="card toolbar-card">
        <div class="toolbar-row">
            <div style="display:flex; align-items:center; gap:14px; flex-wrap:wrap;">
                <label style="display:inline-flex; align-items:center; gap:8px; font-size:0.88rem; font-weight:600; cursor:pointer;">
                    <input type="checkbox" id="toggleTajwid" checked style="accent-color: var(--emerald-900); width:16px; height:16px;">
                    Warna Hukum Tajwid
                </label>

                <label style="display:inline-flex; align-items:center; gap:8px; font-size:0.88rem; font-weight:600; cursor:pointer;">
                    <input type="checkbox" id="toggleLatin" checked style="accent-color: var(--emerald-900); width:16px; height:16px;">
                    Transliterasi Latin
                </label>

                <div style="display:inline-flex; align-items:center; gap:8px; font-size:0.85rem; color:var(--ink-500);">
                    <span>Ukuran Arab:</span>
                    <input type="range" id="ukuranArab" min="26" max="46" value="33" style="accent-color: var(--emerald-900); width:95px;">
                </div>
            </div>

            <div style="display:flex; align-items:center; gap:8px;">
                <button type="button" id="btnPutarSemua" class="btn btn-primary btn-sm">
                    &#9654; Putar Murottal Surat
                </button>
            </div>
        </div>

        <div class="legend-bar" id="legendTajwid">
            @foreach($legend as $item)
                <span class="legend-chip" title="{{ $item['deskripsi'] }}">
                    <span class="legend-dot" style="background: {{ $item['warna'] }};"></span>
                    {{ $item['label'] }}
                </span>
            @endforeach
        </div>
    </div>

    @if($surah['nomor'] !== 1 && $surah['nomor'] !== 9)
        <div class="card" style="text-align:center; padding:18px; margin-bottom:16px; background:var(--bg-sand);">
            <div class="font-arab" style="font-size:1.9rem; color:var(--emerald-900); line-height:1.8;">
                بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ
            </div>
        </div>
    @endif

    <div id="wadahAyat">
        @forelse($surah['ayat'] as $ayat)
            <article class="ayah-card" id="ayat-{{ $ayat['nomorAyat'] }}" data-audio="{{ $ayat['audio'] ?? '' }}">
                <div class="ayah-top">
                    <span class="ayah-badge">{{ $surah['nomor'] }} : {{ $ayat['nomorAyat'] }}</span>

                    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                        @if(!empty($ayat['audio']))
                            <button type="button" class="btn btn-outline btn-sm btn-audio-ayat" data-ayat="{{ $ayat['nomorAyat'] }}" data-src="{{ $ayat['audio'] }}">
                                &#9654; Murottal
                            </button>
                        @endif
                        <a href="{{ route('tajwid.index', ['surah' => $surah['nomor'], 'ayat' => $ayat['nomorAyat']]) }}" class="btn btn-gold btn-sm">
                            Latih Tajwid Ayat Ini
                        </a>
                    </div>
                </div>

                <div class="font-arab ayah-arab">{!! $ayat['teksTajwidHtml'] !!}</div>
                <div class="ayah-latin">{{ $ayat['teksLatin'] }}</div>
                <div class="ayah-indo">{{ $ayat['teksIndonesia'] }}</div>
            </article>
        @empty
            <div class="card" style="text-align:center; padding:36px 24px;">
                <h3 style="color:var(--emerald-900); margin-bottom:8px;">Surat Belum Tersimpan di Cache Offline</h3>
                <p style="color:var(--ink-500); font-size:0.92rem; margin-bottom:16px;">
                    Koneksi ke server mushaf sedang tidak tersedia dan surat ke-{{ $surah['nomor'] }} belum diunduh ke penyimpanan lokal. Silakan periksa sambungan internet lalu muat ulang halaman ini, atau pilih surat latihan Juz 30 &amp; Al-Fatihah yang tersedia offline.
                </p>
                <a href="{{ route('quran.index') }}" class="btn btn-primary btn-sm">Lihat Daftar Surat Tersedia</a>
            </div>
        @endforelse
    </div>

    <audio id="audioPlayer" preload="none"></audio>
@endsection

@push('scripts')
<script>
    (function () {
        const wadah = document.getElementById('wadahAyat');
        const toggleTajwid = document.getElementById('toggleTajwid');
        const toggleLatin = document.getElementById('toggleLatin');
        const legend = document.getElementById('legendTajwid');
        const slider = document.getElementById('ukuranArab');
        const player = document.getElementById('audioPlayer');
        const btnAll = document.getElementById('btnPutarSemua');
        const ayahButtons = Array.from(document.querySelectorAll('.btn-audio-ayat'));

        let currentBtn = null;
        let playQueue = [];
        let queueIdx = -1;

        toggleTajwid.addEventListener('change', () => {
            wadah.classList.toggle('tajwid-off', !toggleTajwid.checked);
            legend.style.display = toggleTajwid.checked ? 'flex' : 'none';
        });

        toggleLatin.addEventListener('change', () => {
            document.querySelectorAll('.ayah-latin').forEach((el) => {
                el.style.display = toggleLatin.checked ? 'block' : 'none';
            });
        });

        slider.addEventListener('input', () => {
            wadah.style.setProperty('--arab-size', slider.value + 'px');
        });

        function clearPlayingUI() {
            document.querySelectorAll('.ayah-card.playing').forEach((c) => c.classList.remove('playing'));
            ayahButtons.forEach((b) => { b.innerHTML = '&#9654; Murottal'; });
            if (queueIdx === -1) {
                btnAll.innerHTML = '&#9654; Putar Murottal Surat';
            }
        }

        function playSingleButton(btn, isFromQueue = false) {
            const src = btn.dataset.src;
            if (!src) return;

            if (currentBtn === btn && !player.paused && !isFromQueue) {
                player.pause();
                queueIdx = -1;
                clearPlayingUI();
                currentBtn = null;
                return;
            }

            clearPlayingUI();
            currentBtn = btn;
            player.src = src;
            player.play();
            btn.innerHTML = '&#9208; Jeda';
            const card = btn.closest('.ayah-card');
            if (card) {
                card.classList.add('playing');
                card.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }

        ayahButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                queueIdx = -1;
                playSingleButton(btn, false);
            });
        });

        btnAll.addEventListener('click', () => {
            if (ayahButtons.length === 0) {
                alert('Audio murottal memerlukan koneksi internet ke server eQuran.id.');
                return;
            }
            if (queueIdx !== -1 && !player.paused) {
                player.pause();
                queueIdx = -1;
                currentBtn = null;
                clearPlayingUI();
                return;
            }
            playQueue = ayahButtons;
            queueIdx = 0;
            btnAll.innerHTML = '&#9208; Hentikan Murottal';
            playSingleButton(playQueue[0], true);
        });

        player.addEventListener('ended', () => {
            if (queueIdx !== -1 && queueIdx + 1 < playQueue.length) {
                queueIdx++;
                playSingleButton(playQueue[queueIdx], true);
            } else {
                queueIdx = -1;
                currentBtn = null;
                clearPlayingUI();
            }
        });
    })();
</script>
@endpush
