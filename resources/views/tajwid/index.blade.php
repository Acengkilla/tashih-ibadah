@extends('layouts.app')

@section('title', 'Studio Tashih Tajwid (Mikrofon) — Tashih Ibadah')

@push('styles')
<style>
    .studio-layout {
        display: grid;
        grid-template-columns: 1.25fr 0.95fr;
        gap: 22px;
        align-items: start;
    }

    .ayah-stage {
        background: linear-gradient(180deg, #FFFFFF 0%, #FAF7EF 100%);
        border: 1px solid var(--border-soft);
        border-radius: var(--radius-lg);
        padding: 28px;
        box-shadow: var(--shadow-soft);
    }

    .ayah-display {
        font-size: 2.3rem;
        text-align: right;
        color: var(--ink-900);
        padding: 22px 0 18px;
        border-bottom: 1px dashed var(--border-soft);
        margin-bottom: 14px;
    }

    .mic-panel {
        background: var(--bg-surface);
        border: 1px solid var(--border-soft);
        border-radius: var(--radius-lg);
        padding: 24px;
        box-shadow: var(--shadow-soft);
    }

    .wave-box {
        background: var(--emerald-950);
        border-radius: var(--radius-md);
        padding: 16px;
        margin: 16px 0;
        position: relative;
        overflow: hidden;
    }

    #waveCanvas {
        width: 100%;
        height: 86px;
        display: block;
    }

    .rec-status {
        display: flex;
        align-items: center;
        justify-content: space-between;
        color: rgba(255, 255, 255, 0.85);
        font-size: 0.82rem;
        margin-bottom: 8px;
    }

    .rec-dot {
        width: 9px;
        height: 9px;
        border-radius: 50%;
        background: #6B7280;
        display: inline-block;
        margin-right: 6px;
    }

    .rec-dot.live {
        background: #EF4444;
        box-shadow: 0 0 0 4px rgba(239, 68, 68, 0.25);
        animation: pulseRec 1.2s infinite;
    }

    @keyframes pulseRec {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.4; }
    }

    .score-ring {
        width: 78px;
        height: 78px;
        border-radius: 50%;
        background: var(--emerald-50);
        border: 3px solid var(--emerald-700);
        display: grid;
        place-items: center;
        font-size: 1.4rem;
        font-weight: 700;
        color: var(--emerald-900);
        flex-shrink: 0;
    }

    .rule-item {
        padding: 14px 16px;
        border-radius: var(--radius-md);
        border: 1px solid var(--border-soft);
        background: var(--bg-ivory);
        margin-bottom: 10px;
    }

    .rule-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 6px;
        flex-wrap: wrap;
    }

    @media (max-width: 960px) {
        .studio-layout { grid-template-columns: 1fr; }
    }
</style>
@endpush

@section('content')
    <div style="display:flex; align-items:flex-end; justify-content:space-between; gap:16px; margin-bottom:20px; flex-wrap:wrap;">
        <div>
            <span class="badge badge-gold" style="margin-bottom:8px;">{{ $labelAi }}</span>
            <h1 style="font-size:1.85rem; color:var(--emerald-900);">Studio Tashih Bacaan &amp; Tajwid</h1>
            <p style="color:var(--ink-500); font-size:0.92rem;">Dengarkan contoh murottal, rekam bacaan Anda melalui mikrofon, dan periksa ketepatan lafaz serta kaidah tajwidnya.</p>
        </div>

        <a id="linkMushafPenuh" href="{{ route('quran.show', $surahAktif['nomor']) }}" class="btn btn-outline btn-sm">
            Buka Surat Penuh di Mushaf &rarr;
        </a>
    </div>

    <!-- Pemilih Surat & Ayat -->
    <div class="card" style="padding:16px 20px; margin-bottom:20px;">
        <div style="display:grid; grid-template-columns: 1.4fr 0.8fr auto; gap:12px; align-items:end;">
            <div>
                <label for="pilihSurat" style="display:block; font-size:0.8rem; font-weight:600; color:var(--ink-500); margin-bottom:5px;">Pilih Surat</label>
                <select id="pilihSurat" class="select">
                    @foreach($surahs as $s)
                        <option value="{{ $s['nomor'] }}" {{ (int)$s['nomor'] === (int)$surahAktif['nomor'] ? 'selected' : '' }}>
                            {{ $s['nomor'] }}. {{ $s['namaLatin'] }} ({{ $s['arti'] }} — {{ $s['jumlahAyat'] }} Ayat)
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="pilihAyat" style="display:block; font-size:0.8rem; font-weight:600; color:var(--ink-500); margin-bottom:5px;">Pilih Ayat</label>
                <select id="pilihAyat" class="select">
                    @foreach($surahAktif['ayat'] as $a)
                        <option value="{{ $a['nomorAyat'] }}" {{ (int)$a['nomorAyat'] === (int)$ayatAktif['nomorAyat'] ? 'selected' : '' }}>
                            Ayat {{ $a['nomorAyat'] }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div style="display:flex; gap:8px;">
                <button type="button" id="btnPrevAyat" class="btn btn-outline btn-sm">&larr; Sebelumnya</button>
                <button type="button" id="btnNextAyat" class="btn btn-outline btn-sm">Berikutnya &rarr;</button>
            </div>
        </div>
    </div>

    <div class="studio-layout">
        <!-- Kolom Kiri: Ayat & Hasil Evaluasi -->
        <div>
            <div class="ayah-stage">
                <div style="display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap;">
                    <span class="badge badge-emerald" id="labelSuratAyat">
                        QS. {{ $surahAktif['namaLatin'] }} : {{ $ayatAktif['nomorAyat'] }}
                    </span>

                    <div style="display:flex; gap:8px; align-items:center;">
                        <button type="button" id="btnPutarContoh" class="btn btn-outline btn-sm" {{ empty($ayatAktif['audio']) ? 'style=display:none;' : '' }}>
                            &#9654; Dengarkan Murottal Qari
                        </button>
                    </div>
                </div>

                <div id="teksArabTajwid" class="font-arab ayah-display">{!! $ayatAktif['teksTajwidHtml'] !!}</div>
                <div id="teksLatin" style="font-size:0.93rem; color:var(--emerald-700); font-style:italic; margin-bottom:6px;">{{ $ayatAktif['teksLatin'] }}</div>
                <div id="teksIndo" style="font-size:0.95rem; color:var(--ink-700);">{{ $ayatAktif['teksIndonesia'] }}</div>

                <div style="display:flex; flex-wrap:wrap; gap:7px; margin-top:18px; padding-top:14px; border-top:1px solid var(--border-soft);">
                    @foreach($legend as $lg)
                        <span style="display:inline-flex; align-items:center; gap:6px; font-size:0.75rem; font-weight:600; color:var(--ink-700); background:#FFFFFF; border:1px solid var(--border-soft); padding:3px 10px; border-radius:999px;">
                            <span style="width:8px; height:8px; border-radius:50%; background:{{ $lg['warna'] }};"></span>
                            {{ $lg['label'] }}
                        </span>
                    @endforeach
                </div>
            </div>

            <!-- Panel Hasil Evaluasi -->
            <div class="card" id="panelHasil" style="margin-top:20px;">
                <div style="display:flex; align-items:center; gap:16px; margin-bottom:16px;">
                    <div class="score-ring" id="skorLingkaran">--%</div>
                    <div>
                        <span class="badge badge-sand" id="badgeModeHasil" style="margin-bottom:6px;">Menunggu Rekaman Bacaan</span>
                        <h3 style="font-size:1.12rem; color:var(--emerald-900);" id="judulHasil">Panduan Hukum Tajwid Ayat Ini</h3>
                        <p style="font-size:0.9rem; color:var(--ink-500);" id="ringkasanHasil">
                            Tekan tombol <strong>Mulai Rekam Bacaan</strong> di sebelah kanan, lalu bacalah ayat di atas dengan tartil.
                        </p>
                    </div>
                </div>

                <div id="kotakTranskripsi" style="display:none; background:var(--bg-sand); border-radius:var(--radius-sm); padding:12px 16px; margin-bottom:16px;">
                    <div style="font-size:0.76rem; font-weight:600; color:var(--ink-500); margin-bottom:4px;">LAFAZ YANG TERDENGAR:</div>
                    <div id="isiTranskripsi" class="font-arab" style="font-size:1.55rem; color:var(--emerald-900); text-align:right;"></div>
                </div>

                <div style="font-size:0.82rem; font-weight:700; color:var(--gold-700); text-transform:uppercase; letter-spacing:0.06em; margin-bottom:10px;">
                    Kaidah Tajwid pada Ayat Ini
                </div>

                <div id="daftarKaidah">
                    @foreach($kaidahAwal as $k)
                        <div class="rule-item">
                            <div class="rule-head">
                                <strong style="color:var(--emerald-900); font-size:0.94rem;">{{ $k['hukum'] }}</strong>
                                <div style="display:flex; align-items:center; gap:8px;">
                                    @if(!empty($k['potongan']))
                                        <span class="font-arab" style="font-size:1.35rem; background:#FFFFFF; padding:0 10px; border-radius:8px; border:1px solid var(--border-soft);">{{ $k['potongan'] }}</span>
                                    @endif
                                    <span class="badge badge-gold">Perhatikan</span>
                                </div>
                            </div>
                            <p style="font-size:0.87rem; color:var(--ink-700);">{{ $k['penjelasan'] }}</p>
                        </div>
                    @endforeach
                </div>

                <div id="wadahSaran" style="display:none; margin-top:14px; padding-top:14px; border-top:1px solid var(--border-soft);">
                    <div style="font-size:0.82rem; font-weight:700; color:var(--emerald-900); margin-bottom:8px;">Saran Penyempurnaan:</div>
                    <ul id="listSaran" style="padding-left:18px; font-size:0.89rem; color:var(--ink-700); display:flex; flex-direction:column; gap:5px;"></ul>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Kontrol Mikrofon -->
        <aside class="mic-panel card-arch">
            <h2 style="font-size:1.15rem; color:var(--emerald-900); margin-bottom:4px;">Mikrofon Tashih</h2>
            <p style="font-size:0.86rem; color:var(--ink-500);">Pastikan ruangan tenang dan posisikan mikrofon dekat saat membaca ayat.</p>

            <div class="wave-box">
                <div class="rec-status">
                    <span><span class="rec-dot" id="recDot"></span><span id="statusMic">Mikrofon Siap</span></span>
                    <span id="timerRekam" style="font-variant-numeric: tabular-nums; font-weight:700; color:var(--gold-500);">00:00 / 00:25</span>
                </div>
                <canvas id="waveCanvas" width="460" height="86"></canvas>
            </div>

            <div id="liveSpeechBox" style="display:none; background:var(--emerald-50); border:1px solid var(--emerald-100); border-radius:var(--radius-sm); padding:10px 14px; margin-bottom:14px;">
                <div style="font-size:0.74rem; color:var(--emerald-800); font-weight:600;">Deteksi Suara Langsung (ar-SA):</div>
                <div id="liveSpeechText" class="font-arab" style="font-size:1.35rem; text-align:right; color:var(--emerald-900); min-height:28px;"></div>
            </div>

            <div style="display:flex; flex-direction:column; gap:10px;">
                <button type="button" id="btnRekam" class="btn btn-primary" style="width:100%; padding:14px 20px; font-size:0.98rem;">
                    &#127908; Mulai Rekam Bacaan
                </button>

                <button type="button" id="btnEvaluasi" class="btn btn-gold" style="width:100%; display:none;">
                    Periksa Bacaan &amp; Tajwid Sekarang
                </button>
            </div>

            <div id="boxPlayback" style="display:none; margin-top:16px; padding-top:14px; border-top:1px solid var(--border-soft);">
                <div style="font-size:0.8rem; font-weight:600; color:var(--ink-500); margin-bottom:6px;">Putar Ulang Rekaman Anda:</div>
                <audio id="audioRekaman" controls style="width:100%; height:38px;"></audio>
            </div>

            <div id="pesanErrorMic" style="display:none; margin-top:14px; padding:12px 14px; border-radius:var(--radius-sm); background:var(--danger-bg); color:var(--danger); font-size:0.85rem;"></div>

            <div style="margin-top:18px; padding:14px; border-radius:var(--radius-sm); background:var(--bg-ivory); border:1px solid var(--border-soft); font-size:0.81rem; color:var(--ink-500);">
                <strong style="color:var(--emerald-900); display:block; margin-bottom:4px;">Tips Akurasi &amp; Biaya Rp 0:</strong>
                &bull; Bacaan dibatasi per 1 ayat (maks. 25 detik) agar fokus dan hemat kuota API.<br>
                &bull; Di Chrome/Edge, transkripsi Arab bekerja otomatis tanpa API key.<br>
                &bull; Isi <code>GEMINI_API_KEY</code> gratis di <code>.env</code> jika ingin AI mendengarkan langsung panjang mad &amp; dengung audio Anda.
            </div>
        </aside>
    </div>

    <audio id="contohAudioPlayer" preload="none" src="{{ $ayatAktif['audio'] ?? '' }}"></audio>

    @if(isset($materiTajwid) && $materiTajwid->isNotEmpty())
        <div class="section-divider" style="margin-top:34px;"><span>&#1758; Ringkasan Materi Hukum Tajwid</span></div>
        <div class="grid-3">
            @foreach($materiTajwid as $mt)
                <div class="card" style="padding:18px 20px; border-top:3px solid {{ $mt->warna_hex }};">
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:6px;">
                        <span class="badge badge-sand">{{ $mt->kategori }}</span>
                        <span class="font-arab" style="font-size:1.35rem; color:var(--emerald-900);">{{ $mt->contoh_arab }}</span>
                    </div>
                    <h3 style="font-size:1rem; color:var(--emerald-900); margin-bottom:4px;">{{ $mt->nama_hukum }}</h3>
                    <p style="font-size:0.85rem; color:var(--ink-700);">{{ $mt->penjelasan }}</p>
                </div>
            @endforeach
        </div>
    @endif
@endsection

@push('scripts')
<script>
    (function () {
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
        let surahData = @json($surahAktif);
        let currentAyat = @json($ayatAktif);

        const pilihSurat = document.getElementById('pilihSurat');
        const pilihAyat = document.getElementById('pilihAyat');
        const btnPrevAyat = document.getElementById('btnPrevAyat');
        const btnNextAyat = document.getElementById('btnNextAyat');
        const labelSuratAyat = document.getElementById('labelSuratAyat');
        const teksArabTajwid = document.getElementById('teksArabTajwid');
        const teksLatin = document.getElementById('teksLatin');
        const teksIndo = document.getElementById('teksIndo');
        const btnPutarContoh = document.getElementById('btnPutarContoh');
        const contohPlayer = document.getElementById('contohAudioPlayer');
        const linkMushafPenuh = document.getElementById('linkMushafPenuh');

        const btnRekam = document.getElementById('btnRekam');
        const btnEvaluasi = document.getElementById('btnEvaluasi');
        const recDot = document.getElementById('recDot');
        const statusMic = document.getElementById('statusMic');
        const timerRekam = document.getElementById('timerRekam');
        const waveCanvas = document.getElementById('waveCanvas');
        const ctx = waveCanvas.getContext('2d');
        const boxPlayback = document.getElementById('boxPlayback');
        const audioRekaman = document.getElementById('audioRekaman');
        const pesanErrorMic = document.getElementById('pesanErrorMic');
        const liveSpeechBox = document.getElementById('liveSpeechBox');
        const liveSpeechText = document.getElementById('liveSpeechText');

        const skorLingkaran = document.getElementById('skorLingkaran');
        const badgeModeHasil = document.getElementById('badgeModeHasil');
        const judulHasil = document.getElementById('judulHasil');
        const ringkasanHasil = document.getElementById('ringkasanHasil');
        const kotakTranskripsi = document.getElementById('kotakTranskripsi');
        const isiTranskripsi = document.getElementById('isiTranskripsi');
        const daftarKaidah = document.getElementById('daftarKaidah');
        const wadahSaran = document.getElementById('wadahSaran');
        const listSaran = document.getElementById('listSaran');

        let mediaRecorder = null;
        let mediaStream = null;
        let audioChunks = [];
        let recordedBlob = null;
        let isRecording = false;
        let recSeconds = 0;
        let timerInterval = null;
        let audioCtx = null;
        let analyser = null;
        let animFrame = null;
        let recognition = null;
        let browserTranscript = '';

        function drawIdleWave() {
            ctx.clearRect(0, 0, waveCanvas.width, waveCanvas.height);
            ctx.strokeStyle = 'rgba(201, 162, 85, 0.35)';
            ctx.lineWidth = 2;
            ctx.beginPath();
            ctx.moveTo(0, waveCanvas.height / 2);
            ctx.lineTo(waveCanvas.width, waveCanvas.height / 2);
            ctx.stroke();
        }
        drawIdleWave();

        function renderLiveWaveform() {
            if (!analyser || !isRecording) return;
            const bufferLen = analyser.frequencyBinCount;
            const dataArr = new Uint8Array(bufferLen);
            analyser.getByteFrequencyData(dataArr);

            ctx.clearRect(0, 0, waveCanvas.width, waveCanvas.height);
            const bars = 42;
            const step = Math.floor(bufferLen / bars);
            const barWidth = (waveCanvas.width / bars) - 3;

            for (let i = 0; i < bars; i++) {
                const val = dataArr[i * step] || 4;
                const barHeight = Math.max(4, (val / 255) * (waveCanvas.height - 10));
                const x = i * (barWidth + 3);
                const y = (waveCanvas.height - barHeight) / 2;

                ctx.fillStyle = val > 140 ? '#C9A255' : '#34D399';
                ctx.beginPath();
                ctx.roundRect ? ctx.roundRect(x, y, barWidth, barHeight, 3) : ctx.rect(x, y, barWidth, barHeight);
                ctx.fill();
            }

            animFrame = requestAnimationFrame(renderLiveWaveform);
        }

        // Navigasi Surat & Ayat Dinamis
        async function loadSurah(nomor, targetAyat = 1) {
            try {
                const res = await fetch(`/api/quran/surah/${nomor}`);
                const json = await res.json();
                if (!json.ok) return;

                surahData = json.surah;
                linkMushafPenuh.href = `/quran/${surahData.nomor}`;
                pilihAyat.innerHTML = '';
                (surahData.ayat || []).forEach((a) => {
                    const opt = document.createElement('option');
                    opt.value = a.nomorAyat;
                    opt.textContent = `Ayat ${a.nomorAyat}`;
                    pilihAyat.appendChild(opt);
                });

                selectAyat(targetAyat);
            } catch (e) {
                window.location.href = `/tajwid?surah=${nomor}&ayat=${targetAyat}`;
            }
        }

        function selectAyat(nomorAyat) {
            const list = surahData.ayat || [];
            const found = list.find((a) => Number(a.nomorAyat) === Number(nomorAyat)) || list[0];
            if (!found) return;

            currentAyat = found;
            pilihAyat.value = found.nomorAyat;
            labelSuratAyat.textContent = `QS. ${surahData.namaLatin} : ${found.nomorAyat}`;
            teksArabTajwid.innerHTML = found.teksTajwidHtml || found.teksArab;
            teksLatin.textContent = found.teksLatin || '';
            teksIndo.textContent = found.teksIndonesia || '';

            contohPlayer.pause();
            if (found.audio) {
                contohPlayer.src = found.audio;
                btnPutarContoh.style.display = 'inline-flex';
                btnPutarContoh.innerHTML = '&#9654; Dengarkan Murottal Qari';
            } else {
                btnPutarContoh.style.display = 'none';
            }

            const url = new URL(window.location.href);
            url.searchParams.set('surah', surahData.nomor);
            url.searchParams.set('ayat', found.nomorAyat);
            window.history.replaceState({}, '', url);
        }

        pilihSurat.addEventListener('change', () => loadSurah(pilihSurat.value, 1));
        pilihAyat.addEventListener('change', () => selectAyat(pilihAyat.value));
        btnPrevAyat.addEventListener('click', () => {
            const n = Number(currentAyat.nomorAyat);
            if (n > 1) selectAyat(n - 1);
        });
        btnNextAyat.addEventListener('click', () => {
            const n = Number(currentAyat.nomorAyat);
            if (n < (surahData.ayat || []).length) selectAyat(n + 1);
        });

        btnPutarContoh.addEventListener('click', () => {
            if (!contohPlayer.src) return;
            if (contohPlayer.paused) {
                contohPlayer.play();
                btnPutarContoh.innerHTML = '&#9208; Jeda Murottal';
            } else {
                contohPlayer.pause();
                btnPutarContoh.innerHTML = '&#9654; Dengarkan Murottal Qari';
            }
        });
        contohPlayer.addEventListener('ended', () => {
            btnPutarContoh.innerHTML = '&#9654; Dengarkan Murottal Qari';
        });

        // Web Speech API untuk Bahasa Arab (ar-SA)
        function startSpeechRecognition() {
            const SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;
            if (!SpeechRec) return;

            try {
                recognition = new SpeechRec();
                recognition.lang = 'ar-SA';
                recognition.continuous = true;
                recognition.interimResults = true;

                liveSpeechBox.style.display = 'block';
                liveSpeechText.textContent = '...';

                recognition.onresult = (event) => {
                    let finalStr = '';
                    let interimStr = '';
                    for (let i = 0; i < event.results.length; i++) {
                        const txt = event.results[i][0].transcript;
                        if (event.results[i].isFinal) {
                            finalStr += txt + ' ';
                        } else {
                            interimStr += txt;
                        }
                    }
                    browserTranscript = (finalStr + interimStr).trim();
                    liveSpeechText.textContent = browserTranscript || '...';
                };
                recognition.onerror = () => {};
                recognition.start();
            } catch (e) {
                recognition = null;
            }
        }

        function stopSpeechRecognition() {
            if (recognition) {
                try { recognition.stop(); } catch (e) {}
                recognition = null;
            }
        }

        // Rekaman Mikrofon
        async function startRecording() {
            pesanErrorMic.style.display = 'none';
            contohPlayer.pause();

            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                pesanErrorMic.textContent = 'Browser ini tidak mengizinkan akses mikrofon. Buka melalui localhost atau HTTPS.';
                pesanErrorMic.style.display = 'block';
                return;
            }

            try {
                mediaStream = await navigator.mediaDevices.getUserMedia({ audio: true });
                audioChunks = [];
                recordedBlob = null;
                browserTranscript = '';

                audioCtx = new (window.AudioContext || window.webkitAudioContext)();
                const source = audioCtx.createMediaStreamSource(mediaStream);
                analyser = audioCtx.createAnalyser();
                analyser.fftSize = 256;
                source.connect(analyser);

                const mimeOptions = ['audio/webm;codecs=opus', 'audio/webm', 'audio/mp4', 'audio/ogg'];
                let chosenMime = '';
                for (const m of mimeOptions) {
                    if (window.MediaRecorder && MediaRecorder.isTypeSupported(m)) {
                        chosenMime = m;
                        break;
                    }
                }

                mediaRecorder = chosenMime
                    ? new MediaRecorder(mediaStream, { mimeType: chosenMime })
                    : new MediaRecorder(mediaStream);

                mediaRecorder.ondataavailable = (e) => {
                    if (e.data && e.data.size > 0) audioChunks.push(e.data);
                };

                mediaRecorder.onstop = () => {
                    recordedBlob = new Blob(audioChunks, { type: mediaRecorder.mimeType || 'audio/webm' });
                    audioRekaman.src = URL.createObjectURL(recordedBlob);
                    boxPlayback.style.display = 'block';
                    btnEvaluasi.style.display = 'inline-flex';
                    evaluateRecitation();
                };

                mediaRecorder.start();
                isRecording = true;
                recSeconds = 0;
                recDot.classList.add('live');
                statusMic.textContent = 'Sedang Mendengarkan Bacaan...';
                btnRekam.innerHTML = '&#9209; Selesai &amp; Periksa Tajwid';
                btnRekam.classList.remove('btn-primary');
                btnRekam.classList.add('btn-danger');
                btnEvaluasi.style.display = 'none';

                startSpeechRecognition();
                renderLiveWaveform();

                timerInterval = setInterval(() => {
                    recSeconds++;
                    const secStr = String(recSeconds).padStart(2, '0');
                    timerRekam.textContent = `00:${secStr} / 00:25`;
                    if (recSeconds >= 25) {
                        stopRecording();
                    }
                }, 1000);
            } catch (err) {
                pesanErrorMic.textContent = 'Izin mikrofon ditolak atau perangkat mikrofon tidak ditemukan: ' + (err.message || err);
                pesanErrorMic.style.display = 'block';
            }
        }

        function stopRecording() {
            if (!isRecording) return;
            isRecording = false;
            clearInterval(timerInterval);
            cancelAnimationFrame(animFrame);
            stopSpeechRecognition();

            if (mediaRecorder && mediaRecorder.state !== 'inactive') {
                mediaRecorder.stop();
            }
            if (mediaStream) {
                mediaStream.getTracks().forEach((t) => t.stop());
            }
            if (audioCtx) {
                audioCtx.close().catch(() => {});
            }

            recDot.classList.remove('live');
            statusMic.textContent = 'Rekaman Selesai — Mengevaluasi...';
            btnRekam.innerHTML = '&#127908; Rekam Ulang Bacaan';
            btnRekam.classList.remove('btn-danger');
            btnRekam.classList.add('btn-primary');
            drawIdleWave();
        }

        btnRekam.addEventListener('click', () => {
            if (isRecording) {
                stopRecording();
            } else {
                startRecording();
            }
        });

        btnEvaluasi.addEventListener('click', evaluateRecitation);

        async function evaluateRecitation() {
            if (!recordedBlob) return;

            btnEvaluasi.disabled = true;
            btnEvaluasi.textContent = 'Menganalisis Bacaan & Tajwid...';
            badgeModeHasil.textContent = 'Sedang Memeriksa...';

            const ext = (recordedBlob.type || '').includes('mp4') ? 'm4a' : ((recordedBlob.type || '').includes('ogg') ? 'ogg' : 'webm');
            const fd = new FormData();
            fd.append('surah_nomor', surahData.nomor);
            fd.append('surah_nama', surahData.namaLatin);
            fd.append('ayat_nomor', currentAyat.nomorAyat);
            fd.append('teks_arab', currentAyat.teksArab);
            fd.append('durasi_detik', recSeconds);
            fd.append('transkripsi_browser', browserTranscript);
            fd.append('audio', recordedBlob, `bacaan.${ext}`);

            try {
                const res = await fetch('{{ route('tajwid.evaluasi') }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                    body: fd,
                });

                const json = await res.json();
                if (!res.ok || !json.ok) {
                    throw new Error(json.message || 'Gagal mengevaluasi bacaan.');
                }

                renderEvaluation(json.hasil);
                statusMic.textContent = 'Evaluasi Selesai (Tersimpan ke Riwayat)';
            } catch (err) {
                pesanErrorMic.textContent = 'Terjadi kendala saat mengirim evaluasi: ' + err.message;
                pesanErrorMic.style.display = 'block';
                statusMic.textContent = 'Siap Merekam';
            } finally {
                btnEvaluasi.disabled = false;
                btnEvaluasi.textContent = 'Periksa Ulang Rekaman Ini';
            }
        }

        function escapeHtml(str) {
            const div = document.createElement('div');
            div.textContent = str || '';
            return div.innerHTML;
        }

        function renderEvaluation(hasil) {
            skorLingkaran.textContent = `${hasil.skor}%`;
            skorLingkaran.style.borderColor = hasil.skor >= 80 ? 'var(--success)' : 'var(--gold-600)';
            badgeModeHasil.textContent = hasil.label_mode || 'Evaluasi Tajwid';
            judulHasil.textContent = hasil.skor >= 85
                ? 'Bacaan Sangat Baik & Tartil'
                : (hasil.skor >= 65 ? 'Bacaan Cukup Baik, Perlu Penyempurnaan' : 'Mari Ulangi Perlahan dengan Tartil');
            ringkasanHasil.textContent = hasil.ringkasan || '';

            if (hasil.transkripsi) {
                kotakTranskripsi.style.display = 'block';
                isiTranskripsi.textContent = hasil.transkripsi;
            }

            const rules = Array.isArray(hasil.hukum_tajwid) ? hasil.hukum_tajwid : [];
            daftarKaidah.innerHTML = rules.map((r) => {
                const isTepat = r.status === 'tepat';
                const badgeCls = isTepat ? 'badge-success' : 'badge-warning';
                const badgeTxt = isTepat ? 'Sudah Tepat' : 'Perlu Perhatian';
                const potHtml = r.potongan
                    ? `<span class="font-arab" style="font-size:1.35rem; background:#FFFFFF; padding:0 10px; border-radius:8px; border:1px solid var(--border-soft);">${escapeHtml(r.potongan)}</span>`
                    : '';

                return `
                    <div class="rule-item">
                        <div class="rule-head">
                            <strong style="color:var(--emerald-900); font-size:0.94rem;">${escapeHtml(r.hukum)}</strong>
                            <div style="display:flex; align-items:center; gap:8px;">
                                ${potHtml}
                                <span class="badge ${badgeCls}">${badgeTxt}</span>
                            </div>
                        </div>
                        <p style="font-size:0.87rem; color:var(--ink-700);">${escapeHtml(r.penjelasan)}</p>
                    </div>
                `;
            }).join('');

            const saran = Array.isArray(hasil.saran_perbaikan) ? hasil.saran_perbaikan : [];
            if (saran.length > 0) {
                wadahSaran.style.display = 'block';
                listSaran.innerHTML = saran.map((s) => `<li>${escapeHtml(s)}</li>`).join('');
            }
        }
    })();
</script>
@endpush
