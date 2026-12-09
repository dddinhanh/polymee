<!DOCTYPE html>
<html lang="vi" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <title><?= htmlspecialchars($pageTitle ?? 'Đăng Nhập PolyMee - FPT Polytechnic Hub') ?></title>

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- PolyMee Design Tokens & Stylesheet -->
    <link rel="stylesheet" href="/assets/css/tokens.css">
    <link rel="stylesheet" href="/assets/css/style.css">

    <style>
    :root {
        --xmas-ink: #111827;
        --xmas-ink-2: #374151;
        --xmas-ink-muted: #6B7280;
        --xmas-pine: #144A30;
        --xmas-crimson: #B91C1C;
        --xmas-crimson-deep: #991B1B;
        --xmas-crimson-bright: #DC2626;
        --xmas-gold: #D97706;
        --xmas-line: rgba(17, 24, 39, 0.09);
    }

    html, body {
        height: 100vh;
        max-height: 100vh;
        margin: 0;
        overflow: hidden;
        font-family: "Plus Jakarta Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        color: var(--xmas-ink);
        background: #F1F5F9;
    }

    .num-tabular {
        font-variant-numeric: tabular-nums;
    }

    /* Layer 4 Global Snowfall Canvas (never blocks interaction) */
    #xmasSnowfallCanvas {
        position: fixed;
        inset: 0;
        width: 100%;
        height: 100%;
        pointer-events: none;
        z-index: 5;
    }

    /* Split-Screen Layout */
    .auth-split-wrapper {
        display: grid;
        grid-template-columns: minmax(0, 1.08fr) minmax(460px, 0.92fr);
        width: 100%;
        height: 100vh;
        max-height: 100vh;
        overflow: hidden;
        position: relative;
        z-index: 1;
    }

    /* =========================================================
       LEFT HERO PANE — MULTI-LAYER 3D CHRISTMAS SCENE
       ========================================================= */
    .auth-hero-pane {
        min-width: 0;
        position: relative;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        padding: 26px 34px 20px;
        height: 100vh;
        overflow: hidden;
        background: #E8EFF4;
        border-right: 1px solid rgba(17, 24, 39, 0.08);
        isolation: isolate;
    }

    /* Layer 1: Background Environment (Winter Pine + Bokeh + Mist) */
    .xmas-layer-bg {
        position: absolute;
        inset: 0;
        z-index: 1;
        background: url('/assets/images/login_christmas_bg.jpg') center / cover no-repeat;
        filter: blur(1.5px) brightness(1.03);
        transform: scale(1.03);
        pointer-events: none;
    }

    .xmas-layer-lighting {
        position: absolute;
        inset: 0;
        z-index: 2;
        pointer-events: none;
        background:
            radial-gradient(48% 38% at 50% 62%, rgba(251, 191, 36, 0.16) 0%, rgba(251, 191, 36, 0) 70%),
            linear-gradient(180deg, rgba(255, 255, 255, 0.94) 0%, rgba(255, 255, 255, 0.72) 26%, rgba(255, 255, 255, 0.05) 52%, rgba(255, 255, 255, 0) 82%, rgba(255, 255, 255, 0.72) 100%);
    }

    /* Layer 2: Midground Robot Hand + Scene */
    .xmas-layer-midground {
        position: absolute;
        inset: 0;
        z-index: 2;
        background: url('/assets/images/login_christmas_hero.jpg') center bottom / cover no-repeat;
        filter: contrast(1.05) saturate(1.06);
        pointer-events: none;
    }

    /* Interactive 3D PolyMee Ornament + Occluded Magic Light Trail */
    .xmas-ornament-stage {
        position: absolute;
        left: 50.5%;
        top: 52.5%;
        transform: translate(-50%, -50%);
        width: clamp(190px, 21vw, 280px);
        height: clamp(190px, 21vw, 280px);
        z-index: 3;
        pointer-events: none;
    }

    .xmas-trail-back,
    .xmas-trail-front {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        overflow: visible;
        pointer-events: none;
    }

    .xmas-trail-back { z-index: 1; }
    .xmas-trail-front { z-index: 3; }

    .xmas-ornament-pendulum {
        position: absolute;
        left: 50%;
        top: 12%;
        width: 52%;
        height: 66%;
        margin-left: -26%;
        z-index: 2;
        transform-origin: 50% 6%;
        animation: xmasOrnamentSway 6.2s cubic-bezier(0.45, 0.05, 0.55, 0.95) infinite alternate;
        filter: drop-shadow(0 14px 24px rgba(127, 29, 29, 0.34));
    }

    @keyframes xmasOrnamentSway {
        0%   { transform: rotate(-2.4deg); }
        100% { transform: rotate(2.4deg); }
    }

    .xmas-trail-stroke {
        stroke-dasharray: 220 120;
        stroke-dashoffset: 0;
        animation: xmasTrailFlow 7s linear infinite;
    }

    @keyframes xmasTrailFlow {
        to { stroke-dashoffset: -340; }
    }

    /* Layer 3: Foreground Snow Accumulation & Secondary Ornaments */
    .xmas-layer-foreground {
        position: absolute;
        left: 0;
        right: 0;
        bottom: 0;
        height: 92px;
        z-index: 4;
        pointer-events: none;
        overflow: hidden;
    }

    .xmas-snow-bank-svg {
        position: absolute;
        left: -2%;
        right: -2%;
        bottom: -2px;
        width: 104%;
        height: 82px;
        transform-origin: bottom center;
        animation: xmasSnowAccumulate 14s ease-out forwards;
    }

    @keyframes xmasSnowAccumulate {
        0%   { transform: scaleY(0.92); opacity: 0.92; }
        100% { transform: scaleY(1.04); opacity: 1; }
    }

    .xmas-secondary-ornaments {
        position: absolute;
        inset: 0;
        z-index: 4;
        pointer-events: none;
    }

    @media (prefers-reduced-motion: reduce) {
        .xmas-ornament-pendulum,
        .xmas-trail-stroke,
        .xmas-snow-bank-svg,
        .xmas-card-snowcap {
            animation: none !important;
        }
    }

    /* Layer 5: Hero UI Text */
    .auth-hero-top,
    .auth-hero-bottom {
        position: relative;
        z-index: 6;
    }

    .auth-brand-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 16px;
    }

    .auth-brand-left {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .auth-brand-logo {
        height: 30px;
        width: auto;
        object-fit: contain;
    }

    .auth-brand-divider {
        width: 1px;
        height: 24px;
        background: rgba(17, 24, 39, 0.16);
    }

    .auth-brand-wordmark {
        font-size: 19px;
        font-weight: 800;
        letter-spacing: -0.02em;
        line-height: 1;
    }

    .auth-campus-pill {
        display: inline-flex;
        align-items: center;
        padding: 5px 14px;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.9);
        border: 1px solid rgba(17, 24, 39, 0.1);
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05);
        font-size: 12px;
        font-weight: 600;
        color: var(--xmas-ink-2);
        backdrop-filter: blur(8px);
        white-space: nowrap;
    }

    .auth-hero-headline {
        max-width: 560px;
        margin: 0;
        font-size: clamp(24px, 2.5vw, 35px);
        font-weight: 800;
        line-height: 1.24;
        letter-spacing: -0.025em;
    }

    .auth-hero-line-1 {
        display: block;
        color: var(--xmas-pine);
    }

    .auth-hero-line-2 {
        display: inline-flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
        color: var(--xmas-crimson);
    }

    .auth-hero-underline {
        display: block;
        width: 185px;
        height: 10px;
        margin-top: 6px;
    }

    .auth-hero-bottom {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        font-size: 11.5px;
        font-weight: 600;
        color: #374151;
        padding-top: 8px;
    }

    .auth-status-dot {
        display: inline-block;
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #16A34A;
        box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.18);
        margin-right: 6px;
    }

    /* =========================================================
       RIGHT FORM PANE (FLOATING CHRISTMAS LOGIN CARD)
       ========================================================= */
    .auth-form-pane {
        min-width: 0;
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px 28px;
        height: 100vh;
        overflow-y: auto;
        overflow-x: hidden;
        background: #E8EEF2 url('/assets/images/login_christmas_bg.jpg') center / cover no-repeat;
        isolation: isolate;
    }

    .auth-ambient-flake {
        position: absolute;
        pointer-events: none;
        opacity: 0.55;
        z-index: 0;
    }

    .auth-card-christmas {
        position: relative;
        z-index: 6;
        width: 100%;
        max-width: 440px;
        min-width: 0;
        box-sizing: border-box;
        background: linear-gradient(180deg, rgba(255, 255, 255, 0.98) 0%, rgba(252, 251, 249, 0.96) 100%);
        border: 1px solid rgba(255, 255, 255, 0.96);
        border-radius: 22px;
        padding: 22px 26px 18px;
        box-shadow: 0 24px 60px rgba(15, 23, 42, 0.15), 0 4px 16px rgba(15, 23, 42, 0.06);
        backdrop-filter: blur(12px);
    }

    .xmas-card-snowcap {
        position: absolute;
        top: -11px;
        left: 14px;
        width: 170px;
        height: 28px;
        pointer-events: none;
        z-index: 3;
        filter: drop-shadow(0 3px 4px rgba(15, 23, 42, 0.08));
        transform-origin: top center;
        animation: xmasCardSnowGrow 12s ease-out forwards;
    }

    @keyframes xmasCardSnowGrow {
        0%   { transform: scaleY(0.9); }
        100% { transform: scaleY(1.06); }
    }

    .xmas-card-corner-ornament {
        position: absolute;
        top: -20px;
        right: -15px;
        width: 118px;
        height: 88px;
        pointer-events: none;
        z-index: 4;
        filter: drop-shadow(0 6px 10px rgba(15, 23, 42, 0.16));
    }

    .auth-card-header {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 14px;
    }

    .auth-card-logo {
        height: 28px;
        width: auto;
        object-fit: contain;
        flex-shrink: 0;
    }

    .auth-card-header-div {
        width: 1px;
        height: 30px;
        background: var(--xmas-line);
        flex-shrink: 0;
    }

    .auth-card-title {
        font-size: 18px;
        font-weight: 800;
        color: var(--xmas-ink);
        line-height: 1.2;
        letter-spacing: -0.02em;
        margin: 0;
    }

    .auth-card-subtitle {
        font-size: 11.5px;
        color: var(--xmas-ink-muted);
        margin-top: 2px;
    }

    /* Form Controls */
    .xmas-label {
        font-size: 12.5px;
        font-weight: 700;
        color: var(--xmas-ink);
        margin-bottom: 5px;
    }

    .xmas-input-group {
        border: 1px solid #E5E7EB;
        border-radius: 11px;
        background: #F9FAFB;
        overflow: hidden;
        transition: border-color 150ms ease, box-shadow 150ms ease, background-color 150ms ease;
    }

    .xmas-input-group:focus-within {
        border-color: #B91C1C;
        background: #FFFFFF;
        box-shadow: 0 0 0 3px rgba(185, 28, 28, 0.1);
    }

    .xmas-input-group .input-group-text {
        background: transparent;
        border: none;
        color: #6B7280;
        padding-left: 12px;
        padding-right: 8px;
        font-size: 14px;
    }

    .xmas-input-group .form-control {
        background: transparent;
        border: none;
        box-shadow: none !important;
        font-size: 13px;
        height: 40px;
        padding-left: 4px;
        color: var(--xmas-ink);
    }

    .xmas-input-group .form-control::placeholder {
        color: #9CA3AF;
    }

    .xmas-eye-btn {
        background: transparent;
        border: none;
        border-left: 1px solid #E5E7EB;
        color: #6B7280;
        padding: 0 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }

    .xmas-eye-btn:hover {
        color: var(--xmas-ink);
        background: rgba(17, 24, 39, 0.03);
    }

    .xmas-remember-check {
        accent-color: #15803D;
    }

    .xmas-remember-check:checked {
        background-color: #15803D;
        border-color: #15803D;
    }

    /* Crimson Festive Login CTA */
    .btn-xmas-login {
        position: relative;
        width: 100%;
        height: 44px;
        border: none;
        border-radius: 12px;
        background: linear-gradient(180deg, #DC2626 0%, #B91C1C 58%, #991B1B 100%);
        color: #FFFFFF;
        font-size: 13.5px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        box-shadow: 0 8px 18px rgba(185, 28, 28, 0.28), inset 0 1px 0 rgba(255, 255, 255, 0.22);
        transition: transform 160ms ease, box-shadow 160ms ease, filter 160ms ease;
        cursor: pointer;
    }

    .btn-xmas-login:hover {
        filter: brightness(1.04);
        transform: translateY(-1px);
        box-shadow: 0 10px 22px rgba(185, 28, 28, 0.34), inset 0 1px 0 rgba(255, 255, 255, 0.28);
        color: #FFFFFF;
    }

    .btn-xmas-login:active {
        transform: translateY(0);
    }

    .btn-xmas-flake-l,
    .btn-xmas-flake-r {
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
        opacity: 0.48;
        pointer-events: none;
    }

    .btn-xmas-flake-l { left: 12px; }
    .btn-xmas-flake-r { right: 12px; }

    /* Google Festive Button */
    .btn-xmas-google {
        position: relative;
        width: 100%;
        height: 40px;
        border: 1px solid #E5E7EB;
        border-radius: 11px;
        background: #FFFFFF;
        color: #374151;
        font-size: 13.5px;
        font-weight: 600;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        cursor: pointer;
        transition: background-color 150ms ease, border-color 150ms ease, box-shadow 150ms ease;
    }

    .btn-xmas-google:hover {
        background: #F9FAFB;
        border-color: #D1D5DB;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.06);
    }

    .btn-xmas-google-holly-l {
        position: absolute;
        left: 11px;
        top: 50%;
        transform: translateY(-50%);
        pointer-events: none;
    }

    .btn-xmas-google-holly-r {
        position: absolute;
        right: 11px;
        top: 50%;
        transform: translateY(-50%) scaleX(-1);
        pointer-events: none;
    }

    /* Demo Accounts List */
    .demo-account-list {
        max-height: 162px;
        overflow-y: auto;
        padding-right: 3px;
        display: flex;
        flex-direction: column;
        gap: 7px;
    }

    .demo-account-list::-webkit-scrollbar {
        width: 4px;
    }

    .demo-account-list::-webkit-scrollbar-thumb {
        background: rgba(17, 24, 39, 0.14);
        border-radius: 999px;
    }

    .demo-account-pill {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 7px 11px;
        border-radius: 12px;
        background: #F8FAFC;
        border: 1px solid #E5E7EB;
        text-decoration: none;
        color: var(--xmas-ink);
        transition: background-color 140ms ease, border-color 140ms ease, transform 140ms ease;
    }

    .demo-account-pill:hover {
        background: #FFF7ED;
        border-color: rgba(234, 88, 12, 0.35);
        transform: translateX(2px);
        color: var(--xmas-ink);
    }

    .demo-avatar-circle {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 11.5px;
        font-weight: 700;
        flex-shrink: 0;
    }

    /* Responsive Art Direction: Compact Desktop / 1024px */
    @media (max-width: 1180px) and (min-width: 992px) {
        .auth-split-wrapper {
            grid-template-columns: minmax(0, 1fr) 450px;
        }
        .auth-hero-pane {
            padding: 20px 22px 16px;
        }
        .auth-hero-headline {
            font-size: clamp(20px, 2.1vw, 26px);
        }
        .auth-form-pane {
            padding: 16px 20px;
        }
        .auth-card-christmas {
            max-width: 410px;
            padding: 18px 20px 14px;
        }
        .xmas-ornament-stage {
            width: 175px;
            height: 175px;
        }
    }

    /* Responsive Art Direction: Laptop (<= 760px height) */
    @media (max-height: 760px) and (min-width: 992px) {
        .auth-card-christmas { padding: 16px 22px 14px; }
        .auth-card-header { margin-bottom: 10px; }
        .xmas-input-group .form-control { height: 36px; }
        .btn-xmas-login { height: 40px; }
        .btn-xmas-google { height: 36px; }
        .demo-account-list { max-height: 122px; }
        .xmas-ornament-stage { width: 175px; height: 175px; }
    }

    /* Responsive Art Direction: Tablet & Mobile (<= 991.98px) */
    @media (max-width: 991.98px) {
        html, body {
            height: auto;
            max-height: none;
            overflow-y: auto;
        }
        .auth-split-wrapper {
            display: flex;
            flex-direction: column;
            height: auto;
            max-height: none;
            overflow: visible;
        }
        .auth-hero-pane {
            height: auto;
            min-height: 200px;
            padding: 18px 18px 16px;
            border-right: none;
            border-bottom: 1px solid rgba(17, 24, 39, 0.08);
        }
        .xmas-layer-lighting {
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.94) 0%, rgba(255, 255, 255, 0.86) 65%, rgba(255, 255, 255, 0.78) 100%);
        }
        .xmas-ornament-stage,
        .xmas-secondary-ornaments {
            display: none;
        }
        .xmas-layer-foreground {
            height: 44px;
        }
        .auth-form-pane {
            height: auto;
            padding: 24px 14px 32px;
        }
    }

    @media (max-width: 575.98px) {
        .auth-hero-pane {
            min-height: 170px;
            padding: 14px 14px 12px;
        }
        .auth-hero-headline {
            font-size: 20px;
        }
        .auth-hero-bottom {
            display: none;
        }
        .auth-card-christmas {
            padding: 18px 16px 14px;
            border-radius: 18px;
        }
        .xmas-card-corner-ornament {
            width: 92px;
            height: 68px;
            top: -15px;
            right: -8px;
        }
    }
    </style>
</head>
<body>

    <!-- Layer 4: Multi-Depth Canvas 2D Snowfall -->
    <canvas id="xmasSnowfallCanvas" aria-hidden="true"></canvas>

    <div class="auth-split-wrapper">

        <!-- =========================================================
             LEFT HERO PANE — MULTI-LAYER 3D CHRISTMAS EXPERIENCE
             ========================================================= -->
        <div class="auth-hero-pane" id="authHeroPane">
            <!-- Layer 1: Background Environment -->
            <div class="xmas-layer-bg" aria-hidden="true"></div>
            <!-- Layer 2: Midground Robot Hand -->
            <div class="xmas-layer-midground" aria-hidden="true"></div>
            <!-- Cinematic Key + Warm Accent Lighting -->
            <div class="xmas-layer-lighting" aria-hidden="true"></div>

            <!-- Layer 2/4: Interactive 3D PolyMee Ornament + Front/Back Occluded Magic Light Trail -->
            <div class="xmas-ornament-stage" aria-hidden="true">
                <!-- Back segment of elliptical golden light trail (z-index: 1) -->
                <svg class="xmas-trail-back" viewBox="0 0 260 260" fill="none">
                    <defs>
                        <linearGradient id="xmasGoldBack" x1="0" y1="0" x2="260" y2="260" gradientUnits="userSpaceOnUse">
                            <stop offset="0%" stop-color="#FDE68A" stop-opacity="0.15"/>
                            <stop offset="50%" stop-color="#F59E0B" stop-opacity="0.72"/>
                            <stop offset="100%" stop-color="#FEF08A" stop-opacity="0.1"/>
                        </linearGradient>
                    </defs>
                    <path class="xmas-trail-stroke" d="M 30 142 C 22 92, 92 66, 152 84 C 210 100, 240 132, 224 160" stroke="url(#xmasGoldBack)" stroke-width="2.4" stroke-linecap="round"/>
                    <circle cx="52" cy="108" r="2.2" fill="#FEF08A" opacity="0.85"/>
                    <circle cx="195" cy="96" r="1.8" fill="#FDE68A" opacity="0.75"/>
                </svg>

                <!-- Swinging 3D Glossy Glass PolyMee Ornament (z-index: 2) -->
                <div class="xmas-ornament-pendulum">
                    <svg viewBox="0 0 150 185" fill="none" style="width:100%; height:100%;">
                        <defs>
                            <radialGradient id="xmasGlassSphere" cx="38%" cy="32%" r="65%">
                                <stop offset="0%" stop-color="#F87171"/>
                                <stop offset="28%" stop-color="#DC2626"/>
                                <stop offset="72%" stop-color="#991B1B"/>
                                <stop offset="100%" stop-color="#450A0A"/>
                            </radialGradient>
                            <radialGradient id="xmasWarmRim" cx="72%" cy="76%" r="52%">
                                <stop offset="0%" stop-color="#FCD34D" stop-opacity="0.45"/>
                                <stop offset="100%" stop-color="#FCD34D" stop-opacity="0"/>
                            </radialGradient>
                            <linearGradient id="xmasGoldCap" x1="0" y1="0" x2="1" y2="1">
                                <stop offset="0%" stop-color="#FEF08A"/>
                                <stop offset="50%" stop-color="#D97706"/>
                                <stop offset="100%" stop-color="#78350F"/>
                            </linearGradient>
                        </defs>
                        <!-- Thin Gold Thread -->
                        <line x1="75" y1="0" x2="75" y2="34" stroke="#F59E0B" stroke-width="1.8"/>
                        <!-- Gold Crown Cap -->
                        <rect x="63" y="34" width="24" height="12" rx="3" fill="url(#xmasGoldCap)"/>
                        <circle cx="75" cy="31" r="4" stroke="#F59E0B" stroke-width="2" fill="none"/>
                        <!-- Satin Crimson Ribbon Bow -->
                        <path d="M75 37 C58 24, 42 31, 49 44 C56 53, 68 45, 75 40 Z" fill="#DC2626"/>
                        <path d="M75 37 C92 24, 108 31, 101 44 C94 53, 82 45, 75 40 Z" fill="#B91C1C"/>
                        <circle cx="75" cy="39" r="5" fill="#991B1B"/>
                        <!-- Glossy Ruby Glass Sphere -->
                        <circle cx="75" cy="112" r="64" fill="url(#xmasGlassSphere)"/>
                        <circle cx="75" cy="112" r="64" fill="url(#xmasWarmRim)"/>
                        <!-- Soft Specular Highlight -->
                        <ellipse cx="52" cy="82" rx="18" ry="10" transform="rotate(-28 52 82)" fill="#FFFFFF" opacity="0.34"/>
                        <circle cx="44" cy="96" r="4" fill="#FFFFFF" opacity="0.48"/>
                        <!-- Delicate White Snowflake -->
                        <g transform="translate(75, 136)" stroke="#FFFFFF" stroke-width="1.4" stroke-linecap="round" opacity="0.88">
                            <line x1="0" y1="-12" x2="0" y2="12"/>
                            <line x1="-10.4" y1="-6" x2="10.4" y2="6"/>
                            <line x1="-10.4" y1="6" x2="10.4" y2="-6"/>
                        </g>
                        <!-- Crisp PolyMee Wordmark -->
                        <text x="75" y="114" text-anchor="middle" fill="#FFFFFF" font-family="Plus Jakarta Sans, sans-serif" font-size="21" font-weight="800" letter-spacing="-0.5">PolyMee</text>
                    </svg>
                </div>

                <!-- Front segment of elliptical golden light trail (occludes front of bauble, z-index: 3) -->
                <svg class="xmas-trail-front" viewBox="0 0 260 260" fill="none">
                    <defs>
                        <linearGradient id="xmasGoldFront" x1="20" y1="150" x2="230" y2="170" gradientUnits="userSpaceOnUse">
                            <stop offset="0%" stop-color="#FDE68A" stop-opacity="0"/>
                            <stop offset="35%" stop-color="#FBBF24" stop-opacity="0.95"/>
                            <stop offset="70%" stop-color="#FEF08A" stop-opacity="0.95"/>
                            <stop offset="100%" stop-color="#F59E0B" stop-opacity="0"/>
                        </linearGradient>
                    </defs>
                    <path class="xmas-trail-stroke" d="M 224 160 C 206 196, 134 214, 74 192 C 36 178, 22 158, 30 142" stroke="url(#xmasGoldFront)" stroke-width="3" stroke-linecap="round"/>
                    <circle cx="152" cy="202" r="2.6" fill="#FEF08A" opacity="0.95"/>
                    <circle cx="96" cy="196" r="2" fill="#FFFFFF" opacity="0.9"/>
                    <circle cx="196" cy="182" r="1.8" fill="#FDE68A" opacity="0.85"/>
                </svg>
            </div>

            <!-- Layer 3: Secondary Ornaments with Contact Shadows -->
            <div class="xmas-secondary-ornaments" aria-hidden="true">
                <svg style="position:absolute; left:18%; bottom:58px; width:34px; height:40px; filter:drop-shadow(0 6px 8px rgba(15,23,42,0.22));" viewBox="0 0 36 42">
                    <defs>
                        <radialGradient id="secChampagne" cx="35%" cy="30%" r="65%">
                            <stop offset="0%" stop-color="#FEF9C3"/><stop offset="55%" stop-color="#F59E0B"/><stop offset="100%" stop-color="#92400E"/>
                        </radialGradient>
                    </defs>
                    <rect x="14" y="2" width="8" height="5" rx="1.5" fill="#B45309"/>
                    <circle cx="18" cy="23" r="15" fill="url(#secChampagne)"/>
                    <ellipse cx="13" cy="16" rx="4.5" ry="2.5" transform="rotate(-25 13 16)" fill="#FFFFFF" opacity="0.55"/>
                </svg>
                <svg style="position:absolute; right:26%; bottom:56px; width:28px; height:34px; filter:drop-shadow(0 6px 8px rgba(15,23,42,0.22));" viewBox="0 0 36 42">
                    <defs>
                        <radialGradient id="secPine" cx="35%" cy="30%" r="65%">
                            <stop offset="0%" stop-color="#4ADE80"/><stop offset="55%" stop-color="#15803D"/><stop offset="100%" stop-color="#052E16"/>
                        </radialGradient>
                    </defs>
                    <rect x="14" y="2" width="8" height="5" rx="1.5" fill="#D97706"/>
                    <circle cx="18" cy="23" r="15" fill="url(#secPine)"/>
                    <ellipse cx="13" cy="16" rx="4.5" ry="2.5" transform="rotate(-25 13 16)" fill="#FFFFFF" opacity="0.45"/>
                </svg>
            </div>

            <!-- Layer 3: Organic Foreground Snow Accumulation Bank -->
            <div class="xmas-layer-foreground" aria-hidden="true">
                <svg class="xmas-snow-bank-svg" viewBox="0 0 1200 90" preserveAspectRatio="none" fill="none">
                    <defs>
                        <linearGradient id="snowBankGrad" x1="0" y1="0" x2="0" y2="90" gradientUnits="userSpaceOnUse">
                            <stop offset="0%" stop-color="#FFFFFF"/>
                            <stop offset="65%" stop-color="#F1F5F9"/>
                            <stop offset="100%" stop-color="#E2E8F0"/>
                        </linearGradient>
                    </defs>
                    <path d="M0 54 C140 24, 280 62, 430 44 C590 25, 730 58, 910 38 C1040 24, 1130 42, 1200 32 L1200 90 L0 90 Z" fill="url(#snowBankGrad)" opacity="0.94"/>
                    <path d="M0 68 C190 48, 360 76, 560 56 C760 36, 970 72, 1200 50 L1200 90 L0 90 Z" fill="#FFFFFF" opacity="0.98"/>
                </svg>
            </div>

            <!-- Layer 5: Hero Top Brand & Headline -->
            <div class="auth-hero-top">
                <div class="auth-brand-row">
                    <div class="auth-brand-left">
                        <img src="/assets/images/polymee_logo.png" alt="PolyMee" style="height: 36px; width: auto; object-fit: contain;">
                    </div>
                    <div class="auth-campus-pill">FPT Polytechnic • Đồng Nai</div>
                </div>

                <h1 class="auth-hero-headline">
                    <span class="auth-hero-line-1">Nền Tảng Điều Phối Sự Kiện &amp;</span>
                    <span class="auth-hero-line-2">
                        <span>Nghiệm Thu Thù Lao CTV</span>
                        <svg width="26" height="22" viewBox="0 0 28 24" aria-hidden="true">
                            <path d="M13 13 C9 8, 4 9, 2 14 C6 15, 9 16, 13 13 Z" fill="#15803D"/>
                            <path d="M14 12 C17 6, 22 6, 26 11 C22 13, 18 14, 14 12 Z" fill="#166534"/>
                            <path d="M13 13 C12 17, 15 21, 20 21 C19 17, 17 14, 13 13 Z" fill="#14532D"/>
                            <circle cx="13" cy="12" r="2.7" fill="#DC2626"/>
                            <circle cx="16.2" cy="14" r="2.4" fill="#B91C1C"/>
                            <circle cx="11.5" cy="15.2" r="2.2" fill="#EF4444"/>
                        </svg>
                    </span>
                    <svg class="auth-hero-underline" viewBox="0 0 185 10" fill="none" aria-hidden="true">
                        <path d="M2 7 C55 1, 125 1, 183 6" stroke="url(#xmasGoldCurve)" stroke-width="2.5" stroke-linecap="round"/>
                        <defs>
                            <linearGradient id="xmasGoldCurve" x1="0" y1="0" x2="185" y2="0" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#D97706" stop-opacity="0.85"/>
                                <stop offset="60%" stop-color="#F59E0B" stop-opacity="0.9"/>
                                <stop offset="100%" stop-color="#F59E0B" stop-opacity="0"/>
                            </linearGradient>
                        </defs>
                    </svg>
                </h1>
            </div>

            <div class="auth-hero-bottom">
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <span><span class="auth-status-dot"></span>Hệ Thống Hoạt Động 100%</span>
                    <span>•</span>
                    <span>Bản Quyền © 2026 FPT Polytechnic</span>
                </div>
                <div class="num-tabular">Fall 2026 • WEB212</div>
            </div>
        </div>

        <!-- =========================================================
             RIGHT FORM PANE (FLOATING CHRISTMAS LOGIN CARD)
             ========================================================= -->
        <div class="auth-form-pane">
            <!-- Subtle decorative ambient snowflakes beside the card -->
            <svg class="auth-ambient-flake d-none d-xl-block" style="top:15%; left:6%; width:22px; height:22px;" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M12 2v20M2 12h20M4.93 4.93l14.14 14.14M19.07 4.93L4.93 19.07" stroke="#94A3B8" stroke-width="1.5" stroke-linecap="round"/>
            </svg>
            <svg class="auth-ambient-flake d-none d-xl-block" style="top:31%; right:5%; width:26px; height:26px;" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M12 2v20M2 12h20M4.93 4.93l14.14 14.14M19.07 4.93L4.93 19.07" stroke="#D97706" stroke-width="1.3" stroke-linecap="round"/>
            </svg>
            <svg class="auth-ambient-flake d-none d-xl-block" style="bottom:20%; left:5%; width:18px; height:18px;" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M12 2v20M2 12h20M4.93 4.93l14.14 14.14M19.07 4.93L4.93 19.07" stroke="#94A3B8" stroke-width="1.5" stroke-linecap="round"/>
            </svg>

            <div class="auth-card-christmas">
                <!-- Organic 3D-shaded Snow-Cap Drape on top-left corner -->
                <svg class="xmas-card-snowcap" viewBox="0 0 170 28" fill="none" aria-hidden="true">
                    <defs>
                        <linearGradient id="cardSnowCapGrad" x1="0" y1="0" x2="0" y2="26" gradientUnits="userSpaceOnUse">
                            <stop offset="0%" stop-color="#FFFFFF"/>
                            <stop offset="72%" stop-color="#F1F5F9"/>
                            <stop offset="100%" stop-color="#DCE7F3"/>
                        </linearGradient>
                    </defs>
                    <path d="M2 16 C14 3, 46 2, 79 6 C112 9, 144 6, 165 12 C148 16, 130 12, 116 17 C103 22, 92 13, 76 17 C59 22, 46 13, 30 19 C17 24, 7 21, 2 16 Z" fill="url(#cardSnowCapGrad)" stroke="#CBD5E1" stroke-width="0.8"/>
                    <path d="M18 9 C44 5, 76 7, 108 10" stroke="#FFFFFF" stroke-width="1.5" stroke-linecap="round" opacity="0.9"/>
                </svg>

                <!-- Pine bough + twin golden jingle bells + red ribbon bow on top-right corner -->
                <svg class="xmas-card-corner-ornament" viewBox="0 0 120 88" fill="none" aria-hidden="true">
                    <path d="M28 24 C45 14, 70 16, 106 28" stroke="#14532D" stroke-width="4" stroke-linecap="round"/>
                    <path d="M36 22 L24 12 M44 20 L36 8 M54 18 L50 6 M66 18 L66 6 M78 20 L84 8 M90 23 L100 12 M96 26 L112 20" stroke="#166534" stroke-width="2.4" stroke-linecap="round"/>
                    <path d="M40 24 L30 33 M52 22 L45 34 M68 21 L66 34 M84 24 L92 36 M98 28 L108 38" stroke="#15803D" stroke-width="2.2" stroke-linecap="round"/>
                    <circle cx="48" cy="11" r="1.9" fill="#FFFFFF"/>
                    <circle cx="82" cy="12" r="2.1" fill="#FFFFFF"/>
                    <circle cx="99" cy="21" r="1.7" fill="#FFFFFF"/>
                    <g transform="translate(52, 30) rotate(-14)">
                        <path d="M10 0 C5 0, 3 5, 2 13 L0 18 L20 18 L18 13 C17 5, 15 0, 10 0 Z" fill="url(#bellGold1)"/>
                        <circle cx="10" cy="19.5" r="2.6" fill="#B45309"/>
                    </g>
                    <g transform="translate(72, 28) rotate(14)">
                        <path d="M10 0 C5 0, 3 5, 2 13 L0 18 L20 18 L18 13 C17 5, 15 0, 10 0 Z" fill="url(#bellGold2)"/>
                        <circle cx="10" cy="19.5" r="2.6" fill="#B45309"/>
                    </g>
                    <path d="M68 22 C58 14, 48 18, 52 26 C56 31, 64 27, 68 24 Z" fill="#DC2626"/>
                    <path d="M68 22 C78 14, 88 18, 84 26 C80 31, 72 27, 68 24 Z" fill="#B91C1C"/>
                    <circle cx="68" cy="23" r="4" fill="#991B1B"/>
                    <circle cx="43" cy="25" r="2.8" fill="#DC2626"/>
                    <circle cx="48" cy="27" r="2.4" fill="#B91C1C"/>
                    <defs>
                        <linearGradient id="bellGold1" x1="0" y1="0" x2="20" y2="18" gradientUnits="userSpaceOnUse">
                            <stop offset="0%" stop-color="#FDE68A"/>
                            <stop offset="55%" stop-color="#F59E0B"/>
                            <stop offset="100%" stop-color="#B45309"/>
                        </linearGradient>
                        <linearGradient id="bellGold2" x1="0" y1="0" x2="20" y2="18" gradientUnits="userSpaceOnUse">
                            <stop offset="0%" stop-color="#FEF08A"/>
                            <stop offset="55%" stop-color="#F59E0B"/>
                            <stop offset="100%" stop-color="#92400E"/>
                        </linearGradient>
                    </defs>
                </svg>

                <!-- Card Header -->
                <div class="auth-card-header">
                    <img src="/assets/images/fpt_polytechnic_logo.png" alt="FPT Polytechnic" class="auth-card-logo">
                    <span class="auth-card-header-div"></span>
                    <div class="min-w-0">
                        <h2 class="auth-card-title">Đăng Nhập PolyMee</h2>
                        <div class="auth-card-subtitle">Cổng điều phối sự kiện FPT Polytechnic</div>
                    </div>
                </div>

                <!-- Flash Notifications -->
                <?php if (isset($_GET['deleted'])): ?>
                <div class="alert alert-info py-2 px-3 small rounded-3 d-flex align-items-center justify-content-between mb-2.5" role="alert">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-info-circle-fill"></i>
                        <span>Tài khoản của bạn đã được xóa thành công khỏi hệ thống PolyMee.</span>
                    </div>
                    <button type="button" class="btn-close btn-close-sm" onclick="this.parentElement.remove()"></button>
                </div>
                <?php endif; ?>
                <?php if (!empty($flash)): ?>
                <div class="alert <?= $flash['type'] === 'success' ? 'alert-success' : ($flash['type'] === 'info' ? 'alert-info' : 'alert-danger') ?> py-2 px-3 small rounded-3 d-flex align-items-center justify-content-between mb-2.5" role="alert">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi <?= $flash['type'] === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' ?>"></i>
                        <span><?= $flash['message'] ?></span>
                    </div>
                    <button type="button" class="btn-close btn-close-sm" onclick="this.parentElement.remove()"></button>
                </div>
                <?php endif; ?>

                <!-- Login Form -->
                <form action="/auth/login" method="POST" id="loginForm" class="mb-2.5">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">

                    <div class="mb-2.5">
                        <label class="xmas-label d-block" for="loginAccount">Email FPT hoặc Mã Sinh Viên (MSSV)</label>
                        <div class="input-group xmas-input-group">
                            <span class="input-group-text"><i class="bi bi-person-fill"></i></span>
                            <input
                                type="text"
                                name="account"
                                id="loginAccount"
                                class="form-control"
                                placeholder="Ví dụ: PI03084 hoặc phuonganh@fpt.edu.vn"
                                value="<?= htmlspecialchars($oldAccount ?? '') ?>"
                                required
                                autofocus
                            >
                        </div>
                    </div>

                    <div class="mb-2.5">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="xmas-label mb-0" for="loginPassword">Mật Khẩu</label>
                            <span class="num-tabular" style="font-size: 11px; color: var(--xmas-ink-muted);">Mặc định: <strong style="color:var(--xmas-ink);">123456</strong></span>
                        </div>
                        <div class="input-group xmas-input-group">
                            <span class="input-group-text"><i class="bi bi-shield-lock-fill"></i></span>
                            <input
                                type="password"
                                name="password"
                                id="loginPassword"
                                class="form-control"
                                placeholder="Nhập mật khẩu..."
                                required
                            >
                            <button class="xmas-eye-btn" type="button" onclick="togglePasswordVisibility('loginPassword', this)" aria-label="Hiện/ẩn mật khẩu">
                                <i class="bi bi-eye-fill"></i>
                            </button>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-3" style="font-size: 12px;">
                        <div class="form-check mb-0">
                            <input class="form-check-input xmas-remember-check" type="checkbox" id="rememberMe" checked>
                            <label class="form-check-label" for="rememberMe" style="color: var(--xmas-ink-2);">Ghi nhớ đăng nhập</label>
                        </div>
                        <a href="javascript:void(0)" onclick="alert('Vui lòng liên hệ Phòng CTSV FPT Polytechnic để cấp lại mật khẩu.')" class="text-decoration-none fw-semibold" style="color: var(--xmas-crimson);">Quên mật khẩu?</a>
                    </div>

                    <button type="submit" id="loginSubmitBtn" class="btn-xmas-login">
                        <svg class="btn-xmas-flake-l" width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M12 2v20M2 12h20M4.93 4.93l14.14 14.14M19.07 4.93L4.93 19.07" stroke="#FFFFFF" stroke-width="1.6" stroke-linecap="round"/>
                        </svg>
                        <i class="bi bi-box-arrow-in-right"></i>
                        <span>Đăng Nhập Vào Hệ Thống</span>
                        <svg class="btn-xmas-flake-r" width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M12 2v20M2 12h20M4.93 4.93l14.14 14.14M19.07 4.93L4.93 19.07" stroke="#FFFFFF" stroke-width="1.6" stroke-linecap="round"/>
                        </svg>
                    </button>
                </form>

                <!-- Divider "hoặc" -->
                <div class="d-flex align-items-center gap-2.5 my-2.5" aria-hidden="true">
                    <div class="flex-grow-1" style="height: 1px; background: var(--xmas-line);"></div>
                    <span style="font-size: 11.5px; color: var(--xmas-ink-muted); font-weight: 500;">hoặc</span>
                    <div class="flex-grow-1" style="height: 1px; background: var(--xmas-line);"></div>
                </div>

                <div id="googleAuthStatusAlert" class="alert alert-danger py-2 px-3 small mb-2 d-none" role="alert" style="font-size: 12px; border-radius: 10px;"></div>

                <!-- Google Sign-In -->
                <div id="googleSignInWrapper" class="mb-2.5">
                    <?php if (!empty($googleClientId)): ?>
                        <div id="googleGisButtonContainer" class="d-flex justify-content-center w-100" style="min-height: 40px;"></div>
                    <?php else: ?>
                        <button type="button" id="googleFallbackBtn" onclick="showGoogleConfigNotice()" class="btn-xmas-google">
                            <svg class="btn-xmas-google-holly-l" width="16" height="14" viewBox="0 0 28 24" aria-hidden="true">
                                <path d="M13 13 C9 8, 4 9, 2 14 C6 15, 9 16, 13 13 Z" fill="#15803D"/>
                                <path d="M14 12 C17 6, 22 6, 26 11 C22 13, 18 14, 14 12 Z" fill="#166534"/>
                                <circle cx="13" cy="12" r="2.6" fill="#DC2626"/>
                                <circle cx="16" cy="14" r="2.2" fill="#B91C1C"/>
                            </svg>
                            <svg width="17" height="17" viewBox="0 0 18 18" aria-hidden="true">
                                <path fill="#4285F4" d="M17.64 9.2045c0-.6381-.0573-1.2518-.1636-1.8409H9v3.4814h4.8436c-.2086 1.125-.8427 2.0782-1.7959 2.7164v2.2581h2.9087c1.7018-1.5668 2.6836-3.874 2.6836-6.615z"/>
                                <path fill="#34A853" d="M9 18c2.43 0 4.4673-.806 5.9564-2.1805l-2.9087-2.2581c-.8059.54-1.8368.859-3.0477.859-2.344 0-4.3282-1.5831-5.036-3.7104H.9574v2.3318C2.4382 15.9832 5.4818 18 9 18z"/>
                                <path fill="#FBBC05" d="M3.964 10.71c-.18-.54-.2822-1.1168-.2822-1.71s.1023-1.17.2823-1.71V4.9582H.9573A8.9965 8.9965 0 0 0 0 9c0 1.4523.3477 2.8268.9573 4.0418L3.964 10.71z"/>
                                <path fill="#EA4335" d="M9 3.5795c1.3214 0 2.5077.4541 3.4405 1.346l2.5813-2.5814C13.4632.8918 11.4259 0 9 0 5.4818 0 2.4382 2.0168.9573 4.9582L3.964 7.29C4.6718 5.1627 6.6559 3.5795 9 3.5795z"/>
                            </svg>
                            <span>Tiếp tục với Google</span>
                            <svg class="btn-xmas-google-holly-r" width="16" height="14" viewBox="0 0 28 24" aria-hidden="true">
                                <path d="M13 13 C9 8, 4 9, 2 14 C6 15, 9 16, 13 13 Z" fill="#15803D"/>
                                <path d="M14 12 C17 6, 22 6, 26 11 C22 13, 18 14, 14 12 Z" fill="#166534"/>
                                <circle cx="13" cy="12" r="2.6" fill="#DC2626"/>
                                <circle cx="16" cy="14" r="2.2" fill="#B91C1C"/>
                            </svg>
                        </button>
                    <?php endif; ?>
                </div>

                <!-- Link Google Account Inline Box -->
                <div id="googleLinkBox" class="p-2.5 rounded-3 border bg-light mb-2.5 <?= !empty($pendingGoogleLink) ? '' : 'd-none' ?>" style="border-color: var(--xmas-line) !important;">
                    <div class="fw-semibold text-dark mb-1" style="font-size: 12.5px;">Xác minh liên kết tài khoản Google</div>
                    <div class="text-muted mb-2" id="googleLinkHint" style="font-size: 11.5px; line-height: 1.4;">
                        <?= !empty($pendingGoogleLink) ? ('Nhập mật khẩu PolyMee của tài khoản <strong>' . htmlspecialchars((string)($pendingGoogleLink['email'] ?? '')) . '</strong> để hoàn tất liên kết an toàn.') : '' ?>
                    </div>
                    <form id="googleLinkForm" onsubmit="submitGoogleLinkForm(event)" class="d-flex flex-column gap-2">
                        <input type="password" id="googleLinkPassword" class="form-control form-control-sm" placeholder="Nhập mật khẩu PolyMee hiện tại..." required>
                        <div class="d-flex gap-2">
                            <button type="submit" id="googleLinkSubmitBtn" class="btn btn-dark btn-sm rounded-pill px-3 flex-grow-1">Xác minh &amp; Liên kết</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" onclick="document.getElementById('googleLinkBox').classList.add('d-none')">Hủy</button>
                        </div>
                    </form>
                </div>

                <!-- Register Link -->
                <div class="text-center pb-2.5 border-bottom mb-2.5" style="font-size: 12px; border-color: var(--xmas-line) !important;">
                    <span style="color: var(--xmas-ink-muted);">Chưa có tài khoản CTV?</span>
                    <a href="/auth/register" class="fw-bold text-decoration-none ms-1" style="color: var(--xmas-crimson);">Đăng ký tài khoản mới ↗</a>
                </div>

                <!-- Quick Demo Accounts -->
                <div>
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="fw-semibold" style="font-size: 11.5px; color: var(--xmas-ink-2);">
                            Tài khoản trải nghiệm nhanh (5 vai trò)
                        </span>
                        <span class="badge rounded-pill num-tabular" style="font-size: 10px; background: #FEF3C7; color: #B45309; border: 1px solid #FDE68A; font-weight: 600;">Auto Login</span>
                    </div>

                    <div class="demo-account-list">
                        <a href="/auth/quickLogin/3" class="demo-account-pill">
                            <div class="demo-avatar-circle" style="background:#FEE2E2; color:#B91C1C;">PA</div>
                            <div class="flex-grow-1 min-w-0">
                                <div class="fw-bold text-truncate" style="font-size: 12.5px; line-height: 1.2;">Đinh Nguyễn Phương Anh</div>
                                <small class="d-block text-truncate" style="font-size: 11px; color: var(--xmas-ink-muted);">PI03084 • Role: <strong style="color: var(--xmas-ink-2);">CTV Media &amp; Nhiếp Ảnh</strong></small>
                            </div>
                            <i class="bi bi-chevron-right small" style="color: var(--xmas-ink-muted);"></i>
                        </a>

                        <a href="/auth/quickLogin/4" class="demo-account-pill">
                            <div class="demo-avatar-circle" style="background:#DCFCE7; color:#15803D;">ĐM</div>
                            <div class="flex-grow-1 min-w-0">
                                <div class="fw-bold text-truncate" style="font-size: 12.5px; line-height: 1.2;">Lê Đức Mạnh</div>
                                <small class="d-block text-truncate" style="font-size: 11px; color: var(--xmas-ink-muted);">PI03067 • Role: <strong style="color: var(--xmas-ink-2);">Cộng Tác Viên (CTV)</strong></small>
                            </div>
                            <i class="bi bi-chevron-right small" style="color: var(--xmas-ink-muted);"></i>
                        </a>

                        <a href="/auth/quickLogin/2" class="demo-account-pill">
                            <div class="demo-avatar-circle" style="background:#FEF3C7; color:#A16207;">GV</div>
                            <div class="flex-grow-1 min-w-0">
                                <div class="fw-bold text-truncate" style="font-size: 12.5px; line-height: 1.2;">Thầy Phan Hoàng Khải</div>
                                <small class="d-block text-truncate" style="font-size: 11px; color: var(--xmas-ink-muted);">GV0102 • Role: <strong style="color: var(--xmas-ink-2);">Giảng Viên / Ban Tổ Chức</strong></small>
                            </div>
                            <i class="bi bi-chevron-right small" style="color: var(--xmas-ink-muted);"></i>
                        </a>

                        <a href="/auth/quickLogin/13" class="demo-account-pill">
                            <div class="demo-avatar-circle" style="background:#E0F2FE; color:#0369A1;">HC</div>
                            <div class="flex-grow-1 min-w-0">
                                <div class="fw-bold text-truncate" style="font-size: 12.5px; line-height: 1.2;">ThS. Phạm Hồng Sơn</div>
                                <small class="d-block text-truncate" style="font-size: 11px; color: var(--xmas-ink-muted);">HC0001 • Role: <strong style="color: var(--xmas-ink-2);">Cán Bộ Hành Chính (Ký Duyệt &amp; CSVC)</strong></small>
                            </div>
                            <i class="bi bi-chevron-right small" style="color: var(--xmas-ink-muted);"></i>
                        </a>

                        <a href="/auth/quickLogin/8" class="demo-account-pill">
                            <div class="demo-avatar-circle" style="background:#E0F2FE; color:#0369A1;">HC</div>
                            <div class="flex-grow-1 min-w-0">
                                <div class="fw-bold text-truncate" style="font-size: 12.5px; line-height: 1.2;">Lê Đình Tuấn</div>
                                <small class="d-block text-truncate" style="font-size: 11px; color: var(--xmas-ink-muted);">HC0201 • Role: <strong style="color: var(--xmas-ink-2);">Cán Bộ Hành Chính (CSVC &amp; Thiết Bị)</strong></small>
                            </div>
                            <i class="bi bi-chevron-right small" style="color: var(--xmas-ink-muted);"></i>
                        </a>

                        <a href="/auth/quickLogin/1" class="demo-account-pill">
                            <div class="demo-avatar-circle" style="background:#FEE2E2; color:#991B1B;">AD</div>
                            <div class="flex-grow-1 min-w-0">
                                <div class="fw-bold text-truncate" style="font-size: 12.5px; line-height: 1.2;">Quản Trị Viên Hệ Thống</div>
                                <small class="d-block text-truncate" style="font-size: 11px; color: var(--xmas-ink-muted);">ADMIN001 • Role: <strong style="color: var(--xmas-ink-2);">Quản Trị Toàn Hệ Thống</strong></small>
                            </div>
                            <i class="bi bi-chevron-right small" style="color: var(--xmas-ink-muted);"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- Scripts -->
    <script src="/assets/js/christmas_login.js"></script>
    <script>
    function togglePasswordVisibility(fieldId, btn) {
        const field = document.getElementById(fieldId);
        const icon = btn.querySelector('i');
        if (field.type === 'password') {
            field.type = 'text';
            icon.className = 'bi bi-eye-slash-fill';
        } else {
            field.type = 'password';
            icon.className = 'bi bi-eye-fill';
        }
    }

    (function () {
        const form = document.getElementById('loginForm');
        const btn = document.getElementById('loginSubmitBtn');
        if (!form || !btn) return;
        form.addEventListener('submit', function () {
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Đang xác thực...';
        });
    })();

    const POLYMEE_AUTH_CSRF = <?= json_encode($csrfToken ?? '', JSON_UNESCAPED_UNICODE) ?>;
    const POLYMEE_GOOGLE_CLIENT_ID = <?= json_encode($googleClientId ?? '', JSON_UNESCAPED_UNICODE) ?>;

    function showGoogleAuthAlert(message, isWarning) {
        const alertEl = document.getElementById('googleAuthStatusAlert');
        if (!alertEl) return;
        alertEl.className = 'alert py-2 px-3 small mb-2 ' + (isWarning ? 'alert-warning' : 'alert-danger');
        alertEl.textContent = message;
        alertEl.classList.remove('d-none');
    }

    function showGoogleConfigNotice() {
        showGoogleAuthAlert('Chưa cấu hình GOOGLE_CLIENT_ID. Vui lòng thiết lập biến môi trường GOOGLE_CLIENT_ID hoặc file config/google_oauth.local.php.', true);
    }

    async function handleGoogleCredentialResponse(response) {
        const alertEl = document.getElementById('googleAuthStatusAlert');
        if (alertEl) alertEl.classList.add('d-none');
        if (!response || !response.credential) {
            showGoogleAuthAlert('Không nhận được mã xác thực từ Google.', false);
            return;
        }
        try {
            const res = await fetch('/auth/googleCallback', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({
                    credential: response.credential,
                    csrf_token: POLYMEE_AUTH_CSRF
                })
            });
            const data = await res.json();
            if (data.success && data.redirect) {
                window.location.href = data.redirect;
                return;
            }
            if (data.requires_link) {
                const linkBox = document.getElementById('googleLinkBox');
                const hintEl = document.getElementById('googleLinkHint');
                if (hintEl) {
                    hintEl.textContent = `Tìm thấy tài khoản ${data.full_name || ''} (${data.email || ''}). Nhập mật khẩu PolyMee hiện tại để xác minh và liên kết Google an toàn.`;
                }
                if (linkBox) linkBox.classList.remove('d-none');
                return;
            }
            showGoogleAuthAlert(data.message || 'Đăng nhập Google không thành công.', false);
        } catch (e) {
            showGoogleAuthAlert('Lỗi kết nối khi xác thực Google Sign-In.', false);
        }
    }

    async function submitGoogleLinkForm(event) {
        event.preventDefault();
        const pwdInput = document.getElementById('googleLinkPassword');
        const btn = document.getElementById('googleLinkSubmitBtn');
        const password = pwdInput ? pwdInput.value : '';
        if (!password) return;
        if (btn) btn.disabled = true;
        try {
            const res = await fetch('/auth/linkGoogle', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({
                    password: password,
                    csrf_token: POLYMEE_AUTH_CSRF
                })
            });
            const data = await res.json();
            if (data.success && data.redirect) {
                window.location.href = data.redirect;
                return;
            }
            showGoogleAuthAlert(data.message || 'Không thể liên kết tài khoản Google.', false);
        } catch (e) {
            showGoogleAuthAlert('Lỗi kết nối khi liên kết tài khoản Google.', false);
        } finally {
            if (btn) btn.disabled = false;
        }
    }

    function initPolymeeGoogleSignIn() {
        if (!POLYMEE_GOOGLE_CLIENT_ID || typeof google === 'undefined' || !google.accounts || !google.accounts.id) return;
        const container = document.getElementById('googleGisButtonContainer');
        if (!container) return;
        google.accounts.id.initialize({
            client_id: POLYMEE_GOOGLE_CLIENT_ID,
            callback: handleGoogleCredentialResponse,
            auto_select: false,
            cancel_on_tap_outside: true
        });
        const targetWidth = Math.min(400, Math.max(240, container.parentElement ? container.parentElement.clientWidth : 360));
        google.accounts.id.renderButton(container, {
            theme: 'outline',
            size: 'large',
            type: 'standard',
            shape: 'rectangular',
            text: 'continue_with',
            logo_alignment: 'left',
            locale: 'vi',
            width: targetWidth
        });
    }

    window.addEventListener('load', initPolymeeGoogleSignIn);
    </script>
    <?php if (!empty($googleClientId)): ?>
    <script src="https://accounts.google.com/gsi/client" async defer onload="initPolymeeGoogleSignIn()"></script>
    <?php endif; ?>

</body>
</html>
