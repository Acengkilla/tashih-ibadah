@extends('layouts.app')

@section('title', 'Daftar Akun — Tashih Ibadah')

@section('content')
    <div style="max-width:500px; margin:12px auto;">
        <div class="card card-arch" style="padding:32px;">
            <div style="text-align:center; margin-bottom:22px;">
                <span class="badge badge-emerald" style="margin-bottom:8px;">Pendaftaran Pengguna Publik</span>
                <h1 style="font-size:1.6rem; color:var(--emerald-900);">Buat Akun Gratis</h1>
                <p style="font-size:0.89rem; color:var(--ink-500);">Simpan seluruh catatan skor latihan sholat &amp; tajwid pribadi Anda serta kota jadwal sholat otomatis.</p>
            </div>

            @if($errors->any())
                <div style="background:var(--danger-bg); color:var(--danger); padding:11px 14px; border-radius:var(--radius-sm); font-size:0.86rem; margin-bottom:16px;">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('auth.register.submit') }}" method="POST" style="display:flex; flex-direction:column; gap:14px;">
                @csrf
                <div>
                    <label for="name" style="display:block; font-size:0.83rem; font-weight:600; color:var(--ink-700); margin-bottom:5px;">Nama Lengkap</label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" class="input" placeholder="Nama lengkap Anda" required>
                </div>

                <div>
                    <label for="email" style="display:block; font-size:0.83rem; font-weight:600; color:var(--ink-700); margin-bottom:5px;">Alamat Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" class="input" placeholder="nama@email.com" required>
                </div>

                <div>
                    <label for="kota_default" style="display:block; font-size:0.83rem; font-weight:600; color:var(--ink-700); margin-bottom:5px;">Kota Jadwal Sholat</label>
                    <select id="kota_default" name="kota_default" class="select">
                        @foreach($daftarKota as $kota)
                            <option value="{{ $kota }}" {{ old('kota_default', 'Bogor') === $kota ? 'selected' : '' }}>{{ $kota }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid-2" style="gap:12px;">
                    <div>
                        <label for="password" style="display:block; font-size:0.83rem; font-weight:600; color:var(--ink-700); margin-bottom:5px;">Kata Sandi</label>
                        <input type="password" id="password" name="password" class="input" placeholder="Min. 8 karakter (huruf & angka)" minlength="8" required>
                    </div>
                    <div>
                        <label for="password_confirmation" style="display:block; font-size:0.83rem; font-weight:600; color:var(--ink-700); margin-bottom:5px;">Ulangi Sandi</label>
                        <input type="password" id="password_confirmation" name="password_confirmation" class="input" placeholder="Ulangi sandi" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary" style="width:100%; margin-top:4px;">
                    Daftar &amp; Masuk
                </button>
            </form>

            <div style="margin-top:18px; padding-top:16px; border-top:1px solid var(--border-soft); text-align:center; font-size:0.88rem; color:var(--ink-500);">
                Sudah punya akun? <a href="{{ route('auth.login') }}" style="color:var(--emerald-800); font-weight:700;">Masuk di sini</a>
            </div>
        </div>
    </div>
@endsection
