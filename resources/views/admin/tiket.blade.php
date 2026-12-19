@extends('layouts.app')

@section('title', 'Antrean Tiket Bantuan — Customer Service')

@section('content')
    @include('admin._nav')

    <div class="card" style="margin-bottom:18px; padding:16px 20px;">
        <form method="GET" action="{{ route('admin.tiket') }}" style="display:grid; grid-template-columns: 1fr 1fr 0.8fr auto; gap:12px; align-items:end;">
            <div>
                <label style="display:block; font-size:0.78rem; font-weight:600; color:var(--ink-500); margin-bottom:4px;">Status Tiket</label>
                <select name="status" class="select">
                    <option value="">Semua Status</option>
                    <option value="terbuka" {{ request('status') === 'terbuka' ? 'selected' : '' }}>Terbuka (Belum Dibalas)</option>
                    <option value="diproses" {{ request('status') === 'diproses' ? 'selected' : '' }}>Sedang Diproses</option>
                    <option value="selesai" {{ request('status') === 'selesai' ? 'selected' : '' }}>Selesai</option>
                </select>
            </div>
            <div>
                <label style="display:block; font-size:0.78rem; font-weight:600; color:var(--ink-500); margin-bottom:4px;">Kategori Kendala</label>
                <select name="kategori" class="select">
                    <option value="">Semua Kategori</option>
                    @foreach($kategoriList as $k => $label)
                        <option value="{{ $k }}" {{ request('kategori') === $k ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label style="display:block; font-size:0.78rem; font-weight:600; color:var(--ink-500); margin-bottom:4px;">Prioritas</label>
                <select name="prioritas" class="select">
                    <option value="">Semua</option>
                    <option value="tinggi" {{ request('prioritas') === 'tinggi' ? 'selected' : '' }}>Prioritas Tinggi</option>
                    <option value="normal" {{ request('prioritas') === 'normal' ? 'selected' : '' }}>Normal</option>
                </select>
            </div>
            <div style="display:flex; gap:8px;">
                <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                <a href="{{ route('admin.tiket') }}" class="btn btn-outline btn-sm">Reset</a>
            </div>
        </form>
    </div>

    <div style="display:flex; flex-direction:column; gap:12px;">
        @forelse($tiketList as $tk)
            <div class="card" style="padding:18px 22px; display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap;">
                <div>
                    <div style="display:flex; align-items:center; gap:8px; margin-bottom:4px; flex-wrap:wrap;">
                        <span class="badge badge-emerald">{{ $tk->kode_tiket }}</span>
                        <span class="badge badge-sand">{{ $tk->labelKategori() }}</span>
                        @if($tk->prioritas === 'tinggi')
                            <span class="badge badge-warning">Prioritas Tinggi</span>
                        @endif
                        <span style="font-size:0.8rem; color:var(--ink-400);">&bull; {{ $tk->messages_count }} pesan</span>
                    </div>
                    <strong style="font-size:1.05rem; color:var(--emerald-900);">{{ $tk->subjek }}</strong>
                    <div style="font-size:0.83rem; color:var(--ink-500); margin-top:2px;">
                        Pengirim: <strong>{{ $tk->nama_pengirim }}</strong> ({{ $tk->email_pengirim }}) &bull; {{ $tk->created_at->format('d M Y, H:i') }}
                        @if($tk->handler)
                            &bull; Agen CS: {{ $tk->handler->name }}
                        @endif
                    </div>
                </div>

                <div style="display:flex; align-items:center; gap:10px;">
                    <span class="badge {{ $tk->status === 'selesai' ? 'badge-success' : ($tk->status === 'diproses' ? 'badge-gold' : 'badge-warning') }}">
                        {{ ucfirst($tk->status) }}
                    </span>
                    <a href="{{ route('admin.tiket.show', $tk) }}" class="btn btn-primary btn-sm">Buka &amp; Balas &rarr;</a>
                </div>
            </div>
        @empty
            <div class="card" style="text-align:center; color:var(--ink-500);">Tidak ada tiket bantuan ditemukan.</div>
        @endforelse
    </div>

    <div style="margin-top:18px;">{{ $tiketList->links() }}</div>
@endsection
