<!DOCTYPE html>
@php
    $lang = Session::get('language');
    $brandName = $schoolSettings['school_name'] ?? $systemSettings['system_name'] ?? config('app.name', 'Zolo Schools');
    $brandLogo = $schoolSettings['horizontal_logo'] ?? $systemSettings['login_page_logo'] ?? $systemSettings['horizontal_logo'] ?? '';
    $brandInitial = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(trim($brandName), 0, 1)) ?: 'Z';
@endphp
<html lang="{{ $lang->code ?? 'en' }}" dir="{{ $lang && $lang->is_rtl ? 'rtl' : 'ltr' }}">

<head>
    <!-- Required meta tags -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link href="{{ asset('/assets/bootstrap5/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/home_page/css/style.css') }}" rel="stylesheet">

    <title>{{ __('login') }} || {{ $brandName }}</title>

    @include('layouts.include')

    <style>
        :root {
            --primary-color: {{ $systemSettings['theme_primary_color'] ?? '#56cc99' }};
            --secondary-color: {{ $systemSettings['theme_secondary_color'] ?? '#215679' }};
            --secondary-color1: {{ $systemSettings['theme_secondary_color_1'] ?? '#38a3a5' }};
            --primary-background-color: {{ $systemSettings['theme_primary_background_color'] ?? '#f2f5f7' }};
            --text--secondary-color: {{ $systemSettings['theme_text_secondary_color'] ?? '#5c788c' }};

            --zl-cream: #FDF6EB;
            --zl-card-bg: #FFFDF8;
            --zl-ink: #0C3B45;
            --zl-muted: #466068;
            --zl-subtle: #6E8289;
            --zl-coral: #F16A50;
            --zl-coral-blob: #FA7E66;
            --zl-coral-dark: #E2543B;
            --zl-teal: #159A98;
            --zl-teal-dark: #0E7C7A;
            --zl-teal-blob: #26A7A4;
            --zl-teal-soft: #DCEFEB;
            --zl-yellow-blob: #FCD28B;
            --zl-doodle: #E8A679;
            --zl-border: #D9D0C3;
            --zl-divider: #E3DBD0;
        }

        .modal .modal-dialog {
            margin-top: unset !important;
        }

        /* Reset global theme overrides strictly on login wrapper */
        body.zl-body {
            margin: 0;
            padding: 0;
            background-color: var(--zl-cream) !important;
            color: var(--zl-ink);
            font-family: 'Figtree', 'Instrument Sans', 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif !important;
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
        }

        .zl-shell,
        .zl-shell *,
        .zl-shell *::before,
        .zl-shell *::after {
            box-sizing: border-box;
        }

        .zl-shell {
            position: relative;
            min-height: 100vh;
            width: 100%;
            background: var(--zl-cream);
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 36px 48px 40px;
        }

        /* Decorative organic background blobs & doodles */
        .zl-decor-layer {
            position: absolute;
            inset: 0;
            pointer-events: none;
            z-index: 0;
            overflow: hidden;
        }

        .zl-blob {
            position: absolute;
            display: block;
        }

        .zl-blob-tl {
            top: -2px;
            left: -2px;
            width: clamp(120px, 14vw, 220px);
            height: auto;
        }

        .zl-blob-tr {
            top: -2px;
            right: -2px;
            width: clamp(180px, 22vw, 340px);
            height: auto;
        }

        .zl-blob-ml {
            bottom: 10%;
            left: -6px;
            width: clamp(54px, 6.2vw, 90px);
            height: auto;
        }

        .zl-blob-bl {
            position: absolute;
            bottom: -2px;
            left: -2px;
            width: clamp(460px, 50vw, 760px);
            height: auto;
            z-index: 3;
            pointer-events: none;
        }

        .zl-blob-br {
            bottom: -2px;
            right: -2px;
            width: clamp(190px, 23vw, 350px);
            height: auto;
        }

        /* Line-art doodles */
        .zl-doodle {
            position: absolute;
            display: block;
            pointer-events: none;
        }

        .zl-doodle-book-left {
            top: 23%;
            left: 2%;
            width: clamp(66px, 6vw, 94px);
            opacity: 0.85;
            transform: rotate(-12deg);
        }

        .zl-doodle-plane {
            top: 1.5%;
            left: 33%;
            width: clamp(160px, 18.5vw, 260px);
            opacity: 0.92;
        }

        .zl-doodle-cap {
            top: 1.6%;
            right: 1.4%;
            width: clamp(54px, 4.8vw, 74px);
            opacity: 0.92;
            transform: rotate(10deg);
        }

        .zl-doodle-books-bottom {
            position: absolute;
            bottom: 2.2%;
            left: 49%;
            width: clamp(68px, 6vw, 94px);
            opacity: 0.9;
            z-index: 3;
            pointer-events: none;
        }

        /* Main 2-column grid */
        .zl-container {
            position: relative;
            z-index: 2;
            width: 100%;
            max-width: 1320px;
            min-height: calc(100vh - 76px);
            display: grid;
            grid-template-columns: minmax(0, 1.18fr) minmax(380px, 470px);
            align-items: center;
            gap: clamp(28px, 4vw, 68px);
        }

        /* Left Brand + Illustration column */
        .zl-left {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            align-self: stretch;
            padding-top: 26px;
            position: relative;
        }

        .zl-brand-stack {
            position: relative;
            z-index: 4;
            padding-left: clamp(6px, 3vw, 48px);
            margin-bottom: 16px;
        }

        .zl-brand-row {
            display: inline-flex;
            align-items: center;
            gap: 16px;
            text-decoration: none !important;
        }

        .zl-brand-logo {
            max-height: 46px;
            max-width: 220px;
            object-fit: contain;
            display: block;
        }

        .zl-brand-mark {
            width: 54px;
            height: 54px;
            border-radius: 16px;
            background: linear-gradient(145deg, #169E9B 0%, #0D7D7B 100%);
            color: #FFFFFF;
            font-size: 31px;
            font-weight: 700;
            line-height: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 8px 20px rgba(13, 125, 123, 0.22);
            flex-shrink: 0;
        }

        .zl-brand-name {
            font-size: clamp(26px, 2.7vw, 38px);
            font-weight: 700;
            letter-spacing: -0.025em;
            color: #10323C;
            line-height: 1.1;
        }

        .zl-version-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-top: 16px;
            margin-left: 70px;
            padding: 8px 18px;
            background: var(--zl-teal-soft);
            color: #0E4D55;
            border-radius: 999px;
            font-size: 14px;
            font-weight: 700;
            letter-spacing: -0.01em;
            box-shadow: 0 2px 8px rgba(14, 77, 85, 0.06);
        }

        .zl-version-pill svg {
            width: 19px;
            height: 19px;
            color: #0E4D55;
            flex-shrink: 0;
        }

        /* Seamless Students Illustration */
        .zl-illustration-wrap {
            position: relative;
            z-index: 2;
            width: 100%;
            max-width: 700px;
            margin-top: auto;
            margin-left: clamp(8px, 2.2vw, 32px);
            margin-bottom: -36px;
        }

        .zl-illustration-img {
            width: 100%;
            height: auto;
            display: block;
            border-radius: 0;
        }

        /* Right Login Card */
        .zl-right {
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            z-index: 5;
        }

        .zl-card {
            width: 100%;
            max-width: 464px;
            background: var(--zl-card-bg);
            border: 1.5px solid rgba(255, 255, 255, 0.92);
            border-radius: 30px;
            padding: 38px 38px 28px;
            box-shadow:
                0 28px 65px -20px rgba(24, 57, 64, 0.12),
                0 8px 22px -6px rgba(24, 57, 64, 0.05);
            position: relative;
        }

        .zl-card-head {
            text-align: center;
            margin-bottom: 20px;
            position: relative;
        }

        .zl-title-wrap {
            position: relative;
            display: inline-block;
            padding: 0 28px;
        }

        .zl-burst-left,
        .zl-burst-right {
            position: absolute;
            top: -18px;
            width: 30px;
            height: 28px;
            pointer-events: none;
        }

        .zl-burst-left {
            left: -8px;
        }

        .zl-burst-right {
            right: -10px;
        }

        .zl-title {
            margin: 0;
            font-size: clamp(31px, 3vw, 40px);
            font-weight: 700;
            color: var(--zl-ink);
            letter-spacing: -0.03em;
            line-height: 1.12;
        }

        .zl-subtitle {
            margin: 8px 0 0;
            font-size: 16px;
            font-weight: 500;
            color: var(--zl-muted);
            line-height: 1.4;
        }

        /* Alerts */
        .zl-alert {
            border-radius: 14px;
            padding: 10px 14px;
            font-size: 13px;
            font-weight: 500;
            margin-bottom: 16px;
            text-align: center;
            border: 1px solid transparent;
        }

        .zl-alert-success {
            background: #E4F5F2;
            color: #0D5956;
            border-color: #BFE4DC;
        }

        .zl-alert-danger {
            background: #FDECE9;
            color: #A2321E;
            border-color: #F7C7BE;
        }

        /* Compact Demo Role Selector (shown only when demo_mode / show_demo_logins is true) */
        .zl-demo-box {
            background: #F6EFE2;
            border: 1px solid #EAE0CE;
            border-radius: 16px;
            padding: 8px;
            margin-bottom: 18px;
        }

        .zl-demo-tabs {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 5px;
        }

        .smart-role-btn {
            border: none;
            background: transparent;
            color: #4D626A;
            font-size: 11.5px;
            font-weight: 600;
            padding: 7px 4px;
            border-radius: 10px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 2px;
            cursor: pointer;
            transition: all 0.18s ease;
            font-family: inherit;
        }

        .smart-role-btn .mdi {
            font-size: 15px;
            line-height: 1;
        }

        .smart-role-btn:hover {
            color: var(--zl-ink);
            background: rgba(255, 253, 248, 0.7);
        }

        .smart-role-btn.active {
            background: #FFFFFF;
            color: var(--zl-teal-dark);
            box-shadow: 0 2px 8px rgba(12, 59, 69, 0.08);
        }

        .zl-demo-meta {
            margin-top: 7px;
            padding: 5px 8px 2px;
            border-top: 1px dashed #DFD4C1;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            font-size: 11px;
            color: #50656D;
        }

        .zl-demo-quick {
            background: var(--zl-teal);
            color: #FFFFFF;
            border: none;
            border-radius: 999px;
            padding: 3px 10px;
            font-size: 10.5px;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
            transition: background 0.18s ease;
        }

        .zl-demo-quick:hover {
            background: var(--zl-teal-dark);
        }

        .zl-demo-creds {
            margin-top: 5px;
            padding: 0 8px 2px;
            font-size: 10.5px;
            color: #63767D;
            line-height: 1.45;
        }

        .zl-demo-creds summary {
            cursor: pointer;
            font-weight: 600;
            color: var(--zl-teal-dark);
            outline: none;
        }

        .zl-demo-creds code {
            font-size: 10px;
            background: rgba(255, 255, 255, 0.75);
            color: var(--zl-ink);
            padding: 1px 4px;
            border-radius: 4px;
        }

        /* Form Fields */
        .zl-field {
            margin-bottom: 14px;
        }

        .zl-label {
            display: block;
            font-size: 15px;
            font-weight: 700;
            color: var(--zl-ink);
            margin-bottom: 7px;
            line-height: 1.25;
        }

        .zl-input-wrap {
            display: flex;
            align-items: center;
            gap: 12px;
            height: 52px;
            padding: 0 16px;
            background: #FFFDF9;
            border: 1.5px solid var(--zl-border);
            border-radius: 14px;
            transition: border-color 0.18s ease, box-shadow 0.18s ease, background-color 0.18s ease;
        }

        .zl-input-wrap:focus-within {
            border-color: var(--zl-teal);
            background: #FFFFFF;
            box-shadow: 0 0 0 4px rgba(21, 154, 152, 0.12);
        }

        .zl-input-wrap.has-danger {
            border-color: #D94F3D;
            box-shadow: 0 0 0 4px rgba(217, 79, 61, 0.1);
        }

        .zl-input-icon {
            color: #465C63;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .zl-input-icon svg {
            width: 20px;
            height: 20px;
        }

        .zl-input-wrap input {
            flex: 1;
            min-width: 0;
            height: 100%;
            border: 0 !important;
            outline: none !important;
            background: transparent !important;
            box-shadow: none !important;
            padding: 0 !important;
            margin: 0 !important;
            font-size: 15px !important;
            font-weight: 500;
            color: var(--zl-ink) !important;
            font-family: inherit !important;
        }

        .zl-input-wrap input::placeholder {
            color: #7D898D;
            font-weight: 400;
        }

        .zl-eye-btn {
            border: 0;
            background: transparent;
            color: #5C6E74;
            padding: 6px;
            margin-right: -6px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: color 0.15s ease, background 0.15s ease;
        }

        .zl-eye-btn:hover {
            color: var(--zl-ink);
            background: rgba(12, 59, 69, 0.05);
        }

        .zl-eye-btn svg {
            width: 20px;
            height: 20px;
        }

        .zl-error-label {
            display: block;
            margin-top: 6px;
            font-size: 12px;
            font-weight: 600;
            color: #C73E2B;
        }

        /* Remember me & Forgot Password row */
        .zl-meta-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin: 6px 0 18px;
        }

        .zl-remember {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            cursor: pointer;
            font-size: 14.5px;
            font-weight: 500;
            color: #1F3740;
            margin: 0;
            user-select: none;
        }

        .zl-remember input[type="checkbox"] {
            appearance: none;
            -webkit-appearance: none;
            width: 19px;
            height: 19px;
            border: 1.7px solid #5D7076;
            border-radius: 5px;
            background: #FFFDF9;
            margin: 0;
            display: inline-grid;
            place-content: center;
            cursor: pointer;
            opacity: 1 !important;
            position: static !important;
            transition: background 0.15s ease, border-color 0.15s ease;
            flex-shrink: 0;
        }

        .zl-remember input[type="checkbox"]::before {
            content: "";
            width: 10px;
            height: 10px;
            transform: scale(0);
            transition: transform 0.12s ease-in-out;
            box-shadow: inset 1em 1em #FFFFFF;
            clip-path: polygon(14% 44%, 0 65%, 50% 100%, 100% 16%, 80% 0%, 43% 62%);
        }

        .zl-remember input[type="checkbox"]:checked {
            background: var(--zl-teal);
            border-color: var(--zl-teal);
        }

        .zl-remember input[type="checkbox"]:checked::before {
            transform: scale(1);
        }

        .zl-forgot-link {
            font-size: 14.5px;
            font-weight: 700;
            color: var(--zl-teal) !important;
            text-decoration: underline !important;
            text-underline-offset: 3px;
            text-decoration-thickness: 1.5px;
            transition: color 0.15s ease;
        }

        .zl-forgot-link:hover {
            color: var(--zl-teal-dark) !important;
        }

        /* Primary Submit CTA */
        .zl-submit-btn {
            width: 100%;
            height: 54px;
            border: none !important;
            border-radius: 999px !important;
            background: linear-gradient(180deg, #F47258 0%, #EA5F45 100%) !important;
            color: #FFFFFF !important;
            font-family: inherit !important;
            font-size: 18px !important;
            font-weight: 700 !important;
            letter-spacing: 0.01em;
            cursor: pointer;
            box-shadow: 0 12px 26px -6px rgba(234, 95, 69, 0.42);
            transition: transform 0.16s ease, box-shadow 0.16s ease, filter 0.16s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .zl-submit-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 16px 30px -6px rgba(234, 95, 69, 0.5);
            filter: brightness(1.02);
        }

        .zl-submit-btn:active {
            transform: translateY(0);
            box-shadow: 0 8px 18px -4px rgba(234, 95, 69, 0.42);
        }

        /* Bottom Sign Up row */
        .zl-signup-row {
            margin-top: 22px;
            display: flex;
            align-items: center;
            gap: 14px;
            font-size: 14px;
            font-weight: 500;
            color: #294149;
            white-space: nowrap;
        }

        .zl-signup-row::before,
        .zl-signup-row::after {
            content: "";
            flex: 1;
            height: 1px;
            background: var(--zl-divider);
        }

        .zl-signup-link {
            color: var(--zl-teal) !important;
            font-weight: 700;
            text-decoration: none !important;
            transition: color 0.15s ease;
        }

        .zl-signup-link:hover {
            color: var(--zl-teal-dark) !important;
            text-decoration: underline !important;
        }

        /* Subtle inline security caption */
        .zl-foot-note {
            margin-top: 14px;
            text-align: center;
            font-size: 11.5px;
            color: var(--zl-subtle);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
        }

        .zl-foot-note svg {
            width: 13px;
            height: 13px;
            color: var(--zl-teal);
            flex-shrink: 0;
        }

        /* RTL Support */
        html[dir="rtl"] .zl-version-pill {
            margin-left: 0;
            margin-right: 70px;
        }

        html[dir="rtl"] .zl-brand-stack {
            padding-left: 0;
            padding-right: clamp(6px, 3vw, 48px);
        }

        html[dir="rtl"] .zl-eye-btn {
            margin-right: 0;
            margin-left: -6px;
        }

        /* Tablet & Mobile Responsive */
        @media (max-width: 1100px) {
            .zl-shell {
                padding: 28px 28px 32px;
            }

            .zl-container {
                grid-template-columns: minmax(0, 1fr) minmax(350px, 440px);
                gap: 28px;
            }

            .zl-card {
                padding: 36px 30px 28px;
            }
        }

        @media (max-width: 920px) {
            .zl-shell {
                padding: 24px 16px 28px;
                align-items: flex-start;
            }

            .zl-container {
                grid-template-columns: minmax(0, 1fr);
                min-height: auto;
                gap: 18px;
                max-width: 460px;
                width: 100%;
                margin: 0 auto;
            }

            .zl-left,
            .zl-right,
            .zl-card {
                min-width: 0;
                width: 100%;
                max-width: 100%;
            }

            .zl-left {
                align-items: center;
                text-align: center;
                padding-top: 8px;
                gap: 8px;
            }

            .zl-brand-stack {
                padding-left: 0;
                padding-right: 0;
                margin-bottom: 0;
                display: flex;
                flex-direction: column;
                align-items: center;
            }

            .zl-version-pill {
                margin-left: 0 !important;
                margin-right: 0 !important;
                margin-top: 10px;
            }

            .zl-illustration-wrap {
                max-width: 310px;
                margin: 4px auto -12px;
            }

            .zl-right {
                width: 100%;
                padding-bottom: 24px;
            }

            .zl-doodle-book-left,
            .zl-doodle-books-bottom,
            .zl-doodle-plane,
            .zl-doodle-cap {
                display: none;
            }

            .zl-blob-ml,
            .zl-blob-bl {
                display: none;
            }
        }

        @media (max-width: 480px) {
            .zl-card {
                border-radius: 24px;
                padding: 28px 18px 24px;
            }

            .zl-title-wrap {
                padding: 0 22px;
            }

            .zl-title {
                font-size: 28px;
            }

            .zl-demo-tabs {
                grid-template-columns: repeat(4, 1fr);
                gap: 3px;
            }

            .zl-demo-meta {
                flex-wrap: wrap;
                justify-content: center;
            }

            .zl-meta-row {
                flex-wrap: wrap;
            }

            .zl-signup-row {
                font-size: 13px;
                gap: 8px;
            }
        }
    </style>
</head>

<body class="zl-body">
    <div class="zl-shell">

        <!-- Organic Corner Blobs & Line-Art Doodles -->
        <div class="zl-decor-layer" aria-hidden="true">
            <!-- Top-left Coral Blob -->
            <svg class="zl-blob zl-blob-tl" viewBox="0 0 220 140" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M0 0H210C196 34 150 38 112 52C68 68 38 92 22 128C16 138 6 140 0 140V0Z" fill="#FA7E66"/>
            </svg>

            <!-- Top-right Golden Peach Blob -->
            <svg class="zl-blob zl-blob-tr" viewBox="0 0 340 280" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M40 0H340V272C276 266 232 214 198 164C162 110 72 90 48 36C42 22 39 10 40 0Z" fill="#FCD28B"/>
            </svg>

            <!-- Mid-left Teal Accent -->
            <svg class="zl-blob zl-blob-ml" viewBox="0 0 150 380" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M0 0C52 10 92 52 104 114C116 176 92 228 114 292C126 326 140 356 150 380H0V0Z" fill="#26A7A4"/>
            </svg>

            <!-- Bottom-right Teal Wave -->
            <svg class="zl-blob zl-blob-br" viewBox="0 0 330 220" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M0 220C28 164 84 128 148 118C204 110 232 72 266 36C288 12 310 4 330 0V220H0Z" fill="#26A7A4"/>
            </svg>

            <!-- Doodle: Open Book (left) -->
            <svg class="zl-doodle zl-doodle-book-left" viewBox="0 0 110 82" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M55 24C44 14 24 12 8 18V66C24 60 44 62 55 72" stroke="#E8A679" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M55 24C66 14 86 12 102 18V66C86 60 66 62 55 72" stroke="#E8A679" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M55 24V72" stroke="#E8A679" stroke-width="2.6" stroke-linecap="round"/>
                <path d="M20 30C30 28 38 29 46 34M20 42C30 40 38 41 46 46M20 53C30 51 38 52 46 57" stroke="#E8A679" stroke-width="2.2" stroke-linecap="round"/>
                <path d="M90 30C80 28 72 29 64 34M90 42C80 40 72 41 64 46M90 53C80 51 72 52 64 57" stroke="#E8A679" stroke-width="2.2" stroke-linecap="round"/>
            </svg>

            <!-- Doodle: Paper Plane & Dashed Loop Trail (top center) -->
            <svg class="zl-doodle zl-doodle-plane" viewBox="0 0 280 155" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M12 146C42 132 76 118 92 94C106 72 90 50 72 56C54 62 60 88 86 90C118 92 162 68 192 42" stroke="#E3976B" stroke-width="2.5" stroke-dasharray="8 8" stroke-linecap="round"/>
                <path d="M188 28L258 14L224 72L208 46L188 28Z" stroke="#E3976B" stroke-width="2.6" stroke-linejoin="round"/>
                <path d="M208 46L258 14M208 46L212 66L224 56" stroke="#E3976B" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>

            <!-- Doodle: Graduation Cap (top right) -->
            <svg class="zl-doodle zl-doodle-cap" viewBox="0 0 96 76" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M10 32L48 16L86 32L48 48L10 32Z" stroke="#D98B4F" stroke-width="2.6" stroke-linejoin="round"/>
                <path d="M24 38V56C24 61 35 66 48 66C61 66 72 61 72 56V38" stroke="#D98B4F" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M84 34V52" stroke="#D98B4F" stroke-width="2.6" stroke-linecap="round"/>
                <circle cx="84" cy="55" r="3" fill="#D98B4F"/>
            </svg>
        </div>

        <!-- Foreground Bottom-left Sweeping Coral Wave (cleanly overlaps lower edge of illustration) -->
        <svg class="zl-blob zl-blob-bl" viewBox="0 0 760 190" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <path d="M0 18C68 2 122 14 176 52C228 88 278 112 356 96C424 82 472 78 540 112C596 140 650 158 760 190H0V18Z" fill="#FA7E66"/>
        </svg>

        <!-- Foreground Doodle: Stacked Books (bottom center) -->
        <svg class="zl-doodle zl-doodle-books-bottom" viewBox="0 0 112 78" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <path d="M14 48L62 34L98 48L50 62L14 48Z" stroke="#E8A679" stroke-width="2.4" stroke-linejoin="round"/>
            <path d="M14 48V60L50 74L98 60V48" stroke="#E8A679" stroke-width="2.4" stroke-linejoin="round"/>
            <path d="M20 26L66 12L98 24L52 38L20 26Z" stroke="#E8A679" stroke-width="2.4" stroke-linejoin="round"/>
            <path d="M20 26V36L52 48L98 34V24" stroke="#E8A679" stroke-width="2.4" stroke-linejoin="round"/>
        </svg>

        <!-- Main Responsive Grid -->
        <div class="zl-container">

            <!-- Left Column: Brand Header + Friendly School Illustration -->
            <div class="zl-left">
                <div class="zl-brand-stack">
                    <div class="zl-brand-row">
                        @if ($brandLogo)
                            <img src="{{ $brandLogo }}" alt="{{ $brandName }}" class="zl-brand-logo">
                        @else
                            <div class="zl-brand-mark">{{ $brandInitial }}</div>
                            <span class="zl-brand-name">{{ $brandName }}</span>
                        @endif
                    </div>
                    <div>
                        <span class="zl-version-pill">
                            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M12 3L1 9l11 6 9-4.91V17h2V9L12 3zm0 14.5l-6.5-3.54V17c0 2.21 2.91 4 6.5 4s6.5-1.79 6.5-4v-3.04L12 17.5z"/>
                            </svg>
                            {{ __('Smart Campus') }} v3.2
                        </span>
                    </div>
                </div>

                <div class="zl-illustration-wrap">
                    <img src="{{ asset('assets/images/zolo_login_students.jpg') }}"
                         alt="{{ __('Happy students in front of school campus') }}"
                         class="zl-illustration-img">
                </div>
            </div>

            <!-- Right Column: Floating Login Card -->
            <div class="zl-right">
                <div class="zl-card">
                    <div class="zl-card-head">
                        <div class="zl-title-wrap">
                            <!-- Coral accent burst (left) -->
                            <svg class="zl-burst-left" viewBox="0 0 36 32" fill="none" aria-hidden="true">
                                <path d="M24 22L18 6" stroke="#F06850" stroke-width="4" stroke-linecap="round"/>
                                <path d="M16 25L4 16" stroke="#F06850" stroke-width="4" stroke-linecap="round"/>
                                <path d="M31 19L30 8" stroke="#F06850" stroke-width="3.6" stroke-linecap="round"/>
                            </svg>
                            <h1 class="zl-title">{{ __('Welcome Back') }}</h1>
                            <!-- Teal accent burst (right) -->
                            <svg class="zl-burst-right" viewBox="0 0 36 32" fill="none" aria-hidden="true">
                                <path d="M12 22L18 6" stroke="#1E9B99" stroke-width="4" stroke-linecap="round"/>
                                <path d="M20 25L32 16" stroke="#1E9B99" stroke-width="4" stroke-linecap="round"/>
                                <path d="M6 19L6 9" stroke="#1E9B99" stroke-width="3.6" stroke-linecap="round"/>
                            </svg>
                        </div>
                        <p class="zl-subtitle">{{ __('Sign in to continue to your account') }}</p>
                    </div>

                    @if (\Session::has('emailSuccess'))
                        <div class="zl-alert zl-alert-success" role="alert">{{ \Session::get('emailSuccess') }}.</div>
                    @endif
                    @if (\Session::has('success'))
                        <div class="zl-alert zl-alert-success" role="alert">{{ \Session::get('success') }}.</div>
                    @endif
                    @if (\Session::has('emailError'))
                        <div class="zl-alert zl-alert-danger" role="alert">{{ \Session::get('emailError') }}.</div>
                    @endif
                    @if (\Session::has('error'))
                        <div class="zl-alert zl-alert-danger" role="alert">{{ \Session::get('error') }}.</div>
                    @endif
                    @if ($errors->any())
                        <div class="zl-alert zl-alert-danger" role="alert">{{ $errors->first() }}</div>
                    @endif

                    @if (config('app.demo_mode') || config('app.show_demo_logins'))
                        <div class="zl-demo-box">
                            <div class="zl-demo-tabs" role="tablist" aria-label="{{ __('Demo roles') }}">
                                <button type="button" class="smart-role-btn active" id="tab_schooladmin" onclick="switchDemoRole('schooladmin')">
                                    <i class="mdi mdi-shield-account"></i>
                                    <span>Admin</span>
                                </button>
                                <button type="button" class="smart-role-btn" id="tab_teacher" onclick="switchDemoRole('teacher')">
                                    <i class="mdi mdi-teach"></i>
                                    <span>Teacher</span>
                                </button>
                                <button type="button" class="smart-role-btn" id="tab_petmaster" onclick="switchDemoRole('petmaster')">
                                    <i class="mdi mdi-run-fast"></i>
                                    <span>PET</span>
                                </button>
                                <button type="button" class="smart-role-btn" id="tab_superadmin" onclick="switchDemoRole('superadmin')">
                                    <i class="mdi mdi-crown"></i>
                                    <span>Super</span>
                                </button>
                            </div>
                            <div class="zl-demo-meta">
                                <span id="roleTitleSpan">🏫 School Admin</span>
                                <button type="button" class="zl-demo-quick" onclick="$('#frmLogin').submit()">⚡ {{ __('Quick Login') }}</button>
                            </div>
                            <details class="zl-demo-creds">
                                <summary>{{ __('View demo credentials') }}</summary>
                                <div class="mt-1">
                                    Code: <code>DEMO001</code> · Pass: <code>Demo@12345</code><br>
                                    Web: <code>admin@demo.test</code> · <code>teacher@demo.test</code> · <code>pet@demo.test</code><br>
                                    App: <code>parent@demo.test</code> · <code>DEMO2026001</code>
                                </div>
                            </details>
                        </div>
                    @endif

                    <form action="{{ route('login') }}" id="frmLogin" method="POST" novalidate>
                        @csrf

                        <div class="zl-field">
                            <label class="zl-label" for="email">{{ __('Email') }}</label>
                            <div class="zl-input-wrap">
                                <span class="zl-input-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="3" y="5" width="18" height="14" rx="2.5"/>
                                        <path d="M3.5 7l8.5 6 8.5-6"/>
                                    </svg>
                                </span>
                                <input id="email" type="text" name="email"
                                    value="{{ isset($school) && !empty($school) && $school->type == 'demo' ? $school->user->email : old('email') }}"
                                    required autocomplete="email" autofocus
                                    placeholder="{{ __('Enter your email') }}">
                            </div>
                        </div>

                        <div class="zl-field">
                            <label class="zl-label" for="password">{{ __('Password') }}</label>
                            <div class="zl-input-wrap">
                                <span class="zl-input-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="4.5" y="10.5" width="15" height="10" rx="2.5"/>
                                        <path d="M8 10.5V7.5a4 4 0 0 1 8 0v3"/>
                                    </svg>
                                </span>
                                <input id="password" type="password" name="password" required
                                    value="{{ isset($school) && !empty($school) && $school->type == 'demo' ? $school->user->mobile : '' }}"
                                    autocomplete="current-password"
                                    placeholder="{{ __('Enter your password') }}">
                                <button type="button" class="zl-eye-btn" id="togglePasswordShowHide"
                                    aria-label="{{ __('Show password') }}" aria-pressed="false" aria-controls="password">
                                    <svg id="eyeIconSlash" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M17.94 17.94A10.94 10.94 0 0 1 12 20c-6.5 0-10-8-10-8a19.7 19.7 0 0 1 5.06-6.94"/>
                                        <path d="M9.9 4.24A10.7 10.7 0 0 1 12 4c6.5 0 10 8 10 8a19.8 19.8 0 0 1-2.16 3.19"/>
                                        <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/>
                                        <line x1="2" y1="2" x2="22" y2="22"/>
                                    </svg>
                                    <svg id="eyeIconOpen" class="d-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M2 12s3.5-8 10-8 10 8 10 8-3.5 8-10 8-10-8-10-8z"/>
                                        <circle cx="12" cy="12" r="3"/>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        @if ($school ?? '')
                            <div class="zl-field d-none">
                                <input id="school_code" type="text" name="code" value="{{ $school->code }}" autocomplete="off">
                            </div>
                        @else
                            <div class="zl-field">
                                <label class="zl-label" for="school_code">{{ __('School Code') }}</label>
                                <div class="zl-input-wrap">
                                    <span class="zl-input-icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M3 21h18"/>
                                            <path d="M5 21V7l7-4 7 4v14"/>
                                            <path d="M9 10h1m4 0h1m-6 4h1m4 0h1"/>
                                            <path d="M10 21v-4h4v4"/>
                                        </svg>
                                    </span>
                                    <input id="school_code" type="text" name="code" value="{{ old('code') }}"
                                        autocomplete="off" placeholder="{{ __('Enter school code (optional)') }}">
                                </div>
                            </div>
                        @endif

                        <div class="zl-meta-row">
                            <label class="zl-remember" for="remember">
                                <input type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                                <span>{{ __('Remember me') }}</span>
                            </label>
                            @if (Route::has('password.request'))
                                <a href="{{ route('password.request') }}" class="zl-forgot-link">{{ __('Forgot Password?') }}</a>
                            @endif
                        </div>

                        <button type="submit" name="btnlogin" id="login_btn" class="zl-submit-btn">
                            {{ __('Login') }}
                        </button>

                        <div class="zl-signup-row">
                            <span>{{ __("Don't have an account?") }}</span>
                            <a href="#" class="zl-signup-link" data-bs-toggle="modal" data-bs-dismiss="offcanvas" data-bs-target="#staticBackdrop">
                                {{ __('Sign Up') }}
                            </a>
                        </div>
                    </form>

                    <div class="zl-foot-note">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                            <path d="M9 12l2 2 4-4"/>
                        </svg>
                        <span>{{ __('2FA & TLS protected school portal') }}</span>
                    </div>
                </div>
            </div>

        </div>
    </div>

    @include('registration_form')

    <script src="{{ asset('/assets/js/vendor.bundle.base.js') }}"></script>
    <script src="{{ asset('/assets/js/jquery.validate.min.js') }}"></script>
    <script src="{{ asset('/assets/jquery-toast-plugin/jquery.toast.min.js') }}"></script>
    <script src="{{ asset('/assets/js/custom/common.js') }}"></script>
    <script src="{{ asset('/assets/js/sweetalert2.all.min.js') }}"></script>
    <script src="{{ asset('/assets/js/custom/function.js') }}"></script>
    <script src="{{ asset('/assets/bootstrap5/bootstrap.bundle.min.js') }}"></script>

    <script type="text/javascript">
        $("#frmLogin").validate({
            rules: {
                email: "required",
                password: "required",
            },
            errorClass: "zl-error-label",
            success: function (label, element) {
                $(element).closest('.zl-input-wrap').removeClass('has-danger');
                $(element).removeClass('form-control-danger');
            },
            errorPlacement: function (label, element) {
                if (label.text()) {
                    label.insertAfter(element.closest('.zl-input-wrap'));
                }
            },
            highlight: function (element) {
                $(element).closest('.zl-input-wrap').addClass('has-danger');
                $(element).addClass('form-control-danger');
            }
        });

        const togglePassword = document.querySelector("#togglePasswordShowHide");
        const passwordInput = document.querySelector("#password");
        const eyeIconSlash = document.querySelector("#eyeIconSlash");
        const eyeIconOpen = document.querySelector("#eyeIconOpen");

        if (togglePassword && passwordInput) {
            togglePassword.addEventListener("click", function () {
                const isHidden = passwordInput.getAttribute("type") === "password";
                passwordInput.setAttribute("type", isHidden ? "text" : "password");
                togglePassword.setAttribute("aria-pressed", isHidden ? "true" : "false");
                togglePassword.setAttribute("aria-label", isHidden ? "{{ __('Hide password') }}" : "{{ __('Show password') }}");
                eyeIconSlash.classList.toggle("d-none", isHidden);
                eyeIconOpen.classList.toggle("d-none", !isHidden);
            });
        }

        @if (config('app.demo_mode') || config('app.show_demo_logins'))
        function switchDemoRole(role) {
            $('.smart-role-btn').removeClass('active');
            $('#tab_' + role).addClass('active');

            if (role === 'schooladmin') {
                $('#email').val('admin@demo.test');
                $('#password').val('Demo@12345');
                $('#school_code').val('DEMO001');
                $('#roleTitleSpan').html('🏫 <strong>School Admin</strong> · Full Campus');
            } else if (role === 'teacher') {
                $('#email').val('teacher@demo.test');
                $('#password').val('Demo@12345');
                $('#school_code').val('DEMO001');
                $('#roleTitleSpan').html('👩‍🏫 <strong>Teacher</strong> · Timetable & Marks');
            } else if (role === 'petmaster') {
                $('#email').val('pet@demo.test');
                $('#password').val('Demo@12345');
                $('#school_code').val('DEMO001');
                $('#roleTitleSpan').html('🏅 <strong>PET Master</strong> · Teams & Fitness');
            } else if (role === 'superadmin') {
                $('#email').val('superadmin@gmail.com');
                $('#password').val('Zolo!Schools2026x');
                $('#school_code').val('');
                $('#roleTitleSpan').html('👑 <strong>Super Admin</strong> · Multi-Tenant');
            } else if (role === 'staff') {
                $('#email').val('parent@demo.test');
                $('#password').val('Demo@12345');
                $('#school_code').val('DEMO001');
                $('#roleTitleSpan').html('👨‍👩‍👧 <strong>Parent</strong> · Student Portal');
            }
        }

        $(document).ready(function () {
            switchDemoRole('schooladmin');
        });

        $('#superadmin_btn').on('click', function () {
            switchDemoRole('superadmin');
            $('#login_btn').attr('disabled', true);
            $(this).attr('disabled', true);
            $('#frmLogin').submit();
        });

        $('#superadmin_staff_btn').on('click', function () {
            $('#email').val('mahesh@gmail.com');
            $('#password').val('staff@123');
            $('#login_btn').attr('disabled', true);
            $(this).attr('disabled', true);
            $('#frmLogin').submit();
        });

        $('#schooladmin_btn').on('click', function () {
            switchDemoRole('schooladmin');
            $('#login_btn').attr('disabled', true);
            $(this).attr('disabled', true);
            $('#frmLogin').submit();
        });

        $('#teacher_btn').on('click', function () {
            switchDemoRole('teacher');
            $('#login_btn').attr('disabled', true);
            $(this).attr('disabled', true);
            $('#frmLogin').submit();
        });

        $('#schooladmin_staff_btn').on('click', function () {
            switchDemoRole('staff');
            $('#login_btn').attr('disabled', true);
            $(this).attr('disabled', true);
            $('#frmLogin').submit();
        });
        @endif

        const please_wait = "{{ __('Please wait') }}";
        const processing_your_request = "{{ __('Processing your request') }}";
    </script>

    @if (Session::has('error'))
        <script type="text/javascript">
            $.toast({
                text: @json(Session::get('error')),
                showHideTransition: 'slide',
                icon: 'error',
                loaderBg: '#f2a654',
                position: 'top-right'
            });
        </script>
    @endif

    @if ($errors->any())
        @foreach ($errors->all() as $error)
            <script type="text/javascript">
                $.toast({
                    text: @json($error),
                    showHideTransition: 'slide',
                    icon: 'error',
                    loaderBg: '#f2a654',
                    position: 'top-right'
                });
            </script>
        @endforeach
    @endif
</body>

</html>
