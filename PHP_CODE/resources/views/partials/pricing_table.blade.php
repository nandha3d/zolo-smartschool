@php
    $currency = $settings['currency_symbol'] ?? '₹';

    // One-time license pricing config (INR). Adjust prices here anytime.
    $baseLicensePrice = 20000;
    $coreFoundationNames = [
        'Student Management',
        'Academics Management',
        'Teacher Management',
        'Session Year Management',
        'Holiday Management',
    ];

    $modulePrices = [
        // Core Foundation (locked/included in base license)
        'Student Management' => 0,
        'Academics Management' => 0,
        'Teacher Management' => 0,
        'Session Year Management' => 0,
        'Holiday Management' => 0,

        // Operational Modules (selectable)
        'Fees Management' => 6000,
        'Timetable Management' => 5000,
        'Attendance Management' => 4000,
        'Exam Management' => 5000,
        'Lesson Management' => 2500,
        'Assignment Management' => 2500,
        'Announcement Management' => 2000,
        'Staff Management' => 3500,
        'Staff Attendance Management' => 3500,
        'Staff Leave Management' => 2000,
        'Expense Management' => 3000,
        'ID Card - Certificate Generation' => 3500,
        'Chat Module' => 3000,
        'Website Management' => 4000,
        'Slider Management' => 1500,
        'School Gallery Management' => 1500,
        'Transportation Module' => 4500,

        // Premium Add-Ons (selectable)
        'GPS Transport Tracking' => 12000,
        'Library Management' => 5000,
        'Hostel Management' => 6000,
        'Canteen Management' => 5000,
        'ID Card Photo Booth' => 4500,
        'Admission Portal' => 6000,
    ];

    $recommendedModules = [
        'Fees Management',
        'Timetable Management',
        'Attendance Management',
        'Exam Management',
        'Assignment Management',
        'Announcement Management',
        'Staff Management',
        'ID Card - Certificate Generation',
        'Admission Portal',
    ];

    $capacityTiers = [
        ['id' => '500', 'label' => 'Up to 500 students', 'price' => 0],
        ['id' => '1500', 'label' => 'Up to 1,500 students', 'price' => 10000],
        ['id' => '3000', 'label' => 'Up to 3,000 students', 'price' => 20000],
        ['id' => 'unlimited', 'label' => 'Unlimited / Multi-Branch', 'price' => 35000],
    ];

    $optionalServices = [
        ['id' => 'mobile_apps', 'label' => 'White-Label Android & iOS Apps', 'desc' => 'Student/Parent + Teacher apps', 'price' => 18000],
        ['id' => 'cloud_setup', 'label' => 'Server Setup & Data Migration', 'desc' => 'VPS, SSL, backups & onboarding', 'price' => 10000],
    ];

    $featureCollection = collect($features ?? []);
    if ($featureCollection->isEmpty() && isset($packages) && count($packages)) {
        $featureCollection = collect($packages)
            ->flatMap(fn ($p) => collect($p->package_feature ?? [])->pluck('feature'))
            ->filter()
            ->unique('id')
            ->values();
    }

    $coreRows = $featureCollection->filter(fn ($f) => in_array($f->name, $coreFoundationNames, true))->values();
    $operationalRows = $featureCollection->filter(fn ($f) => !in_array($f->name, $coreFoundationNames, true) && (int) ($f->is_default ?? 0) === 1)->values();
    $addonRows = $featureCollection->filter(fn ($f) => !in_array($f->name, $coreFoundationNames, true) && (int) ($f->is_default ?? 0) === 0)->values();

    $packageFeatureIds = [];
    foreach ($packages as $pkg) {
        $packageFeatureIds[$pkg->id] = collect($pkg->package_feature ?? [])->pluck('feature_id')->map(fn ($id) => (int) $id)->all();
    }

    $initialRecModsTotal = $featureCollection
        ->filter(fn ($f) => !in_array($f->name, $coreFoundationNames, true) && in_array($f->name, $recommendedModules, true))
        ->sum(fn ($f) => $modulePrices[$f->name] ?? ((int) ($f->is_default ?? 0) === 0 ? 5000 : 3500));
    $initialGrandTotal = $baseLicensePrice + $initialRecModsTotal;

    $pkgCount = count($packages);
    $totalColumns = $pkgCount + 1;
@endphp

<style>
    .zpt-wrap {
        --zpt-teal: var(--zolo-teal, #0D9488);
        --zpt-teal-dark: #0F766E;
        --zpt-teal-soft: rgba(13, 148, 136, 0.09);
        --zpt-plum: var(--zolo-plum, #7138db);
        --zpt-plum-soft: rgba(113, 56, 219, 0.08);
        --zpt-ink: var(--zolo-ink, #171634);
        --zpt-muted: var(--zolo-muted, #575873);
        --zpt-border: var(--zolo-border, #E6DFEC);
        --zpt-surface: var(--zolo-surface, #FFFFFF);
        --zpt-canvas: var(--zolo-canvas, #F8F7FF);
    }

    /* Top Plan Comparison Grid */
    .zpt-plans-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 24px;
        margin-bottom: 34px;
        align-items: stretch;
    }

    .zpt-plan-card {
        background: var(--zpt-surface);
        border: 1px solid var(--zpt-border);
        border-radius: 22px;
        padding: 30px 28px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        position: relative;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .zpt-plan-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 18px 40px -24px rgba(23, 22, 52, 0.18);
    }

    .zpt-plan-card.is-featured {
        border: 2px solid var(--zpt-plum);
        box-shadow: 0 22px 48px -26px rgba(113, 56, 219, 0.32);
    }

    .zpt-plan-card.is-custom {
        border: 2px solid var(--zpt-teal);
        background: linear-gradient(180deg, #F4FCFB 0%, #FFFFFF 36%);
        box-shadow: 0 22px 48px -26px rgba(13, 148, 136, 0.28);
    }

    .zpt-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 12px;
        border-radius: 999px;
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        margin-bottom: 14px;
    }

    .zpt-badge-plum {
        background: var(--zpt-plum-soft);
        color: var(--zpt-plum);
    }

    .zpt-badge-teal {
        background: var(--zpt-teal-soft);
        color: var(--zpt-teal-dark);
    }

    .zpt-plan-title {
        font-size: 1.45rem;
        font-weight: 800;
        color: var(--zpt-ink);
        margin: 0 0 6px;
        letter-spacing: -0.02em;
    }

    .zpt-plan-sub {
        font-size: 0.9rem;
        color: var(--zpt-muted);
        margin: 0 0 20px;
        line-height: 1.5;
    }

    .zpt-price-box {
        padding: 16px 0 18px;
        margin-bottom: 18px;
        border-top: 1px solid var(--zpt-border);
        border-bottom: 1px solid var(--zpt-border);
    }

    .zpt-price-num {
        font-size: clamp(2rem, 3vw, 2.5rem);
        font-weight: 800;
        color: var(--zpt-ink);
        line-height: 1.08;
        letter-spacing: -0.03em;
        font-variant-numeric: tabular-nums;
    }

    .zpt-price-unit {
        font-size: 0.92rem;
        font-weight: 600;
        color: var(--zpt-muted);
        margin-left: 4px;
    }

    .zpt-price-meta {
        font-size: 0.82rem;
        color: var(--zpt-muted);
        margin-top: 6px;
    }

    .zpt-plan-list {
        list-style: none;
        padding: 0;
        margin: 0 0 22px;
        display: grid;
        gap: 10px;
    }

    .zpt-plan-list li {
        display: flex;
        align-items: flex-start;
        gap: 9px;
        font-size: 0.9rem;
        color: var(--zpt-ink);
        line-height: 1.4;
    }

    .zpt-plan-list svg {
        flex-shrink: 0;
        margin-top: 2px;
    }

    /* Custom Controls inside One-Time Card */
    .zpt-control-label {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: var(--zpt-muted);
        margin-bottom: 6px;
        display: block;
    }

    .zpt-presets {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-bottom: 14px;
    }

    .zpt-preset-btn {
        border: 1px solid var(--zpt-border);
        background: var(--zpt-surface);
        color: var(--zpt-ink);
        border-radius: 999px;
        padding: 5px 12px;
        font-size: 0.78rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.16s ease;
    }

    .zpt-preset-btn:hover {
        border-color: var(--zpt-teal);
        color: var(--zpt-teal-dark);
    }

    .zpt-preset-btn.active {
        background: var(--zpt-teal);
        border-color: var(--zpt-teal);
        color: #FFFFFF;
    }

    .zpt-tier-select {
        width: 100%;
        padding: 9px 12px;
        border: 1px solid var(--zpt-border);
        border-radius: 10px;
        background: var(--zpt-surface);
        color: var(--zpt-ink);
        font-size: 0.88rem;
        font-weight: 600;
        margin-bottom: 14px;
    }

    .zpt-tier-select:focus {
        outline: none;
        border-color: var(--zpt-teal);
        box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.14);
    }

    .zpt-services {
        display: grid;
        gap: 8px;
        margin-bottom: 14px;
    }

    .zpt-service-opt {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 8px 11px;
        border: 1px solid var(--zpt-border);
        border-radius: 10px;
        background: var(--zpt-surface);
        cursor: pointer;
        font-size: 0.83rem;
        margin: 0;
        transition: border-color 0.16s ease, background 0.16s ease;
    }

    .zpt-service-opt:hover {
        border-color: var(--zpt-teal);
    }

    .zpt-service-opt input {
        width: 16px;
        height: 16px;
        accent-color: var(--zpt-teal);
        margin: 0;
        flex-shrink: 0;
        cursor: pointer;
    }

    .zpt-breakdown {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-bottom: 18px;
        font-size: 0.76rem;
        color: var(--zpt-muted);
    }

    .zpt-breakdown-chip {
        background: var(--zpt-canvas);
        border: 1px solid var(--zpt-border);
        border-radius: 8px;
        padding: 4px 8px;
        font-weight: 600;
        font-variant-numeric: tabular-nums;
    }

    .zpt-btn-teal {
        background: var(--zpt-teal);
        color: #FFFFFF !important;
        border: 1px solid var(--zpt-teal);
        border-radius: 10px;
        padding: 12px 20px;
        font-weight: 700;
        font-size: 0.94rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        width: 100%;
        cursor: pointer;
        text-decoration: none;
        transition: all 0.2s ease;
    }

    .zpt-btn-teal:hover {
        background: var(--zpt-teal-dark);
        border-color: var(--zpt-teal-dark);
        transform: translateY(-1px);
        box-shadow: 0 12px 24px -10px rgba(13, 148, 136, 0.5);
    }

    /* Full Comparison Table */
    .zpt-table-card {
        background: var(--zpt-surface);
        border: 1px solid var(--zpt-border);
        border-radius: 20px;
        overflow: hidden;
        box-shadow: 0 14px 36px -26px rgba(23, 22, 52, 0.16);
    }

    .zpt-table-headbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 18px 24px;
        background: var(--zpt-canvas);
        border-bottom: 1px solid var(--zpt-border);
    }

    .zpt-table-headbar h3 {
        margin: 0;
        font-size: 1.05rem;
        font-weight: 800;
        color: var(--zpt-ink);
    }

    .zpt-table-headbar p {
        margin: 2px 0 0;
        font-size: 0.82rem;
        color: var(--zpt-muted);
    }

    .zpt-table-scroll {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .zpt-table {
        width: 100%;
        min-width: 640px;
        border-collapse: collapse;
        font-size: 0.9rem;
    }

    .zpt-table thead th {
        background: #FFFFFF;
        color: var(--zpt-ink);
        font-weight: 800;
        font-size: 0.86rem;
        padding: 14px 18px;
        border-bottom: 2px solid var(--zpt-border);
        text-align: center;
        vertical-align: bottom;
    }

    .zpt-table thead th:first-child {
        text-align: left;
        width: 44%;
    }

    .zpt-table thead th.zpt-col-custom {
        background: #F4FCFB;
        color: var(--zpt-teal-dark);
        border-left: 1px solid rgba(13, 148, 136, 0.18);
    }

    .zpt-table tbody tr.zpt-group-row td {
        background: var(--zpt-canvas);
        color: var(--zpt-ink);
        font-size: 0.74rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.07em;
        padding: 10px 18px;
        border-top: 1px solid var(--zpt-border);
        border-bottom: 1px solid var(--zpt-border);
    }

    .zpt-table tbody td {
        padding: 12px 18px;
        border-bottom: 1px solid #F0EAF5;
        vertical-align: middle;
        color: var(--zpt-ink);
    }

    .zpt-table tbody td.zpt-cell-center {
        text-align: center;
    }

    .zpt-table tbody td.zpt-col-custom {
        background: #FAFDFD;
        border-left: 1px solid rgba(13, 148, 136, 0.12);
        text-align: center;
    }

    .zpt-table tbody tr:hover td {
        background-color: #FAF9FE;
    }

    .zpt-table tbody tr:hover td.zpt-col-custom {
        background-color: #EEF9F7;
    }

    .zpt-mod-name {
        font-weight: 600;
        color: var(--zpt-ink);
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .zpt-mod-tag {
        font-size: 0.68rem;
        font-weight: 700;
        padding: 2px 7px;
        border-radius: 999px;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }

    .zpt-mod-tag-core {
        background: #EEF2FF;
        color: #3730A3;
    }

    .zpt-mod-tag-addon {
        background: #FEF3C7;
        color: #92400E;
    }

    .zpt-included-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 10px;
        border-radius: 999px;
        background: var(--zpt-teal-soft);
        color: var(--zpt-teal-dark);
        font-size: 0.74rem;
        font-weight: 700;
    }

    .zpt-toggle-label {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        cursor: pointer;
        margin: 0;
        padding: 4px 10px;
        border-radius: 8px;
        border: 1px solid transparent;
        transition: border-color 0.15s ease, background 0.15s ease;
        font-variant-numeric: tabular-nums;
    }

    .zpt-toggle-label:hover {
        border-color: rgba(13, 148, 136, 0.35);
        background: #FFFFFF;
    }

    .zpt-toggle-label input[type="checkbox"] {
        width: 17px;
        height: 17px;
        accent-color: var(--zpt-teal);
        margin: 0;
        cursor: pointer;
    }

    .zpt-mod-price {
        font-weight: 700;
        font-size: 0.85rem;
        color: var(--zpt-ink);
        min-width: 68px;
        text-align: right;
    }

    .zpt-toggle-label input:not(:checked) ~ .zpt-mod-price {
        color: var(--zpt-muted);
        font-weight: 500;
    }

    /* Footer Bar */
    .zpt-table-foot {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        padding: 18px 24px;
        background: #F4FCFB;
        border-top: 2px solid rgba(13, 148, 136, 0.25);
    }

    .zpt-foot-links {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 12px;
        font-size: 0.84rem;
    }

    .zpt-link-btn {
        background: none;
        border: none;
        padding: 0;
        color: var(--zpt-teal-dark);
        font-weight: 700;
        text-decoration: underline;
        cursor: pointer;
        font-size: 0.82rem;
    }

    .zpt-foot-total {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 16px;
    }

    .zpt-foot-amt {
        font-size: 1.5rem;
        font-weight: 800;
        color: var(--zpt-ink);
        font-variant-numeric: tabular-nums;
        line-height: 1;
    }

    .zpt-foot-amt small {
        display: block;
        font-size: 0.72rem;
        font-weight: 600;
        color: var(--zpt-muted);
        margin-bottom: 2px;
        text-align: right;
    }

    .zpt-foot-note {
        margin-top: 12px;
        font-size: 0.78rem;
        color: var(--zpt-muted);
        text-align: right;
    }

    @media (max-width: 767px) {
        .zpt-plan-card {
            padding: 24px 20px;
        }
        .zpt-table-headbar,
        .zpt-table-foot {
            padding: 16px;
        }
        .zpt-foot-amt small {
            text-align: left;
        }
        .zpt-foot-note {
            text-align: left;
        }
    }
</style>

<section class="zolo-section zpt-wrap" id="pricing">
    <div class="container">
        <div class="zolo-section-head">
            <span class="zolo-kicker">{{ __('pricing') }}</span>
            <h2 class="zolo-serif">Clear, predictable school licensing.</h2>
            <p>{{ $settings['package_description'] ?? 'Compare our all-inclusive SaaS subscription against a customizable one-time license built around only the modules your campus needs.' }}</p>
        </div>

        <!-- Side-by-Side Pricing Cards -->
        <div class="zpt-plans-grid">
            @foreach ($packages as $package)
                @php
                    $pkgFeatCount = count($packageFeatureIds[$package->id] ?? []);
                @endphp
                <div class="zpt-plan-card {{ $package->highlight ? 'is-featured' : '' }}">
                    <div>
                        <span class="zpt-badge zpt-badge-plum">
                            {{ $package->highlight ? 'Most Popular · ' : '' }}{{ $package->is_trial == 1 ? __('free') . ' Trial' : ($package->type == 1 ? __('postpaid') . ' SaaS' : __('prepaid') . ' SaaS') }}
                        </span>
                        <h3 class="zpt-plan-title">{{ __($package->name) }}</h3>
                        <p class="zpt-plan-sub">{{ $package->tagline ?: 'Managed cloud platform with automatic updates and backups.' }}</p>

                        <div class="zpt-price-box">
                            @if ($package->is_trial == 1)
                                <div class="zpt-price-num">{{ __('free') }}</div>
                                <div class="zpt-price-meta">{{ $package->days }} {{ __('days') }} full trial</div>
                            @elseif ($package->type == 0)
                                <div>
                                    <span class="zpt-price-num">{{ $currency }}{{ number_format($package->charges, 0) }}</span>
                                    <span class="zpt-price-unit">/ {{ $package->days }} {{ __('days') }}</span>
                                </div>
                                <div class="zpt-price-meta">Up to {{ number_format($package->no_of_students) }} students · {{ number_format($package->no_of_staffs) }} staff</div>
                            @else
                                <div>
                                    <span class="zpt-price-num">{{ $currency }}{{ number_format($package->student_charge, 0) }}</span>
                                    <span class="zpt-price-unit">/ student</span>
                                </div>
                                @if ((float) $package->staff_charge > 0)
                                    <div class="zpt-price-meta">+ {{ $currency }}{{ number_format($package->staff_charge, 0) }} / staff · Up to {{ number_format($package->no_of_students) }} students</div>
                                @else
                                    <div class="zpt-price-meta">Free staff accounts · Up to {{ number_format($package->no_of_students) }} students / {{ number_format($package->no_of_staffs) }} staff</div>
                                @endif
                            @endif
                        </div>

                        <ul class="zpt-plan-list">
                            <li>
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="var(--zpt-plum)" stroke-width="2.6"><polyline points="20 6 9 17 4 12"/></svg>
                                <span><strong>{{ $pkgFeatCount }} modules included</strong> out of the box</span>
                            </li>
                            <li>
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="var(--zpt-plum)" stroke-width="2.6"><polyline points="20 6 9 17 4 12"/></svg>
                                <span>Dedicated isolated school database &amp; SSL hosting</span>
                            </li>
                            <li>
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="var(--zpt-plum)" stroke-width="2.6"><polyline points="20 6 9 17 4 12"/></svg>
                                <span>Web portals + Android &amp; iOS apps ready</span>
                            </li>
                            <li>
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="var(--zpt-plum)" stroke-width="2.6"><polyline points="20 6 9 17 4 12"/></svg>
                                <span>Automatic feature updates &amp; daily backups</span>
                            </li>
                            <li>
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="var(--zpt-plum)" stroke-width="2.6"><polyline points="20 6 9 17 4 12"/></svg>
                                <span>Zero upfront license cost · pay as you grow</span>
                            </li>
                            <li>
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="var(--zpt-plum)" stroke-width="2.6"><polyline points="20 6 9 17 4 12"/></svg>
                                <span>Priority onboarding &amp; school staff training</span>
                            </li>
                        </ul>

                        @if ($package->is_trial != 1 && $package->type == 1 && (float) $package->student_charge > 0)
                            <div style="background:var(--zpt-canvas); border:1px solid var(--zpt-border); border-radius:12px; padding:14px 16px; margin-bottom:20px;">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="zpt-control-label mb-0">Example SaaS Cost</span>
                                    <strong style="font-size:0.82rem; color:var(--zpt-plum);">All {{ $pkgFeatCount }} modules</strong>
                                </div>
                                <div class="d-flex justify-content-between small py-1" style="border-bottom:1px dashed var(--zpt-border);">
                                    <span style="color:var(--zpt-muted);">500 students</span>
                                    <strong style="color:var(--zpt-ink); font-variant-numeric:tabular-nums;">{{ $currency }}{{ number_format($package->student_charge * 500, 0) }}</strong>
                                </div>
                                <div class="d-flex justify-content-between small py-1" style="border-bottom:1px dashed var(--zpt-border);">
                                    <span style="color:var(--zpt-muted);">1,000 students</span>
                                    <strong style="color:var(--zpt-ink); font-variant-numeric:tabular-nums;">{{ $currency }}{{ number_format($package->student_charge * 1000, 0) }}</strong>
                                </div>
                                <div class="d-flex justify-content-between small pt-1">
                                    <span style="color:var(--zpt-muted);">2,000 students</span>
                                    <strong style="color:var(--zpt-ink); font-variant-numeric:tabular-nums;">{{ $currency }}{{ number_format($package->student_charge * 2000, 0) }}</strong>
                                </div>
                            </div>
                        @endif
                    </div>

                    <button type="button" class="zolo-btn-primary justify-content-center w-100 redirect-login">{{ __('get_started') }}</button>
                </div>
            @endforeach

            <!-- Customized / Single-Time License Builder Card -->
            <div class="zpt-plan-card is-custom" id="zpt-custom-card">
                <div>
                    <span class="zpt-badge zpt-badge-teal">Single-Time License · Customized</span>
                    <h3 class="zpt-plan-title">Build Your Own License</h3>
                    <p class="zpt-plan-sub">One-time payment. Pick only the modules you need below — live estimate updates instantly.</p>

                    <div class="zpt-price-box">
                        <div>
                            <span class="zpt-price-num" id="zptLiveTotal" aria-live="polite">{{ $currency }}{{ number_format($initialGrandTotal, 0) }}</span>
                            <span class="zpt-price-unit">one-time</span>
                        </div>
                        <div class="zpt-price-meta" id="zptLiveMeta">Base + selected modules · No recurring per-student fee</div>
                    </div>

                    <span class="zpt-control-label">Quick Preset</span>
                    <div class="zpt-presets" role="group" aria-label="Module presets">
                        <button type="button" class="zpt-preset-btn" data-preset="core">Core Only</button>
                        <button type="button" class="zpt-preset-btn active" data-preset="recommended">Recommended</button>
                        <button type="button" class="zpt-preset-btn" data-preset="all">All {{ $featureCollection->count() }} Modules</button>
                    </div>

                    <label class="zpt-control-label" for="zptCapacityTier">Campus Capacity Tier</label>
                    <select id="zptCapacityTier" class="zpt-tier-select">
                        @foreach ($capacityTiers as $tier)
                            <option value="{{ $tier['price'] }}" data-label="{{ $tier['label'] }}">
                                {{ $tier['label'] }} {{ $tier['price'] > 0 ? '(+' . $currency . number_format($tier['price'], 0) . ')' : '(Included)' }}
                            </option>
                        @endforeach
                    </select>

                    <span class="zpt-control-label">Optional Deployment Extras</span>
                    <div class="zpt-services">
                        @foreach ($optionalServices as $svc)
                            <label class="zpt-service-opt" for="zpt_svc_{{ $svc['id'] }}">
                                <span class="d-flex align-items-center gap-2">
                                    <input type="checkbox" id="zpt_svc_{{ $svc['id'] }}" class="zpt-service-check"
                                           data-name="{{ $svc['label'] }}" data-price="{{ $svc['price'] }}">
                                    <span>
                                        <strong class="d-block" style="font-size:0.82rem; color:var(--zpt-ink);">{{ $svc['label'] }}</strong>
                                        <small style="color:var(--zpt-muted); font-size:0.74rem;">{{ $svc['desc'] }}</small>
                                    </span>
                                </span>
                                <strong style="color:var(--zpt-teal-dark); white-space:nowrap; font-variant-numeric:tabular-nums;">+{{ $currency }}{{ number_format($svc['price'], 0) }}</strong>
                            </label>
                        @endforeach
                    </div>

                    <div class="zpt-breakdown" id="zptBreakdown">
                        <span class="zpt-breakdown-chip" id="zptBreakBase">Base: {{ $currency }}{{ number_format($baseLicensePrice, 0) }}</span>
                        <span class="zpt-breakdown-chip" id="zptBreakMods">Modules: {{ $currency }}0</span>
                        <span class="zpt-breakdown-chip" id="zptBreakTier">Tier: {{ $currency }}0</span>
                        <span class="zpt-breakdown-chip d-none" id="zptBreakSvc">Extras: {{ $currency }}0</span>
                    </div>
                </div>

                <button type="button" class="zpt-btn-teal" id="zptQuoteBtn">
                    Request Custom Quote
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                </button>
            </div>
        </div>

        <!-- Full Interactive Pricing Comparison Table -->
        <div class="zpt-table-card">
            <div class="zpt-table-headbar">
                <div>
                    <h3>Compare Plans &amp; Select One-Time Modules</h3>
                    <p>Check or uncheck any module in the <strong>One-Time Custom</strong> column to calculate your live license cost.</p>
                </div>
                <div class="zpt-foot-links">
                    <span class="fw-semibold" style="color:var(--zpt-ink);"><span id="zptSelectedCount">0</span> / {{ $featureCollection->count() }} selected</span>
                    <button type="button" class="zpt-link-btn" id="zptSelectAllBtn">Select all</button>
                    <button type="button" class="zpt-link-btn" id="zptClearBtn">Core only</button>
                </div>
            </div>

            <div class="zpt-table-scroll">
                <table class="zpt-table">
                    <thead>
                        <tr>
                            <th>Module / Feature</th>
                            @foreach ($packages as $package)
                                <th>
                                    <div style="font-weight:800;">{{ __($package->name) }}</div>
                                    <small style="color:var(--zpt-muted); font-weight:600;">
                                        @if ($package->is_trial == 1)
                                            Free Trial
                                        @elseif ($package->type == 0)
                                            {{ $currency }}{{ number_format($package->charges, 0) }} / {{ $package->days }}d
                                        @else
                                            {{ $currency }}{{ number_format($package->student_charge, 0) }} / student
                                        @endif
                                    </small>
                                </th>
                            @endforeach
                            <th class="zpt-col-custom">
                                <div style="font-weight:800;">One-Time Custom</div>
                                <small style="color:var(--zpt-teal-dark); font-weight:700;">Select modules below</small>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Core Foundation -->
                        @if ($coreRows->count())
                            <tr class="zpt-group-row">
                                <td colspan="{{ $totalColumns + 1 }}">Core Foundation — Included in Base License ({{ $currency }}{{ number_format($baseLicensePrice, 0) }})</td>
                            </tr>
                            @foreach ($coreRows as $feature)
                                <tr>
                                    <td>
                                        <span class="zpt-mod-name">
                                            {{ __($feature->name) }}
                                            <span class="zpt-mod-tag zpt-mod-tag-core">Base</span>
                                        </span>
                                    </td>
                                    @foreach ($packages as $package)
                                        <td class="zpt-cell-center">
                                            @if (in_array((int) $feature->id, $packageFeatureIds[$package->id] ?? [], true))
                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--zpt-teal)" stroke-width="2.7" aria-label="Included"><polyline points="20 6 9 17 4 12"/></svg>
                                            @else
                                                <span style="color:#B8B2C2;" aria-label="Not included">—</span>
                                            @endif
                                        </td>
                                    @endforeach
                                    <td class="zpt-col-custom">
                                        <span class="zpt-included-pill">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
                                            Included
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        @endif

                        <!-- Operational Modules -->
                        @if ($operationalRows->count())
                            <tr class="zpt-group-row">
                                <td colspan="{{ $totalColumns + 1 }}">Operational Modules — Select What You Need</td>
                            </tr>
                            @foreach ($operationalRows as $feature)
                                @php
                                    $price = $modulePrices[$feature->name] ?? 3500;
                                    $isRecommended = in_array($feature->name, $recommendedModules, true);
                                @endphp
                                <tr>
                                    <td>
                                        <span class="zpt-mod-name">{{ __($feature->name) }}</span>
                                    </td>
                                    @foreach ($packages as $package)
                                        <td class="zpt-cell-center">
                                            @if (in_array((int) $feature->id, $packageFeatureIds[$package->id] ?? [], true))
                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--zpt-teal)" stroke-width="2.7" aria-label="Included"><polyline points="20 6 9 17 4 12"/></svg>
                                            @else
                                                <span style="color:#B8B2C2;" aria-label="Not included">—</span>
                                            @endif
                                        </td>
                                    @endforeach
                                    <td class="zpt-col-custom">
                                        <label class="zpt-toggle-label" for="zpt_mod_{{ $feature->id }}">
                                            <input type="checkbox" id="zpt_mod_{{ $feature->id }}"
                                                   class="zpt-module-check"
                                                   data-name="{{ $feature->name }}"
                                                   data-price="{{ $price }}"
                                                   data-recommended="{{ $isRecommended ? '1' : '0' }}"
                                                   {{ $isRecommended ? 'checked' : '' }}>
                                            <span class="zpt-mod-price">+{{ $currency }}{{ number_format($price, 0) }}</span>
                                        </label>
                                    </td>
                                </tr>
                            @endforeach
                        @endif

                        <!-- Premium Add-On Modules -->
                        @if ($addonRows->count())
                            <tr class="zpt-group-row">
                                <td colspan="{{ $totalColumns + 1 }}">Premium Add-On Modules</td>
                            </tr>
                            @foreach ($addonRows as $feature)
                                @php
                                    $price = $modulePrices[$feature->name] ?? 5000;
                                    $isRecommended = in_array($feature->name, $recommendedModules, true);
                                @endphp
                                <tr>
                                    <td>
                                        <span class="zpt-mod-name">
                                            {{ __($feature->name) }}
                                            <span class="zpt-mod-tag zpt-mod-tag-addon">Add-on</span>
                                        </span>
                                    </td>
                                    @foreach ($packages as $package)
                                        <td class="zpt-cell-center">
                                            @if (in_array((int) $feature->id, $packageFeatureIds[$package->id] ?? [], true))
                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--zpt-teal)" stroke-width="2.7" aria-label="Included"><polyline points="20 6 9 17 4 12"/></svg>
                                            @else
                                                <span style="color:#B8B2C2;" aria-label="Not included">—</span>
                                            @endif
                                        </td>
                                    @endforeach
                                    <td class="zpt-col-custom">
                                        <label class="zpt-toggle-label" for="zpt_mod_{{ $feature->id }}">
                                            <input type="checkbox" id="zpt_mod_{{ $feature->id }}"
                                                   class="zpt-module-check"
                                                   data-name="{{ $feature->name }}"
                                                   data-price="{{ $price }}"
                                                   data-recommended="{{ $isRecommended ? '1' : '0' }}"
                                                   {{ $isRecommended ? 'checked' : '' }}>
                                            <span class="zpt-mod-price">+{{ $currency }}{{ number_format($price, 0) }}</span>
                                        </label>
                                    </td>
                                </tr>
                            @endforeach
                        @endif
                    </tbody>
                </table>
            </div>

            <!-- Live Summary Footer Bar -->
            <div class="zpt-table-foot">
                <div class="zpt-foot-links">
                    <span class="fw-bold" style="color:var(--zpt-ink);">One-Time License Summary:</span>
                    <span style="color:var(--zpt-muted);"><span id="zptFootCount">0</span> modules · <span id="zptFootTier">Up to 500 students</span></span>
                </div>
                <div class="zpt-foot-total">
                    <div class="zpt-foot-amt">
                        <small>Estimated one-time total</small>
                        <span id="zptFootTotal">{{ $currency }}{{ number_format($initialGrandTotal, 0) }}</span>
                    </div>
                    <button type="button" class="zpt-btn-teal" style="width:auto; padding:11px 22px;" id="zptFootQuoteBtn">
                        Get Custom Quote
                    </button>
                </div>
            </div>
        </div>

        <p class="zpt-foot-note">
            * Prices shown are indicative estimates in {{ $settings['currency_code'] ?? 'INR' }} excluding applicable taxes. Final quote is confirmed based on custom branding, integrations, and deployment scope.
        </p>
    </div>
</section>

<script>
    (function () {
        const BASE_PRICE = {{ (int) $baseLicensePrice }};
        const CORE_COUNT = {{ (int) $coreRows->count() }};
        const CURRENCY = @json($currency);
        const modChecks = Array.from(document.querySelectorAll('.zpt-module-check'));
        const svcChecks = Array.from(document.querySelectorAll('.zpt-service-check'));
        const tierSelect = document.getElementById('zptCapacityTier');
        const presetBtns = Array.from(document.querySelectorAll('.zpt-preset-btn'));

        function formatMoney(amount) {
            return CURRENCY + Number(amount || 0).toLocaleString('en-IN');
        }

        function setActivePreset(name) {
            presetBtns.forEach(function (btn) {
                btn.classList.toggle('active', btn.getAttribute('data-preset') === name);
            });
        }

        function recalcPricing(manualChange) {
            let modsTotal = 0;
            let checkedModCount = 0;
            let allChecked = modChecks.length > 0;
            let noneChecked = true;
            let recMatch = true;

            modChecks.forEach(function (cb) {
                const isRec = cb.getAttribute('data-recommended') === '1';
                if (cb.checked) {
                    modsTotal += Number(cb.getAttribute('data-price') || 0);
                    checkedModCount += 1;
                    noneChecked = false;
                } else {
                    allChecked = false;
                }
                if (cb.checked !== isRec) {
                    recMatch = false;
                }
            });

            let svcTotal = 0;
            svcChecks.forEach(function (cb) {
                if (cb.checked) {
                    svcTotal += Number(cb.getAttribute('data-price') || 0);
                }
            });

            const tierPrice = tierSelect ? Number(tierSelect.value || 0) : 0;
            const tierLabel = tierSelect && tierSelect.selectedOptions[0]
                ? tierSelect.selectedOptions[0].getAttribute('data-label')
                : 'Up to 500 students';

            const grandTotal = BASE_PRICE + modsTotal + tierPrice + svcTotal;
            const totalModulesSelected = CORE_COUNT + checkedModCount;

            document.getElementById('zptLiveTotal').textContent = formatMoney(grandTotal);
            document.getElementById('zptFootTotal').textContent = formatMoney(grandTotal);
            document.getElementById('zptSelectedCount').textContent = String(totalModulesSelected);
            document.getElementById('zptFootCount').textContent = String(totalModulesSelected);
            document.getElementById('zptFootTier').textContent = tierLabel;

            document.getElementById('zptBreakBase').textContent = 'Base: ' + formatMoney(BASE_PRICE);
            document.getElementById('zptBreakMods').textContent = checkedModCount + ' modules: ' + formatMoney(modsTotal);
            document.getElementById('zptBreakTier').textContent = 'Tier: ' + formatMoney(tierPrice);

            const svcChip = document.getElementById('zptBreakSvc');
            if (svcTotal > 0) {
                svcChip.classList.remove('d-none');
                svcChip.textContent = 'Extras: ' + formatMoney(svcTotal);
            } else {
                svcChip.classList.add('d-none');
            }

            if (manualChange) {
                if (noneChecked) setActivePreset('core');
                else if (allChecked) setActivePreset('all');
                else if (recMatch) setActivePreset('recommended');
                else setActivePreset('');
            }
        }

        function applyPreset(preset) {
            modChecks.forEach(function (cb) {
                if (preset === 'core') cb.checked = false;
                else if (preset === 'all') cb.checked = true;
                else if (preset === 'recommended') cb.checked = cb.getAttribute('data-recommended') === '1';
            });
            setActivePreset(preset);
            recalcPricing(false);
        }

        function requestQuote() {
            const selectedMods = modChecks.filter(cb => cb.checked).map(cb => cb.getAttribute('data-name') + ' (+' + formatMoney(cb.getAttribute('data-price')) + ')');
            const selectedSvcs = svcChecks.filter(cb => cb.checked).map(cb => cb.getAttribute('data-name') + ' (+' + formatMoney(cb.getAttribute('data-price')) + ')');
            const tierLabel = tierSelect && tierSelect.selectedOptions[0] ? tierSelect.selectedOptions[0].getAttribute('data-label') : '';
            const totalText = document.getElementById('zptLiveTotal').textContent;

            const lines = [
                'Hi Zolo SmartSchool team,',
                'I would like a quote for a Single-Time Customized License.',
                '',
                'Estimated One-Time Total: ' + totalText,
                'Campus Capacity: ' + tierLabel,
                'Core Foundation Modules: Included (' + CORE_COUNT + ' modules)',
                'Selected Additional Modules (' + selectedMods.length + '): ' + (selectedMods.length ? selectedMods.join(', ') : 'None')
            ];
            if (selectedSvcs.length) {
                lines.push('Deployment Extras: ' + selectedSvcs.join(', '));
            }
            lines.push('', 'Please share final pricing and onboarding timeline.');

            const msgBox = document.getElementById('message');
            if (msgBox) {
                msgBox.value = lines.join('\n');
            }
            const contactSec = document.getElementById('contact-us');
            if (contactSec) {
                contactSec.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
            setTimeout(function () {
                const nameInput = document.getElementById('name');
                if (nameInput) nameInput.focus();
            }, 550);
        }

        modChecks.forEach(cb => cb.addEventListener('change', () => recalcPricing(true)));
        svcChecks.forEach(cb => cb.addEventListener('change', () => recalcPricing(false)));
        if (tierSelect) tierSelect.addEventListener('change', () => recalcPricing(false));

        presetBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                applyPreset(btn.getAttribute('data-preset'));
            });
        });

        const selectAllBtn = document.getElementById('zptSelectAllBtn');
        const clearBtn = document.getElementById('zptClearBtn');
        if (selectAllBtn) selectAllBtn.addEventListener('click', () => applyPreset('all'));
        if (clearBtn) clearBtn.addEventListener('click', () => applyPreset('core'));

        const quoteBtn = document.getElementById('zptQuoteBtn');
        const footQuoteBtn = document.getElementById('zptFootQuoteBtn');
        if (quoteBtn) quoteBtn.addEventListener('click', requestQuote);
        if (footQuoteBtn) footQuoteBtn.addEventListener('click', requestQuote);

        recalcPricing(false);
    })();
</script>
