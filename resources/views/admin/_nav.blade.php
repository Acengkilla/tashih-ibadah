<div class="card" style="padding:14px 20px; margin-bottom:22px; background:var(--emerald-950); color:#FFFFFF;">
    <div style="display:flex; align-items:center; justify-content:space-between; gap:14px; flex-wrap:wrap;">
        <div style="display:flex; align-items:center; gap:10px;">
            <span class="badge badge-gold">Dashboard Customer Service</span>
            <span style="font-size:0.85rem; color:rgba(255,255,255,0.78);">Layanan Bantuan Pengguna &amp; Operasional Publik</span>
        </div>

        <nav style="display:flex; gap:6px; flex-wrap:wrap;">
            <a href="{{ route('admin.dashboard') }}" class="btn btn-sm {{ request()->routeIs('admin.dashboard') ? 'btn-gold' : 'btn-outline' }}" style="{{ !request()->routeIs('admin.dashboard') ? 'background:transparent;color:#FFF;border-color:rgba(255,255,255,0.22);' : '' }}">
                Ringkasan CS
            </a>
            <a href="{{ route('admin.tiket') }}" class="btn btn-sm {{ request()->routeIs('admin.tiket*') ? 'btn-gold' : 'btn-outline' }}" style="{{ !request()->routeIs('admin.tiket*') ? 'background:transparent;color:#FFF;border-color:rgba(255,255,255,0.22);' : '' }}">
                Tiket Bantuan
            </a>
            <a href="{{ route('admin.faq') }}" class="btn btn-sm {{ request()->routeIs('admin.faq*') ? 'btn-gold' : 'btn-outline' }}" style="{{ !request()->routeIs('admin.faq*') ? 'background:transparent;color:#FFF;border-color:rgba(255,255,255,0.22);' : '' }}">
                FAQ Publik
            </a>
            <a href="{{ route('admin.masjid') }}" class="btn btn-sm {{ request()->routeIs('admin.masjid*') ? 'btn-gold' : 'btn-outline' }}" style="{{ !request()->routeIs('admin.masjid*') ? 'background:transparent;color:#FFF;border-color:rgba(255,255,255,0.22);' : '' }}">
                Data Masjid
            </a>
            <a href="{{ route('admin.pengguna') }}" class="btn btn-sm {{ request()->routeIs('admin.pengguna*') ? 'btn-gold' : 'btn-outline' }}" style="{{ !request()->routeIs('admin.pengguna*') ? 'background:transparent;color:#FFF;border-color:rgba(255,255,255,0.22);' : '' }}">
                Akun Pengguna
            </a>
            <a href="{{ route('admin.materi') }}" class="btn btn-sm {{ request()->routeIs('admin.materi*') ? 'btn-gold' : 'btn-outline' }}" style="{{ !request()->routeIs('admin.materi*') ? 'background:transparent;color:#FFF;border-color:rgba(255,255,255,0.22);' : '' }}">
                Konten Tajwid
            </a>
        </nav>
    </div>
</div>

@if(session('sukses'))
    <div class="card" style="padding:13px 18px; margin-bottom:16px; background:var(--success-bg); color:var(--success); border-color:#B7E1C7; font-weight:600; font-size:0.9rem;">
        {{ session('sukses') }}
    </div>
@endif

@if(session('galat') || $errors->any())
    <div class="card" style="padding:13px 18px; margin-bottom:16px; background:var(--danger-bg); color:var(--danger); border-color:#F1C4C4; font-weight:600; font-size:0.9rem;">
        {{ session('galat') ?? $errors->first() }}
    </div>
@endif
