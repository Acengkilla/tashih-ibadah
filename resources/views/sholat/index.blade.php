@extends('layouts.app')

@section('title', 'Studio Tashih Gerakan Sholat (Kamera AI) — Tashih Ibadah')

@push('styles')
<style>
    .sholat-grid {
        display: grid;
        grid-template-columns: 1.35fr 0.85fr;
        gap: 22px;
        align-items: start;
    }

    .camera-card {
        background: var(--emerald-950);
        border-radius: 22px;
        padding: 18px;
        color: #FFFFFF;
        box-shadow: 0 18px 40px rgba(8, 41, 31, 0.18);
    }

    .viewport-wrap {
        position: relative;
        width: 100%;
        aspect-ratio: 16 / 10;
        background: #071E17;
        border-radius: 16px;
        overflow: hidden;
        border: 1px solid rgba(201, 162, 85, 0.25);
    }

    #camVideo, #poseCanvas {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .mirrored {
        transform: scaleX(-1);
    }

    .cam-placeholder {
        position: absolute;
        inset: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 24px;
        z-index: 5;
        background: radial-gradient(circle at center, rgba(18, 76, 59, 0.85), rgba(7, 30, 23, 0.96));
    }

    .hud-top {
        position: absolute;
        top: 14px;
        left: 14px;
        right: 14px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        z-index: 6;
        pointer-events: none;
    }

    .hud-pill {
        background: rgba(8, 41, 31, 0.82);
        backdrop-filter: blur(8px);
        border: 1px solid rgba(255, 255, 255, 0.16);
        color: #FFFFFF;
        padding: 6px 13px;
        border-radius: 999px;
        font-size: 0.8rem;
        font-weight: 600;
    }

    .hud-bottom {
        position: absolute;
        bottom: 14px;
        left: 14px;
        right: 14px;
        z-index: 6;
        background: rgba(8, 41, 31, 0.86);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(201, 162, 85, 0.3);
        border-radius: 14px;
        padding: 12px 16px;
        display: none;
    }

    .thumaninah-bar {
        width: 100%;
        height: 7px;
        background: rgba(255, 255, 255, 0.15);
        border-radius: 999px;
        overflow: hidden;
        margin-top: 8px;
    }

    .thumaninah-fill {
        height: 100%;
        width: 0%;
        background: linear-gradient(90deg, #C9A255, #34D399);
        transition: width 0.12s linear;
    }

    .metrics-row {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 10px;
        margin-top: 14px;
    }

    .metric-tile {
        background: rgba(255, 255, 255, 0.07);
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 12px;
        padding: 10px 12px;
        text-align: center;
    }

    .metric-tile small {
        display: block;
        font-size: 0.72rem;
        color: rgba(255, 255, 255, 0.65);
        margin-bottom: 2px;
    }

    .metric-tile strong {
        font-size: 1.15rem;
        color: #FFFFFF;
        font-variant-numeric: tabular-nums;
    }

    .gerakan-tabs {
        display: flex;
        flex-direction: column;
        gap: 9px;
    }

    .gerakan-btn {
        width: 100%;
        text-align: left;
        background: var(--bg-surface);
        border: 1px solid var(--border-soft);
        border-radius: var(--radius-md);
        padding: 13px 16px;
        cursor: pointer;
        transition: all 0.16s ease;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        font-family: inherit;
    }

    .gerakan-btn:hover {
        border-color: var(--gold-600);
        background: var(--bg-ivory);
    }

    .gerakan-btn.active {
        background: var(--emerald-900);
        color: #FFFFFF;
        border-color: var(--emerald-900);
        box-shadow: 0 8px 20px rgba(13, 59, 46, 0.18);
    }

    .gerakan-btn.done-step {
        border-color: var(--success);
    }

    @media (max-width: 960px) {
        .sholat-grid { grid-template-columns: 1fr; }
        .metrics-row { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
</style>
@endpush

@section('content')
    <div style="display:flex; align-items:flex-end; justify-content:space-between; gap:16px; margin-bottom:20px; flex-wrap:wrap;">
        <div>
            <span class="badge badge-emerald" style="margin-bottom:8px;">MediaPipe Pose AI &bull; 100% Diproses di Perangkat</span>
            <h1 style="font-size:1.85rem; color:var(--emerald-900);">Studio Tashih Gerakan Sholat</h1>
            <p style="color:var(--ink-500); font-size:0.92rem;">Posisikan kamera tampak samping/serong agar seluruh tubuh terlihat, lalu tahan setiap rukun selama 3 detik untuk melatih thuma'ninah.</p>
        </div>

        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <button type="button" id="btnModeRakaat" class="btn btn-outline btn-sm">
                Mode Urutan 1 Rakaat: Nonaktif
            </button>
            <button type="button" id="btnSimpanSesi" class="btn btn-gold btn-sm" disabled>
                Simpan Hasil Latihan
            </button>
        </div>
    </div>

    <div class="sholat-grid">
        <!-- Area Kamera & Metrik Sendi -->
        <div class="camera-card">
            <div class="viewport-wrap">
                <video id="camVideo" class="mirrored" playsinline muted></video>
                <canvas id="poseCanvas" class="mirrored"></canvas>

                <div class="hud-top">
                    <span class="hud-pill" id="hudGerakan">Target: Berdiri Tegak (Qiyam)</span>
                    <span class="hud-pill" id="hudStatusModel">Menunggu Kamera</span>
                </div>

                <div class="cam-placeholder" id="camPlaceholder">
                    <div style="width:58px; height:58px; border-radius:16px; background:rgba(201,162,85,0.18); color:var(--gold-500); display:grid; place-items:center; margin-bottom:14px;">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/>
                            <circle cx="12" cy="13" r="4"/>
                        </svg>
                    </div>
                    <h3 style="font-size:1.18rem; margin-bottom:6px;">Aktifkan Kamera Pendeteksi Postur</h3>
                    <p style="font-size:0.87rem; color:rgba(255,255,255,0.75); max-width:410px; margin-bottom:18px;">
                        Video kamera Anda tidak pernah direkam atau dikirim ke server. Letakkan perangkat 1,5 &ndash; 2,5 meter di samping sajadah.
                    </p>
                    <button type="button" id="btnMulaiKamera" class="btn btn-gold">
                        Aktifkan Kamera &amp; Mulai Deteksi
                    </button>
                </div>

                <div class="hud-bottom" id="hudFeedbackBox">
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:10px;">
                        <span id="teksKoreksi" style="font-size:0.9rem; font-weight:600;">Arahkan seluruh tubuh ke dalam bingkai kamera...</span>
                        <span id="teksThumaninah" style="font-size:0.8rem; color:var(--gold-500); font-weight:700; white-space:nowrap;">Thuma'ninah: 0.0 / 3.0 dtk</span>
                    </div>
                    <div class="thumaninah-bar">
                        <div class="thumaninah-fill" id="barThumaninah"></div>
                    </div>
                </div>
            </div>

            <div class="metrics-row">
                <div class="metric-tile">
                    <small>Akurasi Postur</small>
                    <strong id="metrikSkor">0%</strong>
                </div>
                <div class="metric-tile">
                    <small>Sudut Punggung</small>
                    <strong id="metrikPunggung">--&deg;</strong>
                </div>
                <div class="metric-tile">
                    <small>Sudut Lutut</small>
                    <strong id="metrikLutut">--&deg;</strong>
                </div>
                <div class="metric-tile">
                    <small>Gerakan Selesai</small>
                    <strong id="metrikSelesai">0 / 5</strong>
                </div>
            </div>

            <div style="display:flex; align-items:center; justify-content:space-between; gap:10px; margin-top:14px; flex-wrap:wrap;">
                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                    <button type="button" id="btnToggleKamera" class="btn btn-outline btn-sm" style="background:rgba(255,255,255,0.08); color:#FFF; border-color:rgba(255,255,255,0.2); display:none;">
                        Matikan Kamera
                    </button>
                    <button type="button" id="btnMirror" class="btn btn-outline btn-sm" style="background:rgba(255,255,255,0.08); color:#FFF; border-color:rgba(255,255,255,0.2);">
                        Cermin (Mirror): Aktif
                    </button>
                    <button type="button" id="btnGantiKamera" class="btn btn-outline btn-sm" style="background:rgba(255,255,255,0.08); color:#FFF; border-color:rgba(255,255,255,0.2);">
                        Ganti Kamera
                    </button>
                </div>
                <span id="notifSimpan" style="font-size:0.82rem; color:#34D399; font-weight:600;"></span>
            </div>
        </div>

        <!-- Panel Pilihan Gerakan & Panduan Fiqih -->
        <aside>
            <div style="font-size:0.8rem; font-weight:700; color:var(--gold-700); text-transform:uppercase; letter-spacing:0.07em; margin-bottom:10px;">
                Pilih Rukun Gerakan Sholat
            </div>

            <div class="gerakan-tabs" id="daftarGerakan">
                @foreach($gerakanList as $idx => $g)
                    <button type="button"
                            class="gerakan-btn {{ $idx === 0 ? 'active' : '' }}"
                            data-kode="{{ $g['kode'] }}">
                        <div>
                            <div style="font-weight:700; font-size:0.93rem;">{{ $idx + 1 }}. {{ $g['nama'] }}</div>
                            <div style="font-size:0.78rem; opacity:0.78;">Punggung: {{ $g['target_punggung'] }}</div>
                        </div>
                        <span class="font-arab" style="font-size:1.3rem; line-height:1.2;">{{ $g['arab'] }}</span>
                    </button>
                @endforeach
            </div>

            <div class="card card-arch" style="margin-top:16px;" id="kartuPanduan">
                <span class="badge badge-gold" style="margin-bottom:8px;" id="panduanArab">{{ $gerakanList[0]['arab'] }}</span>
                <h3 style="font-size:1.08rem; color:var(--emerald-900); margin-bottom:8px;" id="panduanNama">{{ $gerakanList[0]['nama'] }}</h3>
                <p style="font-size:0.89rem; color:var(--ink-700); margin-bottom:12px;" id="panduanDeskripsi">{{ $gerakanList[0]['panduan'] }}</p>

                <div style="background:var(--bg-ivory); border:1px solid var(--border-soft); border-radius:var(--radius-sm); padding:11px 13px; font-size:0.82rem; color:var(--ink-700); margin-bottom:10px;">
                    <div><strong>Sudut Punggung:</strong> <span id="panduanPunggung">{{ $gerakanList[0]['target_punggung'] }}</span></div>
                    <div><strong>Sudut Lutut:</strong> <span id="panduanLutut">{{ $gerakanList[0]['target_lutut'] }}</span></div>
                    <div><strong>Posisi Tangan:</strong> <span id="panduanTangan">{{ $gerakanList[0]['target_tangan'] }}</span></div>
                </div>

                <div style="font-size:0.8rem; color:var(--emerald-800); font-style:italic;" id="panduanDalil">
                    &ldquo;{{ $gerakanList[0]['dalil'] }}&rdquo;
                </div>
            </div>
        </aside>
    </div>
@endsection

@push('scripts')
<script type="module">
    import {
        FilesetResolver,
        PoseLandmarker
    } from "https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.14/+esm";

    const gerakanMeta = @json($gerakanList);
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

    const video = document.getElementById('camVideo');
    const canvas = document.getElementById('poseCanvas');
    const ctx = canvas.getContext('2d');
    const placeholder = document.getElementById('camPlaceholder');
    const btnMulai = document.getElementById('btnMulaiKamera');
    const btnToggleKamera = document.getElementById('btnToggleKamera');
    const btnMirror = document.getElementById('btnMirror');
    const btnGantiKamera = document.getElementById('btnGantiKamera');
    const btnModeRakaat = document.getElementById('btnModeRakaat');
    const btnSimpanSesi = document.getElementById('btnSimpanSesi');
    const notifSimpan = document.getElementById('notifSimpan');

    const hudGerakan = document.getElementById('hudGerakan');
    const hudStatusModel = document.getElementById('hudStatusModel');
    const hudFeedbackBox = document.getElementById('hudFeedbackBox');
    const teksKoreksi = document.getElementById('teksKoreksi');
    const teksThumaninah = document.getElementById('teksThumaninah');
    const barThumaninah = document.getElementById('barThumaninah');

    const metrikSkor = document.getElementById('metrikSkor');
    const metrikPunggung = document.getElementById('metrikPunggung');
    const metrikLutut = document.getElementById('metrikLutut');
    const metrikSelesai = document.getElementById('metrikSelesai');

    const gerakanButtons = Array.from(document.querySelectorAll('.gerakan-btn'));

    let poseLandmarker = null;
    let stream = null;
    let running = false;
    let mirrored = true;
    let facingMode = 'user';
    let activeKode = 'qiyam';
    let modeRakaat = false;
    const urutanRakaat = ['qiyam', 'ruku', 'itidal', 'sujud', 'duduk', 'sujud'];
    let rakaatStepIdx = 0;

    let holdSeconds = 0;
    let lastFrameTime = performance.now();
    let sessionStartTime = null;
    let completedSet = new Set();
    let scoreSamples = [];
    let lastVideoTime = -1;

    function playChime() {
        try {
            const ac = new (window.AudioContext || window.webkitAudioContext)();
            const osc = ac.createOscillator();
            const gain = ac.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(528, ac.currentTime);
            osc.frequency.exponentialRampToValueAtTime(792, ac.currentTime + 0.18);
            gain.gain.setValueAtTime(0.12, ac.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, ac.currentTime + 0.45);
            osc.connect(gain);
            gain.connect(ac.destination);
            osc.start();
            osc.stop(ac.currentTime + 0.45);
        } catch (e) {}
    }

    function setActiveGerakan(kode) {
        activeKode = kode;
        holdSeconds = 0;
        barThumaninah.style.width = '0%';

        const g = gerakanMeta.find((item) => item.kode === kode) || gerakanMeta[0];
        gerakanButtons.forEach((b) => b.classList.toggle('active', b.dataset.kode === kode));

        hudGerakan.textContent = modeRakaat
            ? `Rakaat (${rakaatStepIdx + 1}/${urutanRakaat.length}): ${g.nama}`
            : `Target: ${g.nama}`;

        document.getElementById('panduanArab').textContent = g.arab;
        document.getElementById('panduanNama').textContent = g.nama;
        document.getElementById('panduanDeskripsi').textContent = g.panduan;
        document.getElementById('panduanPunggung').textContent = g.target_punggung;
        document.getElementById('panduanLutut').textContent = g.target_lutut;
        document.getElementById('panduanTangan').textContent = g.target_tangan;
        document.getElementById('panduanDalil').textContent = `“${g.dalil}”`;
    }

    gerakanButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            modeRakaat = false;
            btnModeRakaat.textContent = 'Mode Urutan 1 Rakaat: Nonaktif';
            btnModeRakaat.classList.remove('btn-primary');
            btnModeRakaat.classList.add('btn-outline');
            setActiveGerakan(btn.dataset.kode);
        });
    });

    btnModeRakaat.addEventListener('click', () => {
        modeRakaat = !modeRakaat;
        rakaatStepIdx = 0;
        if (modeRakaat) {
            btnModeRakaat.textContent = 'Mode Urutan 1 Rakaat: Aktif';
            btnModeRakaat.classList.remove('btn-outline');
            btnModeRakaat.classList.add('btn-primary');
            setActiveGerakan(urutanRakaat[0]);
        } else {
            btnModeRakaat.textContent = 'Mode Urutan 1 Rakaat: Nonaktif';
            btnModeRakaat.classList.remove('btn-primary');
            btnModeRakaat.classList.add('btn-outline');
            setActiveGerakan(activeKode);
        }
    });

    btnMirror.addEventListener('click', () => {
        mirrored = !mirrored;
        video.classList.toggle('mirrored', mirrored);
        canvas.classList.toggle('mirrored', mirrored);
        btnMirror.textContent = `Cermin (Mirror): ${mirrored ? 'Aktif' : 'Nonaktif'}`;
    });

    btnGantiKamera.addEventListener('click', async () => {
        facingMode = facingMode === 'user' ? 'environment' : 'user';
        mirrored = facingMode === 'user';
        video.classList.toggle('mirrored', mirrored);
        canvas.classList.toggle('mirrored', mirrored);
        btnMirror.textContent = `Cermin (Mirror): ${mirrored ? 'Aktif' : 'Nonaktif'}`;
        if (running) {
            stopCamera();
            await startCamera();
        }
    });

    async function initPoseModel() {
        if (poseLandmarker) return;
        hudStatusModel.textContent = 'Memuat Model Pose AI...';

        const vision = await FilesetResolver.forVisionTasks(
            "https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.14/wasm"
        );

        const modelUrl = "https://storage.googleapis.com/mediapipe-models/pose_landmarker/pose_landmarker_lite/float16/1/pose_landmarker_lite.task";
        try {
            poseLandmarker = await PoseLandmarker.createFromOptions(vision, {
                baseOptions: { modelAssetPath: modelUrl, delegate: "GPU" },
                runningMode: "VIDEO",
                numPoses: 1,
            });
        } catch (gpuErr) {
            poseLandmarker = await PoseLandmarker.createFromOptions(vision, {
                baseOptions: { modelAssetPath: modelUrl, delegate: "CPU" },
                runningMode: "VIDEO",
                numPoses: 1,
            });
        }
    }

    async function startCamera() {
        try {
            btnMulai.disabled = true;
            btnMulai.textContent = 'Menyiapkan Kamera & Model AI...';

            await initPoseModel();

            stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode, width: { ideal: 960 }, height: { ideal: 600 } },
                audio: false,
            });

            video.srcObject = stream;
            await video.play();

            canvas.width = video.videoWidth || 960;
            canvas.height = video.videoHeight || 600;

            placeholder.style.display = 'none';
            hudFeedbackBox.style.display = 'block';
            btnToggleKamera.style.display = 'inline-flex';
            btnSimpanSesi.disabled = false;
            hudStatusModel.textContent = 'Kamera & AI Aktif';

            running = true;
            if (!sessionStartTime) sessionStartTime = Date.now();
            lastFrameTime = performance.now();
            requestAnimationFrame(predictLoop);
        } catch (err) {
            hudStatusModel.textContent = 'Gagal Membuka Kamera';
            alert('Tidak dapat mengakses kamera: ' + (err.message || err));
        } finally {
            btnMulai.disabled = false;
            btnMulai.textContent = 'Aktifkan Kamera & Mulai Deteksi';
        }
    }

    function stopCamera() {
        running = false;
        if (stream) {
            stream.getTracks().forEach((t) => t.stop());
            stream = null;
        }
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        placeholder.style.display = 'flex';
        hudFeedbackBox.style.display = 'none';
        btnToggleKamera.style.display = 'none';
        hudStatusModel.textContent = 'Kamera Nonaktif';
    }

    btnMulai.addEventListener('click', startCamera);
    btnToggleKamera.addEventListener('click', stopCamera);

    // Perhitungan geometri sudut sendi 2D
    function calcAngle(a, b, c) {
        const rad = Math.atan2(c.y - b.y, c.x - b.x) - Math.atan2(a.y - b.y, a.x - b.x);
        let deg = Math.abs((rad * 180.0) / Math.PI);
        if (deg > 180.0) deg = 360.0 - deg;
        return Math.round(deg);
    }

    // Kemiringan tulang punggung terhadap garis vertikal (0° = berdiri tegak, 90° = mendatar ruku')
    function calcTorsoTilt(shoulder, hip) {
        const dx = shoulder.x - hip.x;
        const dy = hip.y - shoulder.y; // positif bila bahu di atas pinggul
        const rad = Math.atan2(Math.abs(dx), Math.max(0.0001, dy));
        return Math.round((rad * 180.0) / Math.PI);
    }

    function evaluatePosture(lm, kode) {
        // Pilih sisi tubuh yang paling terlihat oleh kamera
        const leftVis = ((lm[11]?.visibility || 0) + (lm[23]?.visibility || 0) + (lm[25]?.visibility || 0)) / 3;
        const rightVis = ((lm[12]?.visibility || 0) + (lm[24]?.visibility || 0) + (lm[26]?.visibility || 0)) / 3;

        if (Math.max(leftVis, rightVis) < 0.35) {
            return {
                valid: false,
                score: 0,
                hipAngle: null,
                kneeAngle: null,
                message: 'Mundur sedikit agar bahu, pinggul, dan lutut terlihat jelas di kamera.',
            };
        }

        const useLeft = leftVis >= rightVis;
        const shoulder = useLeft ? lm[11] : lm[12];
        const elbow = useLeft ? lm[13] : lm[14];
        const wrist = useLeft ? lm[15] : lm[16];
        const hip = useLeft ? lm[23] : lm[24];
        const knee = useLeft ? lm[25] : lm[26];
        const ankle = useLeft ? lm[27] : lm[28];
        const nose = lm[0];

        const hipAngle = calcAngle(shoulder, hip, knee);
        const ankleVisible = (ankle?.visibility || 0) > 0.3;
        const kneeAngle = ankleVisible ? calcAngle(hip, knee, ankle) : 172;
        const torsoTilt = calcTorsoTilt(shoulder, hip);

        let score = 0;
        let message = '';

        if (kode === 'qiyam') {
            const spineScore = torsoTilt <= 14 ? 100 : Math.max(30, 100 - (torsoTilt - 14) * 3);
            const kneeScore = kneeAngle >= 160 ? 100 : Math.max(40, 100 - (160 - kneeAngle) * 2);
            // Cek posisi tangan bersedekap di antara dada & pinggul
            const lWrist = lm[15];
            const rWrist = lm[16];
            const chestY = shoulder.y + (hip.y - shoulder.y) * 0.25;
            const waistY = hip.y + 0.04;
            const folded = lWrist && rWrist
                && lWrist.y >= chestY && lWrist.y <= waistY
                && rWrist.y >= chestY && rWrist.y <= waistY;

            score = Math.round(spineScore * 0.5 + kneeScore * 0.25 + (folded ? 25 : 12));
            if (torsoTilt > 16) {
                message = 'Tegakkan punggung dan sejajarkan bahu menghadap kiblat.';
            } else if (!folded) {
                message = 'Punggung sudah tegak — letakkan tangan kanan di atas pergelangan tangan kiri (bersedekap).';
            } else {
                message = 'MasyaAllah, posisi berdiri qiyam & bersedekap sudah tegak dan tenang.';
            }
        } else if (kode === 'ruku') {
            // Ruku ideal: kemiringan punggung ~70°-105° terhadap vertikal atau sudut pinggul 75°-110°
            const diffBack = Math.min(Math.abs(90 - torsoTilt), Math.abs(90 - hipAngle));
            const backScore = diffBack <= 16 ? 100 : Math.max(25, 100 - (diffBack - 16) * 2.5);
            const legScore = kneeAngle >= 152 ? 100 : Math.max(35, 100 - (152 - kneeAngle) * 2.2);
            score = Math.round(backScore * 0.7 + legScore * 0.3);

            if (torsoTilt < 65 && hipAngle > 115) {
                message = 'Bungkukkan punggung lebih rendah hingga rata membentuk sudut ± 90°.';
            } else if (kneeAngle < 150) {
                message = 'Luruskan kedua lutut dan bertumpulah dengan telapak tangan memegang lutut.';
            } else {
                message = 'Posisi ruku\' sudah rata (± 90°) — tahan dengan tenang (thuma\'ninah).';
            }
        } else if (kode === 'itidal') {
            const spineScore = torsoTilt <= 14 ? 100 : Math.max(25, 100 - (torsoTilt - 14) * 3);
            const handsDown = wrist && wrist.y > hip.y - 0.05;
            score = Math.round(spineScore * 0.75 + (handsDown ? 25 : 12));

            if (torsoTilt > 15) {
                message = 'Bangkit hingga seluruh tulang punggung kembali berdiri tegak sempurna.';
            } else if (!handsDown) {
                message = 'Turunkan kedua tangan lurus tenang di samping badan saat i\'tidal.';
            } else {
                message = 'I\'tidal sudah tegak lurus sempurna — tahan sejenak sebelum turun sujud.';
            }
        } else if (kode === 'sujud') {
            // Sujud: kepala rendah mendekati lantai (nose.y >= hip.y - 0.08), pinggul & lutut terlipat
            const headLow = nose && (nose.y >= hip.y - 0.06);
            const hipFoldOk = hipAngle >= 30 && hipAngle <= 98;
            const kneeFoldOk = !ankleVisible || kneeAngle <= 115;
            const elbowAngle = calcAngle(shoulder, elbow, wrist);

            score = (headLow ? 45 : 15) + (hipFoldOk ? 35 : 15) + (kneeFoldOk ? 20 : 5);
            if (!headLow) {
                message = 'Turunkan dahi & hidung menyentuh tempat sujud hingga pinggul lebih tinggi dari kepala.';
            } else if (!hipFoldOk) {
                message = 'Sesuaikan jarak sujud dan angkat kedua siku agar tidak menempel rata di lantai.';
            } else {
                message = `Posisi sujud sudah baik (siku ${elbowAngle}°) — tahan tenang dengan thuma'ninah.`;
            }
        } else if (kode === 'duduk') {
            const uprightSeated = torsoTilt <= 22;
            const kneesFolded = !ankleVisible || kneeAngle <= 105 || (knee.y - hip.y < 0.18);
            score = (uprightSeated ? 55 : 25) + (kneesFolded ? 45 : 15);

            if (!kneesFolded) {
                message = 'Lipat kedua lutut duduk di atas lantai (duduk iftirasy / tawarruk).';
            } else if (!uprightSeated) {
                message = 'Tegakkan punggung saat duduk dan letakkan kedua telapak tangan di atas paha.';
            } else {
                message = 'Posisi duduk sudah tegak dan tenang — tahan thuma\'ninah.';
            }
        }

        return {
            valid: true,
            score: Math.max(0, Math.min(100, score)),
            hipAngle,
            kneeAngle,
            message,
        };
    }

    const POSE_CONNECTIONS = [
        [11, 12], [11, 13], [13, 15], [12, 14], [14, 16],
        [11, 23], [12, 24], [23, 24],
        [23, 25], [25, 27], [24, 26], [26, 28]
    ];

    function drawSkeleton(lm, goodPosture) {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        const lineColor = goodPosture ? '#34D399' : '#C9A255';

        ctx.lineWidth = 4;
        ctx.strokeStyle = lineColor;
        ctx.lineCap = 'round';

        for (const [i, j] of POSE_CONNECTIONS) {
            const a = lm[i];
            const b = lm[j];
            if (!a || !b || (a.visibility || 0) < 0.3 || (b.visibility || 0) < 0.3) continue;
            ctx.beginPath();
            ctx.moveTo(a.x * canvas.width, a.y * canvas.height);
            ctx.lineTo(b.x * canvas.width, b.y * canvas.height);
            ctx.stroke();
        }

        for (const idx of [0, 11, 12, 13, 14, 15, 16, 23, 24, 25, 26, 27, 28]) {
            const p = lm[idx];
            if (!p || (p.visibility || 0) < 0.3) continue;
            ctx.fillStyle = '#FFFFFF';
            ctx.strokeStyle = lineColor;
            ctx.lineWidth = 2.5;
            ctx.beginPath();
            ctx.arc(p.x * canvas.width, p.y * canvas.height, 5.5, 0, Math.PI * 2);
            ctx.fill();
            ctx.stroke();
        }
    }

    function predictLoop(now) {
        if (!running) return;
        const dt = Math.min(0.2, (now - lastFrameTime) / 1000);
        lastFrameTime = now;

        if (video.readyState >= 2 && video.currentTime !== lastVideoTime) {
            lastVideoTime = video.currentTime;
            if (canvas.width !== video.videoWidth && video.videoWidth > 0) {
                canvas.width = video.videoWidth;
                canvas.height = video.videoHeight;
            }

            const result = poseLandmarker.detectForVideo(video, now);
            const landmarks = result.landmarks?.[0];

            if (landmarks) {
                const ev = evaluatePosture(landmarks, activeKode);
                const isGood = ev.valid && ev.score >= 80;
                drawSkeleton(landmarks, isGood);

                metrikSkor.textContent = `${ev.score}%`;
                metrikPunggung.textContent = ev.hipAngle !== null ? `${ev.hipAngle}°` : '--°';
                metrikLutut.textContent = ev.kneeAngle !== null ? `${ev.kneeAngle}°` : '--°';
                teksKoreksi.textContent = ev.message;

                if (ev.valid) {
                    scoreSamples.push(ev.score);
                    if (scoreSamples.length > 300) scoreSamples.shift();
                }

                if (isGood) {
                    holdSeconds = Math.min(3.0, holdSeconds + dt);
                } else {
                    holdSeconds = Math.max(0, holdSeconds - dt * 0.6);
                }

                const pct = Math.min(100, (holdSeconds / 3.0) * 100);
                barThumaninah.style.width = `${pct}%`;
                teksThumaninah.textContent = `Thuma'ninah: ${holdSeconds.toFixed(1)} / 3.0 dtk`;

                if (holdSeconds >= 3.0) {
                    playChime();
                    completedSet.add(activeKode);
                    metrikSelesai.textContent = `${completedSet.size} / 5`;

                    const matchingBtn = gerakanButtons.find((b) => b.dataset.kode === activeKode);
                    if (matchingBtn) matchingBtn.classList.add('done-step');

                    holdSeconds = 0;
                    barThumaninah.style.width = '0%';

                    if (modeRakaat) {
                        if (rakaatStepIdx + 1 < urutanRakaat.length) {
                            rakaatStepIdx++;
                            setActiveGerakan(urutanRakaat[rakaatStepIdx]);
                        } else {
                            teksKoreksi.textContent = 'Alhamdulillah! Urutan 1 Rakaat penuh selesai dengan thuma\'ninah.';
                            modeRakaat = false;
                            btnModeRakaat.textContent = 'Mode Urutan 1 Rakaat: Selesai';
                        }
                    } else {
                        teksKoreksi.textContent = 'Thuma\'ninah 3 detik tercapai! Silakan lanjut ke gerakan berikutnya atau simpan latihan.';
                    }
                }
            } else {
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                teksKoreksi.textContent = 'Tubuh belum terdeteksi — pastikan pencahayaan cukup dan berdiri di depan kamera.';
            }
        }

        requestAnimationFrame(predictLoop);
    }

    btnSimpanSesi.addEventListener('click', async () => {
        if (scoreSamples.length === 0) {
            alert('Belum ada sampel postur yang terdeteksi kamera. Pastikan tubuh terlihat di kamera sebelum menyimpan.');
            return;
        }
        const recentSamples = scoreSamples.slice(-120).map((n) => Math.max(0, Math.min(100, Math.round(n))));
        const avgScore = Math.round(recentSamples.reduce((a, b) => a + b, 0) / recentSamples.length);
        const durasi = sessionStartTime ? Math.round((Date.now() - sessionStartTime) / 1000) : 0;
        const currentMeta = gerakanMeta.find((g) => g.kode === activeKode) || gerakanMeta[0];
        const judul = completedSet.size >= 4
            ? `Latihan Rakaat Sholat (${completedSet.size} Rukun)`
            : `Latihan ${currentMeta.nama}`;

        btnSimpanSesi.disabled = true;
        btnSimpanSesi.textContent = 'Menyimpan...';

        try {
            const res = await fetch('{{ route('sholat.simpan') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    gerakan: activeKode,
                    judul,
                    skor: avgScore,
                    durasi_detik: durasi,
                    ringkasan: `Menyelesaikan ${Math.max(1, completedSet.size)} rukun gerakan dengan rata-rata ketepatan postur ${avgScore}%.`,
                    detail: {
                        gerakan_selesai: Array.from(completedSet),
                        sampel_skor: recentSamples,
                    },
                }),
            });

            const json = await res.json();
            if (json.ok) {
                notifSimpan.textContent = '✓ Tersimpan ke Riwayat Latihan';
                setTimeout(() => { notifSimpan.textContent = ''; }, 4000);
            }
        } catch (e) {
            alert('Gagal menyimpan sesi latihan.');
        } finally {
            btnSimpanSesi.disabled = false;
            btnSimpanSesi.textContent = 'Simpan Hasil Latihan';
        }
    });
</script>
@endpush
