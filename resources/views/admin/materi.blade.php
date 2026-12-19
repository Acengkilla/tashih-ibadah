@extends('layouts.app')

@section('title', 'Kelola Konten Panduan Tajwid — Customer Service')

@section('content')
    @include('admin._nav')

    <div class="grid-2" style="align-items:start; grid-template-columns: 0.9fr 1.3fr;">
        <div class="card card-arch">
            <h2 style="font-size:1.1rem; color:var(--emerald-900); margin-bottom:14px;">Tambah Materi Hukum Tajwid</h2>
            <form action="{{ route('admin.materi.store') }}" method="POST" style="display:flex; flex-direction:column; gap:12px;">
                @csrf
                <div class="grid-2" style="gap:10px;">
                    <div>
                        <label style="display:block; font-size:0.78rem; font-weight:600; color:var(--ink-500); margin-bottom:4px;">Nama Hukum</label>
                        <input type="text" name="nama_hukum" class="input" placeholder="Mis. Idgham Bighunnah" required>
                    </div>
                    <div>
                        <label style="display:block; font-size:0.78rem; font-weight:600; color:var(--ink-500); margin-bottom:4px;">Kategori</label>
                        <input type="text" name="kategori" class="input" placeholder="Nun Sukun & Tanwin" required>
                    </div>
                </div>
                <div class="grid-2" style="gap:10px;">
                    <div>
                        <label style="display:block; font-size:0.78rem; font-weight:600; color:var(--ink-500); margin-bottom:4px;">Huruf Terkait</label>
                        <input type="text" name="huruf_arab" class="input" placeholder="ي ن م و">
                    </div>
                    <div>
                        <label style="display:block; font-size:0.78rem; font-weight:600; color:var(--ink-500); margin-bottom:4px;">Warna Penanda</label>
                        <input type="color" name="warna_hex" value="#165B46" class="input" style="height:42px; padding:4px;">
                    </div>
                </div>
                <div class="grid-2" style="gap:10px;">
                    <div>
                        <label style="display:block; font-size:0.78rem; font-weight:600; color:var(--ink-500); margin-bottom:4px;">Contoh Lafaz Arab</label>
                        <input type="text" name="contoh_arab" class="input" placeholder="مَنْ يَقُولُ" required>
                    </div>
                    <div>
                        <label style="display:block; font-size:0.78rem; font-weight:600; color:var(--ink-500); margin-bottom:4px;">Sumber Surat</label>
                        <input type="text" name="contoh_surat" class="input" placeholder="QS. Al-Baqarah: 8">
                    </div>
                </div>
                <div>
                    <label style="display:block; font-size:0.78rem; font-weight:600; color:var(--ink-500); margin-bottom:4px;">Penjelasan Cara Baca</label>
                    <textarea name="penjelasan" rows="3" class="input" placeholder="Jelaskan cara membaca makhraj & panjang dengungnya..." required></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Simpan Materi</button>
            </form>
        </div>

        <div style="display:flex; flex-direction:column; gap:12px;">
            @forelse($materiList as $m)
                <div class="card" style="padding:18px 20px; border-left:4px solid {{ $m->warna_hex }};">
                    <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:12px;">
                        <div>
                            <span class="badge badge-sand" style="margin-bottom:6px;">{{ $m->kategori }}</span>
                            <h3 style="font-size:1.05rem; color:var(--emerald-900);">{{ $m->nama_hukum }}</h3>
                        </div>
                        <div style="display:flex; align-items:center; gap:10px;">
                            <div class="font-arab" style="font-size:1.55rem; color:var(--emerald-900); background:var(--bg-ivory); padding:0 12px; border-radius:10px;">
                                {{ $m->contoh_arab }}
                            </div>
                            <form action="{{ route('admin.materi.destroy', $m) }}" method="POST" onsubmit="return confirm('Hapus materi ini?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline btn-sm" style="color:var(--danger);">Hapus</button>
                            </form>
                        </div>
                    </div>
                    <p style="font-size:0.88rem; color:var(--ink-700); margin-top:6px;">{{ $m->penjelasan }}</p>
                    @if($m->huruf_arab || $m->contoh_surat)
                        <div style="font-size:0.78rem; color:var(--ink-400); margin-top:6px;">
                            @if($m->huruf_arab) Huruf: <strong class="font-arab" style="font-size:1.05rem;">{{ $m->huruf_arab }}</strong> &bull; @endif
                            {{ $m->contoh_surat }}
                        </div>
                    @endif
                </div>
            @empty
                <div class="card" style="text-align:center; color:var(--ink-500);">Belum ada materi tajwid di database.</div>
            @endforelse
        </div>
    </div>
@endsection
