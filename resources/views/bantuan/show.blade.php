@extends('layouts.app')

@section('title', 'Tiket '.$tiket->kode_tiket.' — Customer Service Tashih Ibadah')

@section('content')
    <div style="max-width:820px; margin:0 auto;">
        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:14px; flex-wrap:wrap; gap:10px;">
            <a href="{{ route('bantuan.index') }}" class="btn btn-outline btn-sm">&larr; Kembali ke Pusat Bantuan</a>
            <span style="font-size:0.84rem; color:var(--ink-500);">Simpan kode tiket Anda: <strong>{{ $tiket->kode_tiket }}</strong></span>
        </div>

        @if(session('sukses'))
            <div class="card" style="padding:13px 18px; margin-bottom:16px; background:var(--success-bg); color:var(--success); border-color:#B7E1C7; font-weight:600; font-size:0.9rem;">
                {{ session('sukses') }}
            </div>
        @endif

        @if(!empty($aksesTokenTamu))
            <div class="card" style="padding:12px 16px; margin-bottom:16px; background:var(--bg-ivory); border:1px dashed var(--border-strong); font-size:0.83rem; color:var(--ink-700);">
                <strong>Simpan Tautan Rahasia Tiket Tamu Anda:</strong>
                <div style="margin-top:4px; word-break:break-all;">
                    <a href="{{ route('bantuan.tiket', ['kode' => $tiket->kode_tiket, 'token' => $aksesTokenTamu]) }}" style="color:var(--emerald-800); font-weight:600;">
                        {{ route('bantuan.tiket', ['kode' => $tiket->kode_tiket, 'token' => $aksesTokenTamu]) }}
                    </a>
                </div>
                <div style="margin-top:4px; font-size:0.78rem; color:var(--ink-500);">Token akses: <code>{{ $aksesTokenTamu }}</code> (diperlukan bila membuka tiket dari perangkat lain tanpa login).</div>
            </div>
        @endif

        <div class="card card-arch" style="margin-bottom:18px;">
            <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:14px; flex-wrap:wrap;">
                <div>
                    <div style="display:flex; align-items:center; gap:8px; margin-bottom:6px; flex-wrap:wrap;">
                        <span class="badge badge-emerald">{{ $tiket->kode_tiket }}</span>
                        <span class="badge badge-sand">{{ $tiket->labelKategori() }}</span>
                        @if($tiket->prioritas === 'tinggi')
                            <span class="badge badge-warning">Prioritas Tinggi</span>
                        @endif
                    </div>
                    <h1 style="font-size:1.35rem; color:var(--emerald-900);">{{ $tiket->subjek }}</h1>
                    <div style="font-size:0.83rem; color:var(--ink-500); margin-top:4px;">
                        Dikirim oleh <strong>{{ $tiket->nama_pengirim }}</strong> &bull; {{ $tiket->created_at->format('d M Y, H:i') }}
                        @if($tiket->handler)
                            &bull; Ditangani oleh CS: <strong>{{ $tiket->handler->name }}</strong>
                        @endif
                    </div>
                </div>

                <span class="badge {{ $tiket->status === 'selesai' ? 'badge-success' : ($tiket->status === 'diproses' ? 'badge-gold' : 'badge-warning') }}" style="font-size:0.88rem; padding:7px 14px;">
                    Status: {{ ucfirst($tiket->status) }}
                </span>
            </div>
        </div>

        <!-- Percakapan Tiket -->
        <div style="display:flex; flex-direction:column; gap:12px; margin-bottom:20px;">
            @foreach($tiket->messages as $msg)
                @php $isCs = $msg->pengirim_tipe === 'cs'; @endphp
                <div class="card" style="padding:16px 20px; {{ $isCs ? 'background:var(--emerald-50); border-color:var(--emerald-100); margin-left:28px;' : 'margin-right:28px;' }}">
                    <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:6px; font-size:0.8rem;">
                        <strong style="color:{{ $isCs ? 'var(--emerald-800)' : 'var(--ink-900)' }};">
                            {{ $isCs ? 'Customer Service ('.$msg->user?->name.')' : $tiket->nama_pengirim }}
                        </strong>
                        <span style="color:var(--ink-400);">{{ $msg->created_at->format('d M Y, H:i') }}</span>
                    </div>
                    <p style="font-size:0.92rem; color:var(--ink-900); white-space:pre-line;">{{ $msg->pesan }}</p>
                </div>
            @endforeach
        </div>

        <!-- Form Balas -->
        <div class="card">
            <h3 style="font-size:1rem; color:var(--emerald-900); margin-bottom:10px;">Kirim Pesan Tambahan</h3>
            <form action="{{ route('bantuan.balas', $tiket->kode_tiket) }}" method="POST" style="display:flex; flex-direction:column; gap:10px;">
                @csrf
                @if(!empty($aksesTokenTamu))
                    <input type="hidden" name="token" value="{{ $aksesTokenTamu }}">
                @elseif(request()->filled('token'))
                    <input type="hidden" name="token" value="{{ request('token') }}">
                @endif
                <textarea name="pesan" rows="3" class="input" placeholder="Tulis balasan atau informasi tambahan untuk Customer Service..." required></textarea>
                <div>
                    <button type="submit" class="btn btn-primary btn-sm">Kirim Balasan</button>
                </div>
            </form>
        </div>
    </div>
@endsection
