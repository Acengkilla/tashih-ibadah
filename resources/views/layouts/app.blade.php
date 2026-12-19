<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Tashih Ibadah — Penyempurna Sholat & Tajwid Al-Qur\'an')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Amiri:ital,wght@0,400;0,700;1,400&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Scheherazade+New:wght@400;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --bg-ivory: #FAF8F3;
            --bg-surface: #FFFFFF;
            --bg-sand: #F2EDE2;
            --emerald-950: #08291F;
            --emerald-900: #0D3B2E;
            --emerald-800: #124C3B;
            --emerald-700: #165B46;
            --emerald-600: #1E755B;
            --emerald-100: #E5F1EC;
            --emerald-50: #F2F8F5;
            --gold-700: #96712B;
            --gold-600: #B68D40;
            --gold-500: #C9A255;
            --gold-100: #F8F1E1;
            --ink-900: #1B2420;
            --ink-700: #37443E;
            --ink-500: #5F6E67;
            --ink-400: #87948E;
            --border-soft: #E6E0D3;
            --border-strong: #D4CCB9;
            --danger: #C53030;
            --danger-bg: #FEECEC;
            --warning: #B7791F;
            --warning-bg: #FEF6E4;
            --success: #157347;
            --success-bg: #E6F4EC;
            --radius-lg: 20px;
            --radius-md: 14px;
            --radius-sm: 10px;
            --shadow-soft: 0 8px 28px rgba(13, 59, 46, 0.05);
            --shadow-hover: 0 14px 36px rgba(13, 59, 46, 0.09);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: var(--bg-ivory);
            color: var(--ink-900);
            line-height: 1.6;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background-image: radial-gradient(rgba(182, 141, 64, 0.08) 1px, transparent 1px);
            background-size: 28px 28px;
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        .container {
            width: 100%;
            max-width: 1180px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* Navbar Islami Minimalis */
        .navbar {
            position: sticky;
            top: 0;
            z-index: 50;
            background: rgba(250, 248, 243, 0.92);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--border-soft);
        }

        .navbar-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 72px;
            gap: 16px;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 700;
            font-size: 1.08rem;
            color: var(--emerald-900);
            letter-spacing: -0.01em;
        }

        .brand-mark {
            width: 38px;
            height: 38px;
            border-radius: 11px;
            background: var(--emerald-900);
            color: var(--gold-500);
            display: grid;
            place-items: center;
            box-shadow: 0 4px 12px rgba(13, 59, 46, 0.18);
            flex-shrink: 0;
        }

        .brand-sub {
            display: block;
            font-size: 0.73rem;
            font-weight: 500;
            color: var(--ink-500);
            letter-spacing: 0.02em;
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }

        .nav-link {
            padding: 8px 15px;
            border-radius: 999px;
            font-size: 0.9rem;
            font-weight: 500;
            color: var(--ink-700);
            transition: all 0.18s ease;
            display: inline-flex;
            align-items: center;
            gap: 7px;
        }

        .nav-link:hover {
            background: var(--bg-sand);
            color: var(--emerald-900);
        }

        .nav-link.active {
            background: var(--emerald-900);
            color: #FFFFFF;
            font-weight: 600;
        }

        /* Typography Arab & Tajwid */
        .font-arab {
            font-family: 'Scheherazade New', 'Amiri', serif;
            direction: rtl;
            line-height: 2.35;
            font-weight: 400;
        }

        /* Pewarnaan Tajwid ramah ligatur huruf Arab (tanpa padding horizontal agar huruf tetap bersambung) */
        .tajwid-off .tj {
            color: inherit !important;
            text-decoration: none !important;
        }

        .tj {
            text-decoration: underline;
            text-decoration-thickness: 2px;
            text-underline-offset: 7px;
            cursor: help;
            transition: opacity 0.15s ease;
        }
        .tj-ghunnah { color: #C26A00; text-decoration-color: #F59E0B; }
        .tj-ikhfa { color: #067A52; text-decoration-color: #10B981; }
        .tj-idgham { color: #6D28D9; text-decoration-color: #8B5CF6; }
        .tj-iqlab { color: #0369A1; text-decoration-color: #0EA5E9; }
        .tj-qalqalah { color: #C53030; text-decoration-color: #EF4444; }
        .tj-mad { color: #9A3412; text-decoration-color: #EA580C; }

        /* Komponen Umum */
        main {
            flex: 1;
            padding: 34px 0 64px;
        }

        .card {
            background: var(--bg-surface);
            border: 1px solid var(--border-soft);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-soft);
            padding: 24px;
        }

        .card-arch {
            position: relative;
            overflow: hidden;
        }

        .card-arch::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--emerald-900), var(--gold-600), var(--emerald-900));
        }

        .badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 600;
            letter-spacing: 0.01em;
        }

        .badge-emerald { background: var(--emerald-100); color: var(--emerald-900); }
        .badge-gold { background: var(--gold-100); color: var(--gold-700); }
        .badge-sand { background: var(--bg-sand); color: var(--ink-700); }
        .badge-success { background: var(--success-bg); color: var(--success); }
        .badge-warning { background: var(--warning-bg); color: var(--warning); }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 11px 20px;
            border-radius: 999px;
            font-family: inherit;
            font-size: 0.92rem;
            font-weight: 600;
            border: 1px solid transparent;
            cursor: pointer;
            transition: all 0.18s ease;
            line-height: 1.2;
        }

        .btn:disabled {
            opacity: 0.55;
            cursor: not-allowed;
        }

        .btn-primary {
            background: var(--emerald-900);
            color: #FFFFFF;
            box-shadow: 0 6px 18px rgba(13, 59, 46, 0.18);
        }

        .btn-primary:hover:not(:disabled) {
            background: var(--emerald-700);
            transform: translateY(-1px);
        }

        .btn-gold {
            background: var(--gold-600);
            color: #FFFFFF;
        }

        .btn-gold:hover:not(:disabled) {
            background: var(--gold-700);
        }

        .btn-outline {
            background: var(--bg-surface);
            color: var(--emerald-900);
            border-color: var(--border-strong);
        }

        .btn-outline:hover:not(:disabled) {
            background: var(--bg-sand);
            border-color: var(--emerald-700);
        }

        .btn-danger {
            background: var(--danger);
            color: #FFFFFF;
        }

        .btn-sm {
            padding: 7px 14px;
            font-size: 0.82rem;
        }

        .section-divider {
            display: flex;
            align-items: center;
            gap: 14px;
            margin: 28px 0 20px;
            color: var(--gold-700);
            font-size: 0.82rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
        }

        .section-divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: var(--border-soft);
        }

        .grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 20px; }
        .grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 20px; }

        .input, .select {
            width: 100%;
            padding: 11px 15px;
            border-radius: var(--radius-sm);
            border: 1px solid var(--border-strong);
            background: var(--bg-surface);
            font-family: inherit;
            font-size: 0.94rem;
            color: var(--ink-900);
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .input:focus, .select:focus {
            outline: none;
            border-color: var(--emerald-700);
            box-shadow: 0 0 0 3px rgba(22, 91, 70, 0.12);
        }

        footer {
            border-top: 1px solid var(--border-soft);
            padding: 24px 0;
            background: rgba(242, 237, 226, 0.5);
            color: var(--ink-500);
            font-size: 0.85rem;
        }

        .footer-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        @media (max-width: 900px) {
            .grid-2, .grid-3 { grid-template-columns: 1fr; }
            .navbar-inner { height: auto; padding: 12px 0; flex-direction: column; align-items: stretch; }
            .nav-links { justify-content: center; }
            .brand { justify-content: center; }
        }
    </style>

    @stack('styles')
</head>
<body>
    <header class="navbar">
        <div class="container navbar-inner">
            <a href="{{ route('beranda') }}" class="brand">
                <span class="brand-mark" aria-hidden="true">
                    <!-- Ornamen Rub el Hizb (Khatam Bintang 8 Sudut Islami Minimalis) -->
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <rect x="5" y="5" width="14" height="14" rx="1"/>
                        <rect x="5" y="5" width="14" height="14" rx="1" transform="rotate(45 12 12)"/>
                        <circle cx="12" cy="12" r="2.2" fill="currentColor" stroke="none"/>
                    </svg>
                </span>
                <span>
                    Tashih Ibadah
                    <span class="brand-sub">Sholat &bull; Mushaf &bull; Tajwid AI</span>
                </span>
            </a>

            <nav class="nav-links" aria-label="Navigasi Utama">
                <a href="{{ route('beranda') }}" class="nav-link {{ request()->routeIs('beranda') ? 'active' : '' }}">
                    Beranda
                </a>
                <a href="{{ route('jadwal.index') }}" class="nav-link {{ request()->routeIs('jadwal.*') ? 'active' : '' }}">
                    <span>Waktu Sholat</span>
                </a>
                <a href="{{ route('sholat.index') }}" class="nav-link {{ request()->routeIs('sholat.*') ? 'active' : '' }}">
                    <span>Kamera Sholat</span>
                </a>
                <a href="{{ route('quran.index') }}" class="nav-link {{ request()->routeIs('quran.*') ? 'active' : '' }}">
                    <span>Al-Qur'an</span>
                </a>
                <a href="{{ route('tajwid.index') }}" class="nav-link {{ request()->routeIs('tajwid.*') ? 'active' : '' }}">
                    <span>Mic Tajwid</span>
                </a>
                <a href="{{ route('masjid.index') }}" class="nav-link {{ request()->routeIs('masjid.*') ? 'active' : '' }}">
                    <span>Masjid</span>
                </a>
                <a href="{{ route('bantuan.index') }}" class="nav-link {{ request()->routeIs('bantuan.*') ? 'active' : '' }}">
                    <span>Bantuan CS</span>
                </a>

                @auth
                    @if(auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.*') ? 'active' : '' }}" style="{{ !request()->routeIs('admin.*') ? 'background:var(--gold-100);color:var(--gold-700);' : '' }}">
                            Panel CS
                        </a>
                    @endif
                    <a href="{{ route('profil.show') }}" class="nav-link {{ request()->routeIs('profil.*') ? 'active' : '' }}">
                        Akun ({{ Str::words(auth()->user()->name, 1, '') }})
                    </a>
                    <form action="{{ route('auth.logout') }}" method="POST" style="display:inline;">
                        @csrf
                        <button type="submit" class="nav-link" style="border:1px solid var(--border-strong); background:transparent; cursor:pointer; font-family:inherit;">
                            Keluar
                        </button>
                    </form>
                @else
                    <a href="{{ route('auth.login') }}" class="nav-link {{ request()->routeIs('auth.*') ? 'active' : '' }}" style="{{ !request()->routeIs('auth.*') ? 'border:1px solid var(--border-strong);' : '' }}">
                        Masuk / Akun
                    </a>
                @endauth
            </nav>
        </div>
    </header>

    <main>
        <div class="container">
            @yield('content')
        </div>
    </main>

    <footer>
        <div class="container footer-inner">
            <div>
                <strong>Tashih Ibadah</strong> &mdash; Pendamping latihan gerakan sholat &amp; bacaan tajwid Al-Qur'an.
            </div>
            <div>
                Privasi terjaga: deteksi postur kamera diproses langsung di perangkat Anda.
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
