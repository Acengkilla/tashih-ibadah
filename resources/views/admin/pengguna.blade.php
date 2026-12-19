@extends('layouts.app')

@section('title', 'Dukungan Akun Pengguna Publik — Customer Service')

@section('content')
    @include('admin._nav')

    <div class="grid-2" style="align-items:start; grid-template-columns: 0.85fr 1.45fr;">
        <div class="card card-arch">
            <h2 style="font-size:1.1rem; color:var(--emerald-900); margin-bottom:14px;">Buat Akun Pengguna / Agen CS</h2>
            <form action="{{ route('admin.pengguna.store') }}" method="POST" style="display:flex; flex-direction:column; gap:12px;">
                @csrf
                <div>
                    <label style="display:block; font-size:0.78rem; font-weight:600; color:var(--ink-500); margin-bottom:4px;">Nama Lengkap</label>
                    <input type="text" name="name" class="input" placeholder="Nama lengkap" required>
                </div>
                <div>
                    <label style="display:block; font-size:0.78rem; font-weight:600; color:var(--ink-500); margin-bottom:4px;">Email</label>
                    <input type="email" name="email" class="input" placeholder="nama@email.com" required>
                </div>
                <div class="grid-2" style="gap:10px;">
                    <div>
                        <label style="display:block; font-size:0.78rem; font-weight:600; color:var(--ink-500); margin-bottom:4px;">Peran Akun</label>
                        <select name="role" class="select">
                            <option value="pengguna">Pengguna Publik</option>
                            <option value="admin">Admin Customer Service</option>
                        </select>
                    </div>
                    <div>
                        <label style="display:block; font-size:0.78rem; font-weight:600; color:var(--ink-500); margin-bottom:4px;">Kota Default</label>
                        <input type="text" name="kota_default" value="Bogor" class="input" required>
                    </div>
                </div>
                <div>
                    <label style="display:block; font-size:0.78rem; font-weight:600; color:var(--ink-500); margin-bottom:4px;">Kata Sandi Awal</label>
                    <input type="password" name="password" class="input" placeholder="Min. 6 karakter" required>
                </div>
                <button type="submit" class="btn btn-primary">Simpan Akun</button>
            </form>
        </div>

        <div class="card">
            <div style="display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:14px; flex-wrap:wrap;">
                <h2 style="font-size:1.1rem; color:var(--emerald-900);">Daftar Akun Pengguna Publik</h2>
                <form method="GET" action="{{ route('admin.pengguna') }}" style="display:flex; gap:6px;">
                    <input type="search" name="q" value="{{ request('q') }}" class="input" placeholder="Cari nama / email..." style="padding:7px 12px; font-size:0.84rem;">
                    <button type="submit" class="btn btn-outline btn-sm">Cari</button>
                </form>
            </div>

            <div style="overflow-x:auto;">
                <table style="width:100%; border-collapse:collapse; font-size:0.85rem;">
                    <thead>
                        <tr style="border-bottom:1px solid var(--border-soft); text-align:left; color:var(--ink-500);">
                            <th style="padding:10px 8px;">Pengguna</th>
                            <th style="padding:10px 8px;">Peran</th>
                            <th style="padding:10px 8px;">Latihan / Skor</th>
                            <th style="padding:10px 8px;">Bantuan Sandi (CS)</th>
                            <th style="padding:10px 8px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($users as $u)
                            <tr style="border-bottom:1px solid var(--border-soft);">
                                <td style="padding:10px 8px;">
                                    <strong style="color:var(--emerald-900);">{{ $u->name }}</strong>
                                    <div style="font-size:0.76rem; color:var(--ink-500);">{{ $u->email }} &bull; {{ $u->kota_default }}</div>
                                    @if($u->support_tickets_count > 0)
                                        <span class="badge badge-gold" style="font-size:0.7rem; padding:2px 7px; margin-top:3px;">{{ $u->support_tickets_count }} Tiket CS</span>
                                    @endif
                                </td>
                                <td style="padding:10px 8px;">
                                    <form action="{{ route('admin.pengguna.role', $u) }}" method="POST">
                                        @csrf
                                        @method('PUT')
                                        <select name="role" class="select" style="padding:5px 8px; font-size:0.79rem;" onchange="this.form.submit()">
                                            <option value="pengguna" {{ $u->role === 'pengguna' ? 'selected' : '' }}>Publik</option>
                                            <option value="admin" {{ $u->role === 'admin' ? 'selected' : '' }}>Agen CS</option>
                                        </select>
                                    </form>
                                </td>
                                <td style="padding:10px 8px;">
                                    {{ $u->practice_sessions_count }}x
                                    @if($u->practice_sessions_count > 0)
                                        <span style="color:var(--emerald-800); font-weight:700;">({{ (int) round((float) $u->rata_skor) }}%)</span>
                                    @endif
                                </td>
                                <td style="padding:10px 8px;">
                                    <form action="{{ route('admin.pengguna.reset', $u) }}" method="POST" style="display:flex; gap:5px;">
                                        @csrf
                                        <input type="text" name="password_baru" class="input" placeholder="Sandi baru" style="padding:5px 8px; font-size:0.78rem; width:105px;" required>
                                        <button type="submit" class="btn btn-outline btn-sm" style="padding:5px 9px; font-size:0.75rem;">Reset</button>
                                    </form>
                                </td>
                                <td style="padding:10px 8px;">
                                    @if($u->id !== auth()->id())
                                        <form action="{{ route('admin.pengguna.destroy', $u) }}" method="POST" onsubmit="return confirm('Hapus akun {{ $u->name }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline btn-sm" style="color:var(--danger); padding:5px 9px; font-size:0.75rem;">Hapus</button>
                                        </form>
                                    @else
                                        <span style="font-size:0.75rem; color:var(--ink-400);">Anda</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div style="margin-top:14px;">{{ $users->links() }}</div>
        </div>
    </div>
@endsection
