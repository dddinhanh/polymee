<!DOCTYPE html>
<html lang="vi" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="dark light">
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

    <!-- PolyMee Design-Engineered Stylesheet -->
    <link rel="stylesheet" href="/assets/css/style.css">

    <style>
    :root, [data-bs-theme="light"] {
        color-scheme: light;
        --ux-page: #F5F5F7;
        --ux-surface: #FFFFFF;
        --ux-surface-2: #FAFAFC;
        --ux-surface-3: #E5E5EA;
        --ux-ink: #1D1D1F;
        --ux-ink-2: #48484A;
        --ux-ink-3: #86868B;
        --ux-line: rgba(0, 0, 0, 0.08);
        --ux-line-2: #D1D1D6;
        --ux-accent: #EA580C;
        --ux-accent-hover: #F97316;
        --ux-accent-soft: rgba(234, 88, 12, 0.08);
        --ux-navy-gradient: linear-gradient(180deg, #FFFFFF 0%, #FAFAFC 100%);
        --ease-out: cubic-bezier(0.16, 1, 0.3, 1);
        --ux-spring: cubic-bezier(0.16, 1, 0.3, 1);
    }

    [data-bs-theme="dark"] {
        color-scheme: dark;
        --ux-page: #1C1C1E;
        --ux-surface: #2C2C2E;
        --ux-surface-2: #3A3A3C;
        --ux-surface-3: #48484A;
        --ux-ink: #FFFFFF;
        --ux-ink-2: #EBEBF5;
        --ux-ink-3: #8E8E93;
        --ux-line: rgba(255, 255, 255, 0.12);
        --ux-line-2: rgba(255, 255, 255, 0.2);
        --ux-accent: #EA580C;
        --ux-accent-hover: #F97316;
        --ux-accent-soft: rgba(234, 88, 12, 0.15);
        --ux-navy-gradient: linear-gradient(180deg, #1C1C1E 0%, #2C2C2E 100%);
        --ease-out: cubic-bezier(0.16, 1, 0.3, 1);
        --ux-spring: cubic-bezier(0.16, 1, 0.3, 1);
    }

    html, body {
        height: 100vh;
        max-height: 100vh;
        overflow: hidden;
    }

    body {
        font-family: "Plus Jakarta Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        background-color: #F4F4F6;
        color: var(--ux-ink);
        height: 100vh;
        max-height: 100vh;
        margin: 0;
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }

    .num-tabular {
        font-variant-numeric: tabular-nums;
    }

    /* Split-Screen Layout: Fits Exactly Inside 100vh Without Window Scroll */
    .auth-split-wrapper {
        height: 100vh;
        max-height: 100vh;
        display: flex;
        flex: 1;
        overflow: hidden;
    }

    /* Left Column: Nền màu be ấm (Warm Beige) với không gian 3D */
    .auth-hero-pane {
        flex: 1.1;
        background: #EDE8DD !important;
        border-right: 1px solid rgba(17, 17, 17, 0.08);
        padding: 28px 40px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        height: 100vh;
        max-height: 100vh;
        overflow: hidden;
        position: relative;
        isolation: isolate;
    }

    [data-bs-theme="dark"] .auth-hero-pane {
        background: #18181B !important;
        border-right-color: rgba(255, 255, 255, 0.08);
    }

    .auth-hero-content {
        position: relative;
        z-index: 2;
    }

    /* =========================================================
       AMBIENT MOTION LAYER (60 FPS GPU-Composited)
       ========================================================= */
    .ambient-stage {
        position: absolute;
        inset: 0;
        overflow: hidden;
        pointer-events: none;
        z-index: 0;
    }

    .ambient-gradient-wash {
        position: absolute;
        inset: -15%;
        background:
            radial-gradient(60% 50% at 18% 22%, rgba(234, 88, 12, 0.06) 0%, transparent 70%),
            radial-gradient(50% 45% at 82% 78%, rgba(251, 146, 60, 0.055) 0%, transparent 72%);
        animation: ambientGradientDrift 22s ease-in-out infinite alternate;
        will-change: transform, opacity;
    }

    .ambient-parallax-layer {
        position: absolute;
        inset: 0;
        transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        will-change: transform;
    }

    .ambient-ribbon {
        position: absolute;
        border-radius: 999px;
        background: linear-gradient(90deg, rgba(234, 88, 12, 0) 0%, rgba(234, 88, 12, 0.065) 50%, rgba(251, 146, 60, 0) 100%);
        will-change: transform;
    }

    .ambient-ribbon-1 {
        width: 560px;
        height: 120px;
        top: 8%;
        left: -120px;
        transform: rotate(-14deg);
        animation: ribbonDriftOne 19s ease-in-out infinite alternate;
    }

    .ambient-ribbon-2 {
        width: 480px;
        height: 96px;
        bottom: 14%;
        right: -90px;
        transform: rotate(12deg);
        background: linear-gradient(90deg, rgba(251, 146, 60, 0) 0%, rgba(234, 88, 12, 0.05) 50%, rgba(234, 88, 12, 0) 100%);
        animation: ribbonDriftTwo 24s ease-in-out infinite alternate;
    }

    .ambient-shape {
        position: absolute;
        border-radius: 50%;
        will-change: transform;
    }

    .ambient-shape-1 {
        width: 320px;
        height: 320px;
        top: -90px;
        right: -70px;
        border: 1px solid rgba(234, 88, 12, 0.09);
        background: radial-gradient(circle, rgba(234, 88, 12, 0.035) 0%, transparent 70%);
        animation: shapeFloatSlow 20s ease-in-out infinite alternate;
    }

    .ambient-shape-2 {
        width: 210px;
        height: 210px;
        bottom: 60px;
        left: -60px;
        border: 1px solid rgba(15, 23, 42, 0.05);
        background: radial-gradient(circle, rgba(251, 146, 60, 0.04) 0%, transparent 72%);
        animation: shapeFloatSlow 17s ease-in-out infinite alternate-reverse;
    }

    @keyframes ambientGradientDrift {
        0%   { transform: translate3d(0, 0, 0) scale(1); opacity: 0.9; }
        100% { transform: translate3d(2%, -2%, 0) scale(1.04); opacity: 1; }
    }

    @keyframes ribbonDriftOne {
        0%   { transform: translate3d(-16px, 0, 0) rotate(-14deg); }
        100% { transform: translate3d(28px, 16px, 0) rotate(-11deg); }
    }

    @keyframes ribbonDriftTwo {
        0%   { transform: translate3d(18px, 8px, 0) rotate(12deg); }
        100% { transform: translate3d(-24px, -14px, 0) rotate(15deg); }
    }

    @keyframes shapeFloatSlow {
        0%   { transform: translate3d(0, 0, 0); }
        100% { transform: translate3d(14px, -16px, 0); }
    }

    /* =========================================================
       ANIMATED EVENT TIMELINE (LEFT HERO)
       ========================================================= */
    .event-timeline-box {
        position: relative;
        z-index: 2;
        max-width: 540px;
        padding: 14px 16px 12px;
        border-radius: 16px;
        background: #FFFFFF;
        border: 1px solid rgba(15, 23, 42, 0.08);
    }

    [data-bs-theme="dark"] .event-timeline-box {
        background: rgba(39, 39, 42, 0.72);
        border-color: rgba(255, 255, 255, 0.09);
    }

    .timeline-header-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 14px;
        font-size: 11.5px;
        color: var(--ux-ink-3);
        font-weight: 600;
    }

    .timeline-track-wrap {
        position: relative;
        padding-top: 10px;
    }

    .timeline-track-bg {
        position: absolute;
        top: 15px;
        left: 24px;
        right: 24px;
        height: 2px;
        background: rgba(234, 88, 12, 0.14);
        border-radius: 2px;
    }

    .timeline-track-progress {
        position: absolute;
        top: 15px;
        left: 24px;
        right: 24px;
        height: 2px;
        background: #EA580C;
        border-radius: 2px;
        transform-origin: left center;
        transform: scaleX(0);
        animation: timelineDraw 750ms cubic-bezier(0.16, 1, 0.3, 1) 120ms forwards;
    }

    @keyframes timelineDraw {
        to { transform: scaleX(1); }
    }

    .timeline-steps-grid {
        position: relative;
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 8px;
    }

    .timeline-step-item {
        position: relative;
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        opacity: 0;
        transform: translate3d(0, 10px, 0);
        animation: timelineNodeEnter 620ms cubic-bezier(0.16, 1, 0.3, 1) var(--stagger, 120ms) forwards;
    }

    @keyframes timelineNodeEnter {
        to {
            opacity: 1;
            transform: translate3d(0, 0, 0);
        }
    }

    .timeline-dot {
        width: 11px;
        height: 11px;
        border-radius: 50%;
        background: #FFFFFF;
        border: 2.5px solid #EA580C;
        margin-bottom: 10px;
        position: relative;
        z-index: 2;
        transition: transform 200ms cubic-bezier(0.16, 1, 0.3, 1), background-color 200ms ease;
    }

    .timeline-card {
        width: 100%;
        padding: 8px 6px;
        border-radius: 10px;
        background: #FFFFFF;
        border: 1px solid rgba(15, 23, 42, 0.08);
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);
        cursor: default;
        position: relative;
        animation: cardFloat var(--float-dur, 7.5s) ease-in-out var(--float-delay, 0s) infinite alternate;
        transition: transform 220ms cubic-bezier(0.16, 1, 0.3, 1), border-color 220ms ease, box-shadow 220ms ease;
        will-change: transform;
    }

    [data-bs-theme="dark"] .timeline-card {
        background: #27272A;
        border-color: rgba(255, 255, 255, 0.1);
    }

    @keyframes cardFloat {
        0%   { transform: translate3d(0, 0, 0); }
        100% { transform: translate3d(0, -4px, 0); }
    }

    .timeline-step-item:hover .timeline-dot {
        background: #EA580C;
        transform: scale(1.2);
    }

    .timeline-step-item:hover .timeline-card {
        animation-play-state: paused;
        transform: translate3d(0, -4px, 0);
        border-color: rgba(234, 88, 12, 0.35);
        box-shadow: 0 6px 14px rgba(15, 23, 42, 0.07);
    }

    .timeline-card-title {
        font-size: 11.5px;
        font-weight: 700;
        color: var(--ux-ink);
        line-height: 1.25;
    }

    .timeline-card-time {
        font-size: 10px;
        color: var(--ux-ink-3);
        font-variant-numeric: tabular-nums;
        margin-top: 2px;
    }

    .timeline-tooltip {
        position: absolute;
        bottom: calc(100% + 8px);
        left: 50%;
        transform: translate3d(-50%, 4px, 0);
        width: 175px;
        padding: 8px 10px;
        border-radius: 10px;
        background: #0F172A;
        color: #F8FAFC;
        font-size: 11px;
        line-height: 1.4;
        text-align: left;
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.18);
        opacity: 0;
        pointer-events: none;
        z-index: 20;
        transition: opacity 180ms ease, transform 180ms cubic-bezier(0.16, 1, 0.3, 1);
    }

    .timeline-step-item:first-child .timeline-tooltip {
        left: 0;
        transform: translate3d(0, 4px, 0);
    }
    .timeline-step-item:last-child .timeline-tooltip {
        left: auto;
        right: 0;
        transform: translate3d(0, 4px, 0);
    }

    .timeline-step-item:hover .timeline-tooltip,
    .timeline-step-item:focus-within .timeline-tooltip {
        opacity: 1;
        transform: translate3d(-50%, 0, 0);
    }
    .timeline-step-item:first-child:hover .timeline-tooltip,
    .timeline-step-item:first-child:focus-within .timeline-tooltip,
    .timeline-step-item:last-child:hover .timeline-tooltip,
    .timeline-step-item:last-child:focus-within .timeline-tooltip {
        transform: translate3d(0, 0, 0);
    }

    .auth-form-pane {
        flex: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px 24px;
        background: #FFFFFF;
        height: 100vh;
        max-height: 100vh;
        overflow-y: auto;
        position: relative;
        z-index: 3;
    }

    @media (max-width: 992px) {
        html, body, .auth-split-wrapper, .auth-form-pane {
            height: auto;
            max-height: none;
            overflow: auto;
        }
        .auth-hero-pane {
            display: none;
        }
        .auth-form-pane {
            padding: 30px 16px;
        }
    }

    .login-glass-card {
        width: 100%;
        max-width: 440px;
        background: #FFFFFF;
        border: 1px solid rgba(0, 0, 0, 0.08);
        border-radius: 20px;
        padding: 24px 26px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        position: relative;
        opacity: 0;
        transform: translate3d(0, 12px, 0);
        animation: cardEntrance 680ms cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    @keyframes cardEntrance {
        to {
            opacity: 1;
            transform: translate3d(0, 0, 0);
        }
    }

    @keyframes alertSlideIn {
        from {
            opacity: 0;
            transform: translate3d(0, -6px, 0);
        }
        to {
            opacity: 1;
            transform: translate3d(0, 0, 0);
        }
    }

    .auth-alert-animated {
        animation: alertSlideIn 260ms cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    [data-bs-theme="dark"] .login-glass-card {
        background: #2C2C2E;
        border-color: rgba(255, 255, 255, 0.12);
        box-shadow: 0 20px 50px rgba(0, 0, 0, 0.4);
    }

    .feature-pill {
        display: flex;
        align-items: flex-start;
        gap: 14px;
        padding: 12px 16px;
        border-radius: 14px;
        background: #FFFFFF;
        border: 1px solid rgba(0, 0, 0, 0.06);
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
        transition: transform 200ms var(--ux-spring), border-color 200ms ease, box-shadow 200ms ease, background-color 200ms ease;
    }

    .feature-pill:hover {
        background: #FFFFFF;
        transform: translateY(-1px);
        border-color: rgba(0, 0, 0, 0.14);
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    }

    .feature-icon-box {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        display: grid;
        place-items: center;
        flex: none;
        font-size: 15px;
    }

    .demo-account-list {
        max-height: 195px;
        overflow-y: auto;
        padding: 8px 6px;
        box-sizing: border-box;
        scroll-padding-top: 8px;
    }

    .demo-account-pill {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 7px 10px;
        border-radius: 12px;
        background: #F4F4F6;
        border: 1.5px solid rgba(0, 0, 0, 0.06);
        text-decoration: none;
        color: var(--ux-ink);
        box-sizing: border-box;
        transition: border-color 180ms ease, background-color 180ms ease, box-shadow 180ms ease;
        margin: 1px 0;
    }

    .demo-account-pill:hover {
        background: #FFFFFF;
        border-color: rgba(0, 0, 0, 0.18);
        color: var(--ux-ink) !important;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
    }

    .demo-account-pill:hover .fw-bold {
        color: var(--ux-accent) !important;
    }

    .demo-account-pill:hover small {
        color: var(--ux-ink-3) !important;
    }

    .demo-account-pill:hover small strong {
        color: var(--ux-ink) !important;
    }

    .demo-account-pill:hover i {
        color: var(--ux-accent) !important;
        transform: translateX(2px);
    }

    [data-bs-theme="dark"] .demo-account-pill {
        background: #3A3A3C;
        border-color: rgba(255, 255, 255, 0.08);
        color: #F5F5F7 !important;
    }

    [data-bs-theme="dark"] .demo-account-pill:hover {
        background: #2C2C2E;
        border-color: var(--ux-accent);
        color: #FFFFFF !important;
    }

    .demo-account-pill:active {
        transform: scale(0.98);
    }

    .avatar-circle {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        display: grid;
        place-items: center;
        font-weight: 800;
        font-size: 10.5px;
        line-height: 1;
        flex: none;
    }

    .form-control {
        border-radius: 12px;
        padding: 11px 14px;
        background-color: var(--ux-surface-2);
        border: 1px solid var(--ux-line);
        color: var(--ux-ink);
        font-size: 13.5px;
        transition: border-color 200ms ease, background-color 200ms ease, box-shadow 200ms ease;
    }

    .form-control:focus {
        background-color: var(--ux-surface);
        border-color: var(--ux-accent);
        color: var(--ux-ink);
        box-shadow: 0 0 0 3px rgba(234, 88, 12, 0.14);
    }

    .btn-login-submit {
        transition: background-color 200ms ease, transform 200ms cubic-bezier(0.16, 1, 0.3, 1), box-shadow 200ms ease;
    }
    .btn-login-submit:hover:not(:disabled) {
        transform: translateY(-1px);
    }
    .btn-login-submit:active:not(:disabled) {
        transform: translateY(0) scale(0.99);
    }
    .btn-login-submit:disabled {
        opacity: 0.78;
        cursor: wait;
    }

    @media (prefers-reduced-motion: reduce) {
        .ambient-gradient-wash,
        .ambient-ribbon,
        .ambient-shape,
        .timeline-track-progress,
        .timeline-step-item,
        .timeline-card,
        .login-glass-card,
        .auth-alert-animated {
            animation: none !important;
            opacity: 1 !important;
            transform: none !important;
        }
        .timeline-track-progress {
            transform: scaleX(1) !important;
        }
        .ambient-parallax-layer,
        .timeline-card,
        .timeline-dot,
        .timeline-tooltip,
        .form-control,
        .btn-login-submit,
        .feature-pill,
        .demo-account-pill {
            transition-duration: 0.01ms !important;
        }
    }

    .input-group-text {
        background-color: var(--ux-surface-2);
        border: 1px solid var(--ux-line);
        color: var(--ux-ink-3);
        border-radius: 12px 0 0 12px;
    }

    .brand-glass-badge {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        background: rgba(255, 255, 255, 0.95);
        padding: 8px 16px;
        border-radius: 14px;
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.2);
    }
    </style>
</head>
<body>

    <div class="auth-split-wrapper">

        <!-- Left Column: Hero Identity Showcase -->
        <div class="auth-hero-pane" id="authHeroPane">
            <!-- Background Ambient Motion Layer -->
            <div class="ambient-stage" aria-hidden="true">
                <div class="ambient-gradient-wash"></div>
                <div class="ambient-parallax-layer" id="ambientParallaxLayer">
                    <div class="ambient-ribbon ambient-ribbon-1"></div>
                    <div class="ambient-ribbon ambient-ribbon-2"></div>
                    <div class="ambient-shape ambient-shape-1"></div>
                    <div class="ambient-shape ambient-shape-2"></div>
                </div>
            </div>

            <div class="auth-hero-content">
                <!-- School Brand & Identity -->
                <div class="d-flex align-items-center justify-content-between mb-4">
                    <div class="d-flex align-items-center gap-3">
                        <div class="d-inline-flex align-items-center justify-content-center p-1 rounded-3" style="height: 44px; border: none !important; box-shadow: none !important; background: transparent;">
                            <img src="/assets/images/fpt_polytechnic_logo.png" alt="FPT Polytechnic" style="height: 28px; width: auto; object-fit: contain;">
                        </div>
                        <div class="vr" style="height: 26px; opacity: 0.3; background-color: var(--ux-line-2);"></div>
                        <span class="fw-bold fs-4 tracking-tight" style="color: var(--ux-ink);">Poly<strong style="color: var(--ux-accent);">Mee</strong></span>
                    </div>
                    <span class="badge rounded-pill" style="background: rgba(15, 23, 42, 0.05); color: var(--ux-ink-2); border: 1px solid rgba(15, 23, 42, 0.08); font-size: 11px; font-weight: 500; padding: 6px 12px;">
                        FPT Polytechnic • Đồng Nai
                    </span>
                </div>

                <!-- Hero Headline Only -->
                <h1 class="display-6 fw-bold mb-3" style="letter-spacing: -0.025em; line-height: 1.18; max-width: 560px;">
                    Nền Tảng Điều Phối Sự Kiện & <span style="color: var(--ux-accent);">Nghiệm Thu Thù Lao CTV</span>
                </h1>

                <!-- Interactive 3D Sculptural Stage -->
                <div class="position-relative w-100 flex-grow-1 d-flex align-items-center justify-content-center my-2" style="min-height: 360px;">
                    <canvas id="polymee3dHeroCanvas" aria-label="Mô hình 3D không gian sự kiện PolyMee" style="width: 100%; height: 400px; max-width: 560px; cursor: grab; touch-action: none;"></canvas>
                </div>
            </div>

            <!-- Footer Ticker -->
            <div class="auth-hero-content pt-3 border-top d-flex align-items-center justify-content-between" style="border-color: var(--ux-line) !important; font-size: 12px; color: var(--ux-ink-3);">
                <div class="d-flex align-items-center gap-3">
                    <span class="d-flex align-items-center gap-1.5"><span class="rounded-circle d-inline-block" style="width: 7px; height: 7px; background: #10B981;"></span> Hệ Thống Hoạt Động 100%</span>
                    <span>•</span>
                    <span>Bản Quyền © 2026 FPT Polytechnic</span>
                </div>
                <span class="num-tabular font-monospace">Fall 2026 • WEB212</span>
            </div>
        </div>

        <!-- Right Column: Login Card & 1-Click Demo -->
        <div class="auth-form-pane">
            <div class="login-glass-card">

                <!-- Header on Mobile / Card Header -->
                <div class="d-flex align-items-center justify-content-between mb-4">
                    <div class="d-flex align-items-center gap-3">
                        <div class="d-inline-flex align-items-center justify-content-center p-1 rounded-3" style="height: 40px; border: none !important; box-shadow: none !important; background: transparent;">
                            <img src="/assets/images/fpt_polytechnic_logo.png" alt="FPT Polytechnic" style="height: 26px; width: auto; object-fit: contain;">
                        </div>
                        <div class="vr" style="height: 24px; opacity: 0.25;"></div>
                        <div>
                            <h4 class="fw-bold mb-0" style="color: var(--ux-ink); font-size: 19px;">Đăng Nhập PolyMee</h4>
                            <p class="small mb-0" style="color: var(--ux-ink-3); font-size: 11.5px;">Cổng điều phối sự kiện FPT Polytechnic</p>
                        </div>
                    </div>

                </div>

                <!-- Flash Notification -->
                <?php if (isset($_GET['deleted'])): ?>
                <div class="alert alert-info auth-alert-animated py-2.5 px-3 small rounded-3 d-flex align-items-center justify-content-between mb-3" role="alert">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-info-circle-fill"></i>
                        <span>Tài khoản của bạn đã được xóa thành công khỏi hệ thống PolyMee.</span>
                    </div>
                    <button type="button" class="btn-close btn-close-sm" onclick="this.parentElement.remove()"></button>
                </div>
                <?php endif; ?>
                <?php if (!empty($flash)): ?>
                <div class="alert <?= $flash['type'] === 'success' ? 'alert-success' : ($flash['type'] === 'info' ? 'alert-info' : 'alert-danger') ?> auth-alert-animated py-2.5 px-3 small rounded-3 d-flex align-items-center justify-content-between mb-3" role="alert">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi <?= $flash['type'] === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' ?>"></i>
                        <span><?= $flash['message'] ?></span>
                    </div>
                    <button type="button" class="btn-close btn-close-sm" onclick="this.parentElement.remove()"></button>
                </div>
                <?php endif; ?>

                <!-- Form Đăng Nhập Chính -->
                <form action="/auth/login" method="POST" id="loginForm" class="mb-3">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">

                    <div class="mb-3">
                        <label class="form-label fw-bold small" style="color: var(--ux-ink);">Email FPT hoặc Mã Sinh Viên (MSSV)</label>
                        <div class="input-group">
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

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label fw-bold small mb-0" style="color: var(--ux-ink);">Mật Khẩu</label>
                            <span class="small num-tabular" style="font-size: 11px; color: var(--ux-ink-3);">Mặc định: <strong>123456</strong></span>
                        </div>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-shield-lock-fill"></i></span>
                            <input 
                                type="password" 
                                name="password" 
                                id="loginPassword" 
                                class="form-control" 
                                placeholder="Nhập mật khẩu..." 
                                required
                            >
                            <button class="btn btn-outline-secondary border" type="button" onclick="togglePasswordVisibility('loginPassword', this)">
                                <i class="bi bi-eye-fill"></i>
                            </button>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-3" style="font-size: 12px;">
                        <div class="form-check mb-0">
                            <input class="form-check-input" type="checkbox" id="rememberMe" checked>
                            <label class="form-check-label" for="rememberMe" style="color: var(--ux-ink-3);">Ghi nhớ đăng nhập</label>
                        </div>
                        <a href="javascript:void(0)" onclick="alert('Vui lòng liên hệ Phòng CTSV FPT Polytechnic để cấp lại mật khẩu.')" class="text-decoration-none fw-semibold" style="color: var(--ux-accent);">Quên mật khẩu?</a>
                    </div>

                    <button type="submit" id="loginSubmitBtn" class="btn-fpt-primary btn-login-submit w-100 py-2.5">
                        <i class="bi bi-box-arrow-in-right me-1.5"></i> Đăng Nhập Vào Hệ Thống
                    </button>
                </form>

                <!-- Ngăn cách "hoặc" + Tiếp tục với Google (Apple-style tối giản, chuẩn Google Branding) -->
                <div class="d-flex align-items-center gap-2.5 my-3" aria-hidden="true">
                    <div class="flex-grow-1" style="height: 1px; background: var(--ux-line);"></div>
                    <span style="font-size: 12px; color: var(--ux-ink-3); font-weight: 500;">hoặc</span>
                    <div class="flex-grow-1" style="height: 1px; background: var(--ux-line);"></div>
                </div>

                <div id="googleAuthStatusAlert" class="alert alert-danger py-2 px-3 small mb-2.5 d-none" role="alert" style="font-size: 12.5px; border-radius: 10px;"></div>

                <div id="googleSignInWrapper" class="mb-3">
                    <?php if (!empty($googleClientId)): ?>
                        <div id="googleGisButtonContainer" class="d-flex justify-content-center w-100" style="min-height: 42px;"></div>
                    <?php else: ?>
                        <button type="button" id="googleFallbackBtn" onclick="showGoogleConfigNotice()" class="w-100 d-flex align-items-center justify-content-center gap-2.5 bg-white" style="height: 42px; border: 1px solid #DADCE0; border-radius: 8px; color: #3C4043; font-size: 14px; font-weight: 500; cursor: pointer; transition: background-color 150ms ease, border-color 150ms ease;">
                            <svg width="18" height="18" viewBox="0 0 18 18" aria-hidden="true">
                                <path fill="#4285F4" d="M17.64 9.2045c0-.6381-.0573-1.2518-.1636-1.8409H9v3.4814h4.8436c-.2086 1.125-.8427 2.0782-1.7959 2.7164v2.2581h2.9087c1.7018-1.5668 2.6836-3.874 2.6836-6.615z"/>
                                <path fill="#34A853" d="M9 18c2.43 0 4.4673-.806 5.9564-2.1805l-2.9087-2.2581c-.8059.54-1.8368.859-3.0477.859-2.344 0-4.3282-1.5831-5.036-3.7104H.9574v2.3318C2.4382 15.9832 5.4818 18 9 18z"/>
                                <path fill="#FBBC05" d="M3.964 10.71c-.18-.54-.2822-1.1168-.2822-1.71s.1023-1.17.2823-1.71V4.9582H.9573A8.9965 8.9965 0 0 0 0 9c0 1.4523.3477 2.8268.9573 4.0418L3.964 10.71z"/>
                                <path fill="#EA4335" d="M9 3.5795c1.3214 0 2.5077.4541 3.4405 1.346l2.5813-2.5814C13.4632.8918 11.4259 0 9 0 5.4818 0 2.4382 2.0168.9573 4.9582L3.964 7.29C4.6718 5.1627 6.6559 3.5795 9 3.5795z"/>
                            </svg>
                            <span>Tiếp tục với Google</span>
                        </button>
                    <?php endif; ?>
                </div>

                <!-- Xác minh liên kết tài khoản Google với tài khoản PolyMee có sẵn -->
                <div id="googleLinkBox" class="p-3 rounded-3 border bg-light mb-3 <?= !empty($pendingGoogleLink) ? '' : 'd-none' ?>" style="border-color: var(--ux-line) !important;">
                    <div class="fw-semibold text-dark mb-1" style="font-size: 13px;">Xác minh liên kết tài khoản Google</div>
                    <div class="text-muted mb-2.5" id="googleLinkHint" style="font-size: 12px; line-height: 1.45;">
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

                <div class="text-center pb-2.5 border-bottom mb-3" style="font-size: 12.5px; border-color: var(--ux-line) !important;">
                    <span style="color: var(--ux-ink-3);">Chưa có tài khoản CTV?</span>
                    <a href="/auth/register" class="fw-bold text-decoration-none ms-1" style="color: var(--ux-accent);">Đăng ký tài khoản mới ↗</a>
                </div>

                <!-- 1-Click Demo Accounts (Dành cho Giảng viên / Hội đồng chấm thi) -->
                <div>
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="fw-semibold" style="font-size: 11px; color: var(--ux-ink-3);">
                            Tài khoản trải nghiệm nhanh (5 vai trò)
                        </span>
                        <span class="badge num-tabular" style="font-size: 9.5px; background: rgba(245, 158, 11, 0.12); color: #F59E0B; border: 1px solid rgba(245, 158, 11, 0.25);">Auto Login</span>
                    </div>

                    <div class="demo-account-list d-flex flex-column gap-2">
                        <a href="/auth/quickLogin/3" class="demo-account-pill">
                            <div class="avatar-circle bg-primary-subtle text-primary">PA</div>
                            <div class="flex-grow-1">
                                <div class="fw-bold small lh-1">Đinh Nguyễn Phương Anh</div>
                                <small style="font-size: 11px; color: var(--ux-ink-3);">PI03084 • Role: <strong style="color: var(--ux-ink-2);">CTV Media &amp; Nhiếp Ảnh</strong></small>
                            </div>
                            <i class="bi bi-chevron-right small" style="color: var(--ux-ink-3);"></i>
                        </a>

                        <a href="/auth/quickLogin/4" class="demo-account-pill">
                            <div class="avatar-circle bg-emerald-subtle text-success">ĐM</div>
                            <div class="flex-grow-1">
                                <div class="fw-bold small lh-1">Lê Đức Mạnh</div>
                                <small style="font-size: 11px; color: var(--ux-ink-3);">PI03067 • Role: <strong style="color: var(--ux-ink-2);">Cộng Tác Viên (CTV)</strong></small>
                            </div>
                            <i class="bi bi-chevron-right small" style="color: var(--ux-ink-3);"></i>
                        </a>

                        <a href="/auth/quickLogin/2" class="demo-account-pill">
                            <div class="avatar-circle bg-warning-subtle text-warning-emphasis">GV</div>
                            <div class="flex-grow-1">
                                <div class="fw-bold small lh-1">Thầy Phan Hoàng Khải</div>
                                <small style="font-size: 11px; color: var(--ux-ink-3);">GV0102 • Role: <strong style="color: var(--ux-ink-2);">Giảng Viên / Ban Tổ Chức</strong></small>
                            </div>
                            <i class="bi bi-chevron-right small" style="color: var(--ux-ink-3);"></i>
                        </a>

                        <a href="/auth/quickLogin/13" class="demo-account-pill">
                            <div class="avatar-circle bg-info-subtle text-info-emphasis">HC</div>
                            <div class="flex-grow-1">
                                <div class="fw-bold small lh-1">ThS. Phạm Hồng Sơn</div>
                                <small style="font-size: 11px; color: var(--ux-ink-3);">HC0001 • Role: <strong style="color: var(--ux-ink-2);">Cán Bộ Hành Chính (Ký Duyệt &amp; CSVC)</strong></small>
                            </div>
                            <i class="bi bi-chevron-right small" style="color: var(--ux-ink-3);"></i>
                        </a>

                        <a href="/auth/quickLogin/8" class="demo-account-pill">
                            <div class="avatar-circle bg-info-subtle text-info-emphasis">HC</div>
                            <div class="flex-grow-1">
                                <div class="fw-bold small lh-1">Lê Đình Tuấn</div>
                                <small style="font-size: 11px; color: var(--ux-ink-3);">HC0201 • Role: <strong style="color: var(--ux-ink-2);">Cán Bộ Hành Chính (CSVC &amp; Thiết Bị)</strong></small>
                            </div>
                            <i class="bi bi-chevron-right small" style="color: var(--ux-ink-3);"></i>
                        </a>

                        <a href="/auth/quickLogin/1" class="demo-account-pill">
                            <div class="avatar-circle bg-danger-subtle text-danger">AD</div>
                            <div class="flex-grow-1">
                                <div class="fw-bold small lh-1">Quản Trị Viên Hệ Thống</div>
                                <small style="font-size: 11px; color: var(--ux-ink-3);">ADMIN001 • Role: <strong style="color: var(--ux-ink-2);">Quản Trị Toàn Hệ Thống</strong></small>
                            </div>
                            <i class="bi bi-chevron-right small" style="color: var(--ux-ink-3);"></i>
                        </a>
                    </div>
                </div>

            </div>
        </div>

    </div>

    <!-- Scripts -->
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

    function initAuthTheme() {
        const saved = localStorage.getItem('polymee_theme') || 'light';
        setAuthTheme(saved);
    }

    function setAuthTheme(theme) {
        const root = document.documentElement;
        root.setAttribute('data-bs-theme', theme);
        if (theme === 'dark') {
            root.classList.add('dark');
            document.querySelectorAll('.dark-icon').forEach(i => i.classList.remove('d-none'));
            document.querySelectorAll('.light-icon').forEach(i => i.classList.add('d-none'));
        } else {
            root.classList.remove('dark');
            document.querySelectorAll('.dark-icon').forEach(i => i.classList.add('d-none'));
            document.querySelectorAll('.light-icon').forEach(i => i.classList.remove('d-none'));
        }
        localStorage.setItem('polymee_theme', theme);
    }

    function toggleAuthTheme() {
        const isDark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
        setAuthTheme(isDark ? 'light' : 'dark');
    }

    initAuthTheme();

    // Subtle Desktop Mouse Parallax for Ambient Background
    (function () {
        const hero = document.getElementById('authHeroPane');
        const layer = document.getElementById('ambientParallaxLayer');
        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (!hero || !layer || reduced) return;

        let rafId = null;
        let targetX = 0, targetY = 0;

        hero.addEventListener('mousemove', function (e) {
            if (window.innerWidth <= 992) return;
            const rect = hero.getBoundingClientRect();
            const nx = (e.clientX - rect.left) / rect.width - 0.5;
            const ny = (e.clientY - rect.top) / rect.height - 0.5;
            targetX = nx * -16;
            targetY = ny * -12;
            if (!rafId) {
                rafId = requestAnimationFrame(function () {
                    layer.style.transform = 'translate3d(' + targetX.toFixed(1) + 'px, ' + targetY.toFixed(1) + 'px, 0)';
                    rafId = null;
                });
            }
        }, { passive: true });

        hero.addEventListener('mouseleave', function () {
            layer.style.transform = 'translate3d(0, 0, 0)';
        });
    })();

    // Login Form Loading Micro-interaction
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
        alertEl.className = 'alert py-2 px-3 small mb-2.5 ' + (isWarning ? 'alert-warning' : 'alert-danger');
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

    // Interactive 3D Sculptural Stage (Self-contained 60fps 3D Engine)
    (function () {
        const canvas = document.getElementById('polymee3dHeroCanvas');
        if (!canvas) return;
        const ctx = canvas.getContext('2d');
        if (!ctx) return;

        const reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        let width = 560, height = 400, dpr = Math.min(window.devicePixelRatio || 1, 2);

        function resizeCanvas() {
            const rect = canvas.getBoundingClientRect();
            width = Math.max(300, rect.width || 560);
            height = Math.max(280, rect.height || 400);
            canvas.width = Math.round(width * dpr);
            canvas.height = Math.round(height * dpr);
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        }
        resizeCanvas();
        window.addEventListener('resize', resizeCanvas);

        function makeBox(cx, cy, cz, sx, sy, sz, baseColor, rx = 0, ry = 0, rz = 0) {
            const hx = sx / 2, hy = sy / 2, hz = sz / 2;
            const rawVerts = [
                [-hx, -hy, -hz], [hx, -hy, -hz], [hx, hy, -hz], [-hx, hy, -hz],
                [-hx, -hy, hz], [hx, -hy, hz], [hx, hy, hz], [-hx, hy, hz]
            ];
            const verts = rawVerts.map(v => {
                let [x, y, z] = v;
                if (rx) { const c = Math.cos(rx), s = Math.sin(rx); [y, z] = [y * c - z * s, y * s + z * c]; }
                if (ry) { const c = Math.cos(ry), s = Math.sin(ry); [x, z] = [x * c + z * s, -x * s + z * c]; }
                if (rz) { const c = Math.cos(rz), s = Math.sin(rz); [x, y] = [x * c - y * s, x * s + y * c]; }
                return [x + cx, y + cy, z + cz];
            });
            const faces = [
                [0, 1, 2, 3], [5, 4, 7, 6], [4, 0, 3, 7],
                [1, 5, 6, 2], [3, 2, 6, 7], [4, 5, 1, 0]
            ];
            return faces.map(idx => ({ pts: idx.map(i => verts[i]), color: baseColor }));
        }

        function shadeRgb(rgb, factor) {
            const r = Math.max(0, Math.min(255, Math.round(rgb[0] * factor)));
            const g = Math.max(0, Math.min(255, Math.round(rgb[1] * factor)));
            const b = Math.max(0, Math.min(255, Math.round(rgb[2] * factor)));
            return `rgb(${r}, ${g}, ${b})`;
        }

        let rotY = 0.65, rotX = 0.42;
        let targetRotY = 0.65, targetRotX = 0.42;
        let dragging = false, lastX = 0, lastY = 0, t = 0;

        canvas.addEventListener('pointerdown', e => {
            dragging = true;
            lastX = e.clientX;
            lastY = e.clientY;
            canvas.style.cursor = 'grabbing';
        });
        window.addEventListener('pointerup', () => {
            dragging = false;
            canvas.style.cursor = 'grab';
        });
        window.addEventListener('pointermove', e => {
            if (dragging) {
                const dx = e.clientX - lastX;
                const dy = e.clientY - lastY;
                lastX = e.clientX;
                lastY = e.clientY;
                targetRotY += dx * 0.008;
                targetRotX = Math.max(0.18, Math.min(0.85, targetRotX + dy * 0.006));
            }
        });

        function project(p) {
            let [x, y, z] = p;
            const cy = Math.cos(rotY), sy = Math.sin(rotY);
            [x, z] = [x * cy + z * sy, -x * sy + z * cy];
            const cx = Math.cos(rotX), sx = Math.sin(rotX);
            [y, z] = [y * cx - z * sx, y * sx + z * cx];
            const dist = 560;
            const scale = dist / (dist + z);
            return {
                x: width / 2 + x * scale,
                y: height / 2 + y * scale + 12,
                z: z,
                world: [x, y, z]
            };
        }

        function drawFrame() {
            ctx.clearRect(0, 0, width, height);
            if (!reduced) {
                t += 0.018;
                if (!dragging) targetRotY += 0.0032;
            }
            rotY += (targetRotY - rotY) * 0.1;
            rotX += (targetRotX - rotX) * 0.1;

            // Soft ground shadow
            const shadowGrad = ctx.createRadialGradient(width / 2, height / 2 + 108, 12, width / 2, height / 2 + 108, 165);
            shadowGrad.addColorStop(0, 'rgba(17, 17, 17, 0.14)');
            shadowGrad.addColorStop(1, 'rgba(17, 17, 17, 0)');
            ctx.fillStyle = shadowGrad;
            ctx.beginPath();
            ctx.ellipse(width / 2, height / 2 + 108, 165, 42, 0, 0, Math.PI * 2);
            ctx.fill();

            // Orbital ring
            ctx.save();
            ctx.strokeStyle = 'rgba(234, 88, 12, 0.22)';
            ctx.lineWidth = 1.5;
            ctx.beginPath();
            for (let i = 0; i <= 64; i++) {
                const a = (i / 64) * Math.PI * 2;
                const pt = project([Math.cos(a) * 145, -18 + Math.sin(a * 2 + t) * 4, Math.sin(a) * 145]);
                if (i === 0) ctx.moveTo(pt.x, pt.y);
                else ctx.lineTo(pt.x, pt.y);
            }
            ctx.stroke();
            ctx.restore();

            const hoverY = Math.sin(t * 1.4) * 8;
            const allFaces = [
                // Base architectural ceramic plinth
                ...makeBox(0, 62, 0, 178, 18, 178, [244, 242, 238]),
                ...makeBox(0, 42, 0, 128, 22, 128, [255, 255, 255]),
                // Central floating FPT Orange sculptural prism
                ...makeBox(0, -14 + hoverY, 0, 64, 64, 64, [234, 88, 12], 0.22, t * 0.45, 0.15),
                // Orbiting Obsidian & Warm Ceramic event session cubes
                ...makeBox(Math.cos(t * 0.8) * 108, -22 + Math.sin(t * 1.6) * 7, Math.sin(t * 0.8) * 108, 28, 28, 28, [24, 24, 27], t * 0.5, t * 0.7, 0),
                ...makeBox(Math.cos(t * 0.8 + 2.1) * 108, -8 + Math.cos(t * 1.3) * 7, Math.sin(t * 0.8 + 2.1) * 108, 24, 34, 14, [255, 255, 255], 0.2, t * 0.9, 0.1),
                ...makeBox(Math.cos(t * 0.8 + 4.2) * 108, -32 + Math.sin(t * 1.2) * 6, Math.sin(t * 0.8 + 4.2) * 108, 22, 22, 22, [249, 115, 22], 0.3, -t * 0.6, 0.2)
            ];

            const lightDir = [0.45, -0.75, -0.48];
            const renderable = allFaces.map(f => {
                const proj = f.pts.map(project);
                const ax = proj[1].world[0] - proj[0].world[0];
                const ay = proj[1].world[1] - proj[0].world[1];
                const az = proj[1].world[2] - proj[0].world[2];
                const bx = proj[2].world[0] - proj[0].world[0];
                const by = proj[2].world[1] - proj[0].world[1];
                const bz = proj[2].world[2] - proj[0].world[2];
                const nx = ay * bz - az * by;
                const ny = az * bx - ax * bz;
                const nz = ax * by - ay * bx;
                const len = Math.hypot(nx, ny, nz) || 1;
                const dot = (nx / len) * lightDir[0] + (ny / len) * lightDir[1] + (nz / len) * lightDir[2];
                const shade = 0.68 + Math.max(0, dot) * 0.38;
                const avgZ = proj.reduce((s, p) => s + p.z, 0) / proj.length;
                return { proj, nz, shade, avgZ, color: f.color };
            }).filter(f => f.nz < 0).sort((a, b) => b.avgZ - a.avgZ);

            for (const f of renderable) {
                ctx.beginPath();
                ctx.moveTo(f.proj[0].x, f.proj[0].y);
                for (let i = 1; i < f.proj.length; i++) ctx.lineTo(f.proj[i].x, f.proj[i].y);
                ctx.closePath();
                ctx.fillStyle = shadeRgb(f.color, f.shade);
                ctx.fill();
                ctx.strokeStyle = 'rgba(17, 17, 17, 0.08)';
                ctx.lineWidth = 0.8;
                ctx.stroke();
            }

            if (!reduced) requestAnimationFrame(drawFrame);
        }
        drawFrame();
    })();
    </script>
    <?php if (!empty($googleClientId)): ?>
    <script src="https://accounts.google.com/gsi/client" async defer onload="initPolymeeGoogleSignIn()"></script>
    <?php endif; ?>

</body>
</html>
