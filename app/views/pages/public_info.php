<?php
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'https';
$host = $_SERVER['HTTP_HOST'] ?? 'manhldfpt.io.vn';
$baseUrl = $scheme . '://' . $host;
$canonicalUrl = $baseUrl . ($canonicalPath ?? '/page/about');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'PolyMee - FPT Polytechnic') ?></title>
    <meta name="description" content="<?= htmlspecialchars($pageDescription ?? 'Nền tảng điều phối sự kiện và cộng tác viên FPT Polytechnic Đồng Nai.') ?>">
    <link rel="canonical" href="<?= htmlspecialchars($canonicalUrl) ?>">
    <link rel="icon" href="/favicon.ico">
    <link rel="icon" type="image/png" href="/assets/images/polymee_logo.png">
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= htmlspecialchars($pageTitle ?? 'PolyMee - FPT Polytechnic') ?>">
    <meta property="og:description" content="<?= htmlspecialchars($pageDescription ?? '') ?>">
    <meta property="og:url" content="<?= htmlspecialchars($canonicalUrl) ?>">
    <meta property="og:image" content="<?= htmlspecialchars($baseUrl . '/assets/images/og_polymee.jpg') ?>">
    <script type="application/ld+json">
    <?= json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        'name' => 'PolyMee - FPT Polytechnic Đồng Nai',
        'url' => $baseUrl,
        'logo' => $baseUrl . '/assets/images/polymee_logo.png',
        'contactPoint' => [
            '@type' => 'ContactPoint',
            'telephone' => '+84-1900-2640',
            'email' => 'hotro@polymee.edu.vn',
            'contactType' => 'customer support',
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>
    </script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #F3F2EE; color: #111827; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; min-height: 100vh; display: flex; flex-direction: column; }
        .pm-pub-header { background: #FFFFFF; border-bottom: 1px solid rgba(17,17,17,0.08); }
        .pm-pub-card { background: #FFFFFF; border: 1px solid rgba(17,17,17,0.08); border-radius: 16px; }
        .pm-nav-link { color: #52525B; text-decoration: none; font-weight: 600; font-size: 13.5px; padding: 6px 12px; border-radius: 999px; }
        .pm-nav-link:hover, .pm-nav-link.active { color: #EA580C; background: #FFF7ED; }
    </style>
</head>
<body>
    <header class="pm-pub-header py-2.5 px-4">
        <div class="container d-flex flex-wrap align-items-center justify-content-between gap-3">
            <a href="/auth/login" class="d-inline-flex align-items-center text-decoration-none">
                <img src="/assets/images/polymee_logo.png" alt="PolyMee" style="height: 32px; width: auto;">
            </a>
            <nav aria-label="Điều hướng thông tin" class="d-flex flex-wrap align-items-center gap-1">
                <a class="pm-nav-link <?= ($activePage ?? '') === 'about' ? 'active' : '' ?>" href="/page/about">Giới thiệu</a>
                <a class="pm-nav-link <?= ($activePage ?? '') === 'contact' ? 'active' : '' ?>" href="/page/contact">Liên hệ</a>
                <a class="pm-nav-link <?= ($activePage ?? '') === 'privacy' ? 'active' : '' ?>" href="/page/privacy">Chính sách bảo mật</a>
                <a class="pm-nav-link <?= ($activePage ?? '') === 'terms' ? 'active' : '' ?>" href="/page/terms">Điều khoản sử dụng</a>
                <a class="btn btn-dark btn-sm rounded-pill px-3 ms-2" href="/auth/login">Đăng nhập</a>
            </nav>
        </div>
    </header>

    <main class="container py-4 flex-grow-1" style="max-width: 860px;">
        <article class="pm-pub-card p-4 p-md-5">
            <?php if (($activePage ?? '') === 'about'): ?>
                <h1 class="h3 fw-bold mb-3">Giới thiệu về PolyMee</h1>
                <p class="text-secondary">PolyMee là nền tảng quản trị sự kiện, điều phối ca trực và nghiệm thu thù lao cộng tác viên (CTV) được phát triển phục vụ sinh viên, giảng viên và cán bộ hành chính tại <strong>Trường Cao đẳng FPT Polytechnic — Cơ sở Đồng Nai</strong>.</p>
                <h2 class="h5 fw-bold mt-4 mb-2">Đơn vị vận hành</h2>
                <p class="text-secondary mb-0">Bộ môn Công nghệ Thông tin &amp; Phòng Công tác Sinh viên — FPT Polytechnic Đồng Nai. Hệ thống giúp minh bạch hóa quy trình đăng ký ca trực, chống trùng lịch phòng/giờ và đối soát minh chứng nghiệm thu điện tử.</p>
            <?php elseif (($activePage ?? '') === 'contact'): ?>
                <h1 class="h3 fw-bold mb-3">Liên hệ &amp; Hỗ trợ</h1>
                <p class="text-secondary">Nếu bạn gặp sự cố đăng nhập, sai lệch thông tin hồ sơ CTV hoặc cần hỗ trợ về sự kiện, vui lòng liên hệ trực tiếp qua các kênh chính thức:</p>
                <ul class="list-unstyled d-flex flex-column gap-2 text-secondary mb-0">
                    <li><strong>Email hỗ trợ:</strong> <a href="mailto:hotro@polymee.edu.vn" class="text-decoration-none" style="color: #EA580C;">hotro@polymee.edu.vn</a></li>
                    <li><strong>Tổng đài:</strong> <a href="tel:19002640" class="text-decoration-none" style="color: #EA580C;">1900 2640</a></li>
                    <li><strong>Địa điểm:</strong> Trường Cao đẳng FPT Polytechnic — Cơ sở Đồng Nai</li>
                    <li><strong>Giờ làm việc:</strong> Thứ 2 – Thứ 7 (07:30 – 17:00)</li>
                </ul>
            <?php elseif (($activePage ?? '') === 'privacy'): ?>
                <h1 class="h3 fw-bold mb-3">Chính sách bảo mật</h1>
                <p class="text-secondary">PolyMee cam kết bảo vệ dữ liệu cá nhân của sinh viên, giảng viên và cán bộ theo quy định hiện hành.</p>
                <h2 class="h6 fw-bold mt-3">1. Dữ liệu thu thập</h2>
                <p class="text-secondary small">Họ tên, mã số sinh viên/cán bộ, email trường, số điện thoại, thông tin CCCD và tài khoản ngân hàng (chỉ dùng cho CTV nhận thù lao), ảnh minh chứng hiện trường.</p>
                <h2 class="h6 fw-bold mt-3">2. Mục đích &amp; Thời gian lưu trữ</h2>
                <p class="text-secondary small">Dữ liệu chỉ phục vụ điều phối ca trực, điểm danh, lập hợp đồng điện tử và quyết toán thù lao nội bộ. Hồ sơ được lưu trữ trong suốt thời gian học tập/công tác và phục vụ kiểm toán kế toán theo quy chế nhà trường.</p>
                <h2 class="h6 fw-bold mt-3">3. Chia sẻ dữ liệu</h2>
                <p class="text-secondary small mb-0">Không bán hoặc chia sẻ dữ liệu cho bên thứ ba ngoài phạm vi Ban tổ chức sự kiện và Phòng Hành chính — Kế toán FPT Polytechnic.</p>
            <?php else: ?>
                <h1 class="h3 fw-bold mb-3">Điều khoản sử dụng</h1>
                <h2 class="h6 fw-bold mt-3">1. Quyền và nghĩa vụ người dùng</h2>
                <p class="text-secondary small">Người dùng chịu trách nhiệm bảo mật tài khoản, cung cấp thông tin định danh chính xác và nộp minh chứng trung thực sau mỗi ca trực.</p>
                <h2 class="h6 fw-bold mt-3">2. Quy trình nghiệm thu &amp; Chi trả thù lao</h2>
                <p class="text-secondary small">Thù lao CTV được duyệt theo đúng định mức ca trực sau khi Giảng viên phụ trách nghiệm thu minh chứng và Phòng Hành chính ký duyệt chi trả.</p>
                <h2 class="h6 fw-bold mt-3">3. Khiếu nại &amp; Xử lý vi phạm</h2>
                <p class="text-secondary small mb-0">Mọi thắc mắc hoặc khiếu nại về kết quả nghiệm thu vui lòng gửi về <a href="mailto:hotro@polymee.edu.vn" style="color: #EA580C;">hotro@polymee.edu.vn</a> hoặc hotline 1900 2640 trong vòng 7 ngày kể từ ngày kết thúc sự kiện.</p>
            <?php endif; ?>
        </article>
    </main>

    <footer class="py-3 text-center text-muted small border-top bg-white" style="border-color: rgba(17,17,17,0.08) !important;">
        © <?= date('Y') ?> PolyMee — FPT Polytechnic Đồng Nai • <a href="/page/contact" class="text-decoration-none text-muted">hotro@polymee.edu.vn</a> • <a href="/page/privacy" class="text-decoration-none text-muted">Bảo mật</a> • <a href="/page/terms" class="text-decoration-none text-muted">Điều khoản</a>
    </footer>
</body>
</html>
