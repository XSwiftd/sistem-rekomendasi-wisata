<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'NusaTripRec — Sistem Rekomendasi Wisata Indonesia')</title>

    <!-- Preconnect for performance -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <!-- Typography: Instrument Serif + Plus Jakarta Sans -->
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=Plus+Jakarta+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        :root {
            --navy:          #0B1D3A;
            --navy-mid:      #152D50;
            --navy-light:    #1E3A5F;
            --terracotta:    #C4653A;
            --terracotta-dk: #A8522C;
            --terracotta-lt: #E8946B;
            --ivory:         #FAF8F5;
            --ivory-warm:    #F5F0EA;
            --sand:          #C9A96E;
            --sand-light:    #E3D5B8;
            --sand-muted:    #D4C5A9;
            --white:         #FFFFFF;
            --slate:         #2D3748;
            --slate-light:   #4A5568;
            --muted:         #94A3B8;
            --muted-light:   #CBD5E1;
            --border:        rgba(11, 29, 58, 0.07);

            --shadow-xs:   0 1px 2px rgba(11,29,58,0.04);
            --shadow-sm:   0 2px 8px -2px rgba(11,29,58,0.06), 0 1px 3px rgba(11,29,58,0.04);
            --shadow-md:   0 8px 24px -4px rgba(11,29,58,0.08), 0 2px 8px -2px rgba(11,29,58,0.03);
            --shadow-lg:   0 20px 48px -8px rgba(11,29,58,0.10), 0 4px 16px -4px rgba(11,29,58,0.04);
            --shadow-xl:   0 32px 64px -12px rgba(11,29,58,0.14), 0 8px 24px -6px rgba(11,29,58,0.05);
            --shadow-warm: 0 20px 48px -8px rgba(196,101,58,0.12), 0 4px 16px rgba(196,101,58,0.04);

            --radius-sm:   12px;
            --radius-md:   20px;
            --radius-lg:   24px;
            --radius-xl:   32px;
            --radius-full: 100px;

            --ease-out:    cubic-bezier(0.16, 1, 0.3, 1);
            --ease-smooth: cubic-bezier(0.4, 0, 0.2, 1);
            --duration:    0.45s;
            --duration-fast: 0.25s;
        }

        *, *::before, *::after { 
            box-sizing: border-box; 
        }
        
        html { 
            scroll-behavior: smooth; 
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: var(--ivory);
            color: var(--slate);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            font-size: 0.95rem;
            line-height: 1.65;
        }

        /* Typography */
        h1, h2, h3, h4, .font-editorial {
            font-family: 'Instrument Serif', Georgia, 'Times New Roman', serif;
            font-weight: 400;
            color: var(--navy);
            letter-spacing: -0.02em;
            line-height: 1.15;
        }

        h5, h6 {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 700;
            color: var(--navy);
            letter-spacing: -0.01em;
        }

        .font-sans { font-family: 'Plus Jakarta Sans', sans-serif; }
        .font-serif { font-family: 'Instrument Serif', Georgia, serif; }

        a { 
            color: var(--terracotta); 
            transition: color var(--duration-fast) var(--ease-smooth); 
        }
        a:hover { 
            color: var(--terracotta-dk); 
        }

        ::selection { 
            background: var(--sand-light); 
            color: var(--navy); 
        }

        /* Floating Glass Navbar */
        .navbar-nusa {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1050;
            padding: 0;
            transition: all 0.4s var(--ease-smooth);
        }

        .navbar-inner {
            max-width: 1320px;
            margin: 16px auto;
            padding: 10px 28px;
            border-radius: var(--radius-full);
            background: rgba(255, 255, 255, 0.82);
            backdrop-filter: blur(24px) saturate(180%);
            -webkit-backdrop-filter: blur(24px) saturate(180%);
            border: 1px solid rgba(11, 29, 58, 0.06);
            box-shadow: var(--shadow-md);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            transition: all 0.4s var(--ease-smooth);
        }

        .navbar-nusa.scrolled .navbar-inner {
            margin-top: 8px;
            background: rgba(255, 255, 255, 0.95);
            box-shadow: var(--shadow-lg);
        }

        .brand-nusa {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            flex-shrink: 0;
        }
        .brand-nusa:hover { 
            text-decoration: none; 
        }
        
        .brand-mark {
            width: 38px;
            height: 38px;
            border-radius: var(--radius-sm);
            background: linear-gradient(135deg, var(--navy), var(--navy-mid));
            color: var(--sand);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            box-shadow: 0 4px 12px rgba(11,29,58,0.2);
        }

        .brand-wordmark {
            font-family: 'Instrument Serif', serif;
            font-size: 1.45rem;
            color: var(--navy);
            line-height: 1;
            letter-spacing: -0.03em;
        }
        .brand-wordmark em {
            font-style: italic;
            color: var(--terracotta);
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 4px;
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .nav-link-nusa {
            color: var(--slate-light);
            font-weight: 500;
            font-size: 0.88rem;
            padding: 8px 18px;
            border-radius: var(--radius-full);
            text-decoration: none;
            transition: all var(--duration-fast) var(--ease-smooth);
            white-space: nowrap;
        }
        .nav-link-nusa:hover {
            color: var(--navy);
            background: rgba(11, 29, 58, 0.04);
        }
        .nav-link-nusa.active {
            color: var(--terracotta);
            background: rgba(196, 101, 58, 0.08);
            font-weight: 600;
        }

        /* User Switcher Pill */
        .user-pill {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 5px 16px 5px 5px;
            border-radius: var(--radius-full);
            border: 1px solid var(--border);
            background: var(--white);
            cursor: pointer;
            transition: all var(--duration-fast) var(--ease-smooth);
            flex-shrink: 0;
        }
        .user-pill:hover {
            border-color: var(--sand);
            box-shadow: var(--shadow-sm);
        }

        .user-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--terracotta), var(--sand));
            color: var(--white);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.78rem;
            letter-spacing: 0.02em;
        }

        .user-pill-info {
            text-align: left;
            line-height: 1.15;
        }

        .user-pill-label {
            font-size: 0.6rem;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: var(--muted);
            font-weight: 600;
        }

        .user-pill-name {
            font-size: 0.82rem;
            font-weight: 600;
            color: var(--navy);
            max-width: 220px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .user-pill-meta {
            font-size: 0.66rem;
            color: var(--muted);
            max-width: 240px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .persona-meta {
            font-size: 0.7rem;
            color: var(--muted);
            line-height: 1.35;
        }

        /* Quick Register Modal */
        .quick-register-modal .modal-content {
            border: none;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-xl);
            overflow: hidden;
        }
        .quick-register-modal .modal-header {
            border-bottom: 1px solid var(--border);
            padding: 20px 24px;
        }
        .quick-register-modal .modal-title {
            font-family: 'Instrument Serif', serif;
            font-size: 1.5rem;
            color: var(--navy);
            letter-spacing: -0.02em;
        }
        .quick-register-modal .modal-body {
            padding: 22px 24px;
        }
        .quick-register-modal .modal-footer {
            border-top: 1px solid var(--border);
            padding: 16px 24px;
        }
        .quick-register-modal .form-label {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--slate);
            margin-bottom: 5px;
        }

        .user-dropdown {
            border: none;
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-xl);
            padding: 8px;
            min-width: 280px;
            max-height: 380px;
            overflow-y: auto;
            background: var(--white);
        }

        .user-dropdown .dropdown-header {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 0.68rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--muted);
            font-weight: 700;
            padding: 10px 14px 6px;
        }

        .user-dropdown .dropdown-item {
            border-radius: var(--radius-sm);
            padding: 10px 14px;
            font-size: 0.88rem;
            transition: all var(--duration-fast) var(--ease-smooth);
            margin-bottom: 2px;
        }
        .user-dropdown .dropdown-item:hover {
            background: var(--ivory);
        }
        .user-dropdown .dropdown-item.is-active {
            background: rgba(196, 101, 58, 0.08);
            color: var(--terracotta);
        }

        .nav-spacer { height: 88px; }

        /* Mobile Nav & Drawer */
        .mobile-toggle {
            display: none;
            background: none;
            border: none;
            padding: 6px;
            color: var(--navy);
            font-size: 1.4rem;
            cursor: pointer;
        }

        .mobile-nav-overlay {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 1040;
            background: rgba(11, 29, 58, 0.3);
            backdrop-filter: blur(4px);
        }

        .mobile-nav-drawer {
            display: none;
            position: fixed;
            top: 0;
            right: 0;
            bottom: 0;
            width: min(340px, 85vw);
            z-index: 1060;
            background: var(--white);
            box-shadow: -20px 0 60px rgba(11,29,58,0.15);
            padding: 28px;
            overflow-y: auto;
            animation: slideInRight 0.4s var(--ease-out);
        }

        @keyframes slideInRight {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        @media (max-width: 767.98px) {
            .navbar-inner { margin: 10px 12px; padding: 8px 16px; }
            .desktop-nav, .desktop-user { display: none !important; }
            .mobile-toggle { display: block; }
            .nav-spacer { height: 72px; }
        }

        /* Flash Toast Notifications */
        .flash-toast {
            border: none;
            border-radius: var(--radius-md);
            padding: 16px 24px;
            box-shadow: var(--shadow-md);
            font-weight: 500;
            font-size: 0.9rem;
            animation: slideDown 0.5s var(--ease-out);
        }

        .flash-toast.success {
            background: linear-gradient(135deg, #ECFDF5, #D1FAE5);
            color: #065F46;
            border-left: 4px solid #059669;
        }

        .flash-toast.error {
            background: linear-gradient(135deg, #FEF2F2, #FECACA);
            color: #991B1B;
            border-left: 4px solid #DC2626;
        }

        @keyframes slideDown {
            from { transform: translateY(-16px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        /* Custom Button & Card Components */
        .btn-terra {
            background: var(--terracotta);
            color: var(--white);
            border: none;
            font-weight: 600;
            padding: 10px 24px;
            border-radius: var(--radius-full);
            box-shadow: 0 4px 14px rgba(196,101,58,0.25);
            transition: all var(--duration-fast) var(--ease-out);
        }
        .btn-terra:hover {
            background: var(--terracotta-dk);
            color: var(--white);
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(196,101,58,0.3);
        }

        .card-nusa {
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            background: var(--white);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            transition: transform var(--duration) var(--ease-out),
                        box-shadow var(--duration) var(--ease-out);
        }
        .card-nusa:hover {
            transform: translateY(-6px);
            box-shadow: var(--shadow-lg);
        }

        /* Footer */
        .footer-nusa {
            margin-top: auto;
            background: var(--navy);
            padding: 64px 0 40px;
        }

        .footer-brand {
            font-family: 'Instrument Serif', serif;
            font-size: 1.8rem;
            color: var(--white);
            letter-spacing: -0.03em;
        }
        .footer-brand em { 
            color: var(--sand); 
            font-style: italic; 
        }

        .footer-divider {
            width: 48px;
            height: 2px;
            background: var(--sand);
            opacity: 0.4;
            border: none;
            margin: 20px 0;
        }

        .footer-text {
            color: var(--muted);
            font-size: 0.85rem;
            line-height: 1.7;
            max-width: 420px;
        }

        .footer-tag {
            display: inline-block;
            padding: 5px 14px;
            border-radius: var(--radius-full);
            border: 1px solid rgba(255,255,255,0.1);
            color: var(--muted);
            font-size: 0.75rem;
            font-weight: 600;
            letter-spacing: 0.3px;
        }
        .footer-tag.accent { 
            border-color: rgba(201,169,110,0.3); 
            color: var(--sand); 
        }

        /* Form Controls */
        .form-control, .form-select {
            border: 1.5px solid rgba(11,29,58,0.1);
            border-radius: var(--radius-sm);
            padding: 11px 16px;
            font-size: 0.9rem;
            transition: all var(--duration-fast) var(--ease-smooth);
            background-color: var(--white);
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--terracotta);
            box-shadow: 0 0 0 4px rgba(196,101,58,0.08);
            background-color: var(--white);
        }

        /* Scrollbar Styling */
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: var(--muted-light); border-radius: 3px; }
        ::-webkit-scrollbar-thumb:hover { background: var(--muted); }
    </style>
    @stack('styles')
</head>
<body>

    <!-- ====== FLOATING GLASS NAVBAR ====== -->
    <nav class="navbar-nusa" id="mainNav">
        <div class="navbar-inner">
            <!-- Brand Logo -->
            <a class="brand-nusa" href="{{ url('/') }}">
                <div class="brand-mark"><i class="bi bi-compass"></i></div>
                <span class="brand-wordmark">NusaTrip<em>Rec</em></span>
            </a>

            <!-- Desktop Navigation -->
            <ul class="nav-links desktop-nav">
                <li>
                    <a class="nav-link-nusa {{ request()->is('/') || request()->is('wisata*') ? 'active' : '' }}" href="{{ url('/') }}">
                        <i class="bi bi-compass me-1"></i> Jelajahi
                    </a>
                </li>
                <li>
                    <a class="nav-link-nusa {{ request()->routeIs('wisata.user_ratings') ? 'active' : '' }}" href="{{ route('wisata.user_ratings') }}">
                        <i class="bi bi-star me-1"></i> Riwayat Rating
                    </a>
                </li>
                <li>
                    <a class="nav-link-nusa {{ request()->is('bookmark*') ? 'active' : '' }}" href="{{ url('/bookmark') }}">
                        <i class="bi bi-bookmark me-1"></i> Tersimpan
                    </a>
                </li>
            </ul>

            <!-- Desktop Persona Switcher -->
            @php
                $activeUserId = session('active_user_id', 1);
                $allUsers = \App\Models\User::select('user_id', 'nama_pengguna', 'usia', 'pekerjaan', 'domisili', 'minat_kategori')
                    ->orderBy('user_id', 'asc')
                    ->get();
                $currentUser = $allUsers->first(fn ($u) => (int) $u->user_id === (int) $activeUserId) ?? $allUsers->first();
                $initials = $currentUser ? strtoupper(mb_substr($currentUser->nama_pengguna, 0, 1)) : 'U';
                $personaFieldNames = [
                    'nama_pengguna', 'usia', 'jenis_kelamin', 'domisili',
                    'pekerjaan', 'minat_kategori', 'preferensi_anggaran', 'preferensi_kesulitan',
                ];
                $hasPersonaErrors = $errors->hasAny($personaFieldNames);
            @endphp

            <div class="dropdown desktop-user">
                <button class="user-pill dropdown-toggle" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                    <div class="user-avatar">{{ $initials }}</div>
                    <div class="user-pill-info">
                        <div class="user-pill-label">Persona Aktif</div>
                        <div class="user-pill-name">{{ $currentUser ? $currentUser->nama_pengguna : 'User #1' }}</div>
                        @if($currentUser)
                            <div class="user-pill-meta">
                                {{ $currentUser->usia }} th · {{ $currentUser->pekerjaan ?: 'Belum diisi' }} · {{ $currentUser->domisili }}
                            </div>
                        @endif
                    </div>
                </button>
                <ul class="dropdown-menu dropdown-menu-end user-dropdown mt-2">
                    <li><span class="dropdown-header">Pilih Persona Uji</span></li>
                    @foreach($allUsers as $u)
                        <li>
                            <a class="dropdown-item d-flex justify-content-between align-items-center {{ (int) $u->user_id === (int) $activeUserId ? 'is-active' : '' }}"
                               href="{{ route('switch.user', $u->user_id) }}">
                                <div class="text-truncate pe-2">
                                    <div class="fw-semibold" style="font-size: 0.88rem;">{{ $u->nama_pengguna }}</div>
                                    <div class="persona-meta">
                                        {{ $u->usia }} th · {{ $u->pekerjaan ?: 'Belum diisi' }} · {{ $u->domisili }}
                                    </div>
                                </div>
                                <span class="badge {{ (int) $u->user_id === (int) $activeUserId ? 'text-white' : 'bg-light text-muted border' }} rounded-pill"
                                      style="{{ (int) $u->user_id === (int) $activeUserId ? 'background: var(--terracotta);' : '' }}">
                                    #{{ $u->user_id }}
                                </span>
                            </a>
                        </li>
                    @endforeach
                    <li><hr class="dropdown-divider my-2"></li>
                    <li class="px-2 pb-1">
                        <button type="button" class="btn btn-terra btn-sm w-100" data-open-quick-register>
                            <i class="bi bi-person-plus me-1"></i> Buat Persona Baru
                        </button>
                    </li>
                </ul>
            </div>

            <!-- Mobile Toggle Button -->
            <button class="mobile-toggle" onclick="toggleMobileNav()" aria-label="Menu Mobile">
                <i class="bi bi-list"></i>
            </button>
        </div>
    </nav>

    <!-- ====== MOBILE NAVIGATION DRAWER ====== -->
    <div class="mobile-nav-overlay" id="mobileOverlay" onclick="toggleMobileNav()"></div>
    <div class="mobile-nav-drawer" id="mobileDrawer">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <span class="brand-wordmark">NusaTrip<em>Rec</em></span>
            <button class="mobile-toggle" onclick="toggleMobileNav()"><i class="bi bi-x-lg"></i></button>
        </div>
        
        <div class="d-flex flex-column gap-2 mb-4">
            <a class="nav-link-nusa {{ request()->is('/') || request()->is('wisata*') ? 'active' : '' }}" href="{{ url('/') }}" style="font-size: 1rem; padding: 12px 18px;">
                <i class="bi bi-compass me-2"></i> Jelajahi Destinasi
            </a>
            <a class="nav-link-nusa {{ request()->routeIs('wisata.user_ratings') ? 'active' : '' }}" href="{{ route('wisata.user_ratings') }}" style="font-size: 1rem; padding: 12px 18px;">
                <i class="bi bi-star me-2"></i> Riwayat Rating Saya
            </a>
            <a class="nav-link-nusa {{ request()->is('bookmark*') ? 'active' : '' }}" href="{{ url('/bookmark') }}" style="font-size: 1rem; padding: 12px 18px;">
                <i class="bi bi-bookmark me-2"></i> Koleksi Tersimpan
            </a>
        </div>

        <hr style="border-color: var(--border);">
        <p class="user-pill-label mb-2">Persona Aktif</p>
        @if($currentUser)
            <div class="p-3 rounded-3 mb-3" style="background: var(--ivory); border: 1px solid var(--border);">
                <div class="fw-semibold" style="font-size: 0.9rem; color: var(--navy);">{{ $currentUser->nama_pengguna }}</div>
                <div class="persona-meta mt-1">
                    {{ $currentUser->usia }} th · {{ $currentUser->pekerjaan ?: 'Belum diisi' }} · {{ $currentUser->domisili }}
                </div>
            </div>
        @endif
        <div class="d-flex flex-column gap-1 mb-3" style="max-height: 240px; overflow-y: auto;">
            @foreach($allUsers as $u)
                <a class="dropdown-item d-flex justify-content-between align-items-center rounded-3 py-2 {{ (int) $u->user_id === (int) $activeUserId ? 'is-active' : '' }}"
                   href="{{ route('switch.user', $u->user_id) }}" style="font-size: 0.88rem;">
                    <span class="text-truncate pe-2">
                        <span class="d-block">{{ $u->nama_pengguna }}</span>
                        <span class="persona-meta d-block">{{ $u->usia }} th · {{ $u->pekerjaan ?: 'Belum diisi' }} · {{ $u->domisili }}</span>
                    </span>
                    <span class="badge rounded-pill {{ (int) $u->user_id === (int) $activeUserId ? 'text-white' : 'bg-light text-muted border' }}"
                          style="{{ (int) $u->user_id === (int) $activeUserId ? 'background: var(--terracotta);' : '' }}">
                        #{{ $u->user_id }}
                    </span>
                </a>
            @endforeach
        </div>
        <button type="button" class="btn btn-terra w-100" data-open-quick-register>
            <i class="bi bi-person-plus me-1"></i> Buat Persona Baru
        </button>
    </div>

    <!-- Navbar Spacer -->
    <div class="nav-spacer"></div>

    <!-- ====== FLASH MESSAGES ====== -->
    <div class="container mt-3">
        @if(session('success'))
            <div class="flash-toast success d-flex align-items-center" role="alert">
                <i class="bi bi-check-circle-fill me-2 fs-5"></i>
                <div class="flex-grow-1">{{ session('success') }}</div>
                <button type="button" class="btn-close btn-close-sm" data-bs-dismiss="alert" aria-label="Tutup" onclick="this.parentElement.remove()"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="flash-toast error d-flex align-items-center" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
                <div class="flex-grow-1">{{ session('error') }}</div>
                <button type="button" class="btn-close btn-close-sm" data-bs-dismiss="alert" aria-label="Tutup" onclick="this.parentElement.remove()"></button>
            </div>
        @endif

        @if($errors->any())
            <div class="flash-toast error d-flex align-items-start" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
                <div class="flex-grow-1">
                    <div class="fw-semibold mb-1">Terjadi kesalahan pada data yang dikirim:</div>
                    <ul class="mb-0 ps-3">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
                <button type="button" class="btn-close btn-close-sm" data-bs-dismiss="alert" aria-label="Tutup" onclick="this.parentElement.remove()"></button>
            </div>
        @endif
    </div>

    <!-- ====== MAIN CONTENT ====== -->
    <main class="flex-grow-1" style="padding-top: 12px; padding-bottom: 48px;">
        @yield('content')
    </main>

    <!-- ====== FOOTER ====== -->
    <footer class="footer-nusa">
        <div class="container">
            <div class="row gy-4 align-items-start">
                <div class="col-lg-5">
                    <div class="footer-brand">NusaTrip<em>Rec</em></div>
                    <hr class="footer-divider">
                    <p class="footer-text">
                        Eksplorasi cerdas keindahan Nusantara — rekomendasi wisata yang dipersonalisasi
                        menggunakan Content-Based Filtering dengan TF-IDF & Cosine Similarity.
                    </p>
                </div>
                <div class="col-lg-3 offset-lg-1">
                    <p class="user-pill-label mb-3" style="color: var(--muted);">Navigasi</p>
                    <div class="d-flex flex-column gap-2">
                        <a href="{{ url('/') }}" class="text-decoration-none" style="color: var(--muted-light); font-size: 0.9rem;">Jelajahi Destinasi</a>
                        <a href="{{ route('wisata.user_ratings') }}" class="text-decoration-none" style="color: var(--muted-light); font-size: 0.9rem;">Riwayat Rating</a>
                        <a href="{{ url('/bookmark') }}" class="text-decoration-none" style="color: var(--muted-light); font-size: 0.9rem;">Koleksi Tersimpan</a>
                    </div>
                </div>
                <div class="col-lg-3">
                    <p class="user-pill-label mb-3" style="color: var(--muted);">Teknologi</p>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="footer-tag">Laravel 11</span>
                        <span class="footer-tag">Bootstrap 5</span>
                        <span class="footer-tag accent">Python API</span>
                        <span class="footer-tag accent">TF-IDF</span>
                    </div>
                </div>
            </div>
            <hr style="border-color: rgba(255,255,255,0.06); margin: 40px 0 20px;">
            <p class="text-center mb-0" style="color: rgba(148,163,184,0.5); font-size: 0.8rem;">
                © {{ date('Y') }} NusaTripRec — Sistem Rekomendasi Wisata Indonesia
            </p>
        </div>
    </footer>

    <!-- ====== MODAL QUICK REGISTER PERSONA ====== -->
    <div class="modal fade quick-register-modal" id="quickRegisterModal" tabindex="-1" aria-labelledby="quickRegisterModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <form action="{{ route('persona.register') }}" method="POST" id="quickRegisterForm">
                    @csrf
                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title" id="quickRegisterModalLabel">Buat Persona Baru</h5>
                            <p class="text-muted mb-0" style="font-size: 0.8rem;">Lengkapi 8 data demografis — tanpa password.</p>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        @if($hasPersonaErrors)
                            <div class="alert alert-danger py-2 px-3 mb-3" role="alert" style="font-size: 0.82rem;">
                                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                Periksa kembali data yang Anda isi.
                            </div>
                        @endif

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="qr-nama">Nama Pengguna</label>
                                <input type="text" id="qr-nama" name="nama_pengguna"
                                       class="form-control @error('nama_pengguna') is-invalid @enderror"
                                       value="{{ old('nama_pengguna') }}" placeholder="mis. Lukman" maxlength="100" required>
                                @error('nama_pengguna')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="qr-usia">Usia (tahun)</label>
                                <input type="number" id="qr-usia" name="usia"
                                       class="form-control @error('usia') is-invalid @enderror"
                                       value="{{ old('usia') }}" min="15" max="100" placeholder="mis. 22" required>
                                @error('usia')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="qr-gender">Jenis Kelamin</label>
                                <select id="qr-gender" name="jenis_kelamin"
                                        class="form-select @error('jenis_kelamin') is-invalid @enderror" required>
                                    <option value="">Pilih jenis kelamin</option>
                                    @foreach(['Laki-laki', 'Perempuan'] as $option)
                                        <option value="{{ $option }}" {{ old('jenis_kelamin') === $option ? 'selected' : '' }}>{{ $option }}</option>
                                    @endforeach
                                </select>
                                @error('jenis_kelamin')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="qr-domisili">Domisili</label>
                                <input type="text" id="qr-domisili" name="domisili"
                                       class="form-control @error('domisili') is-invalid @enderror"
                                       value="{{ old('domisili') }}" placeholder="mis. Yogyakarta" maxlength="100" required>
                                @error('domisili')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="qr-pekerjaan">Pekerjaan</label>
                                <input type="text" id="qr-pekerjaan" name="pekerjaan"
                                       class="form-control @error('pekerjaan') is-invalid @enderror"
                                       value="{{ old('pekerjaan') }}" placeholder="mis. Mahasiswa" maxlength="100" required>
                                @error('pekerjaan')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="qr-minat">Minat Kategori</label>
                                <input type="text" id="qr-minat" name="minat_kategori" list="minatKategoriOptions"
                                       class="form-control @error('minat_kategori') is-invalid @enderror"
                                       value="{{ old('minat_kategori') }}" placeholder="mis. Alam;Pantai" maxlength="100" required>
                                <datalist id="minatKategoriOptions">
                                    <option value="Alam"></option>
                                    <option value="Pantai"></option>
                                    <option value="Budaya dan Sejarah"></option>
                                    <option value="Petualangan"></option>
                                    <option value="Keluarga"></option>
                                    <option value="Kuliner"></option>
                                    <option value="Alam;Pantai"></option>
                                    <option value="Budaya dan Sejarah;Kuliner"></option>
                                </datalist>
                                @error('minat_kategori')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="qr-anggaran">Preferensi Anggaran</label>
                                <select id="qr-anggaran" name="preferensi_anggaran"
                                        class="form-select @error('preferensi_anggaran') is-invalid @enderror" required>
                                    <option value="">Pilih preferensi anggaran</option>
                                    @foreach(['Rendah', 'Menengah', 'Tinggi'] as $option)
                                        <option value="{{ $option }}" {{ old('preferensi_anggaran') === $option ? 'selected' : '' }}>{{ $option }}</option>
                                    @endforeach
                                </select>
                                @error('preferensi_anggaran')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="qr-kesulitan">Preferensi Kesulitan</label>
                                <select id="qr-kesulitan" name="preferensi_kesulitan"
                                        class="form-select @error('preferensi_kesulitan') is-invalid @enderror" required>
                                    <option value="">Pilih preferensi kesulitan</option>
                                    @foreach(['Mudah', 'Sedang', 'Sulit'] as $option)
                                        <option value="{{ $option }}" {{ old('preferensi_kesulitan') === $option ? 'selected' : '' }}>{{ $option }}</option>
                                    @endforeach
                                </select>
                                @error('preferensi_kesulitan')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-terra">
                            <i class="bi bi-person-plus me-1"></i> Buat &amp; Aktifkan Persona
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5.3 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Navbar Scroll Effect
        const nav = document.getElementById('mainNav');
        window.addEventListener('scroll', () => {
            nav.classList.toggle('scrolled', window.scrollY > 32);
        }, { passive: true });

        // Mobile Drawer Toggle
        function toggleMobileNav() {
            const overlay = document.getElementById('mobileOverlay');
            const drawer = document.getElementById('mobileDrawer');
            const isOpen = drawer.style.display === 'block';
            overlay.style.display = isOpen ? 'none' : 'block';
            drawer.style.display = isOpen ? 'none' : 'block';
            document.body.style.overflow = isOpen ? '' : 'hidden';
        }

        // Auto Dismiss Flash Notifications
        document.querySelectorAll('.flash-toast').forEach(el => {
            setTimeout(() => { 
                el.style.opacity = '0'; 
                el.style.transform = 'translateY(-10px)'; 
                setTimeout(() => el.remove(), 400); 
            }, 4000);
        });

        // Quick Register Persona Modal
        const quickRegisterModalEl = document.getElementById('quickRegisterModal');
        function openQuickRegisterModal() {
            if (!quickRegisterModalEl || typeof bootstrap === 'undefined') {
                return;
            }

            const drawer = document.getElementById('mobileDrawer');
            const overlay = document.getElementById('mobileOverlay');
            if (drawer && drawer.style.display === 'block') {
                drawer.style.display = 'none';
                if (overlay) overlay.style.display = 'none';
                document.body.style.overflow = '';
            }

            document.querySelectorAll('.dropdown-menu.show').forEach(menu => {
                const toggle = menu.previousElementSibling;
                const instance = toggle ? bootstrap.Dropdown.getInstance(toggle) : null;
                if (instance) instance.hide();
            });

            bootstrap.Modal.getOrCreateInstance(quickRegisterModalEl).show();
        }

        document.querySelectorAll('[data-open-quick-register]').forEach(btn => {
            btn.addEventListener('click', openQuickRegisterModal);
        });

        @if($hasPersonaErrors)
            openQuickRegisterModal();
        @endif
    </script>
    @stack('scripts')
</body>
</html>