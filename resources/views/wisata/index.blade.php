@extends('layouts.app')

@section('title', 'Jelajahi Destinasi Wisata Indonesia — NusaTripRec')

@push('styles')
<style>
    /* ==========================================================================
       1. HERO SECTION & SEARCH DOCK
       ========================================================================== */
    .hero-editorial {
        position: relative;
        border-radius: var(--radius-xl);
        overflow: hidden;
        min-height: 400px;
        display: flex;
        align-items: flex-end;
        background: var(--navy);
        margin-bottom: 32px;
    }

    .hero-editorial::before {
        content: '';
        position: absolute;
        inset: 0;
        background: url('https://images.unsplash.com/photo-1518548419970-58e3b4079ab2?auto=format&fit=crop&w=1600&q=80') center/cover no-repeat;
        opacity: 0.35;
        transition: transform 8s ease;
    }

    .hero-editorial:hover::before {
        transform: scale(1.03);
    }

    .hero-editorial::after {
        content: '';
        position: absolute;
        inset: 0;
        background: linear-gradient(170deg,
            rgba(11,29,58,0.3) 0%,
            rgba(11,29,58,0.6) 50%,
            rgba(11,29,58,0.92) 100%);
    }

    .hero-content {
        position: relative;
        z-index: 2;
        padding: 48px 48px 56px;
        max-width: 680px;
    }

    .hero-eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 6px 16px;
        border-radius: var(--radius-full);
        background: rgba(201,169,110,0.15);
        border: 1px solid rgba(201,169,110,0.25);
        color: var(--sand);
        font-size: 0.78rem;
        font-weight: 600;
        letter-spacing: 0.5px;
        text-transform: uppercase;
        margin-bottom: 16px;
    }

    .hero-title {
        font-family: 'Instrument Serif', serif;
        font-size: clamp(2.2rem, 5vw, 3.4rem);
        color: var(--white);
        line-height: 1.08;
        letter-spacing: -0.03em;
        margin-bottom: 16px;
    }

    .hero-title em {
        color: var(--sand);
        font-style: italic;
    }

    .hero-subtitle {
        color: rgba(255,255,255,0.75);
        font-size: 0.98rem;
        line-height: 1.6;
        max-width: 520px;
    }

    /* ---- Search Dock ---- */
    .search-dock {
        position: relative;
        z-index: 5;
        max-width: 960px;
        margin: 0 auto 40px auto;
        padding: 20px 24px;
        background: rgba(255,255,255,0.98);
        backdrop-filter: blur(20px);
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-md);
        border: 1px solid rgba(11,29,58,0.06);
    }

    .search-dock .form-control,
    .search-dock .form-select {
        background: var(--ivory);
        border: 1.5px solid rgba(11,29,58,0.08);
        border-radius: var(--radius-sm);
        padding: 12px 16px;
        font-size: 0.9rem;
    }

    .search-dock .form-control:focus,
    .search-dock .form-select:focus {
        background: var(--white);
        border-color: var(--terracotta);
        box-shadow: 0 0 0 4px rgba(196,101,58,0.08);
    }

    .search-icon-wrap {
        position: absolute;
        left: 14px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--muted);
        pointer-events: none;
    }

    /* ==========================================================================
       2. CATEGORY PILLS & HEADERS
       ========================================================================== */
    .cat-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 20px;
        border-radius: var(--radius-full);
        font-size: 0.84rem;
        font-weight: 600;
        text-decoration: none;
        background: var(--white);
        color: var(--slate-light);
        border: 1.5px solid var(--border);
        transition: all var(--duration-fast) var(--ease-out);
        white-space: nowrap;
        flex-shrink: 0;
    }

    .cat-pill:hover {
        color: var(--terracotta);
        border-color: var(--terracotta);
        transform: translateY(-2px);
        box-shadow: var(--shadow-sm);
    }

    .cat-pill.active {
        background: var(--navy);
        color: var(--white);
        border-color: var(--navy);
        box-shadow: 0 4px 14px rgba(11,29,58,0.2);
    }

    .section-eyebrow {
        font-size: 0.72rem;
        text-transform: uppercase;
        letter-spacing: 1.5px;
        font-weight: 700;
        color: var(--terracotta);
        margin-bottom: 4px;
    }

    .section-title {
        font-family: 'Instrument Serif', serif;
        font-size: 1.8rem;
        color: var(--navy);
        letter-spacing: -0.02em;
    }

    /* ==========================================================================
       3. BENTO GRID & CARD LAYOUT
       ========================================================================== */
    .bento-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 24px;
    }

    .bento-grid .wisata-card:first-child {
        grid-column: span 2;
    }
    .bento-grid .wisata-card:first-child .card-visual {
        height: 320px;
    }
    .bento-grid .wisata-card:first-child .card-body-content h3 {
        font-size: 1.5rem;
    }

    .wisata-card {
        position: relative;
        height: 100%;
        display: flex;
        flex-direction: column;
        background: var(--white);
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        overflow: hidden;
        box-shadow: var(--shadow-sm);
        transition: transform var(--duration) var(--ease-out), box-shadow var(--duration) var(--ease-out);
    }

    .wisata-card:hover {
        transform: translateY(-6px);
        box-shadow: var(--shadow-lg);
    }

    .card-visual {
        position: relative;
        width: 100%;
        height: 220px;
        overflow: hidden;
        background-color: var(--navy-mid);
        flex-shrink: 0;
    }

    .card-visual img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        transition: transform 0.6s var(--ease-out);
    }

    .wisata-card:hover .card-visual img {
        transform: scale(1.05);
    }

    .card-badge-category {
        position: absolute;
        top: 14px;
        left: 14px;
        z-index: 3;
        padding: 5px 14px;
        border-radius: var(--radius-full);
        background: rgba(11,29,58,0.75);
        backdrop-filter: blur(8px);
        color: var(--white);
        font-size: 0.72rem;
        font-weight: 600;
        letter-spacing: 0.4px;
        text-transform: uppercase;
        border: 1px solid rgba(255,255,255,0.15);
    }

    .card-badge-rating {
        position: absolute;
        top: 14px;
        right: 14px;
        z-index: 3;
        padding: 5px 12px;
        border-radius: var(--radius-full);
        background: rgba(255,255,255,0.95);
        backdrop-filter: blur(8px);
        color: var(--navy);
        font-size: 0.78rem;
        font-weight: 700;
        box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    }

    .card-location-overlay {
        position: absolute;
        bottom: 12px;
        left: 14px;
        right: 14px;
        z-index: 3;
        color: var(--white);
        font-size: 0.78rem;
        font-weight: 500;
        text-shadow: 0 2px 6px rgba(0,0,0,0.6);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .card-body-content {
        padding: 20px;
        display: flex;
        flex-direction: column;
        flex: 1 1 auto;
    }

    .card-body-content h3 {
        font-family: 'Instrument Serif', serif;
        font-size: 1.25rem;
        color: var(--navy);
        margin-bottom: 8px;
        line-height: 1.2;
        letter-spacing: -0.02em;
    }

    .card-tag {
        display: inline-block;
        padding: 3px 10px;
        border-radius: var(--radius-full);
        background: var(--ivory);
        color: var(--slate-light);
        font-size: 0.72rem;
        font-weight: 500;
        border: 1px solid var(--border);
    }

    .card-footer-content {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding-top: 14px;
        border-top: 1px solid var(--border);
        margin-top: auto;
    }

    .price-label {
        font-size: 0.62rem;
        text-transform: uppercase;
        letter-spacing: 0.8px;
        color: var(--muted);
        font-weight: 600;
    }

    .price-value {
        font-weight: 700;
        font-size: 0.95rem;
        color: var(--navy);
    }

    /* ==========================================================================
       4. EMPTY STATE
       ========================================================================== */
    .empty-state {
        background: var(--white);
        border-radius: var(--radius-xl);
        box-shadow: var(--shadow-sm);
        border: 1px solid var(--border);
        padding: 64px 32px;
        text-align: center;
    }

    .empty-state-icon {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        background: var(--ivory-warm);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 20px;
    }

    /* ==========================================================================
       5. REKOMENDASI PERSONAL (SIMPLIFIED UI)
       ========================================================================== */
    .ai-compare-wrap {
        position: relative;
        background: var(--white);
        border: 1px solid var(--border);
        border-radius: var(--radius-xl);
        padding: 28px;
        box-shadow: var(--shadow-sm);
        margin-bottom: 36px;
    }

    .mode-banner {
        position: relative;
        overflow: hidden;
        border-radius: var(--radius-lg);
        padding: 24px 28px;
        background: linear-gradient(135deg, var(--navy) 0%, var(--navy-mid) 62%, #23456D 100%);
        color: var(--white);
    }

    .mode-banner::before {
        content: '';
        position: absolute;
        width: 280px;
        height: 280px;
        right: -90px;
        top: -130px;
        background: radial-gradient(circle, rgba(201,169,110,0.28) 0%, rgba(201,169,110,0) 70%);
        pointer-events: none;
    }

    .mode-banner .hero-eyebrow {
        margin-bottom: 10px;
    }

    .mode-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 13px;
        border-radius: var(--radius-full);
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.3px;
        white-space: nowrap;
    }

    .mode-badge.mode-cold_start {
        background: rgba(201,169,110,0.2);
        color: #F3DFB8;
        border: 1px solid rgba(201,169,110,0.4);
    }

    .mode-badge.mode-warming_up {
        background: rgba(232,148,107,0.2);
        color: #FFD3BC;
        border: 1px solid rgba(232,148,107,0.4);
    }

    .mode-badge.mode-active {
        background: rgba(52,211,153,0.16);
        color: #A7F3D0;
        border: 1px solid rgba(52,211,153,0.35);
    }

    .rating-summary-box {
        background: rgba(255,255,255,0.08);
        border: 1px solid rgba(255,255,255,0.12);
        border-radius: var(--radius-md, 14px);
        padding: 12px 18px;
        min-width: 190px;
    }

    .fallback-note {
        display: flex;
        align-items: flex-start;
        gap: 6px;
        padding: 11px 14px;
        border-radius: var(--radius-sm);
        background: rgba(251,191,36,0.14);
        border: 1px solid rgba(251,191,36,0.32);
        color: #FDE68A;
        font-size: 0.82rem;
        line-height: 1.5;
    }

    .compare-tabs {
        display: flex;
        flex-wrap: nowrap;
        gap: 6px;
        overflow-x: auto;
        padding-bottom: 10px;
        margin-bottom: 14px;
        border-bottom: 1px solid var(--border);
        scrollbar-width: none;
    }

    .compare-tabs::-webkit-scrollbar { display: none; }

    .compare-tabs .nav-link {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 9px 16px;
        border: none;
        border-radius: var(--radius-full);
        background: transparent;
        color: var(--slate-light);
        font-size: 0.84rem;
        font-weight: 600;
        white-space: nowrap;
        transition: all var(--duration-fast) var(--ease-smooth);
    }

    .compare-tabs .nav-link:hover {
        background: var(--ivory-warm);
        color: var(--navy);
    }

    .compare-tabs .nav-link.active {
        background: var(--navy);
        color: var(--white);
        box-shadow: 0 5px 14px rgba(11,29,58,0.2);
    }

    .tab-count {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 21px;
        height: 21px;
        padding: 0 6px;
        border-radius: var(--radius-full);
        background: var(--ivory-warm);
        color: var(--slate-light);
        font-size: 0.68rem;
        font-weight: 700;
    }

    .compare-tabs .nav-link.active .tab-count {
        background: rgba(255,255,255,0.18);
        color: var(--white);
    }

    .tab-desc {
        color: var(--muted);
        font-size: 0.86rem;
        margin-bottom: 18px;
        line-height: 1.5;
    }

    .rec-card .card-body-content {
        padding: 18px;
    }

    .rec-reason {
        padding: 9px 12px;
        margin-bottom: 14px;
        border-radius: 10px;
        border-left: 3px solid var(--terracotta);
        background: var(--ivory);
        color: var(--slate-light);
        font-size: 0.8rem;
        line-height: 1.5;
    }

    .method-empty {
        padding: 44px 24px;
        border: 1.5px dashed var(--sand-muted);
        border-radius: var(--radius-lg);
        background: var(--white);
        text-align: center;
    }

    .method-empty-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 58px;
        height: 58px;
        margin-bottom: 14px;
        border-radius: 50%;
        background: var(--ivory-warm);
        color: var(--muted);
        font-size: 1.4rem;
    }

    .demo-mode-card {
        margin-bottom: 44px;
        padding: 28px;
        border: 1px solid var(--border);
        border-left: 4px solid var(--sand);
        border-radius: var(--radius-xl);
        background: #FCFBF8;
        box-shadow: var(--shadow-sm);
    }

    .demo-filter-form {
        min-width: 240px;
        max-width: 280px;
        width: 100%;
    }

    .demo-filter-form .form-select {
        background-color: var(--white);
    }

    #katalog {
        scroll-margin-top: 100px;
    }

    /* ==========================================================================
       6. RESPONSIVE BREAKPOINTS
       ========================================================================== */
    @media (max-width: 991.98px) {
        .bento-grid {
            grid-template-columns: repeat(2, 1fr);
        }
        .bento-grid .wisata-card:first-child {
            grid-column: span 2;
        }
        .hero-content {
            padding: 36px 32px 48px;
        }
    }

    @media (max-width: 767.98px) {
        .bento-grid {
            grid-template-columns: 1fr;
        }
        .bento-grid .wisata-card:first-child {
            grid-column: span 1;
        }
        .bento-grid .wisata-card:first-child .card-visual {
            height: 220px;
        }
        .hero-editorial {
            min-height: 320px;
        }
        .hero-content {
            padding: 24px;
        }
        .hero-title {
            font-size: 2rem;
        }
        .search-dock {
            padding: 16px;
        }
        .ai-compare-wrap,
        .demo-mode-card,
        .mode-banner {
            padding: 20px;
        }
        .rating-summary-box,
        .demo-filter-form {
            width: 100%;
            max-width: 100%;
        }
    }
</style>
@endpush

@section('content')
<div class="container py-3">

    <!-- ====== CINEMATIC HERO ====== -->
    <div class="hero-editorial">
        <div class="hero-content">
            <div class="hero-eyebrow">
                <i class="bi bi-stars"></i> Rekomendasi Wisata Nusantara
            </div>
            <h1 class="hero-title">
                Temukan Pesona<br><em>Nusantara</em>
            </h1>
            <p class="hero-subtitle mb-0">
                Pilihan destinasi wisata Indonesia yang disesuaikan dengan minat, profil, dan wisata yang Anda sukai.
            </p>
        </div>
    </div>

    <!-- ====== SEARCH DOCK ====== -->
    <div class="search-dock">
        <form action="{{ route('wisata.index') }}" method="GET" class="row g-2 align-items-center">
            <div class="col-lg-5 col-md-12">
                <div class="position-relative">
                    <div class="search-icon-wrap">
                        <i class="bi bi-search"></i>
                    </div>
                    <input type="text"
                           name="search"
                           class="form-control"
                           style="padding-left: 42px;"
                           placeholder="Cari destinasi, kota, atau kata kunci..."
                           value="{{ request('search') }}">
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <select name="kategori" class="form-select">
                    <option value="">Semua Kategori</option>
                    @foreach($kategoris as $kat)
                        <option value="{{ $kat }}" {{ request('kategori') == $kat ? 'selected' : '' }}>
                            {{ $kat }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-lg-2 col-md-6">
                <select name="provinsi" class="form-select">
                    <option value="">Semua Provinsi</option>
                    @foreach($provinsis as $prov)
                        <option value="{{ $prov }}" {{ request('provinsi') == $prov ? 'selected' : '' }}>
                            {{ $prov }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-lg-2 col-md-12 d-flex gap-2">
                <button type="submit" class="btn btn-terra flex-grow-1" style="padding: 11px 20px;">
                    <i class="bi bi-sliders me-1"></i> Cari
                </button>
                @if(request()->anyFilled(['search', 'kategori', 'provinsi', 'kesulitan']))
                    <a href="{{ route('wisata.index') }}"
                       class="btn btn-light border d-flex align-items-center justify-content-center"
                       style="padding: 11px 14px; border-radius: var(--radius-sm);"
                       title="Reset Filter">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- ====== CATEGORY PILLS ====== -->
    <div class="d-flex align-items-center gap-2 overflow-auto pb-2 mb-4" style="scrollbar-width: none; -webkit-overflow-scrolling: touch;">
        <a href="{{ route('wisata.index', array_merge(request()->except('kategori', 'page'))) }}"
           class="cat-pill {{ !request('kategori') ? 'active' : '' }}">
            <i class="bi bi-grid-3x3-gap"></i> Semua
        </a>
        @foreach($kategoris as $kat)
            <a href="{{ route('wisata.index', array_merge(request()->except('page'), ['kategori' => $kat])) }}"
               class="cat-pill {{ request('kategori') == $kat ? 'active' : '' }}">
                {{ $kat }}
            </a>
        @endforeach
    </div>

    <!-- ====== REKOMENDASI PERSONAL ====== -->
    @php
        $fallbackImages = [
            'Pantai' => 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?auto=format&fit=crop&w=800&q=80',
            'Alam' => 'https://images.unsplash.com/photo-1469474968028-56623f02e42e?auto=format&fit=crop&w=800&q=80',
            'Budaya dan Sejarah' => 'https://images.unsplash.com/photo-1588668214407-6ea9a6d8c272?auto=format&fit=crop&w=800&q=80',
            'Petualangan' => 'https://images.unsplash.com/photo-1551632811-561732d1e306?auto=format&fit=crop&w=800&q=80',
            'Keluarga' => 'https://images.unsplash.com/photo-1513889961551-628c1e5e2ee9?auto=format&fit=crop&w=800&q=80',
        ];
        $defaultRecImage = 'https://images.unsplash.com/photo-1537996194471-e657df975ab4?auto=format&fit=crop&w=800&q=80';

        $profileMode = (string) ($compareData['profile_mode'] ?? 'cold_start');
        $profileModeBase = str_replace('_custom', '', $profileMode);
        $ratingCount = (int) ($compareData['rating_count'] ?? 0);
        $isFallback = (bool) ($compareData['is_fallback'] ?? false);
        $methodResults = $compareData['results'] ?? [];

        $modeMeta = [
            'cold_start' => [
                'label' => 'Pengguna Baru',
                'class' => 'mode-cold_start',
                'desc' => 'Rekomendasi sementara disusun berdasarkan profil Anda.',
            ],
            'warming_up' => [
                'label' => 'Mulai Dikenali',
                'class' => 'mode-warming_up',
                'desc' => 'Kami mulai mengenali selera Anda. Tambah beberapa rating lagi agar rekomendasi makin tepat.',
            ],
            'active' => [
                'label' => 'Personal Aktif',
                'class' => 'mode-active',
                'desc' => 'Rekomendasi sudah disesuaikan dengan riwayat rating dan profil Anda.',
            ],
        ];
        $currentMode = $modeMeta[$profileModeBase] ?? [
            'label' => 'Rekomendasi Aktif',
            'class' => 'mode-active',
            'desc' => 'Rekomendasi disesuaikan dengan akun Anda.',
        ];

        $hybridReasonMap = [
            'cbf' => 'Mirip dengan wisata yang Anda sukai.',
            'demographic' => 'Cocok dengan profil wisatawan seperti Anda.',
            'item_cf' => 'Sering disukai bersama wisata favorit Anda.',
            'user_cf' => 'Disukai wisatawan dengan selera yang mirip.',
            'fallback' => 'Destinasi populer pilihan wisatawan.',
            'popular' => 'Destinasi populer pilihan wisatawan.',
        ];

        $methodTabs = [
            'hybrid' => [
                'label' => 'Untuk Kamu',
                'icon' => 'bi-stars',
                'desc' => 'Pilihan utama yang menggabungkan minat, profil, dan kebiasaan wisatawan lain.',
                'reason' => 'Dipilih khusus dari kombinasi profil dan riwayat Anda.',
            ],
            'content_based' => [
                'label' => 'Mirip Favoritmu',
                'icon' => 'bi-heart',
                'desc' => 'Destinasi dengan suasana dan kategori yang mirip dengan wisata yang Anda sukai.',
                'reason' => 'Mirip dengan wisata yang pernah Anda beri rating tinggi.',
            ],
            'demographic' => [
                'label' => 'Sesuai Profilmu',
                'icon' => 'bi-people',
                'desc' => 'Destinasi favorit wisatawan lain yang memiliki profil keseluruhan serupa dengan Anda.',
                'reason' => 'Favorit wisatawan dengan profil serupa dengan Anda.',
            ],
            'item_based_cf' => [
                'label' => 'Sering Dipilih Bersama',
                'icon' => 'bi-compass',
                'desc' => 'Wisata yang juga disukai oleh pengunjung yang menyukai destinasi pilihan Anda.',
                'reason' => 'Sering dinilai tinggi bersama wisata pilihan Anda.',
            ],
            'user_based_cf' => [
                'label' => 'Pilihan Wisatawan Serupa',
                'icon' => 'bi-person-check',
                'desc' => 'Destinasi favorit wisatawan lain dengan selera rating yang mirip dengan Anda.',
                'reason' => 'Disukai wisatawan lain dengan selera rating mirip.',
            ],
        ];
    @endphp

    <div class="ai-compare-wrap" id="rekomendasi-ai">
        <!-- Banner Status Personal -->
        <div class="mode-banner mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 position-relative" style="z-index: 1;">
                <div style="max-width: 600px;">
                    <div class="hero-eyebrow">
                        <i class="bi bi-compass"></i> Pilihan Untuk Anda
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <h2 class="mb-0" style="font-family: 'Instrument Serif', serif; color: var(--white); font-size: 1.9rem;">
                            Rekomendasi Persona Anda
                        </h2>
                        <span class="mode-badge {{ $currentMode['class'] }}">
                            <i class="bi bi-check2-circle"></i> {{ $currentMode['label'] }}
                        </span>
                    </div>
                    <p class="mb-0" style="color: rgba(255,255,255,0.75); font-size: 0.9rem;">
                        {{ $currentMode['desc'] }}
                    </p>
                </div>

                <div class="rating-summary-box text-lg-end">
                    <div style="font-size: 0.66rem; text-transform: uppercase; letter-spacing: 1px; color: var(--sand); font-weight: 700;">
                        Sudah Dinilai
                    </div>
                    <div style="font-size: 1.65rem; font-weight: 700; color: var(--white); line-height: 1.2;">
                        {{ $ratingCount }}
                        <span style="font-size: 0.78rem; font-weight: 500; color: rgba(255,255,255,0.65);">destinasi</span>
                    </div>
                    <div style="font-size: 0.74rem; color: rgba(255,255,255,0.65);">
                        @if($ratingCount >= 3)
                            Rekomendasi sudah paling sesuai
                        @elseif($ratingCount > 0)
                            Beri {{ 3 - $ratingCount }} rating lagi agar makin akurat
                        @else
                            Beri rating pertama untuk hasil lebih personal
                        @endif
                    </div>
                </div>
            </div>

            @if($isFallback)
                <div class="fallback-note mt-3 position-relative" style="z-index: 1;">
                    <i class="bi bi-exclamation-triangle-fill me-1 mt-1"></i>
                    <div>
                        Layanan rekomendasi sedang tidak tersedia — sementara menampilkan destinasi terpopuler.
                    </div>
                </div>
            @endif
        </div>

        <!-- 5 Tab Rekomendasi -->
        <ul class="nav compare-tabs" id="compareTabs" role="tablist">
            @foreach($methodTabs as $methodKey => $tab)
                @php
                    $tabItems = $methodResults[$methodKey] ?? collect();
                @endphp
                <li class="nav-item" role="presentation">
                    <button class="nav-link {{ $loop->first ? 'active' : '' }}"
                            id="tab-{{ $methodKey }}"
                            data-bs-toggle="pill"
                            data-bs-target="#pane-{{ $methodKey }}"
                            type="button"
                            role="tab"
                            aria-controls="pane-{{ $methodKey }}"
                            aria-selected="{{ $loop->first ? 'true' : 'false' }}">
                        <i class="bi {{ $tab['icon'] }}"></i>
                        {{ $tab['label'] }}
                        <span class="tab-count">{{ $tabItems->count() }}</span>
                    </button>
                </li>
            @endforeach
        </ul>

        <div class="tab-content">
            @foreach($methodTabs as $methodKey => $tab)
                @php
                    $items = $methodResults[$methodKey] ?? collect();
                    $isHybridTab = $methodKey === 'hybrid';
                @endphp
                <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}"
                     id="pane-{{ $methodKey }}"
                     role="tabpanel"
                     aria-labelledby="tab-{{ $methodKey }}">

                    <p class="tab-desc">{{ $tab['desc'] }}</p>

                    @if($items->count() > 0)
                        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
                            @foreach($items as $item)
                                @php
                                    $meta = $item->rec_meta ?? [];
                                    $defaultImg = $fallbackImages[$item->kategori] ?? $defaultRecImage;
                                    $imgUrl = !empty($item->gambar) ? $item->gambar : $defaultImg;
                                    $dominantMethod = $meta['dominant_method'] ?? null;

                                    if ($isFallback) {
                                        $reasonText = 'Destinasi populer pilihan wisatawan.';
                                    } elseif ($isHybridTab) {
                                        $reasonText = $hybridReasonMap[$dominantMethod] ?? $tab['reason'];
                                    } else {
                                        $reasonText = $tab['reason'];
                                    }
                                @endphp

                                <div class="col">
                                    <div class="wisata-card rec-card">
                                        <div class="card-visual" style="height: 175px;">
                                            <img src="{{ $imgUrl }}"
                                                 alt="{{ $item->nama_wisata }}"
                                                 loading="lazy"
                                                 onerror="this.onerror=null;this.src='{{ $defaultImg }}';">
                                            <span class="card-badge-category">{{ $item->kategori }}</span>
                                            <span class="card-badge-rating">
                                                <i class="bi bi-star-fill text-warning me-1"></i>{{ $item->avg_rating ? number_format($item->avg_rating, 1) : 'Baru' }}
                                            </span>
                                            <div class="card-location-overlay">
                                                <i class="bi bi-geo-alt-fill me-1" style="color: var(--sand);"></i>
                                                {{ $item->kabupaten_kota }}, {{ $item->provinsi }}
                                            </div>
                                        </div>

                                        <div class="card-body-content">
                                            <h3 style="font-size: 1.15rem;">{{ $item->nama_wisata }}</h3>

                                            <p class="text-muted small mb-3 flex-grow-1" style="font-size: 0.82rem; line-height: 1.55;">
                                                {{ \Illuminate\Support\Str::limit($item->deskripsi, 80) }}
                                            </p>

                                            <div class="rec-reason">
                                                <i class="bi bi-lightbulb me-1" style="color: var(--terracotta);"></i>
                                                {{ $reasonText }}
                                            </div>

                                            <div class="card-footer-content">
                                                <div>
                                                    <div class="price-label">Estimasi Biaya</div>
                                                    <div class="price-value" style="font-size: 0.86rem;">{{ $item->estimasi_biaya }}</div>
                                                </div>
                                                <a href="{{ route('wisata.show', $item->wisata_id) }}"
                                                   class="btn btn-terra"
                                                   style="padding: 7px 16px; font-size: 0.8rem;">
                                                    Lihat <i class="bi bi-arrow-right ms-1"></i>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        @php
                            if ($methodKey === 'content_based') {
                                $emptyMessage = $ratingCount === 0
                                    ? 'Beri minimal 1 rating bintang 3 ke atas agar kami bisa menampilkan wisata yang mirip dengan favorit Anda.'
                                    : 'Beri rating bintang 3 ke atas pada minimal 1 destinasi agar kami bisa mencarikan wisata yang serupa.';
                            } elseif ($methodKey === 'item_based_cf') {
                                $emptyMessage = $ratingCount === 0
                                    ? 'Beri minimal 1 rating destinasi agar kami bisa menampilkan wisata yang sering dipilih bersama favorit Anda.'
                                    : 'Belum ada tambahan wisata baru yang cocok dari pola pilihan pengunjung saat ini.';
                            } elseif ($methodKey === 'user_based_cf') {
                                $emptyMessage = $ratingCount === 0
                                    ? 'Beri minimal 1 rating destinasi agar kami bisa mencocokkan selera Anda dengan wisatawan lain.'
                                    : 'Belum ada destinasi baru dari wisatawan dengan selera serupa saat ini.';
                            } elseif ($methodKey === 'demographic') {
                                $emptyMessage = 'Belum ada destinasi yang bisa ditampilkan karena data wisatawan dengan profil serupa belum mencukupi.';
                            } else {
                                $emptyMessage = 'Beri rating pada beberapa destinasi agar rekomendasi pilihan Anda segera tersedia.';
                            }
                        @endphp
                        <div class="method-empty">
                            <div class="method-empty-icon">
                                <i class="bi bi-inbox"></i>
                            </div>
                            <h3 class="font-editorial mb-2" style="font-size: 1.35rem;">Belum Ada Rekomendasi</h3>
                            <p class="text-muted mx-auto mb-3" style="max-width: 480px; font-size: 0.88rem;">
                                {{ $emptyMessage }}
                            </p>
                            @if(in_array($methodKey, ['content_based', 'item_based_cf', 'user_based_cf'], true))
                                <a href="#katalog" class="btn btn-terra" style="padding: 9px 20px; font-size: 0.82rem;">
                                    <i class="bi bi-compass me-1"></i> Jelajahi Destinasi &amp; Beri Rating
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    <!-- ====== JELAJAHI BERDASARKAN 1 KRITERIA PROFIL ====== -->
    <div class="demo-mode-card" id="demographic-kriteria">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
            <div>
                <div class="section-eyebrow">
                    <i class="bi bi-funnel me-1"></i> Jelajahi Berdasarkan 1 Kesamaan
                </div>
                <h2 class="section-title mb-1">Cari dari Satu Kriteria Profil</h2>
                <p class="text-muted mb-0" style="font-size: 0.86rem; max-width: 620px;">
                    Berbeda dari tab <strong>Sesuai Profilmu</strong> di atas yang menggabungkan profil lengkap,
                    bagian ini hanya mencocokkan satu kriteria pilihan Anda.
                </p>
            </div>
            <form action="{{ route('wisata.index') }}" method="GET" class="demo-filter-form">
                @foreach(['search', 'kategori', 'provinsi'] as $keepParameter)
                    @if(request()->filled($keepParameter))
                        <input type="hidden" name="{{ $keepParameter }}" value="{{ request($keepParameter) }}">
                    @endif
                @endforeach
                <label for="demo_criteria" class="form-label mb-1" style="font-size: 0.68rem; text-transform: uppercase; letter-spacing: 0.8px; color: var(--muted); font-weight: 700;">
                    Pilih Kriteria
                </label>
                <select name="demo_criteria" id="demo_criteria" class="form-select" onchange="this.form.submit()">
                    @foreach($demoCriteria as $criteriaKey => $criteriaLabel)
                        <option value="{{ $criteriaKey }}" {{ $selectedCriteria === $criteriaKey ? 'selected' : '' }}>
                            {{ $criteriaLabel }}
                        </option>
                    @endforeach
                </select>
                <noscript>
                    <button type="submit" class="btn btn-terra w-100 mt-2">Tampilkan</button>
                </noscript>
            </form>
        </div>

        @if($demoCriteriaWisatas->count() > 0)
            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
                @foreach($demoCriteriaWisatas as $item)
                    @php
                        $defaultImg = $fallbackImages[$item->kategori] ?? $defaultRecImage;
                        $imgUrl = !empty($item->gambar) ? $item->gambar : $defaultImg;
                        $selectedLabel = strtolower($demoCriteria[$selectedCriteria] ?? 'profil');
                    @endphp

                    <div class="col">
                        <div class="wisata-card rec-card">
                            <div class="card-visual" style="height: 155px;">
                                <img src="{{ $imgUrl }}"
                                     alt="{{ $item->nama_wisata }}"
                                     loading="lazy"
                                     onerror="this.onerror=null;this.src='{{ $defaultImg }}';">
                                <span class="card-badge-category">{{ $item->kategori }}</span>
                                <span class="card-badge-rating">
                                    <i class="bi bi-star-fill text-warning me-1"></i>{{ $item->avg_rating ? number_format($item->avg_rating, 1) : 'Baru' }}
                                </span>
                                <div class="card-location-overlay">
                                    <i class="bi bi-geo-alt-fill me-1" style="color: var(--sand);"></i>
                                    {{ $item->kabupaten_kota }}, {{ $item->provinsi }}
                                </div>
                            </div>
                            <div class="card-body-content">
                                <h3 style="font-size: 1.1rem;">{{ $item->nama_wisata }}</h3>
                                <p class="text-muted small mb-3 flex-grow-1" style="font-size: 0.81rem; line-height: 1.5;">
                                    {{ \Illuminate\Support\Str::limit($item->deskripsi, 75) }}
                                </p>
                                <div class="rec-reason">
                                    <i class="bi bi-lightbulb me-1" style="color: var(--terracotta);"></i>
                                    Disukai wisatawan lain dengan kesamaan {{ $selectedLabel }}.
                                </div>
                                <div class="card-footer-content">
                                    <div>
                                        <div class="price-label">Estimasi Biaya</div>
                                        <div class="price-value" style="font-size: 0.85rem;">{{ $item->estimasi_biaya }}</div>
                                    </div>
                                    <a href="{{ route('wisata.show', $item->wisata_id) }}"
                                       class="btn btn-terra"
                                       style="padding: 7px 16px; font-size: 0.8rem;">
                                        Lihat <i class="bi bi-arrow-right ms-1"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="method-empty">
                <div class="method-empty-icon">
                    <i class="bi bi-funnel"></i>
                </div>
                <h3 class="font-editorial mb-2" style="font-size: 1.35rem;">Belum Ada Hasil untuk Kriteria Ini</h3>
                <p class="text-muted mx-auto mb-0" style="max-width: 480px; font-size: 0.88rem;">
                    Belum ada wisatawan lain dengan kesamaan
                    <strong>{{ $demoCriteria[$selectedCriteria] ?? $selectedCriteria }}</strong>
                    yang sudah memberikan rating.
                </p>
            </div>
        @endif
    </div>

    <!-- ====== CATALOG HEADER ====== -->
    <div class="d-flex justify-content-between align-items-end mb-4" id="katalog">
        <div>
            <div class="section-eyebrow">Direktori Nusantara</div>
            <h2 class="section-title mb-0">{{ $wisatas->total() }} Destinasi</h2>
        </div>
    </div>

    <!-- ====== BENTO CARD GRID ====== -->
    @if($wisatas->count() > 0)
        <div class="bento-grid mb-5">
            @foreach($wisatas as $item)
                @php
                    $defaultImg = $fallbackImages[$item->kategori] ?? $defaultRecImage;
                    $imgUrl = !empty($item->gambar) ? $item->gambar : $defaultImg;
                    $isSaved = in_array($item->wisata_id, $bookmarkedIds ?? []);
                @endphp

                <div class="wisata-card">
                    <div class="card-visual">
                        <img src="{{ $imgUrl }}"
                             alt="{{ $item->nama_wisata }}"
                             loading="lazy"
                             onerror="this.onerror=null;this.src='{{ $defaultImg }}';">

                        <span class="card-badge-category">{{ $item->kategori }}</span>

                        <span class="card-badge-rating">
                            <i class="bi bi-star-fill text-warning me-1"></i>{{ $item->avg_rating ? number_format($item->avg_rating, 1) : 'Baru' }}
                        </span>

                        <div class="card-location-overlay">
                            <i class="bi bi-geo-alt-fill me-1" style="color: var(--sand);"></i>{{ $item->kabupaten_kota }}, {{ $item->provinsi }}
                        </div>
                    </div>

                    <div class="card-body-content">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                            <h3>{{ $item->nama_wisata }}</h3>
                            @if($isSaved)
                                <i class="bi bi-bookmark-fill flex-shrink-0" style="color: var(--terracotta); font-size: 1.1rem; margin-top: 2px;"></i>
                            @endif
                        </div>

                        <p class="text-muted small mb-3 flex-grow-1" style="line-height: 1.6; font-size: 0.85rem;">
                            {{ \Illuminate\Support\Str::limit($item->deskripsi, 100) }}
                        </p>

                        <div class="d-flex flex-wrap gap-1 mb-3">
                            @foreach(array_slice(explode(',', $item->tags), 0, 3) as $tag)
                                <span class="card-tag">#{{ trim($tag) }}</span>
                            @endforeach
                        </div>

                        <div class="card-footer-content">
                            <div>
                                <div class="price-label">Estimasi Biaya</div>
                                <div class="price-value">{{ $item->estimasi_biaya }}</div>
                            </div>
                            <a href="{{ route('wisata.show', $item->wisata_id) }}" class="btn btn-terra" style="padding: 8px 20px; font-size: 0.84rem;">
                                Jelajahi <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="d-flex justify-content-center mt-4">
            {{ $wisatas->links('pagination::bootstrap-5') }}
        </div>
    @else
        <div class="empty-state">
            <div class="empty-state-icon">
                <i class="bi bi-compass fs-2" style="color: var(--muted);"></i>
            </div>
            <h3 class="font-editorial mb-2" style="font-size: 1.5rem;">Destinasi Tidak Ditemukan</h3>
            <p class="text-muted mx-auto mb-4" style="max-width: 400px;">
                Tidak ada destinasi yang cocok dengan pencarian Anda. Coba kata kunci atau filter yang berbeda.
            </p>
            <a href="{{ route('wisata.index') }}" class="btn btn-terra">
                <i class="bi bi-arrow-counterclockwise me-1"></i> Reset Pencarian
            </a>
        </div>
    @endif

</div>
@endsection