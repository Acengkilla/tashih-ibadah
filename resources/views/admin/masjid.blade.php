@extends('layouts.app')

@section('title', 'Moderasi & Data Masjid Publik — Customer Service')

@section('content')
    @include('admin._nav')

    <div class="grid-2" style="align-items:start; grid-template-columns: 0.9fr 1.3fr;">
        <div class="card card-arch">
            <h2 style="font-size:1.1rem; color:var(--emerald-900); margin-bottom:10px;">Tambah Data Masjid Baru</h2>
            <p style="font-size:0.82rem; color:var(--ink-500); margin-bottom:12px;">
                Masjid yang ditambahkan atau disetujui oleh CS langsung muncul di fitur Peta Google Maps Masjid Terdekat.
            </p>
            <form action="{{ route('admin.masjid.store') }}" method="POST" style="display:flex; flex-direction:column; gap:11px;">
                @csrf
                <div>
                    <label style="display:block; font-size:0.78rem; font-weight:600; color:var(--ink-500); margin-bottom:4px;">Nama Masjid</label>
                    <input type="text" name="nama" class="input" placeholder="Mis. Masjid Raya Bogor" required>
                </div>
                <div class="grid-2" style="gap:10px;">
                    <div>
                        <label style="display:block; font-size:0.78rem; font-weight:600; color:var(--ink-500); margin-bottom:4px;">Kota / Kabupaten</label>
                        <input type="text" name="kota" class="input" placeholder="Bogor" required>
                    </div>
                    <div>
                        <label style="display:block; font-size:0.78rem; font-weight:600; color:var(--ink-500); margin-bottom:4px;">Fasilitas</label>
                        <input type="text" name="fasilitas" class="input" placeholder="Parkir, Wudhu, Akses Difabel">
                    </div>
                </div>
                <div>
                    <label style="display:block; font-size:0.78rem; font-weight:600; color:var(--ink-500); margin-bottom:4px;">Alamat Lengkap</label>
                    <input type="text" name="alamat" class="input" placeholder="Jl. Pajajaran No. 10..." required>
                </div>
                <div class="grid-2" style="gap:10px;">
                    <div>
                        <label style="display:block; font-size:0.78rem; font-weight:600; color:var(--ink-500); margin-bottom:4px;">Latitude</label>
                        <input type="number" step="any" name="latitude" class="input" placeholder="-6.605120" required>
                    </div>
                    <div>
                        <label style="display:block; font-size:0.78rem; font-weight:600; color:var(--ink-500); margin-bottom:4px;">Longitude</label>
                        <input type="number" step="any" name="longitude" class="input" placeholder="106.808750" required>
                    </div>
                </div>
                <div>
                    <label style="display:block; font-size:0.78rem; font-weight:600; color:var(--ink-500); margin-bottom:4px;">Keterangan Tambahan</label>
                    <input type="text" name="keterangan" class="input" placeholder="Buka 24 jam untuk umum">
                </div>
                <button type="submit" class="btn btn-primary">Simpan ke Peta Publik</button>
            </form>
        </div>

        <div style="display:flex; flex-direction:column; gap:12px;">
            @forelse($masjidList as $ms)
                <div class="card" style="padding:18px 20px; display:flex; align-items:flex-start; justify-content:space-between; gap:14px; {{ !$ms->terverifikasi ? 'border-color:var(--gold-600); background:#FFFDF7;' : '' }}">
                    <div>
                        <div style="display:flex; align-items:center; gap:8px; margin-bottom:4px; flex-wrap:wrap;">
                            <span class="badge badge-emerald">{{ $ms->kota }}</span>
                            @if($ms->terverifikasi)
                                <span class="badge badge-success">Terbit di Peta</span>
                            @else
                                <span class="badge badge-warning">Usulan Publik — Menunggu CS</span>
                            @endif
                            <strong style="font-size:1.02rem; color:var(--emerald-900);">{{ $ms->nama }}</strong>
                        </div>
                        <div style="font-size:0.86rem; color:var(--ink-700);">{{ $ms->alamat }}</div>
                        @if($ms->fasilitas)
                            <div style="font-size:0.8rem; color:var(--gold-700); margin-top:4px;">Fasilitas: {{ $ms->fasilitas }}</div>
                        @endif
                        <div style="font-size:0.76rem; color:var(--ink-400); margin-top:3px;">
                            Koordinat: {{ $ms->latitude }}, {{ $ms->longitude }}
                        </div>
                    </div>
                    <div style="display:flex; gap:6px; flex-wrap:wrap;">
                        @if(!$ms->terverifikasi)
                            <form action="{{ route('admin.masjid.verifikasi', $ms) }}" method="POST">
                                @csrf
                                @method('PUT')
                                <button type="submit" class="btn btn-primary btn-sm">Setujui</button>
                            </form>
                        @endif
                        <a href="https://www.google.com/maps/search/?api=1&query={{ $ms->latitude }},{{ $ms->longitude }}" target="_blank" rel="noopener" class="btn btn-outline btn-sm">Maps</a>
                        <form action="{{ route('admin.masjid.destroy', $ms) }}" method="POST" onsubmit="return confirm('Hapus data masjid ini?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline btn-sm" style="color:var(--danger);">Hapus</button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="card" style="text-align:center; color:var(--ink-500);">Belum ada data masjid.</div>
            @endforelse
        </div>
    </div>
@endsection
