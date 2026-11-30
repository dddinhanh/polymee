<!-- Mobile Bottom Navigation Bar (Visible only on <= 576px) -->
<nav class="mobile-bottom-nav" aria-label="Điều hướng di động">
    <button type="button" class="mobile-nav-btn" onclick="navigateToPage('calendar')">
        <i class="bi bi-calendar3"></i>
        <span>Lịch</span>
    </button>
    <?php if (!empty($perms['canViewMyShifts'])): ?>
    <button type="button" class="mobile-nav-btn" onclick="navigateToPage('my-shifts')">
        <i class="bi bi-clipboard-check"></i>
        <span>Ca trực</span>
    </button>
    <button type="button" class="mobile-nav-btn" onclick="navigateToPage('explore-jobs')">
        <i class="bi bi-compass"></i>
        <span>Việc mới</span>
    </button>
    <button type="button" class="mobile-nav-btn" onclick="navigateToPage('my-proof-submission')">
        <i class="bi bi-camera"></i>
        <span>Nghiệm thu</span>
    </button>
    <?php elseif (!empty($perms['canViewEvents'])): ?>
    <button type="button" class="mobile-nav-btn" onclick="navigateToPage('events')">
        <i class="bi bi-calendar-event"></i>
        <span>Sự kiện</span>
    </button>
    <?php endif; ?>
    <?php if (!empty($perms['canViewSubmissions'])): ?>
    <button type="button" class="mobile-nav-btn" onclick="navigateToPage('submissions')">
        <i class="bi bi-check2-square"></i>
        <span>Duyệt</span>
    </button>
    <?php endif; ?>
    <?php if (!empty($perms['canViewAccounting'])): ?>
    <button type="button" class="mobile-nav-btn" onclick="navigateToPage('accounting')">
        <i class="bi bi-receipt"></i>
        <span>Kế toán</span>
    </button>
    <?php endif; ?>
    <button type="button" class="mobile-nav-btn" onclick="navigateToPage('profile-settings')">
        <i class="bi bi-person-circle"></i>
        <span>Hồ sơ</span>
    </button>
</nav>
