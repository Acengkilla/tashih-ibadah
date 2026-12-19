@extends('layouts.app')

@section('title', 'Riwayat Latihan Ibadah — Tashih Ibadah')

@section('content')
    <div style="display:flex; align-items:flex-end; justify-content:space-between; gap:16px; margin-bottom:22px; flex-wrap:wrap;">
        <div>
            <span class="badge badge-emerald" style="margin-bottom:8px;">Catatan Perkembangan</span>
            <h1 style="font-size:1.8rem; color:var(--emerald-900);">Riwayat Latihan Sholat &amp; Tajwid</h1>
            <p style="color:var(--ink-500); font-size:0.92rem;">Pantau konsistensi skor postur thuma'ninah sholat dan kelancaran tajwid bacaan Anda.</p>
        </div>

        <div style="display:flex; gap:8px;">
            <a href="{{ route('riwayat.index') }}" class="btn {{ !$tipe ? 'btn-primary' : 'btn-outline' }} btn-sm">Semua ({{ $ringkasan['total'] }})</a>
            <a href="{{ route('riwayat.index', ['tipe' => 'sholat']) }}" class="btn {{ $tipe === 'sholat' ? 'btn-primary' : 'btn-outline' }} btn-sm">Sholat ({{ $ringkasan['sholat_count'] }})</a>
            <a href="{{ route('riwayat.index', ['tipe' => 'tajwid']) }}" class="btn {{ $tipe === 'tajwid' ? 'btn-primary' : 'btn-outline' }} btn-sm">Tajwid ({{ $ringkasan['tajwid_count'] }})</a>
        </div>
    </div>

    @if(session('sukses'))
        <div class="card" style="padding:13px 18px; margin-bottom:16px; background:var(--success-bg); color:var(--success); border-color:#B7E1C7; font-weight:600; font-size:0.9rem;">
            {{ session('sukses') }}
        </div>
    @endif

    <div class="grid-2" style="margin-bottom:22px;">
        <div class="card" style="display:flex; align-items:center; justify-content:space-between;">
            <div>
                <div style="font-size:0.84rem; color:var(--ink-500);">Rata-rata Skor Postur Sholat</div>
                <div style="font-size:1.8rem; font-weight:700; color:var(--emerald-900);">{{ $ringkasan['rata_sholat'] }}%</div>
            </div>
            <a href="{{ route('sholat.index') }}" class="btn btn-outline btn-sm">Latih Sholat</a>
        </div>
        <div class="card" style="display:flex; align-items:center; justify-content:space-between;">
            <div>
                <div style="font-size:0.84rem; color:var(--ink-500);">Rata-rata Skor Bacaan Tajwid</div>
                <div style="font-size:1.8rem; font-weight:700; color:var(--emerald-900);">{{ $ringkasan['rata_tajwid'] }}%</div>
            </div>
            <a href="{{ route('tajwid.index') }}" class="btn btn-outline btn-sm">Latih Tajwid</a>
        </div>
    </div>

    @if($sesiList->isEmpty())
        <div class="card" style="text-align:center; padding:42px 24px;">
            <h3 style="color:var(--emerald-900); margin-bottom:8px;">Belum Ada Catatan Latihan</h3>
            <p style="color:var(--ink-500); font-size:0.92rem; margin-bottom:18px;">Mulai latihan gerakan sholat dengan kamera atau tes bacaan tajwid dengan mikrofon untuk melihat progres Anda di sini.</p>
            <div style="display:flex; justify-content:center; gap:10px; flex-wrap:wrap;">
                <a href="{{ route('sholat.index') }}" class="btn btn-primary btn-sm">Mulai Kamera Sholat</a>
                <a href="{{ route('tajwid.index') }}" class="btn btn-gold btn-sm">Mulai Mic Tajwid</a>
            </div>
        </div>
    @else
        <div style="display:flex; flex-direction:column; gap:12px;">
            @foreach($sesiList as $sesi)
                <div class="card" style="padding:18px 22px; display:flex; align-items:flex-start; justify-content:space-between; gap:16px; flex-wrap:wrap;">
                    <div style="flex:1; min-width:250px;">
                        <div style="display:flex; align-items:center; gap:8px; margin-bottom:6px; flex-wrap:wrap;">
                            <span class="badge {{ $sesi->tipe === 'sholat' ? 'badge-emerald' : 'badge-gold' }}">
                                {{ $sesi->tipe === 'sholat' ? 'Gerakan Sholat' : 'Bacaan Tajwid' }}
                            </span>
                            <strong style="font-size:1rem; color:var(--emerald-900);">{{ $sesi->judul }}</strong>
                            <span style="font-size:0.8rem; color:var(--ink-400);">&bull; {{ $sesi->created_at->format('d M Y, H:i') }}</span>
                            @if($sesi->durasi_detik > 0)
                                <span style="font-size:0.8rem; color:var(--ink-400);">&bull; {{ $sesi->durasi_detik }} dtk</span>
                            @endif
                        </div>
                        @if($sesi->ringkasan)
                            <p style="font-size:0.9rem; color:var(--ink-700);">{{ $sesi->ringkasan }}</p>
                        @endif
                    </div>

                    <div style="display:flex; align-items:center; gap:10px;">
                        <span class="badge {{ $sesi->skor >= 80 ? 'badge-success' : 'badge-warning' }}" style="font-size:0.9rem; padding:7px 14px;">
                            Skor {{ $sesi->skor }}%
                        </span>
                        <form action="{{ route('riwayat.destroy', $sesi) }}" method="POST" onsubmit="return confirm('Hapus catatan latihan ini?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline btn-sm" style="color:var(--danger); border-color:#F1C4C4;">Hapus</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>

        <div style="margin-top:20px;">
            {{ $sesiList->links() }}
        </div>
    @endif
@endsection
