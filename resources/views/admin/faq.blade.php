@extends('layouts.app')

@section('title', 'Kelola Artikel FAQ — Customer Service')

@section('content')
    @include('admin._nav')

    <div class="grid-2" style="align-items:start; grid-template-columns: 0.9fr 1.3fr;">
        <div class="card card-arch">
            <h2 style="font-size:1.1rem; color:var(--emerald-900); margin-bottom:14px;">Tambah FAQ Pusat Bantuan</h2>
            <form action="{{ route('admin.faq.store') }}" method="POST" style="display:flex; flex-direction:column; gap:12px;">
                @csrf
                <div>
                    <label style="display:block; font-size:0.78rem; font-weight:600; color:var(--ink-500); margin-bottom:4px;">Kategori Topik</label>
                    <input type="text" name="kategori" class="input" placeholder="Mis. Kamera & Mikrofon / Akun / Peta Masjid" required>
                </div>
                <div>
                    <label style="display:block; font-size:0.78rem; font-weight:600; color:var(--ink-500); margin-bottom:4px;">Pertanyaan Pengguna</label>
                    <input type="text" name="pertanyaan" class="input" placeholder="Bagaimana jika kamera tidak muncul di browser?" required>
                </div>
                <div>
                    <label style="display:block; font-size:0.78rem; font-weight:600; color:var(--ink-500); margin-bottom:4px;">Jawaban Panduan CS</label>
                    <textarea name="jawaban" rows="4" class="input" placeholder="Tulis langkah penyelesaian yang jelas untuk pengguna..." required></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Terbitkan FAQ</button>
            </form>
        </div>

        <div style="display:flex; flex-direction:column; gap:12px;">
            @forelse($faqList as $fq)
                <div class="card" style="padding:18px 20px;">
                    <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:12px;">
                        <div>
                            <span class="badge badge-sand" style="margin-bottom:6px;">{{ $fq->kategori }}</span>
                            <h3 style="font-size:1rem; color:var(--emerald-900);">{{ $fq->pertanyaan }}</h3>
                        </div>
                        <form action="{{ route('admin.faq.destroy', $fq) }}" method="POST" onsubmit="return confirm('Hapus artikel FAQ ini?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline btn-sm" style="color:var(--danger);">Hapus</button>
                        </form>
                    </div>
                    <p style="font-size:0.88rem; color:var(--ink-700); margin-top:8px;">{{ $fq->jawaban }}</p>
                </div>
            @empty
                <div class="card" style="text-align:center; color:var(--ink-500);">Belum ada artikel FAQ.</div>
            @endforelse
        </div>
    </div>
@endsection
