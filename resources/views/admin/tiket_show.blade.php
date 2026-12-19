@extends('layouts.app')

@section('title', 'Tangani Tiket '.$tiket->kode_tiket.' — Customer Service')

@section('content')
    @include('admin._nav')

    <div style="margin-bottom:14px;">
        <a href="{{ route('admin.tiket') }}" class="btn btn-outline btn-sm">&larr; Kembali ke Antrean Tiket</a>
    </div>

    <div class="grid-2" style="align-items:start; grid-template-columns: 1.35fr 0.85fr;">
        <!-- Kolom Kiri: Percakapan & Form Balasan CS -->
        <div>
            <div class="card card-arch" style="margin-bottom:16px;">
                <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:12px; flex-wrap:wrap;">
                    <div>
                        <div style="display:flex; gap:8px; margin-bottom:6px; flex-wrap:wrap;">
                            <span class="badge badge-emerald">{{ $tiket->kode_tiket }}</span>
                            <span class="badge badge-sand">{{ $tiket->labelKategori() }}</span>
                            @if($tiket->prioritas === 'tinggi')
                                <span class="badge badge-warning">Prioritas Tinggi</span>
                            @endif
                        </div>
                        <h1 style="font-size:1.3rem; color:var(--emerald-900);">{{ $tiket->subjek }}</h1>
                        <div style="font-size:0.83rem; color:var(--ink-500); margin-top:3px;">
                            Dari: <strong>{{ $tiket->nama_pengirim }}</strong> ({{ $tiket->email_pengirim }}) &bull; {{ $tiket->created_at->format('d M Y, H:i') }}
                        </div>
                    </div>

                    <form action="{{ route('admin.tiket.status', $tiket) }}" method="POST" style="display:flex; gap:6px; align-items:center;">
                        @csrf
                        @method('PUT')
                        <select name="status" class="select" style="padding:6px 10px; font-size:0.82rem;" onchange="this.form.submit()">
                            <option value="terbuka" {{ $tiket->status === 'terbuka' ? 'selected' : '' }}>Terbuka</option>
                            <option value="diproses" {{ $tiket->status === 'diproses' ? 'selected' : '' }}>Sedang Diproses</option>
                            <option value="selesai" {{ $tiket->status === 'selesai' ? 'selected' : '' }}>Selesai</option>
                        </select>
                    </form>
                </div>
            </div>

            <div style="display:flex; flex-direction:column; gap:12px; margin-bottom:18px;">
                @foreach($tiket->messages as $msg)
                    @php $isCs = $msg->pengirim_tipe === 'cs'; @endphp
                    <div class="card" style="padding:16px 20px; {{ $isCs ? 'background:var(--emerald-50); border-color:var(--emerald-100); margin-left:24px;' : 'margin-right:24px;' }}">
                        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:6px; font-size:0.8rem;">
                            <strong style="color:{{ $isCs ? 'var(--emerald-800)' : 'var(--ink-900)' }};">
                                {{ $isCs ? 'Agen CS ('.($msg->user?->name ?? 'CS').')' : $tiket->nama_pengirim }}
                            </strong>
                            <span style="color:var(--ink-400);">{{ $msg->created_at->format('d M Y, H:i') }}</span>
                        </div>
                        <p style="font-size:0.91rem; color:var(--ink-900); white-space:pre-line;">{{ $msg->pesan }}</p>
                    </div>
                @endforeach
            </div>

            <div class="card">
                <h3 style="font-size:1.02rem; color:var(--emerald-900); margin-bottom:10px;">Balas sebagai Customer Service</h3>
                <form action="{{ route('admin.tiket.balas', $tiket) }}" method="POST" style="display:flex; flex-direction:column; gap:12px;">
                    @csrf
                    <textarea name="pesan" rows="4" class="input" placeholder="Tulis solusi, panduan langkah perbaikan, atau jawaban ramah kepada pengguna..." required></textarea>
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap;">
                        <div style="display:flex; align-items:center; gap:8px; font-size:0.84rem;">
                            <span>Setel status setelah kirim:</span>
                            <select name="status_baru" class="select" style="width:auto; padding:7px 12px; font-size:0.84rem;">
                                <option value="diproses">Sedang Diproses</option>
                                <option value="selesai" selected>Selesai Ditangani</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary">Kirim Balasan CS</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Kolom Kanan: Konteks Diagnostik Akun Pengguna -->
        <aside class="card">
            <h3 style="font-size:1.02rem; color:var(--emerald-900); margin-bottom:10px;">Informasi &amp; Diagnostik Pengguna</h3>

            @if($tiket->user)
                <div style="background:var(--bg-ivory); padding:12px 14px; border-radius:var(--radius-sm); font-size:0.85rem; margin-bottom:14px;">
                    <div><strong>Akun Terdaftar:</strong> {{ $tiket->user->name }}</div>
                    <div><strong>Email:</strong> {{ $tiket->user->email }}</div>
                    <div><strong>Kota Jadwal:</strong> {{ $tiket->user->kota_default }}</div>
                    <div><strong>Bergabung:</strong> {{ $tiket->user->created_at->format('d M Y') }}</div>
                </div>

                <div style="font-size:0.8rem; font-weight:700; color:var(--gold-700); text-transform:uppercase; margin-bottom:8px;">
                    5 Log Nilai Latihan Terakhir Pengguna
                </div>

                @forelse($logLatihanUser as $log)
                    <div style="padding:8px 0; border-bottom:1px solid var(--border-soft); font-size:0.83rem; display:flex; justify-content:space-between; gap:8px;">
                        <div>
                            <strong style="color:var(--emerald-900);">{{ $log->judul }}</strong>
                            <div style="color:var(--ink-400); font-size:0.76rem;">{{ ucfirst($log->tipe) }} &bull; {{ $log->mode_analisis }} &bull; {{ $log->created_at->format('d M H:i') }}</div>
                        </div>
                        <span class="badge badge-sand">{{ $log->skor }}</span>
                    </div>
                @empty
                    <p style="font-size:0.83rem; color:var(--ink-500);">Pengguna ini belum memiliki catatan sesi latihan.</p>
                @endforelse
            @else
                <p style="font-size:0.86rem; color:var(--ink-500); background:var(--bg-ivory); padding:12px 14px; border-radius:var(--radius-sm);">
                    Tiket ini dikirim oleh pengunjung publik tanpa login akun (<strong>{{ $tiket->email_pengirim }}</strong>). Pengunjung dapat membaca balasan Anda menggunakan kode tiket <strong>{{ $tiket->kode_tiket }}</strong>.
                </p>
            @endif
        </aside>
    </div>
@endsection
