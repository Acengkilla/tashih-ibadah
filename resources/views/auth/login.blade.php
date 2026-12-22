@extends('layouts.app')

@section('title', 'Masuk Akun — Tashih Ibadah')

@section('content')
    <div style="max-width:480px; margin:12px auto;">
        <div class="card card-arch" style="padding:32px;">
            <div style="text-align:center; margin-bottom:22px;">
                <span class="badge badge-gold" style="margin-bottom:8px;">Akun Pengguna</span>
                <h1 style="font-size:1.6rem; color:var(--emerald-900);">Masuk ke Tashih Ibadah</h1>
                <p style="font-size:0.89rem; color:var(--ink-500);">Simpan perkembangan skor latihan gerakan sholat, bacaan tajwid, dan pantau tiket bantuan Anda.</p>
            </div>

            @if($errors->any())
                <div style="background:var(--danger-bg); color:var(--danger); padding:11px 14px; border-radius:var(--radius-sm); font-size:0.86rem; margin-bottom:16px;">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('auth.login.submit') }}" method="POST" style="display:flex; flex-direction:column; gap:14px;">
                @csrf
                <div>
                    <label for="email" style="display:block; font-size:0.83rem; font-weight:600; color:var(--ink-700); margin-bottom:5px;">Alamat Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" class="input" placeholder="nama@email.com" required autofocus>
                </div>

                <div>
                    <label for="password" style="display:block; font-size:0.83rem; font-weight:600; color:var(--ink-700); margin-bottom:5px;">Kata Sandi</label>
                    <input type="password" id="password" name="password" class="input" placeholder="••••••••" required>
                </div>

                <label style="display:inline-flex; align-items:center; gap:8px; font-size:0.85rem; color:var(--ink-700); cursor:pointer;">
                    <input type="checkbox" name="remember" style="accent-color:var(--emerald-900);">
                    Ingat saya di perangkat ini
                </label>

                <button type="submit" class="btn btn-primary" style="width:100%; margin-top:4px;">
                    Masuk Sekarang
                </button>
            </form>

            <div style="margin-top:18px; padding-top:16px; border-top:1px solid var(--border-soft); text-align:center; font-size:0.88rem; color:var(--ink-500);">
                Belum memiliki akun? <a href="{{ route('auth.register') }}" style="color:var(--emerald-800); font-weight:700;">Daftar Gratis</a>
            </div>

            @if(app()->environment(['local', 'testing']))
                <div style="margin-top:16px; background:var(--bg-ivory); border:1px dashed var(--border-strong); border-radius:var(--radius-sm); padding:12px 14px; font-size:0.8rem; color:var(--ink-700);">
                    <div style="font-weight:700; color:var(--emerald-900); margin-bottom:6px;">Akun Demo Lokal (Klik untuk isi otomatis):</div>
                    <div style="display:flex; gap:8px; flex-wrap:wrap;">
                        <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('email').value='pengguna@tashih.id';document.getElementById('password').value='password123';">
                            Pengguna Publik
                        </button>
                        <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('email').value='cs@tashih.id';document.getElementById('password').value='password123';">
                            Admin Customer Service
                        </button>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
