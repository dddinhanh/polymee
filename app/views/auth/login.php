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

    <!-- PolyMee Design Tokens & Stylesheet -->
    <link rel="stylesheet" href="/assets/css/tokens.css">
    <link rel="stylesheet" href="/assets/css/style.css">

    <style>
    :root {
        --login-ink: #111827;
        --login-ink-2: #374151;
        --login-muted: #6B7280;
        --login-orange: #EA580C;
        --login-orange-bright: #F97316;
        --login-orange-deep: #DC4A0A;
        --login-orange-soft: #FFF4E8;
        --login-orange-border: rgba(234, 88, 12, 0.22);
        --login-blue: #0284C7;
        --login-blue-hover: #0369A1;
        --login-green: #16A34A;
        --login-line: rgba(17, 24, 39, 0.1);
    }

    *, *::before, *::after {
        box-sizing: border-box;
    }

    html, body {
        min-height: 100vh;
        margin: 0;
        font-family: "Plus Jakarta Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        color: var(--login-ink);
        background: #DCE8F2;
    }

    .num-tabular {
        font-variant-numeric: tabular-nums;
    }

    /* Full-bleed Campus Scene Wrapper */
    .campus-login-stage {
        position: relative;
        min-height: 100vh;
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: flex-end;
        padding: 24px clamp(20px, 4.5vw, 64px);
        background: url('/assets/images/login_campus_bg.jpg?v=3') center center / cover no-repeat fixed;
        overflow-x: hidden;
    }

    /* Subtle atmospheric scrim to keep edges balanced while keeping campus crisp */
    .campus-login-stage::before {
        content: "";
        position: fixed;
        inset: 0;
        pointer-events: none;
        background: linear-gradient(
            90deg,
            rgba(15, 23, 42, 0.04) 0%,
            rgba(15, 23, 42, 0.02) 55%,
            rgba(15, 23, 42, 0.12) 100%
        );
        z-index: 0;
    }

    /* Top-left Floating PolyMee Ribbon Badge */
    .campus-brand-ribbon {
        position: fixed;
        top: 22px;
        left: 0;
        z-index: 10;
        display: inline-flex;
        align-items: center;
        padding: 9px 36px 9px 22px;
        background: rgba(255, 255, 255, 0.96);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border: 1px solid rgba(255, 255, 255, 0.95);
        border-left: 5px solid var(--login-orange);
        text-decoration: none;
        border-radius: 0 18px 18px 0;
        box-shadow: 0 10px 26px rgba(15, 23, 42, 0.18), 0 2px 8px rgba(234, 88, 12, 0.14);
        clip-path: polygon(0 0, 100% 0, 93% 100%, 0 100%);
        transition: transform 180ms ease, box-shadow 180ms ease;
    }

    .campus-brand-ribbon:hover {
        transform: translateX(2px);
        box-shadow: 0 12px 30px rgba(15, 23, 42, 0.22), 0 2px 10px rgba(234, 88, 12, 0.2);
    }

    .campus-brand-ribbon-logo {
        height: 36px;
        width: auto;
        object-fit: contain;
        display: block;
    }

    /* Right-side Floating White Login Card */
    .campus-login-card {
        position: relative;
        z-index: 2;
        width: 100%;
        max-width: 452px;
        background: rgba(255, 255, 255, 0.96);
        backdrop-filter: blur(14px);
        -webkit-backdrop-filter: blur(14px);
        border: 1px solid rgba(255, 255, 255, 0.92);
        border-radius: 22px;
        padding: 24px 30px 16px;
        box-shadow:
            0 24px 60px rgba(15, 23, 42, 0.22),
            0 4px 16px rgba(15, 23, 42, 0.08);
    }

    /* Dual Brand Header: FPT Polytechnic | PolyMee */
    .card-brand-lockup {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 16px;
        margin-bottom: 12px;
    }

    .card-fpt-logo {
        height: 36px;
        width: auto;
        object-fit: contain;
        display: block;
    }

    .card-brand-divider {
        width: 1px;
        height: 34px;
        background: #D1D5DB;
        flex-shrink: 0;
    }

    .card-polymee-logo {
        height: 36px;
        width: auto;
        object-fit: contain;
        display: block;
    }

    /* Campus Location Pill */
    .card-campus-pill-wrap {
        display: flex;
        justify-content: center;
        margin-bottom: 10px;
    }

    .card-campus-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 14px;
        border-radius: 999px;
        background: var(--login-orange-soft);
        border: 1px solid rgba(234, 88, 12, 0.16);
        font-size: 12px;
        font-weight: 700;
        color: #B45309;
    }

    .card-campus-pill i {
        color: #EA580C;
        font-size: 12px;
    }

    /* Main Headline + Curved Orange Underline */
    .card-headline-block {
        text-align: center;
        margin-bottom: 16px;
    }

    .card-headline {
        margin: 0;
        font-size: 20px;
        font-weight: 800;
        line-height: 1.3;
        letter-spacing: -0.02em;
        color: var(--login-ink);
    }

    .card-headline-accent {
        display: block;
        width: 112px;
        height: 8px;
        margin: 5px auto 0;
    }

    /* Inputs matching reference */
    .campus-input-group {
        border: 1px solid #D1D5DB;
        border-radius: 10px;
        background: #FFFFFF;
        overflow: hidden;
        transition: border-color 150ms ease, box-shadow 150ms ease;
    }

    .campus-input-group:focus-within {
        border-color: var(--login-orange);
        box-shadow: 0 0 0 3px rgba(234, 88, 12, 0.14);
    }

    .campus-input-group .input-group-text {
        background: transparent;
        border: none;
        color: #6B7280;
        padding: 0 8px 0 13px;
        font-size: 15px;
    }

    .campus-input-group .form-control {
        background: transparent;
        border: none;
        box-shadow: none !important;
        height: 42px;
        font-size: 13.5px;
        color: var(--login-ink);
        padding-left: 4px;
    }

    .campus-input-group .form-control::placeholder {
        color: #9CA3AF;
    }

    .campus-eye-btn {
        background: transparent;
        border: none;
        color: #6B7280;
        padding: 0 13px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: color 140ms ease;
    }

    .campus-eye-btn:hover {
        color: var(--login-ink);
    }

    .campus-remember-check {
        width: 15px;
        height: 15px;
        margin-top: 2px;
        border-color: #9CA3AF;
        cursor: pointer;
    }

    .campus-remember-check:checked {
        background-color: var(--login-orange);
        border-color: var(--login-orange);
    }

    .campus-link-blue {
        color: var(--login-blue);
        text-decoration: none;
        font-weight: 600;
        transition: color 140ms ease;
    }

    .campus-link-blue:hover {
        color: var(--login-blue-hover);
        text-decoration: underline;
    }

    /* Primary Orange Pill CTA */
    .btn-campus-login {
        width: 100%;
        height: 44px;
        border: none;
        border-radius: 999px;
        background: linear-gradient(180deg, #FB923C 0%, #F97316 42%, #EA580C 100%);
        color: #FFFFFF;
        font-size: 14.5px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        box-shadow: 0 8px 20px rgba(234, 88, 12, 0.32), inset 0 1px 0 rgba(255, 255, 255, 0.28);
        cursor: pointer;
        transition: transform 160ms ease, box-shadow 160ms ease, filter 160ms ease;
    }

    .btn-campus-login:hover {
        filter: brightness(1.03);
        transform: translateY(-1px);
        box-shadow: 0 11px 24px rgba(234, 88, 12, 0.38), inset 0 1px 0 rgba(255, 255, 255, 0.34);
        color: #FFFFFF;
    }

    .btn-campus-login:active {
        transform: scale(0.985) translateY(0);
    }

    /* Divider */
    .campus-divider {
        display: flex;
        align-items: center;
        gap: 12px;
        margin: 12px 0;
    }

    .campus-divider-line {
        flex: 1;
        height: 1px;
        background: #E5E7EB;
    }

    .campus-divider-text {
        font-size: 12px;
        font-weight: 500;
        color: var(--login-muted);
    }

    /* Google Sign-In Button */
    .btn-campus-google {
        width: 100%;
        height: 42px;
        border: 1px solid #D1D5DB;
        border-radius: 999px;
        background: #FFFFFF;
        color: #1F2937;
        font-size: 13.5px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        cursor: pointer;
        transition: background-color 150ms ease, border-color 150ms ease, box-shadow 150ms ease;
    }

    .btn-campus-google:hover {
        background: #F9FAFB;
        border-color: #9CA3AF;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.06);
    }

    /* Register Row */
    .campus-register-row {
        text-align: center;
        font-size: 12.5px;
        color: var(--login-ink-2);
        margin-top: 12px;
        margin-bottom: 12px;
    }

    /* Quick Demo Accounts Section (Preserved for Web Demo) */
    .demo-quick-box {
        border-top: 1px solid #E5E7EB;
        padding-top: 10px;
        margin-bottom: 12px;
    }

    .demo-quick-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 8px;
    }

    .demo-account-list {
        max-height: 138px;
        overflow-y: auto;
        padding-right: 3px;
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .demo-account-list::-webkit-scrollbar {
        width: 4px;
    }

    .demo-account-list::-webkit-scrollbar-thumb {
        background: rgba(17, 24, 39, 0.16);
        border-radius: 999px;
    }

    .demo-account-pill {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 6px 10px;
        border-radius: 10px;
        background: #F8FAFC;
        border: 1px solid #E5E7EB;
        text-decoration: none;
        color: var(--login-ink);
        transition: background-color 140ms ease, border-color 140ms ease, transform 140ms ease;
    }

    .demo-account-pill:hover {
        background: #FFF7ED;
        border-color: rgba(234, 88, 12, 0.36);
        transform: translateX(2px);
        color: var(--login-ink);
    }

    .demo-avatar-circle {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        font-weight: 700;
        flex-shrink: 0;
    }

    /* Card Bottom Status Footer matching reference */
    .card-status-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 6px;
        border-top: 1px solid #E5E7EB;
        padding-top: 11px;
        font-size: 11px;
        color: var(--login-muted);
    }

    .card-status-live {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-weight: 700;
        color: var(--login-green);
    }

    .card-status-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: var(--login-green);
        box-shadow: 0 0 0 2.5px rgba(22, 163, 74, 0.2);
        display: inline-block;
    }

    .card-footer-sep {
        color: #D1D5DB;
    }

    /* Compact Laptop Height Adjustment */
    @media (max-height: 760px) and (min-width: 992px) {
        .campus-login-stage {
            padding-top: 14px;
            padding-bottom: 14px;
        }
        .campus-login-card {
            padding: 18px 26px 12px;
        }
        .card-fpt-logo { height: 32px; }
        .card-polymee-logo { height: 32px; }
        .card-headline { font-size: 18px; }
        .card-headline-block { margin-bottom: 12px; }
        .campus-input-group .form-control { height: 38px; }
        .btn-campus-login { height: 40px; font-size: 14px; }
        .btn-campus-google { height: 38px; }
        .demo-account-list { max-height: 112px; }
    }

    /* Tablet & Mobile Responsive */
    @media (max-width: 991.98px) {
        .campus-login-stage {
            justify-content: center;
            padding: 76px 16px 28px;
            background-attachment: scroll;
        }
        .campus-brand-ribbon {
            top: 14px;
            padding: 7px 28px 7px 16px;
        }
        .campus-brand-ribbon-logo {
            height: 28px;
        }
    }

    @media (max-width: 575.98px) {
        .campus-login-card {
            padding: 20px 18px 14px;
            border-radius: 18px;
        }
        .card-fpt-logo { height: 30px; }
        .card-polymee-logo { height: 30px; }
        .card-headline { font-size: 17.5px; }
        .card-status-footer {
            justify-content: center;
            text-align: center;
            gap: 4px 8px;
        }
        .card-footer-sep {
            display: none;
        }
    }
    </style>
</head>
<body>

    <main class="campus-login-stage">
        <!-- Top-Left PolyMee Ribbon Badge -->
        <a href="/auth/login" class="campus-brand-ribbon" aria-label="PolyMee">
            <img src="/assets/images/polymee_logo.png" alt="PolyMee" class="campus-brand-ribbon-logo">
        </a>

        <!-- Floating White Login Card -->
        <section class="campus-login-card" aria-label="Đăng nhập hệ thống PolyMee">
            <!-- Dual Brand Header -->
            <div class="card-brand-lockup">
                <img src="/assets/images/fpt_polytechnic_logo.png" alt="FPT Polytechnic" class="card-fpt-logo">
                <span class="card-brand-divider" aria-hidden="true"></span>
                <img src="/assets/images/polymee_logo.png" alt="PolyMee" class="card-polymee-logo">
            </div>

            <!-- Campus Location Pill -->
            <div class="card-campus-pill-wrap">
                <span class="card-campus-pill">
                    <i class="bi bi-geo-alt-fill" aria-hidden="true"></i>
                    <span>FPT Polytechnic • Đồng Nai</span>
                </span>
            </div>

            <!-- Main Headline -->
            <div class="card-headline-block">
                <h1 class="card-headline">
                    Nền tảng phối hợp tổ chức sự kiện<br>và xét duyệt thù lao CTV
                </h1>
                <svg class="card-headline-accent" viewBox="0 0 112 8" fill="none" aria-hidden="true">
                    <path d="M4 5.5C34 1.5 78 1.5 108 5.5" stroke="url(#loginAccentGrad)" stroke-width="3" stroke-linecap="round"/>
                    <defs>
                        <linearGradient id="loginAccentGrad" x1="4" y1="4" x2="108" y2="4" gradientUnits="userSpaceOnUse">
                            <stop offset="0%" stop-color="#FB923C" stop-opacity="0.25"/>
                            <stop offset="50%" stop-color="#F97316" stop-opacity="0.95"/>
                            <stop offset="100%" stop-color="#FB923C" stop-opacity="0.25"/>
                        </linearGradient>
                    </defs>
                </svg>
            </div>

            <!-- Flash Notifications -->
            <?php if (isset($_GET['deleted'])): ?>
            <div class="alert alert-info py-2 px-3 small rounded-3 d-flex align-items-center justify-content-between mb-2" role="alert">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-info-circle-fill"></i>
                    <span>Tài khoản của bạn đã được xóa thành công khỏi hệ thống PolyMee.</span>
                </div>
                <button type="button" class="btn-close btn-close-sm" onclick="this.parentElement.remove()"></button>
            </div>
            <?php endif; ?>
            <?php if (!empty($flash)): ?>
            <div class="alert <?= $flash['type'] === 'success' ? 'alert-success' : ($flash['type'] === 'info' ? 'alert-info' : 'alert-danger') ?> py-2 px-3 small rounded-3 d-flex align-items-center justify-content-between mb-2" role="alert">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi <?= $flash['type'] === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' ?>"></i>
                    <span><?= $flash['message'] ?></span>
                </div>
                <button type="button" class="btn-close btn-close-sm" onclick="this.parentElement.remove()"></button>
            </div>
            <?php endif; ?>

            <!-- Login Form -->
            <form action="/auth/login" method="POST" id="loginForm">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">

                <div class="mb-2.5">
                    <div class="input-group campus-input-group">
                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                        <input
                            type="text"
                            name="account"
                            id="loginAccount"
                            class="form-control"
                            placeholder="Email FPT hoặc Mã Sinh Viên (MSSV)"
                            aria-label="Email FPT hoặc Mã Sinh Viên (MSSV)"
                            value="<?= htmlspecialchars($oldAccount ?? '') ?>"
                            required
                            autofocus
                        >
                    </div>
                </div>

                <div class="mb-2.5">
                    <div class="input-group campus-input-group">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input
                            type="password"
                            name="password"
                            id="loginPassword"
                            class="form-control"
                            placeholder="Mật khẩu"
                            aria-label="Mật khẩu"
                            required
                        >
                        <button class="campus-eye-btn" type="button" onclick="togglePasswordVisibility('loginPassword', this)" aria-label="Hiện/ẩn mật khẩu">
                            <i class="bi bi-eye-slash"></i>
                        </button>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-3" style="font-size: 12.5px;">
                    <div class="form-check mb-0 d-flex align-items-center gap-1.5">
                        <input class="form-check-input campus-remember-check" type="checkbox" id="rememberMe" checked>
                        <label class="form-check-label" for="rememberMe" style="color: var(--login-ink-2); cursor: pointer;">Ghi nhớ đăng nhập</label>
                    </div>
                    <a href="javascript:void(0)" onclick="alert('Vui lòng liên hệ Phòng CTSV FPT Polytechnic để cấp lại mật khẩu. (Mật khẩu demo mặc định: 123456)')" class="campus-link-blue">Quên mật khẩu?</a>
                </div>

                <button type="submit" id="loginSubmitBtn" class="btn-campus-login">
                    <span>Đăng Nhập Vào Hệ Thống</span>
                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </button>
            </form>

            <!-- Divider "hoặc" -->
            <div class="campus-divider" aria-hidden="true">
                <div class="campus-divider-line"></div>
                <span class="campus-divider-text">hoặc</span>
                <div class="campus-divider-line"></div>
            </div>

            <div id="googleAuthStatusAlert" class="alert alert-danger py-2 px-3 small mb-2 d-none" role="alert" style="font-size: 12px; border-radius: 10px;"></div>

            <!-- Google Sign-In -->
            <div id="googleSignInWrapper">
                <?php if (!empty($googleClientId)): ?>
                    <div id="googleGisButtonContainer" class="d-flex justify-content-center w-100" style="min-height: 42px;"></div>
                <?php else: ?>
                    <button type="button" id="googleFallbackBtn" onclick="showGoogleConfigNotice()" class="btn-campus-google">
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

            <!-- Link Google Account Inline Box -->
            <div id="googleLinkBox" class="p-2.5 rounded-3 border bg-light mt-2 <?= !empty($pendingGoogleLink) ? '' : 'd-none' ?>" style="border-color: var(--login-line) !important;">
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
            <div class="campus-register-row">
                <span>Chưa có tài khoản CTV?</span>
                <a href="/auth/register" class="campus-link-blue ms-1">Đăng ký tài khoản mới</a>
            </div>

            <!-- Quick Demo Accounts (Preserved for Web Demo) -->
            <div class="demo-quick-box">
                <div class="demo-quick-header">
                    <span class="fw-semibold" style="font-size: 11.5px; color: var(--login-ink-2);">
                        <i class="bi bi-lightning-charge-fill text-warning me-1"></i>Đăng nhập nhanh để demo (5 vai trò)
                    </span>
                    <span class="badge rounded-pill num-tabular" style="font-size: 10px; background: #FFF7ED; color: #C2410C; border: 1px solid #FED7AA; font-weight: 700;">Auto Login</span>
                </div>

                <div class="demo-account-list">
                    <a href="/auth/quickLogin/3" class="demo-account-pill">
                        <div class="demo-avatar-circle" style="background:#FFEDD5; color:#C2410C;">PA</div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="fw-bold text-truncate" style="font-size: 12px; line-height: 1.2;">Đinh Nguyễn Phương Anh</div>
                            <small class="d-block text-truncate" style="font-size: 10.5px; color: var(--login-muted);">PI03084 • Role: <strong style="color: var(--login-ink-2);">CTV Media &amp; Nhiếp Ảnh</strong></small>
                        </div>
                        <i class="bi bi-chevron-right small" style="color: var(--login-muted);"></i>
                    </a>

                    <a href="/auth/quickLogin/4" class="demo-account-pill">
                        <div class="demo-avatar-circle" style="background:#DCFCE7; color:#15803D;">ĐM</div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="fw-bold text-truncate" style="font-size: 12px; line-height: 1.2;">Lê Đức Mạnh</div>
                            <small class="d-block text-truncate" style="font-size: 10.5px; color: var(--login-muted);">PI03067 • Role: <strong style="color: var(--login-ink-2);">Cộng Tác Viên (CTV)</strong></small>
                        </div>
                        <i class="bi bi-chevron-right small" style="color: var(--login-muted);"></i>
                    </a>

                    <a href="/auth/quickLogin/2" class="demo-account-pill">
                        <div class="demo-avatar-circle" style="background:#FEF3C7; color:#A16207;">GV</div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="fw-bold text-truncate" style="font-size: 12px; line-height: 1.2;">Thầy Phan Hoàng Khải</div>
                            <small class="d-block text-truncate" style="font-size: 10.5px; color: var(--login-muted);">GV0102 • Role: <strong style="color: var(--login-ink-2);">Giảng Viên / Ban Tổ Chức</strong></small>
                        </div>
                        <i class="bi bi-chevron-right small" style="color: var(--login-muted);"></i>
                    </a>

                    <a href="/auth/quickLogin/13" class="demo-account-pill">
                        <div class="demo-avatar-circle" style="background:#E0F2FE; color:#0369A1;">HC</div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="fw-bold text-truncate" style="font-size: 12px; line-height: 1.2;">ThS. Phạm Hồng Sơn</div>
                            <small class="d-block text-truncate" style="font-size: 10.5px; color: var(--login-muted);">HC0001 • Role: <strong style="color: var(--login-ink-2);">Cán Bộ Hành Chính</strong></small>
                        </div>
                        <i class="bi bi-chevron-right small" style="color: var(--login-muted);"></i>
                    </a>

                    <a href="/auth/quickLogin/1" class="demo-account-pill">
                        <div class="demo-avatar-circle" style="background:#FEE2E2; color:#991B1B;">AD</div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="fw-bold text-truncate" style="font-size: 12px; line-height: 1.2;">Quản Trị Viên Hệ Thống</div>
                            <small class="d-block text-truncate" style="font-size: 10.5px; color: var(--login-muted);">ADMIN001 • Role: <strong style="color: var(--login-ink-2);">Quản Trị Toàn Hệ Thống</strong></small>
                        </div>
                        <i class="bi bi-chevron-right small" style="color: var(--login-muted);"></i>
                    </a>
                </div>
            </div>

            <!-- Card Footer Status Bar -->
            <footer class="card-status-footer">
                <span class="card-status-live">
                    <span class="card-status-dot" aria-hidden="true"></span>
                    <span>Hệ thống hoạt động 100%</span>
                </span>
                <span class="card-footer-sep" aria-hidden="true">|</span>
                <span>© 2026 FPT Polytechnic</span>
                <span class="card-footer-sep" aria-hidden="true">|</span>
                <span class="num-tabular">Fall 2026 • WEB212</span>
            </footer>
        </section>
    </main>

    <!-- Scripts -->
    <script>
    function togglePasswordVisibility(fieldId, btn) {
        const field = document.getElementById(fieldId);
        const icon = btn.querySelector('i');
        if (field.type === 'password') {
            field.type = 'text';
            icon.className = 'bi bi-eye';
        } else {
            field.type = 'password';
            icon.className = 'bi bi-eye-slash';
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
        if (window.__polymeeGisInitialized) return;
        if (!POLYMEE_GOOGLE_CLIENT_ID || typeof google === 'undefined' || !google.accounts || !google.accounts.id) return;
        const container = document.getElementById('googleGisButtonContainer');
        if (!container) return;
        window.__polymeeGisInitialized = true;
        google.accounts.id.initialize({
            client_id: POLYMEE_GOOGLE_CLIENT_ID,
            callback: handleGoogleCredentialResponse,
            auto_select: false,
            cancel_on_tap_outside: true
        });
        const targetWidth = Math.min(392, Math.max(240, container.parentElement ? container.parentElement.clientWidth : 360));
        google.accounts.id.renderButton(container, {
            theme: 'outline',
            size: 'large',
            type: 'standard',
            shape: 'pill',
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
