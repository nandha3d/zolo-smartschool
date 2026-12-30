@extends('layouts.home_page.master')

@section('css')
    <link rel="stylesheet" href="{{ asset('assets/fonts/zolo/zolo-fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/campus.css') }}">
    @php
        $manifest = public_path('build/manifest.json');
        $campusBuilt = is_file($manifest) && isset(json_decode(file_get_contents($manifest), true)['resources/js/campus.tsx']);
    @endphp
    @if ($campusBuilt)
        {{-- Keep the public site independent of the admin development server. --}}
        {{ (clone app(\Illuminate\Foundation\Vite::class))->useHotFile(public_path('campus.hot'))('resources/js/campus.tsx') }}
    @elseif (is_file(public_path('hot')))
        @viteReactRefresh
        @vite('resources/js/campus.tsx')
    @endif
@endsection

@section('content')
@php
    $primary = $settings['theme_primary_color'] ?? '#80157D';
    if (strtolower($primary) === '#80157d') $primary = '#7138db';
    $secondary = $settings['theme_secondary_color'] ?? '#661163';
    $accent = $settings['theme_secondary_color_1'] ?? '#0D9488';
    $brandName = $settings['system_name'] ?? 'Zolo SmartSchool';
    $logoUrl = !empty($settings['horizontal_logo'])
        ? $settings['horizontal_logo']
        : asset('assets/images/brand/zolo-logo-light.png');

    $rawAppDesc = $settings['download_our_app_description'] ?? '';
    $appDesc = (empty($rawAppDesc) || stripos($rawAppDesc, 'trivia') !== false)
        ? 'Dedicated native Android & iOS companions for Teachers, Students, and Parents — instant diary updates, fee receipts, live attendance, and timetable alerts.'
        : $rawAppDesc;

    $heroTagline = trim($settings['tag_line'] ?? '');
    $heroDesc = trim($settings['hero_description'] ?? '');
@endphp

<style>
    :root {
        --zolo-plum: {{ $primary }};
        --zolo-plum-dark: {{ $secondary }};
        --zolo-teal: {{ $accent }};
        --zolo-canvas: #F8F7FF;
        --zolo-surface: #FFFFFF;
        --zolo-ink: #171634;
        --zolo-muted: #575873;
        --zolo-border: #E6DFEC;
        --zolo-plum-soft: rgba(128, 21, 125, 0.08);
        --primary-color: {{ $primary }};
        --secondary-color: {{ $secondary }};
    }

    html { scroll-behavior: smooth; }
    body.sidebar-fixed, .container-scroller {
        background-color: var(--zolo-canvas) !important;
        color: var(--zolo-ink);
        font-family: 'Figtree', -apple-system, BlinkMacSystemFont, sans-serif;
        -webkit-font-smoothing: antialiased;
    }

    .zolo-serif {
        font-family: 'Instrument Sans', sans-serif;
        font-weight: 700;
        letter-spacing: -0.025em;
    }

    /* Header */
    .zolo-nav {
        position: sticky;
        top: 0;
        z-index: 1030;
        background: rgba(255,255,255,.96);
        backdrop-filter: blur(14px);
        border-bottom: 1px solid var(--zolo-border);
    }
    .zolo-nav-inner {
        display: flex;
        align-items: center;
        justify-content: space-between;
        height: 76px;
        gap: 24px;
    }
    .zolo-brand {
        display: inline-flex;
        align-items: center;
        gap: 12px;
        text-decoration: none;
    }
    .zolo-brand img {
        height: 50px;
        width: auto;
        object-fit: contain;
    }
    .zolo-nav-links {
        display: flex;
        align-items: center;
        gap: clamp(14px, 2vw, 28px);
        list-style: none;
        margin: 0;
        padding: 0;
    }
    .zolo-nav-links a {
        color: var(--zolo-ink);
        font-size: 0.92rem;
        font-weight: 600;
        text-decoration: none;
        transition: color 0.18s ease;
    }
    .zolo-nav-links a:hover { color: var(--zolo-plum); }

    .zolo-btn-primary {
        background: var(--zolo-plum);
        color: #FFFFFF !important;
        border: 1px solid var(--zolo-plum);
        border-radius: 10px;
        padding: 11px 22px;
        font-weight: 600;
        font-size: 0.92rem;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.2s ease;
        cursor: pointer;
        text-decoration: none;
    }
    .zolo-btn-primary:hover {
        background: var(--zolo-plum-dark);
        border-color: var(--zolo-plum-dark);
        transform: translateY(-1px);
        box-shadow: 0 10px 24px -10px rgba(128, 21, 125, 0.45);
    }
    .zolo-btn-outline {
        background: var(--zolo-surface);
        color: var(--zolo-ink) !important;
        border: 1px solid var(--zolo-border);
        border-radius: 10px;
        padding: 11px 22px;
        font-weight: 600;
        font-size: 0.92rem;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.2s ease;
        text-decoration: none;
    }
    .zolo-btn-outline:hover {
        border-color: var(--zolo-plum);
        color: var(--zolo-plum) !important;
    }

    /* Section scaffold */
    .zolo-section {
        padding: 76px 0;
        border-bottom: 1px solid var(--zolo-border);
    }
    .zolo-section-alt {
        background: var(--zolo-surface);
    }
    .zolo-section-head {
        max-width: 680px;
        margin-bottom: 44px;
    }
    .zolo-kicker {
        font-size: 0.78rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: var(--zolo-plum);
        margin-bottom: 10px;
        display: block;
    }
    .zolo-section-head h2 {
        font-size: clamp(2rem, 3.2vw, 2.8rem);
        line-height: 1.12;
        color: var(--zolo-ink);
        margin-bottom: 12px;
    }
    .zolo-section-head p {
        color: var(--zolo-muted);
        font-size: 1.02rem;
        line-height: 1.65;
        margin: 0;
    }

    /* Role Portal Switcher */
    .zolo-tabs {
        display: inline-flex;
        flex-wrap: wrap;
        gap: 8px;
        padding: 6px;
        background: var(--zolo-canvas);
        border: 1px solid var(--zolo-border);
        border-radius: 12px;
        margin-bottom: 28px;
    }
    .zolo-tab-btn {
        border: none;
        background: transparent;
        color: var(--zolo-muted);
        font-weight: 600;
        font-size: 0.9rem;
        padding: 10px 18px;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.18s ease;
    }
    .zolo-tab-btn.active {
        background: var(--zolo-plum);
        color: #FFFFFF;
    }
    .zolo-portal-card {
        background: var(--zolo-canvas);
        border: 1px solid var(--zolo-border);
        border-radius: 18px;
        padding: 32px;
    }
    .zolo-portal-panel { display: none; }
    .zolo-portal-panel.active { display: block; }
    .zolo-check-list {
        list-style: none;
        padding: 0;
        margin: 20px 0 0;
        display: grid;
        gap: 12px;
    }
    .zolo-check-list li {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        font-size: 0.96rem;
        color: var(--zolo-ink);
    }

    /* Capabilities Grid */
    .zolo-feature-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
        gap: 16px;
    }
    .zolo-feature-item {
        background: var(--zolo-surface);
        border: 1px solid var(--zolo-border);
        border-radius: 14px;
        padding: 20px;
        display: flex;
        align-items: flex-start;
        gap: 14px;
        transition: border-color 0.18s ease, transform 0.18s ease;
    }
    .zolo-feature-item:hover {
        border-color: var(--zolo-plum);
        transform: translateY(-2px);
    }
    .zolo-feature-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: var(--zolo-plum-soft);
        color: var(--zolo-plum);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .zolo-feature-name {
        font-weight: 700;
        font-size: 0.95rem;
        color: var(--zolo-ink);
        margin-bottom: 3px;
    }
    .zolo-feature-sub {
        font-size: 0.82rem;
        color: var(--zolo-muted);
    }

    /* Ecosystem / About */
    .zolo-img-card {
        background: var(--zolo-surface);
        border: 1px solid var(--zolo-border);
        border-radius: 18px;
        padding: 12px;
    }
    .zolo-img-card img {
        width: 100%;
        border-radius: 12px;
        display: block;
    }

    /* Pricing */
    .zolo-price-card {
        background: var(--zolo-surface);
        border: 1px solid var(--zolo-border);
        border-radius: 18px;
        padding: 30px;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }
    .zolo-price-card.featured {
        border: 2px solid var(--zolo-plum);
        box-shadow: 0 20px 50px -24px rgba(128, 21, 125, 0.3);
    }
    .zolo-price-badge {
        display: inline-block;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 0.74rem;
        font-weight: 700;
        text-transform: uppercase;
        background: var(--zolo-plum-soft);
        color: var(--zolo-plum);
        margin-bottom: 12px;
    }

    /* FAQ */
    .zolo-faq-item {
        background: var(--zolo-surface);
        border: 1px solid var(--zolo-border);
        border-radius: 12px;
        margin-bottom: 12px;
        overflow: hidden;
    }
    .zolo-faq-btn {
        width: 100%;
        text-align: left;
        background: transparent;
        border: none;
        padding: 18px 22px;
        font-weight: 700;
        font-size: 0.98rem;
        color: var(--zolo-ink);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .zolo-faq-body {
        padding: 0 22px 18px;
        color: var(--zolo-muted);
        font-size: 0.94rem;
        line-height: 1.65;
    }

    /* Contact */
    .zolo-form-card {
        background: var(--zolo-surface);
        border: 1px solid var(--zolo-border);
        border-radius: 18px;
        padding: 32px;
    }
    .zolo-input {
        width: 100%;
        padding: 12px 14px;
        border: 1px solid var(--zolo-border);
        border-radius: 10px;
        background: var(--zolo-canvas);
        color: var(--zolo-ink);
        font-size: 0.94rem;
        margin-bottom: 14px;
    }
    .zolo-input:focus {
        outline: none;
        border-color: var(--zolo-plum);
        background: #FFFFFF;
    }
    .zolo-contact-info-card {
        background: var(--zolo-surface);
        border: 1px solid var(--zolo-border);
        border-radius: 14px;
        padding: 18px 20px;
        display: flex;
        align-items: center;
        gap: 14px;
        margin-bottom: 14px;
    }

    @media (max-width: 991px) {
        .zolo-nav-links { display: none; }

    }
</style>

<script src="{{ asset('assets/home_page/js/jquery-1-12-4.min.js') }}"></script>

<!-- Navigation -->
<header class="zolo-nav">
    <div class="container">
        <div class="zolo-nav-inner">
            <a href="{{ url('/') }}" class="zolo-brand">
                <img src="{{ $logoUrl }}" alt="{{ $brandName }}">
            </a>

            <ul class="zolo-nav-links">
                <li><a href="#home">{{ __('home') }}</a></li>
                <li><a href="#portals">Portals</a></li>
                <li><a href="#features">{{ __('features') }}</a></li>
                <li><a href="#about-us">{{ __('about_us') }}</a></li>
                <li><a href="#pricing">{{ __('pricing') }}</a></li>
                <li><a href="#faq">{{ __('faqs') }}</a></li>
                <li><a href="#contact-us">{{ __('contact') }}</a></li>
            </ul>

            <div class="d-flex align-items-center gap-2">
                @if (count($languages))
                    <div class="dropdown">
                        <button class="zolo-btn-outline dropdown-toggle" type="button" aria-label="{{ __('language') }}" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fa-solid fa-globe" aria-hidden="true"></i>
                            <span class="d-none d-xl-inline">{{ __('language') }}</span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            @foreach ($languages as $language)
                                <li><a class="dropdown-item" href="{{ url('set-language') . '/' . $language->code }}">{{ $language->name }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <button class="zolo-btn-primary redirect-login">
                    {{ __('login') }}
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                </button>

                <button class="zolo-btn-outline d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#zoloMobileMenu" aria-controls="zoloMobileMenu" aria-label="Menu">
                    <i class="fa-solid fa-bars"></i>
                </button>
            </div>
        </div>
    </div>

</header>
<div class="offcanvas offcanvas-end" tabindex="-1" id="zoloMobileMenu">
        <div class="offcanvas-header border-bottom">
            <img src="{{ $logoUrl }}" alt="{{ $brandName }}" style="height: 36px;">
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column gap-3">
            <a href="#home" class="text-decoration-none text-dark fw-semibold">{{ __('home') }}</a>
            <a href="#portals" class="text-decoration-none text-dark fw-semibold">Portals</a>
            <a href="#features" class="text-decoration-none text-dark fw-semibold">{{ __('features') }}</a>
            <a href="#about-us" class="text-decoration-none text-dark fw-semibold">{{ __('about_us') }}</a>
            <a href="#pricing" class="text-decoration-none text-dark fw-semibold">{{ __('pricing') }}</a>
            <a href="#faq" class="text-decoration-none text-dark fw-semibold">{{ __('faqs') }}</a>
            <a href="#contact-us" class="text-decoration-none text-dark fw-semibold">{{ __('contact') }}</a>
            <hr>
            <button class="zolo-btn-primary justify-content-center redirect-login">{{ __('login') }}</button>
        </div>
    </div>

<!-- Hero -->
<section class="zolo-hero" id="home" data-brand="{{ $brandName }}" data-count="{{ count($features) }}"
    data-title="{{ $heroTagline === 'Transform School Management With Zolo Schools' ? '' : $heroTagline }}"
    data-description="{{ $heroDesc === 'Experience the future of education with our Zolo Schools platform. Streamline attendance, assignments, exams, and more. Elevate your school\'s efficiency and engagement.' ? '' : $heroDesc }}">
    <div id="campus">
        <div class="tour-shade"></div>
        <div class="tour-copy">
            <div class="tour-label">{{ $brandName }} / Campus tour</div>
            <h1>School life<br><em>in motion.</em></h1>
            <p>From the morning bus ride to the last bell, bring every part of the school day together.</p>
            <a href="#features">Explore {{ count($features) }} modules</a>
        </div>
    </div>
</section>

<!-- Role Portals Interactive Switcher -->
<section class="zolo-section zolo-section-alt" id="portals">
    <div class="container">
        <div class="zolo-section-head">
            <span class="zolo-kicker">Built for Every Role</span>
            <h2 class="zolo-serif">One platform. Four portals.</h2>

        </div>

        <div class="zolo-tabs" role="group" aria-label="Choose your portal">
            <button class="zolo-tab-btn active" data-portal="admin" type="button">School Admin</button>
            <button class="zolo-tab-btn" data-portal="teacher" type="button">Teachers</button>
            <button class="zolo-tab-btn" data-portal="parent" type="button">Parents & Guardians</button>
            <button class="zolo-tab-btn" data-portal="student" type="button">Students</button>
        </div>

        <div class="zolo-portal-card">
            <div class="zolo-portal-panel active" id="portal-admin">
                <div class="row align-items-center g-4">
                    <div class="col-lg-7">
                        <h3 class="fw-bold mb-2">Complete Academic & Financial Command</h3>
                        <p class="text-muted mb-0">Automate class timetables with teacher matrix checks, manage fee installments, track transport GPS, and oversee staff attendance & proxy cover.</p>
                        <ul class="zolo-check-list">
                            <li><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--zolo-teal)" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg> Smart Timetable Auto-Generator with Room, Lab & Class-Teacher constraints</li>
                            <li><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--zolo-teal)" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg> Fee Collection, Razorpay / Stripe Gateways, Receipts & Expense Ledgers</li>
                            <li><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--zolo-teal)" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg> Custom Certificates, ID Cards, Library, Hostel & Canteen Modules</li>
                        </ul>
                    </div>
                    <div class="col-lg-5 text-center">
                        <img class="portal-object" loading="lazy" width="512" height="512" alt="" src="{{ asset('assets/images/landing/cap.webp') }}">
                    </div>
                </div>
            </div>

            <div class="zolo-portal-panel" id="portal-teacher">
                <div class="row align-items-center g-4">
                    <div class="col-lg-7">
                        <h3 class="fw-bold mb-2">Classroom Workflow Without Paperwork</h3>
                        <p class="text-muted mb-0">Mark daily attendance in seconds, assign homework with completion tracking, record positive/negative diary notes, and grade online exams.</p>
                        <ul class="zolo-check-list">
                            <li><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--zolo-teal)" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg> Smart Homework & Student Diary with real-time student completion status</li>
                            <li><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--zolo-teal)" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg> Instant view of daily period schedule & substitute/proxy assignments</li>
                            <li><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--zolo-teal)" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg> Lesson plans, study materials, and automated report card marks entry</li>
                        </ul>
                    </div>
                    <div class="col-lg-5 text-center">
                        <img class="portal-object" loading="lazy" width="512" height="512" alt="" src="{{ asset('assets/images/landing/calendar.webp') }}">
                    </div>
                </div>
            </div>

            <div class="zolo-portal-panel" id="portal-parent">
                <div class="row align-items-center g-4">
                    <div class="col-lg-7">
                        <h3 class="fw-bold mb-2">Total Peace of Mind for Families</h3>
                        <p class="text-muted mb-0">Follow every child's daily attendance, homework diary, school bus GPS location, announcements, and fee dues from one mobile app.</p>
                        <ul class="zolo-check-list">
                            <li><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--zolo-teal)" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg> Multi-child switcher with instant push notifications & leave requests</li>
                            <li><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--zolo-teal)" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg> Live school bus tracking & digital fee payment receipts</li>
                            <li><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--zolo-teal)" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg> Direct visibility into teacher diary notes & exam results</li>
                        </ul>
                    </div>
                    <div class="col-lg-5 text-center">
                        <img class="portal-object" loading="lazy" width="512" height="512" alt="" src="{{ asset('assets/images/landing/message.webp') }}">
                    </div>
                </div>
            </div>

            <div class="zolo-portal-panel" id="portal-student">
                <div class="row align-items-center g-4">
                    <div class="col-lg-7">
                        <h3 class="fw-bold mb-2">Focused Learning & Homework Tracking</h3>
                        <p class="text-muted mb-0">Students view today's timetable, mark assigned homework as completed, take online exams, and download study materials anytime.</p>
                        <ul class="zolo-check-list">
                            <li><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--zolo-teal)" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg> Interactive homework checklist synced directly with class teachers</li>
                            <li><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--zolo-teal)" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg> Online exams, assignment submissions & downloadable report cards</li>
                            <li><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--zolo-teal)" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg> Daily timetable, holiday calendar & library book tracking</li>
                        </ul>
                    </div>
                    <div class="col-lg-5 text-center">
                        <img class="portal-object" loading="lazy" width="512" height="512" alt="" src="{{ asset('assets/images/landing/books.webp') }}">
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Capabilities Matrix -->
<section class="zolo-section" id="features">
    <div class="container">
        <div class="zolo-section-head">
            <span class="zolo-kicker">Modular Platform</span>
            <h2 class="zolo-serif">{{ $settings['feature_title'] ?? 'Every campus operation, thoughtfully integrated.' }}</h2>
            <p>{{ $settings['feature_description'] ?? 'Enable only the modules your institution needs — from core academics to transport, library, hostel, and canteen.' }}</p>
        </div>

        <div class="zolo-feature-grid">
            @foreach ($features as $feature)
                <div class="zolo-feature-item">
                    @php
                        $art = match (true) {
                            (bool) preg_match('/fee|expense|canteen/i', $feature->name) => 'coins',
                            (bool) preg_match('/chat|announcement|slider/i', $feature->name) => 'message',
                            (bool) preg_match('/session|leave|holiday|timetable|attendance/i', $feature->name) => 'calendar',
                            (bool) preg_match('/website|gps|transport|photo|gallery/i', $feature->name) => 'phone',
                            (bool) preg_match('/library|lesson|assignment|exam|academic/i', $feature->name) => 'books',
                            default => 'cap',
                        };
                    @endphp
                    <img class="module-object" width="60" height="60" loading="lazy" alt="" src="{{ asset('assets/images/landing/'.$art.'.webp') }}">
                    <div>
                        <div class="zolo-feature-name">{{ __($feature->name) }}</div>
                        <div class="zolo-feature-sub">{{ $feature->is_default ? 'Core Module' : 'Add-on Ready' }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

<!-- Connected Ecosystem / About -->
<section class="zolo-section zolo-section-alt" id="about-us">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <div class="zolo-img-card">
                    <img class="campus-object" loading="lazy" width="512" height="512" alt="" src="{{ asset('assets/images/landing/books.webp') }}">
                    <img loading="lazy" src="{{ asset('assets/images/landing/campus-ecosystem.jpg') }}" alt="Connected School Ecosystem Vector">
                </div>
            </div>
            <div class="col-lg-6">
                <span class="zolo-kicker">{{ $settings['about_us_title'] ?? 'Built for Reliability' }}</span>
                <h2 class="zolo-serif mb-3" style="font-size: clamp(2rem, 3vw, 2.7rem);">{{ $settings['about_us_heading'] ?? 'Why schools switch to Zolo SmartSchool' }}</h2>
                <p style="color:var(--zolo-muted); line-height:1.7;">{{ $settings['about_us_description'] ?? 'Designed with real school administrators and teachers to eliminate fragmented spreadsheets and disconnected parent groups.' }}</p>

                <ul class="zolo-check-list">
                    @foreach ($about_us_lists as $point)
                        @if (trim($point) !== '')
                            <li>
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--zolo-plum)" stroke-width="2.4"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                                <span>{{ trim($point) }}</span>
                            </li>
                        @endif
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</section>

<!-- Pricing -->
@if (count($packages))
@include('partials.pricing_table')
@endif

<!-- Mobile Apps Showcase -->
<section class="zolo-section zolo-section-alt">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <span class="zolo-kicker">Android & iOS Companion Apps</span>
                <h2 class="zolo-serif mb-3" style="font-size: clamp(2rem, 3vw, 2.7rem);">{{ $settings['download_our_app_name'] ?? 'Campus in every pocket.' }}</h2>
                <p style="color:var(--zolo-muted); line-height:1.7; margin-bottom:24px;">{{ $appDesc }}</p>

                <div class="d-flex flex-wrap gap-3">
                    @if (!empty($settings['app_link']))
                        <a href="{{ $settings['app_link'] }}" target="_blank" class="zolo-btn-primary">Student & Parent App</a>
                    @endif
                    @if (!empty($settings['teacher_app_link']))
                        <a href="{{ $settings['teacher_app_link'] }}" target="_blank" class="zolo-btn-outline">Teacher & Staff App</a>
                    @endif
                    @if (empty($settings['app_link']) && empty($settings['teacher_app_link']))
                        <button class="zolo-btn-primary redirect-login">Access Web & Mobile Portal</button>
                    @endif
                </div>
            </div>
            <div class="col-lg-6">
                <div class="zolo-img-card">
                    <img class="campus-object" loading="lazy" width="512" height="512" alt="" src="{{ asset('assets/images/landing/phone.webp') }}">
                    <img loading="lazy" src="{{ asset('assets/images/landing/mobile-apps.jpg') }}" alt="Zolo SmartSchool Mobile Apps">
                </div>
            </div>
        </div>
    </div>
</section>

<!-- FAQs -->
@php
    $displayFaqs = count($faqs) ? $faqs : collect([
        (object)['id' => 1, 'title' => 'How is each school’s data isolated?', 'description' => 'Every school runs on its own dedicated tenant database with strict role-based access control for Super Admin, School Admin, Teachers, Parents, and Students.'],
        (object)['id' => 2, 'title' => 'Can teachers and parents use mobile apps?', 'description' => 'Yes. Dedicated Flutter mobile apps for Staff/Teachers and Students/Parents sync in real time with the web portal for attendance, homework diary, notices, and fees.'],
        (object)['id' => 3, 'title' => 'Does the timetable generator check teacher conflicts?', 'description' => 'Yes. The built-in timetable engine prevents double-booking teachers or rooms, supports class-teacher period allocation, and handles daily substitute/proxy coverage.'],
    ]);
@endphp
<section class="zolo-section" id="faq">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-4">
                <span class="zolo-kicker">{{ __('faqs') }}</span>
                <h2 class="zolo-serif" style="font-size:2.3rem;">Common questions, clear answers.</h2>
                <img class="faq-object" loading="lazy" width="512" height="512" alt="" src="{{ asset('assets/images/landing/message.webp') }}">
                <p style="color:var(--zolo-muted);">Need help onboarding your school? Reach out directly using the form below.</p>
            </div>
            <div class="col-lg-8">
                <div class="accordion" id="zoloFaqAccordion">
                    @foreach ($displayFaqs as $idx => $faq)
                        <div class="zolo-faq-item">
                            <button class="zolo-faq-btn {{ $idx > 0 ? 'collapsed' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#zoloFaq{{ $faq->id }}">
                                <span>{{ $faq->title }}</span>
                                <i class="fa-solid fa-plus small"></i>
                            </button>
                            <div id="zoloFaq{{ $faq->id }}" class="collapse {{ $idx === 0 ? 'show' : '' }}" data-bs-parent="#zoloFaqAccordion">
                                <div class="zolo-faq-body">{{ $faq->description }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Contact -->
<section class="zolo-section zolo-section-alt" id="contact-us">
    <div class="container">
        <div class="zolo-section-head">
            <img class="contact-object" loading="lazy" width="512" height="512" alt="" src="{{ asset('assets/images/landing/phone.webp') }}">
            <span class="zolo-kicker">{{ __('lets_get_in_touch') }}</span>
            <h2 class="zolo-serif">Bring {{ $brandName }} to your campus.</h2>
            <p>{{ __('have_a_question_or_just_want_to_say_hi_Wed_love_to_hear_from_you') }}</p>
        </div>

        <div class="row g-4">
            <div class="col-lg-7">
                <form action="{{ url('contact') }}" method="post" role="form" class="php-email-form create-form-with-captcha zolo-form-card">
                    @csrf
                    <label class="form-label fw-semibold small" for="name">{{ __('enter_your_name') }}</label>
                    <input type="text" required name="name" id="name" class="zolo-input" placeholder="{{ __('enter_your_name') }}">

                    <label class="form-label fw-semibold small" for="email">{{ __('enter_your_email') }}</label>
                    <input type="email" required name="email" id="email" class="zolo-input" placeholder="{{ __('enter_your_email') }}">

                    <label class="form-label fw-semibold small" for="message">{{ __('send_your_message') }}</label>
                    <textarea name="message" required id="message" rows="5" class="zolo-input" placeholder="{{ __('send_your_message') }}"></textarea>

                    @if (config('services.recaptcha.key') ?? '')
                        <div class="mb-3">
                            <div class="g-recaptcha" data-sitekey="{{ config('services.recaptcha.key') }}"></div>
                        </div>
                    @endif

                    <button type="submit" class="zolo-btn-primary">{{ __('send') }}</button>
                </form>
            </div>

            <div class="col-lg-5">
                <div class="zolo-contact-info-card">
                    <span class="zolo-feature-icon"><i class="fa-solid fa-phone-volume"></i></span>
                    <div>
                        <div class="small text-muted fw-semibold">{{ __('phone') }}</div>
                        <div class="fw-bold">{{ $settings['mobile'] ?? '+91 00000 00000' }}</div>
                    </div>
                </div>
                <div class="zolo-contact-info-card">
                    <span class="zolo-feature-icon"><i class="fa-solid fa-envelope-open-text"></i></span>
                    <div>
                        <div class="small text-muted fw-semibold">{{ __('email') }}</div>
                        <div class="fw-bold">{{ $settings['mail_send_from'] ?? 'support@zoloschools.com' }}</div>
                    </div>
                </div>
                <div class="zolo-contact-info-card">
                    <span class="zolo-feature-icon"><i class="fa-solid fa-location-dot"></i></span>
                    <div>
                        <div class="small text-muted fw-semibold">{{ __('location') }}</div>
                        <div class="fw-bold">{{ $settings['address'] ?? 'Zolo SmartSchool HQ' }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
    const navLinks = document.querySelectorAll('.zolo-nav-links a');
    const sections = Array.from(navLinks, link => document.querySelector(link.hash));
    function updateNavigation() {
        const current = sections.findLast(section => section && section.getBoundingClientRect().top <= 110);
        navLinks.forEach(link => {
            if (link.hash === '#' + current?.id) link.setAttribute('aria-current', 'location');
            else link.removeAttribute('aria-current');
        });
    }
    window.addEventListener('scroll', updateNavigation, { passive: true });
    updateNavigation();

    const mobileMenu = document.getElementById('zoloMobileMenu');
    mobileMenu.querySelectorAll('a').forEach(link => link.addEventListener('click', event => {
        event.preventDefault();
        mobileMenu.addEventListener('hidden.bs.offcanvas', () => {
            window.location.hash = link.hash;
            document.querySelector(link.hash)?.scrollIntoView();
        }, { once: true });
        bootstrap.Offcanvas.getInstance(mobileMenu)?.hide();
    }));
    document.querySelectorAll('.zolo-tab-btn').forEach(function (btn) {
        btn.setAttribute('aria-pressed', btn.classList.contains('active'));
        btn.addEventListener('click', function () {
            var target = this.getAttribute('data-portal');
            document.querySelectorAll('.zolo-tab-btn').forEach(function (b) { b.classList.remove('active'); b.setAttribute('aria-pressed', 'false'); });
            document.querySelectorAll('.zolo-portal-panel').forEach(function (p) { p.classList.remove('active'); });
            this.classList.add('active');
            this.setAttribute('aria-pressed', 'true');
            var panel = document.getElementById('portal-' + target);
            if (panel) panel.classList.add('active');
        });
    });
</script>
@endsection
