@extends('layouts.app')

@section('title', 'Jelajahi Destinasi Wisata Indonesia — NusaTripRec')

@push('styles')
<style>
    /* ==========================================================================
       1. HERO SECTION & FLOATING SEARCH DOCK FIX
       ========================================================================== */
    .hero-editorial {
        position: relative;
        border-radius: var(--radius-xl);
        overflow: hidden;
        min-height: 400px;
        display: flex;
        align-items: flex-end;
        background: var(--navy);
        margin-bottom: 32px; /* Diberikan margin positif agar TIDAK menumpuk search dock */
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
        color: rgba(255,255,255,0.7);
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
       3. BENTO GRID & CARD LAYOUT FIX
       ========================================================================== */
    .bento-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 24px;
    }

    /* Target item pertama agar tampil sebagai Bento Highlight Card */
    .bento-grid .wisata-card:first-child {
        grid-column: span 2;
    }
    .bento-grid .wisata-card:first-child .card-visual { 
        height: 320px; 
    }
    .bento-grid .wisata-card:first-child .card-body-content h3 { 
        font-size: 1.5rem; 
    }

    /* Base Card Structure */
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

    /* Card Image Container & Absolute Badges */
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

    /* Card Content & Flex Fill */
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
        margin-top: auto; /* Memaksa footer menempel rapat di paling bawah card */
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
       4. EMPTY STATE & RESPONSIVE BREAKPOINTS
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
       5. ADAPTIVE HYBRID COMPARISON PANEL
       ========================================================================== */
    .ai-compare-wrap {
        position: relative;
        background: var(--white);
        border: 1px solid var(--border);
        border-radius: var(--radius-xl);
        padding: 28px;
        box-shadow: var(--shadow-sm);
        margin-bottom: 40px;
    }

    .mode-banner {
        position: relative;
        overflow: hidden;
        border-radius: var(--radius-lg);
        padding: 24px;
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
        letter-spacing: 0.4px;
        text-transform: uppercase;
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

    .weights-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 12px;
    }

    .weight-item {
        background: rgba(255,255,255,0.07);
        border: 1px solid rgba(255,255,255,0.09);
        border-radius: var(--radius-sm);
        padding: 11px 13px;
    }

    .weight-label {
        font-size: 0.66rem;
        font-weight: 600;
        letter-spacing: 0.3px;
        color: rgba(255,255,255,0.65);
    }

    .weight-value {
        font-size: 0.8rem;
        font-weight: 700;
        color: var(--sand);
    }

    .weight-track {
        height: 5px;
        border-radius: 999px;
        background: rgba(255,255,255,0.12);
        overflow: hidden;
    }

    .weight-fill {
        height: 100%;
        border-radius: 999px;
        background: linear-gradient(90deg, var(--sand), var(--terracotta-lt));
        transition: width 0.5s var(--ease-out);
    }

    .fallback-note {
        display: flex;
        align-items: flex-start;
        gap: 4px;
        padding: 11px 14px;
        border-radius: var(--radius-sm);
        background: rgba(251,191,36,0.14);
        border: 1px solid rgba(251,191,36,0.32);
        color: #FDE68A;
        font-size: 0.8rem;
        line-height: 1.5;
    }

    .compare-tabs {
        display: flex;
        flex-wrap: nowrap;
        gap: 6px;
        overflow-x: auto;
        padding-bottom: 10px;
        margin-bottom: 20px;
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
        font-size: 0.82rem;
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
        font-size: 0.66rem;
        font-weight: 700;
    }

    .compare-tabs .nav-link.active .tab-count {
        background: rgba(255,255,255,0.18);
        color: var(--white);
    }

    .rec-card .card-body-content { padding: 18px; }

    .rec-score-badge {
        position: absolute;
        top: 12px;
        right: 12px;
        z-index: 3;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 5px 11px;
        border-radius: var(--radius-full);
        background: rgba(255,255,255,0.95);
        backdrop-filter: blur(8px);
        color: var(--navy);
        font-size: 0.72rem;
        font-weight: 700;
        box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    }

    .rec-reason {
        padding: 9px 11px;
        margin-bottom: 12px;
        border-radius: 10px;
        border-left: 3px solid var(--terracotta);
        background: var(--ivory);
        color: var(--slate-light);
        font-size: 0.77rem;
        line-height: 1.55;
    }

    .rec-chip {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 9px;
        border-radius: var(--radius-full);
        border: 1px solid var(--border);
        background: var(--ivory-warm);
        color: var(--slate-light);
        font-size: 0.66rem;
        font-weight: 600;
        line-height: 1.4;
    }

    .rec-chip.dominant {
        background: rgba(196,101,58,0.1);
        border-color: rgba(196,101,58,0.22);
        color: var(--terracotta-dk);
    }

    .rec-chip.rec-prediction {
        background: #FEF3C7;
        border-color: #FDE68A;
        color: #854D0E;
    }

    .score-breakdown {
        margin-bottom: 12px;
        padding: 10px 11px;
        border: 1px dashed rgba(11,29,58,0.13);
        border-radius: 10px;
        background: var(--white);
    }

    .score-breakdown-title {
        margin-bottom: 8px;
        color: var(--muted);
        font-size: 0.6rem;
        font-weight: 700;
        letter-spacing: 0.8px;
        text-transform: uppercase;
    }

    .breakdown-row {
        display: grid;
        grid-template-columns: 78px minmax(0, 1fr) 34px;
        align-items: center;
        gap: 7px;
        margin-bottom: 5px;
        color: var(--slate-light);
        font-size: 0.66rem;
    }

    .breakdown-row:last-child { margin-bottom: 0; }

    .breakdown-track {
        height: 5px;
        border-radius: 999px;
        background: var(--ivory-warm);
        overflow: hidden;
    }

    .breakdown-fill {
        height: 100%;
        border-radius: 999px;
        background: var(--terracotta);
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
        border-radius: var(--radius-xl);
        background: var(--white);
        box-shadow: var(--shadow-sm);
    }

    .demo-filter-form {
        min-width: 240px;
        max-width: 280px;
        width: 100%;
    }

    .demo-filter-form .form-select {
        background-color: var(--ivory);
    }

    #katalog {
        scroll-margin-top: 100px;
    }

    @media (max-width: 991.98px) {
        .weights-grid { 
            grid-template-columns: repeat(2, minmax(0, 1fr)); 
        }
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
        .demo-mode-card {
            padding: 20px;
        }
        .demo-filter-form {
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
                <i class="bi bi-stars"></i> Adaptive Hybrid AI Discovery
            </div>
            <h1 class="hero-title">
                Temukan Pesona<br><em>Nusantara</em>
            </h1>
            <p class="hero-subtitle mb-0">
                Rekomendasi wisata yang dipersonalisasi dari perbandingan Content-Based, Demographic, Item-Based CF, User-Based CF, dan Adaptive Hybrid.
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

    <!-- ====== ADAPTIVE HYBRID RECOMMENDATIONS (FASTAPI PYTHON ENGINE) ====== -->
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
        $weightsUsed = $compareData['weights_used'] ?? [];
        $isFallback = (bool) ($compareData['is_fallback'] ?? false);
        $methodResults = $compareData['results'] ?? [];

        $modeMeta = [
            'cold_start' => [
                'label' => 'Cold Start',
                'class' => 'mode-cold_start',
                'desc' => 'Persona baru — rekomendasi mengandalkan profil demografis.',
            ],
            'warming_up' => [
                'label' => 'Warming Up',
                'class' => 'mode-warming_up',
                'desc' => 'Profil mulai terbentuk — seluruh metode mulai berkontribusi.',
            ],
            'active' => [
                'label' => 'Active',
                'class' => 'mode-active',
                'desc' => 'Profil matang — Collaborative Filtering mendominasi rekomendasi.',
            ],
        ];
        $currentMode = $modeMeta[$profileModeBase] ?? [
            'label' => ucwords(str_replace('_', ' ', $profileModeBase)),
            'class' => 'mode-active',
            'desc' => 'Mode adaptif aktif.',
        ];

        $weightLabels = [
            'cbf' => 'CBF',
            'demographic' => 'Demographic',
            'item_cf' => 'Item-CF',
            'user_cf' => 'User-CF',
        ];

        $methodLabels = [
            'cbf' => 'Content-Based',
            'demographic' => 'Demographic',
            'item_cf' => 'Item-Based CF',
            'user_cf' => 'User-Based CF',
            'fallback' => 'Populer (Fallback)',
        ];

        $methodTabs = [
            'hybrid' => ['label' => 'Hybrid', 'icon' => 'bi-stars'],
            'content_based' => ['label' => 'Content-Based', 'icon' => 'bi-file-earmark-text'],
            'demographic' => ['label' => 'Demographic', 'icon' => 'bi-people'],
            'item_based_cf' => ['label' => 'Item-Based CF', 'icon' => 'bi-box-seam'],
            'user_based_cf' => ['label' => 'User-Based CF', 'icon' => 'bi-person-check'],
        ];
    @endphp

    <div class="ai-compare-wrap" id="rekomendasi-ai">
        <!-- Banner Status Adaptive Hybrid -->
        <div class="mode-banner mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 position-relative" style="z-index: 1;">
                <div style="max-width: 580px;">
                    <div class="hero-eyebrow">
                        <i class="bi bi-cpu"></i> Adaptive Hybrid Engine
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <h2 class="mb-0" style="font-family: 'Instrument Serif', serif; color: var(--white); font-size: 1.85rem;">
                            Rekomendasi Persona Anda
                        </h2>
                        <span class="mode-badge {{ $currentMode['class'] }}">
                            <i class="bi bi-activity"></i> {{ $currentMode['label'] }}
                            <span style="opacity: 0.75; font-weight: 500; text-transform: none;">({{ $profileModeBase }})</span>
                        </span>
                    </div>
                    <p class="mb-0" style="color: rgba(255,255,255,0.7); font-size: 0.88rem;">
                        {{ $currentMode['desc'] }}
                    </p>
                </div>
                <div class="text-lg-end">
                    <div style="font-size: 0.66rem; text-transform: uppercase; letter-spacing: 1px; color: var(--sand); font-weight: 700;">
                        Rating Tersimpan
                    </div>
                    <div style="font-size: 1.65rem; font-weight: 700; color: var(--white); line-height: 1.2;">
                        {{ $ratingCount }}
                        <span style="font-size: 0.76rem; font-weight: 500; color: rgba(255,255,255,0.55);">destinasi</span>
                    </div>
                    <div style="font-size: 0.7rem; color: rgba(255,255,255,0.5);">
                        @if($ratingCount >= 3)
                            Profil aktif (≥ 3 rating)
                        @elseif($ratingCount > 0)
                            Butuh {{ 3 - $ratingCount }} rating lagi menuju Active
                        @else
                            Beri rating untuk membangun profil
                        @endif
                    </div>
                </div>
            </div>

            <div class="weights-grid mt-3 position-relative" style="z-index: 1;">
                @foreach($weightLabels as $weightKey => $weightLabel)
                    @php
                        $weightValue = (float) ($weightsUsed[$weightKey] ?? 0);
                    @endphp
                    <div class="weight-item">
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                            <span class="weight-label">{{ $weightLabel }}</span>
                            <span class="weight-value">{{ number_format($weightValue * 100, 0) }}%</span>
                        </div>
                        <div class="weight-track">
                            <div class="weight-fill" style="width: {{ max(0, min(100, $weightValue * 100)) }}%;"></div>
                        </div>
                    </div>
                @endforeach
            </div>

            @if($isFallback)
                <div class="fallback-note mt-3 position-relative" style="z-index: 1;">
                    <i class="bi bi-exclamation-triangle-fill me-2 mt-1"></i>
                    <div>
                        <strong>Mode Fallback Aktif.</strong>
                        Mesin rekomendasi Python tidak dapat dihubungi — menampilkan rekomendasi populer sebagai gantinya.
                    </div>
                </div>
            @endif
        </div>

        <!-- Tab Perbandingan 5 Metode -->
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

                    @if($items->count() > 0)
                        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
                            @foreach($items as $item)
                                @php
                                    $meta = $item->rec_meta ?? [];
                                    $score = (float) ($meta['similarity_score'] ?? 0);
                                    $defaultImg = $fallbackImages[$item->kategori] ?? $defaultRecImage;
                                    $imgUrl = !empty($item->gambar) ? $item->gambar : $defaultImg;
                                    $alasan = $meta['alasan'] ?? 'Rekomendasi dari metode '.$tab['label'].'.';
                                    $activeMethods = $meta['active_methods'] ?? [];
                                    $dominantMethod = $meta['dominant_method'] ?? null;
                                    $breakdown = $meta['score_breakdown'] ?? [];
                                    $predictedRating = $meta['predicted_rating'] ?? null;
                                @endphp

                                <div class="col">
                                    <div class="wisata-card rec-card">
                                        <div class="card-visual" style="height: 170px;">
                                            <img src="{{ $imgUrl }}"
                                                 alt="{{ $item->nama_wisata }}"
                                                 loading="lazy"
                                                 onerror="this.onerror=null;this.src='{{ $defaultImg }}';">
                                            <span class="card-badge-category">{{ $item->kategori }}</span>
                                            <span class="rec-score-badge">
                                                <i class="bi bi-graph-up-arrow"></i>
                                                Skor {{ number_format($score, 2) }}
                                            </span>
                                            <div class="card-location-overlay">
                                                <i class="bi bi-geo-alt-fill me-1" style="color: var(--sand);"></i>
                                                {{ $item->kabupaten_kota }}, {{ $item->provinsi }}
                                            </div>
                                        </div>

                                        <div class="card-body-content">
                                            <h3 style="font-size: 1.12rem;">{{ $item->nama_wisata }}</h3>

                                            <div class="d-flex flex-wrap gap-1 mb-2">
                                                @if($predictedRating !== null)
                                                    <span class="rec-chip rec-prediction">
                                                        <i class="bi bi-star-fill"></i>
                                                        Prediksi {{ number_format((float) $predictedRating, 2) }}/5
                                                    </span>
                                                @endif
                                                @if(!empty($meta['neighbors_used']))
                                                    <span class="rec-chip">
                                                        <i class="bi bi-people"></i>
                                                        {{ $meta['neighbors_used'] }} neighbor
                                                    </span>
                                                @endif
                                                @if(!empty($meta['supporting_items']))
                                                    <span class="rec-chip">
                                                        <i class="bi bi-collection"></i>
                                                        {{ $meta['supporting_items'] }} pendukung
                                                    </span>
                                                @endif
                                                @if($isHybridTab && $dominantMethod)
                                                    <span class="rec-chip dominant">
                                                        <i class="bi bi-award"></i>
                                                        Dominan: {{ $methodLabels[$dominantMethod] ?? ucfirst(str_replace('_', ' ', $dominantMethod)) }}
                                                    </span>
                                                @endif
                                                @if(!empty($meta['peer_rating']))
                                                    <span class="rec-chip">
                                                        <i class="bi bi-person-heart"></i>
                                                        Rating Peer {{ number_format((float) $meta['peer_rating'], 1) }}
                                                    </span>
                                                @endif
                                                @if(!empty($meta['average_rating']))
                                                    <span class="rec-chip">
                                                        <i class="bi bi-bar-chart"></i>
                                                        Rata-rata {{ number_format((float) $meta['average_rating'], 1) }}
                                                    </span>
                                                @endif
                                                <span class="rec-chip">
                                                    <i class="bi bi-star-fill" style="color: #D97706;"></i>
                                                    {{ $item->avg_rating ? number_format($item->avg_rating, 1) : 'Baru' }}
                                                </span>
                                            </div>

                                            <p class="text-muted small mb-2" style="font-size: 0.8rem; line-height: 1.5;">
                                                {{ \Illuminate\Support\Str::limit($item->deskripsi, 75) }}
                                            </p>

                                            <div class="rec-reason">
                                                <i class="bi bi-lightbulb me-1" style="color: var(--terracotta);"></i>
                                                {{ $alasan }}
                                            </div>

                                            @if($isHybridTab && !empty($breakdown))
                                                <div class="score-breakdown">
                                                    <div class="score-breakdown-title">Rincian Skor Hybrid</div>
                                                    @foreach($weightLabels as $breakdownKey => $breakdownLabel)
                                                        @php
                                                            $breakdownValue = $breakdown[$breakdownKey] ?? null;
                                                        @endphp
                                                        <div class="breakdown-row">
                                                            <span>{{ $breakdownLabel }}</span>
                                                            <div class="breakdown-track">
                                                                <div class="breakdown-fill"
                                                                     style="width: {{ $breakdownValue !== null ? max(0, min(100, ((float) $breakdownValue) * 100)) : 0 }}%; opacity: {{ $breakdownValue !== null ? 1 : 0.25 }};"></div>
                                                            </div>
                                                            <span class="text-end fw-semibold">
                                                                {{ $breakdownValue !== null ? number_format((float) $breakdownValue, 2) : '—' }}
                                                            </span>
                                                        </div>
                                                    @endforeach
                                                    @if(!empty($activeMethods))
                                                        <div class="d-flex flex-wrap gap-1 mt-2">
                                                            @foreach($activeMethods as $activeMethod)
                                                                <span class="rec-chip" style="font-size: 0.62rem; padding: 2px 8px;">
                                                                    {{ $methodLabels[$activeMethod] ?? ucfirst(str_replace('_', ' ', $activeMethod)) }}
                                                                </span>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                </div>
                                            @endif

                                            <div class="card-footer-content">
                                                <div>
                                                    <div class="price-label">Estimasi Biaya</div>
                                                    <div class="price-value" style="font-size: 0.85rem;">{{ $item->estimasi_biaya }}</div>
                                                </div>
                                                <a href="{{ route('wisata.show', $item->wisata_id) }}"
                                                   class="btn btn-terra"
                                                   style="padding: 7px 16px; font-size: 0.78rem;">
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
                                    ? 'Belum ada rating — beri minimal 1 rating untuk mengaktifkan metode ini (skor ≥ 3 bintang agar Content-Based aktif).'
                                    : 'Belum ada rating ≥ 3 bintang — beri ulasan positif pada minimal 1 destinasi untuk mengaktifkan metode Content-Based.';
                            } elseif (in_array($methodKey, ['item_based_cf', 'user_based_cf'], true)) {
                                $methodName = $methodKey === 'item_based_cf' ? 'Item-Based CF' : 'User-Based CF';
                                $emptyMessage = $ratingCount === 0
                                    ? "Belum ada rating — beri minimal 1 rating untuk mengaktifkan metode {$methodName}."
                                    : "Belum ada destinasi baru yang dapat direkomendasikan oleh metode {$methodName}.";
                            } elseif ($methodKey === 'demographic') {
                                $emptyMessage = 'Belum ada rekomendasi demografis — data pengguna pembanding dengan profil serupa belum mencukupi.';
                            } else {
                                $emptyMessage = 'Belum ada rekomendasi hybrid — beri rating pada beberapa destinasi agar mesin dapat menyusun profil Anda.';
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

    <!-- ====== DEMOGRAPHIC MODE 1 — KRITERIA TUNGGAL ====== -->
    <div class="demo-mode-card" id="demographic-kriteria">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
            <div>
                <div class="section-eyebrow">
                    <i class="bi bi-people me-1"></i> Demographic Mode 1
                </div>
                <h2 class="section-title mb-1">Filter Kriteria Tunggal</h2>
                <p class="text-muted mb-0" style="font-size: 0.86rem; max-width: 620px;">
                    Rekomendasi dari pengguna lain yang memiliki <strong>nilai kriteria yang sama persis</strong>
                    dengan persona aktif. Pilih kriteria demografis yang ingin diuji.
                </p>
            </div>
            <form action="{{ route('wisata.index') }}" method="GET" class="demo-filter-form">
                @foreach(['search', 'kategori', 'provinsi'] as $keepParameter)
                    @if(request()->filled($keepParameter))
                        <input type="hidden" name="{{ $keepParameter }}" value="{{ request($keepParameter) }}">
                    @endif
                @endforeach
                <label for="demo_criteria" class="form-label mb-1" style="font-size: 0.66rem; text-transform: uppercase; letter-spacing: 0.8px; color: var(--muted); font-weight: 700;">
                    Kriteria Demografis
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
                        $meta = $item->rec_meta ?? [];
                        $score = (float) ($meta['similarity_score'] ?? 0);
                        $defaultImg = $fallbackImages[$item->kategori] ?? $defaultRecImage;
                        $imgUrl = !empty($item->gambar) ? $item->gambar : $defaultImg;
                        $alasan = $meta['alasan'] ?? 'Rekomendasi Demographic Mode 1.';
                    @endphp

                    <div class="col">
                        <div class="wisata-card rec-card">
                            <div class="card-visual" style="height: 145px;">
                                <img src="{{ $imgUrl }}"
                                     alt="{{ $item->nama_wisata }}"
                                     loading="lazy"
                                     onerror="this.onerror=null;this.src='{{ $defaultImg }}';">
                                <span class="card-badge-category">{{ $item->kategori }}</span>
                                <span class="rec-score-badge">
                                    <i class="bi bi-graph-up-arrow"></i>
                                    Skor {{ number_format($score, 2) }}
                                </span>
                                <div class="card-location-overlay">
                                    <i class="bi bi-geo-alt-fill me-1" style="color: var(--sand);"></i>
                                    {{ $item->kabupaten_kota }}, {{ $item->provinsi }}
                                </div>
                            </div>
                            <div class="card-body-content">
                                <h3 style="font-size: 1.08rem;">{{ $item->nama_wisata }}</h3>
                                <div class="d-flex flex-wrap gap-1 mb-2">
                                    @if(!empty($meta['peer_rating']))
                                        <span class="rec-chip">
                                            <i class="bi bi-person-heart"></i>
                                            Rating Peer {{ number_format((float) $meta['peer_rating'], 1) }}
                                        </span>
                                    @endif
                                    @if(!empty($meta['average_rating']))
                                        <span class="rec-chip">
                                            <i class="bi bi-bar-chart"></i>
                                            Rata-rata {{ number_format((float) $meta['average_rating'], 1) }}
                                        </span>
                                    @endif
                                    <span class="rec-chip">
                                        <i class="bi bi-star-fill" style="color: #D97706;"></i>
                                        {{ $item->avg_rating ? number_format($item->avg_rating, 1) : 'Baru' }}
                                    </span>
                                </div>
                                <div class="rec-reason">
                                    <i class="bi bi-lightbulb me-1" style="color: var(--terracotta);"></i>
                                    {{ $alasan }}
                                </div>
                                <div class="card-footer-content">
                                    <div>
                                        <div class="price-label">Estimasi Biaya</div>
                                        <div class="price-value" style="font-size: 0.85rem;">{{ $item->estimasi_biaya }}</div>
                                    </div>
                                    <a href="{{ route('wisata.show', $item->wisata_id) }}"
                                       class="btn btn-terra"
                                       style="padding: 7px 16px; font-size: 0.78rem;">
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
                <h3 class="font-editorial mb-2" style="font-size: 1.35rem;">Tidak Ada Hasil untuk Kriteria Ini</h3>
                <p class="text-muted mx-auto mb-0" style="max-width: 480px; font-size: 0.88rem;">
                    Belum ada pengguna lain dengan kriteria
                    <strong>{{ $demoCriteria[$selectedCriteria] ?? $selectedCriteria }}</strong>
                    yang sama dan memiliki rating untuk direkomendasikan.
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
                    $fallbackImages = [
                        'Pantai' => 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?auto=format&fit=crop&w=800&q=80',
                        'Alam' => 'https://images.unsplash.com/photo-1469474968028-56623f02e42e?auto=format&fit=crop&w=800&q=80',
                        'Budaya dan Sejarah' => 'https://images.unsplash.com/photo-1588668214407-6ea9a6d8c272?auto=format&fit=crop&w=800&q=80',
                        'Petualangan' => 'https://images.unsplash.com/photo-1551632811-561732d1e306?auto=format&fit=crop&w=800&q=80',
                        'Keluarga' => 'https://images.unsplash.com/photo-1513889961551-628c1e5e2ee9?auto=format&fit=crop&w=800&q=80',
                    ];
                    $defaultImg = $fallbackImages[$item->kategori] ?? 'https://images.unsplash.com/photo-1537996194471-e657df975ab4?auto=format&fit=crop&w=800&q=80';
                    $imgUrl = !empty($item->gambar) ? $item->gambar : $defaultImg;
                    $isSaved = in_array($item->wisata_id, $bookmarkedIds ?? []);
                @endphp

                <div class="wisata-card">
                    <!-- Image & Badges Overlay -->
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

                    <!-- Card Body -->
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

                        <!-- Tags -->
                        <div class="d-flex flex-wrap gap-1 mb-3">
                            @foreach(array_slice(explode(',', $item->tags), 0, 3) as $tag)
                                <span class="card-tag">#{{ trim($tag) }}</span>
                            @endforeach
                        </div>

                        <!-- Card Footer -->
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

        <!-- Pagination -->
        <div class="d-flex justify-content-center mt-4">
            {{ $wisatas->links('pagination::bootstrap-5') }}
        </div>
    @else
        <!-- Empty State -->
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