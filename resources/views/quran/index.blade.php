@extends('layouts.app')

@section('title', 'Mushaf Al-Qur\'an Digital — Tashih Ibadah')

@push('styles')
<style>
    .mushaf-header {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 20px;
        margin-bottom: 24px;
        flex-wrap: wrap;
    }

    .mushaf-controls {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        width: 100%;
        max-width: 540px;
    }

    .surah-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
    }

    .surah-card {
        background: var(--bg-surface);
        border: 1px solid var(--border-soft);
        border-radius: var(--radius-md);
        padding: 18px 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        transition: all 0.18s ease;
    }

    .surah-card:hover {
        border-color: var(--gold-600);
        box-shadow: var(--shadow-hover);
        transform: translateY(-2px);
    }

    .medallion {
        width: 40px;
        height: 40px;
        border-radius: 11px;
        background: var(--emerald-50);
        border: 1px solid var(--emerald-100);
        color: var(--emerald-900);
        font-weight: 700;
        font-size: 0.86rem;
        display: grid;
        place-items: center;
        flex-shrink: 0;
    }

    .filter-pill {
        padding: 9px 15px;
        border-radius: 999px;
        border: 1px solid var(--border-strong);
        background: var(--bg-surface);
        font-size: 0.84rem;
        font-weight: 600;
        color: var(--ink-700);
        cursor: pointer;
    }

    .filter-pill.active {
        background: var(--emerald-900);
        color: #FFFFFF;
        border-color: var(--emerald-900);
    }

    @media (max-width: 960px) {
        .surah-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }

    @media (max-width: 640px) {
        .surah-grid { grid-template-columns: 1fr; }
    }
</style>
@endpush

@section('content')
    <div class="mushaf-header">
        <div>
            <span class="badge badge-gold" style="margin-bottom:8px;">Mushaf Digital &bull; Tajwid Warna &bull; Murottal</span>
            <h1 style="font-size:1.85rem; color:var(--emerald-900); letter-spacing:-0.02em;">Al-Qur'an Al-Karim</h1>
            <p style="color:var(--ink-500); font-size:0.93rem;">Pilih surat untuk membaca dengan penanda hukum tajwid atau langsung melatih bacaan per ayat.</p>
        </div>

        <div class="mushaf-controls">
            <input type="search" id="cariSurat" class="input" placeholder="Cari nama surat, arti, atau nomor (mis. Al-Fatihah, 112)..." style="flex:1; min-width:230px;">
            <div style="display:flex; gap:6px;">
                <button type="button" class="filter-pill active" data-filter="all">Semua</button>
                <button type="button" class="filter-pill" data-filter="Mekah">Makkiyah</button>
                <button type="button" class="filter-pill" data-filter="Madinah">Madaniyah</button>
            </div>
        </div>
    </div>

    <div class="surah-grid" id="daftarSurat">
        @foreach($surahs as $s)
            <a href="{{ route('quran.show', $s['nomor']) }}"
               class="surah-card"
               data-search="{{ strtolower($s['nomor'].' '.$s['namaLatin'].' '.$s['arti']) }}"
               data-tempat="{{ $s['tempatTurun'] }}">
                <div style="display:flex; align-items:center; gap:13px; min-width:0;">
                    <span class="medallion">{{ $s['nomor'] }}</span>
                    <div style="min-width:0;">
                        <div style="font-weight:700; color:var(--emerald-900); font-size:0.98rem;">{{ $s['namaLatin'] }}</div>
                        <div style="font-size:0.8rem; color:var(--ink-500); white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                            {{ $s['arti'] }} &bull; {{ $s['jumlahAyat'] }} Ayat
                        </div>
                    </div>
                </div>
                <div style="text-align:right; flex-shrink:0;">
                    <div class="font-arab" style="font-size:1.45rem; color:var(--emerald-900); line-height:1.3;">{{ $s['nama'] }}</div>
                    <span style="font-size:0.72rem; color:var(--ink-400);">{{ $s['tempatTurun'] === 'Mekah' ? 'Makkiyah' : 'Madaniyah' }}</span>
                </div>
            </a>
        @endforeach
    </div>

    <div id="kosongPesan" class="card" style="display:none; text-align:center; margin-top:16px; color:var(--ink-500);">
        Surat yang Anda cari tidak ditemukan.
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const input = document.getElementById('cariSurat');
        const cards = Array.from(document.querySelectorAll('.surah-card'));
        const pills = Array.from(document.querySelectorAll('.filter-pill'));
        const emptyBox = document.getElementById('kosongPesan');
        let activeFilter = 'all';

        function applyFilter() {
            const q = (input.value || '').trim().toLowerCase();
            let visible = 0;

            cards.forEach((card) => {
                const matchText = !q || card.dataset.search.includes(q);
                const matchPlace = activeFilter === 'all' || card.dataset.tempat === activeFilter;
                const show = matchText && matchPlace;
                card.style.display = show ? 'flex' : 'none';
                if (show) visible++;
            });

            emptyBox.style.display = visible === 0 ? 'block' : 'none';
        }

        input.addEventListener('input', applyFilter);
        pills.forEach((btn) => {
            btn.addEventListener('click', () => {
                pills.forEach((b) => b.classList.remove('active'));
                btn.classList.add('active');
                activeFilter = btn.dataset.filter;
                applyFilter();
            });
        });
    })();
</script>
@endpush
