<?php
/**
 * PolyMee — SidebarNatureProfileCard
 * Khối hồ sơ người dùng phong cách thiên nhiên 3D clay (Apple-inspired Minimalism)
 * Gồm 3 lớp: Layer A (Organic Nature Background) -> Layer B (Branch, Grass, Bee Motion) -> Layer C (Dynamic Profile)
 */
$snpLoggedIn = !empty($currentUser['id']) && (int)$currentUser['id'] > 0 && ($currentUser['role_name'] ?? '') !== 'Guest';
$snpName = $snpLoggedIn ? (string)($currentUser['full_name'] ?? 'User') : 'Khách Vãng Lai';
$snpRoleCode = $perms['role'] ?? RolePermissionHelper::normalizeRole((string)($currentUser['role_name'] ?? 'Student'), (int)($currentUser['role_id'] ?? 4));
$snpRoleLabel = match ($snpRoleCode) {
    'ADMIN' => 'Quản trị viên',
    'LECTURER' => 'Giảng viên',
    'STAFF' => 'Hành chính',
    'MEDIA' => 'CTV Media',
    default => 'Cộng tác viên',
};
$snpMeta = $snpLoggedIn
    ? ($snpRoleLabel . ' • ' . (string)($currentUser['student_code'] ?? 'CTV'))
    : 'Chưa đăng nhập • Nhấp để vào';
$snpInitial = $snpLoggedIn ? mb_strtoupper(mb_substr($snpName, 0, 1, 'UTF-8'), 'UTF-8') : '';
$snpTitleAttr = $snpLoggedIn ? ($snpName . ' (' . $snpMeta . ')') : 'Đăng nhập / Đăng ký';
?>
<!-- Decorative Nature & Bee Motion Layers (Non-interactive, aria-hidden) -->
<div class="snp-scene-backdrop" aria-hidden="true">
        <!-- Layer A: Organic Cream-Peach Mound + Earthy Rim + Rolling Green Grass -->
        <svg class="snp-bg-svg" viewBox="0 0 220 96" preserveAspectRatio="none" fill="none" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <radialGradient id="snpCreamGrad" cx="35%" cy="30%" r="80%">
                    <stop offset="0%" stop-color="#FFFDF9"/>
                    <stop offset="68%" stop-color="#FFF7EE"/>
                    <stop offset="100%" stop-color="#FFEAD5"/>
                </radialGradient>
                <linearGradient id="snpSoilGrad" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="#DEC8A8"/>
                    <stop offset="100%" stop-color="#C4A882"/>
                </linearGradient>
                <linearGradient id="snpGrassGrad" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0%" stop-color="#A7D948"/>
                    <stop offset="55%" stop-color="#84C035"/>
                    <stop offset="100%" stop-color="#689F38"/>
                </linearGradient>
            </defs>

            <!-- Organic soft card silhouette -->
            <path d="M12 34 C12 16, 32 12, 64 14 C96 16, 128 8, 168 12 C198 15, 212 24, 212 46 C212 72, 194 86, 160 84 C126 82, 98 90, 62 88 C28 86, 10 74, 12 48 Z"
                  fill="url(#snpCreamGrad)" stroke="rgba(234, 148, 86, 0.24)" stroke-width="1"/>

            <!-- Subtle earthy soil curve at bottom -->
            <path d="M16 68 C42 82, 82 86, 118 81 C152 76, 186 78, 206 62 C202 78, 184 88, 156 87 C124 85, 96 93, 60 91 C32 89, 18 80, 16 68 Z"
                  fill="url(#snpSoilGrad)" opacity="0.65"/>

            <!-- Lush wavy green grass strip hugging bottom curve -->
            <path d="M16 65 C36 74, 62 79, 90 77 C118 75, 144 70, 174 71 C192 72, 204 64, 209 54 C208 72, 192 84, 160 83 C128 82, 96 89, 62 87 C34 85, 18 76, 16 65 Z"
                  fill="url(#snpGrassGrad)"/>
        </svg>

        <!-- Layer B1: Flower Branch & Ground Flora -->
        <svg class="snp-flora-svg" viewBox="0 0 220 120" fill="none" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <linearGradient id="snpBranchGrad" x1="0" y1="1" x2="1" y2="0">
                    <stop offset="0%" stop-color="#7C4D2B"/>
                    <stop offset="100%" stop-color="#A86E40"/>
                </linearGradient>
                <radialGradient id="snpPetalGrad" cx="50%" cy="35%" r="70%">
                    <stop offset="0%" stop-color="#FFFFFF"/>
                    <stop offset="72%" stop-color="#FFF3E8"/>
                    <stop offset="100%" stop-color="#FCD5B5"/>
                </radialGradient>
                <linearGradient id="snpLeafGrad" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0%" stop-color="#A3E635"/>
                    <stop offset="100%" stop-color="#65A30D"/>
                </linearGradient>
            </defs>

            <!-- Cành hoa mọc từ cạnh trái vươn ngang phía trên -->
            <g class="snp-branch-group">
                <!-- Thân cành gỗ ấm -->
                <path d="M4 62 C18 40, 38 28, 66 25 C86 23, 102 27, 118 20" stroke="url(#snpBranchGrad)" stroke-width="3.4" stroke-linecap="round"/>
                <path d="M42 32 C46 24, 48 18, 46 13" stroke="url(#snpBranchGrad)" stroke-width="2" stroke-linecap="round"/>
                <path d="M84 24 C92 18, 98 15, 104 14" stroke="url(#snpBranchGrad)" stroke-width="1.8" stroke-linecap="round"/>

                <!-- Lá xanh non dọc cành -->
                <g class="snp-leaf snp-leaf-1">
                    <path d="M24 44 C16 34, 18 22, 28 22 C33 28, 32 38, 24 44 Z" fill="url(#snpLeafGrad)"/>
                </g>
                <g class="snp-leaf snp-leaf-2">
                    <path d="M52 30 C48 39, 54 46, 62 42 C63 35, 58 30, 52 30 Z" fill="url(#snpLeafGrad)"/>
                </g>
                <g class="snp-leaf snp-leaf-3">
                    <path d="M76 22 C76 12, 86 8, 92 14 C90 21, 82 24, 76 22 Z" fill="url(#snpLeafGrad)"/>
                </g>

                <!-- Nụ hoa nhỏ màu đào -->
                <circle cx="46" cy="12" r="4.2" fill="#FDBA74"/>
                <circle cx="46" cy="11.2" r="2.6" fill="#FFEDD5"/>
                <circle cx="105" cy="14" r="3.8" fill="#FDBA74"/>
                <circle cx="105.5" cy="13.2" r="2.2" fill="#FFEDD5"/>
                <circle cx="120" cy="19" r="3.4" fill="#FB923C" opacity="0.85"/>

                <!-- Bông hoa lớn trắng pha đào với nhụy vàng -->
                <g class="snp-main-blossom" transform="translate(65, 22)">
                    <ellipse cx="0" cy="-7" rx="4.5" ry="6.2" fill="url(#snpPetalGrad)"/>
                    <ellipse cx="6.6" cy="-2.2" rx="4.5" ry="6.2" transform="rotate(72 6.6 -2.2)" fill="url(#snpPetalGrad)"/>
                    <ellipse cx="4.1" cy="5.6" rx="4.5" ry="6.2" transform="rotate(144 4.1 5.6)" fill="url(#snpPetalGrad)"/>
                    <ellipse cx="-4.1" cy="5.6" rx="4.5" ry="6.2" transform="rotate(216 -4.1 5.6)" fill="url(#snpPetalGrad)"/>
                    <ellipse cx="-6.6" cy="-2.2" rx="4.5" ry="6.2" transform="rotate(288 -6.6 -2.2)" fill="url(#snpPetalGrad)"/>
                    <circle cx="0" cy="0" r="3.5" fill="#FBBF24"/>
                    <circle cx="-0.8" cy="-0.8" r="1.2" fill="#FEF08A"/>
                </g>
            </g>

            <!-- Cụm lá non & đá tròn nhỏ góc trái chân card -->
            <g class="snp-ground-left">
                <g class="snp-grass-tuft">
                    <path d="M22 94 C18 84, 14 78, 18 74 C22 78, 24 86, 24 94 Z" fill="#65A30D"/>
                    <path d="M25 94 C25 83, 29 76, 33 78 C32 84, 28 90, 26 94 Z" fill="#84CC16"/>
                </g>
                <ellipse cx="32" cy="96" rx="6.5" ry="4.2" fill="#A8A29E"/>
                <ellipse cx="30.5" cy="94.8" rx="4.2" ry="2.2" fill="#D6D3D1" opacity="0.65"/>
                <ellipse cx="40" cy="98" rx="3.8" ry="2.6" fill="#78716C"/>
            </g>

            <!-- Cụm cỏ & hoa nhỏ bên phải chân card -->
            <g class="snp-ground-right">
                <g class="snp-grass-tuft snp-grass-right">
                    <path d="M168 96 C166 89, 169 84, 171 85 C171 89, 170 93, 169 96 Z" fill="#65A30D"/>
                    <path d="M172 96 C173 88, 177 84, 179 86 C177 90, 174 93, 173 96 Z" fill="#84CC16"/>
                </g>
                <!-- 2 bông hoa cúc nhỏ -->
                <g transform="translate(178, 92)">
                    <circle cx="0" cy="-2.4" r="1.6" fill="#FFFFFF"/>
                    <circle cx="2.3" cy="-0.7" r="1.6" fill="#FFFFFF"/>
                    <circle cx="1.4" cy="2" r="1.6" fill="#FFFFFF"/>
                    <circle cx="-1.4" cy="2" r="1.6" fill="#FFFFFF"/>
                    <circle cx="-2.3" cy="-0.7" r="1.6" fill="#FFFFFF"/>
                    <circle cx="0" cy="0" r="1.4" fill="#F59E0B"/>
                </g>
                <g transform="translate(188, 95) scale(0.8)">
                    <circle cx="0" cy="-2.4" r="1.6" fill="#FFFFFF"/>
                    <circle cx="2.3" cy="-0.7" r="1.6" fill="#FFFFFF"/>
                    <circle cx="1.4" cy="2" r="1.6" fill="#FFFFFF"/>
                    <circle cx="-1.4" cy="2" r="1.6" fill="#FFFFFF"/>
                    <circle cx="-2.3" cy="-0.7" r="1.6" fill="#FFFFFF"/>
                    <circle cx="0" cy="0" r="1.4" fill="#F59E0B"/>
                </g>
            </g>

            <!-- Đường bay nét đứt màu vàng cam phía sau con ong -->
            <path class="snp-bee-trail"
                  d="M204 44 C194 26, 178 36, 182 28 C186 20, 172 16, 158 24 C144 32, 134 18, 118 22"
                  stroke="#F59E0B"
                  stroke-width="1.3"
                  stroke-linecap="round"
                  stroke-dasharray="3 4"
                  opacity="0.58"/>
        </svg>

        <!-- Layer B2: Con ong 3D Clay bay theo quỹ đạo tự nhiên quanh cành hoa -->
        <div class="snp-bee-mover">
            <svg class="snp-bee-svg" viewBox="0 0 48 40" fill="none" xmlns="http://www.w3.org/2000/svg">
                <defs>
                    <radialGradient id="snpBeeBody" cx="38%" cy="30%" r="70%">
                        <stop offset="0%" stop-color="#FDE047"/>
                        <stop offset="55%" stop-color="#F59E0B"/>
                        <stop offset="100%" stop-color="#C2410C"/>
                    </radialGradient>
                    <radialGradient id="snpBeeHead" cx="38%" cy="32%" r="70%">
                        <stop offset="0%" stop-color="#FEF08A"/>
                        <stop offset="70%" stop-color="#F59E0B"/>
                        <stop offset="100%" stop-color="#D97706"/>
                    </radialGradient>
                    <linearGradient id="snpWingGrad" x1="0" y1="0" x2="1" y2="1">
                        <stop offset="0%" stop-color="rgba(255,255,255,0.94)"/>
                        <stop offset="100%" stop-color="rgba(255,244,230,0.52)"/>
                    </linearGradient>
                </defs>

                <!-- 3 vạch cảm xúc nhỏ -->
                <path d="M5 18 L9 20 M4 22.5 L8.5 23 M6 26.5 L9.5 25.5" stroke="#F59E0B" stroke-width="1.4" stroke-linecap="round" opacity="0.85"/>

                <!-- Cánh sau (trắng bán trong suốt) -->
                <ellipse class="snp-wing snp-wing-back" cx="27" cy="12" rx="6.2" ry="9" transform="rotate(24 27 12)" fill="url(#snpWingGrad)" stroke="rgba(17,17,17,0.1)" stroke-width="0.8"/>

                <!-- Ngòi nhỏ -->
                <path d="M35.5 24 L39 24.5 L35.8 26.2 Z" fill="#27272A"/>

                <!-- Thân ong 3D clay tròn mềm -->
                <ellipse cx="26.5" cy="24" rx="10.2" ry="7.8" fill="url(#snpBeeBody)"/>
                <!-- Sọc đen mềm ôm khối -->
                <path d="M24.2 16.5 C25.2 21.5, 25.2 26.5, 24.2 31.5" stroke="#27272A" stroke-width="2.8" stroke-linecap="round"/>
                <path d="M29.8 17.1 C30.7 21.6, 30.7 26.4, 29.8 30.9" stroke="#27272A" stroke-width="2.7" stroke-linecap="round"/>

                <!-- Đầu ong tròn thân thiện -->
                <circle cx="17.8" cy="22.5" r="6.4" fill="url(#snpBeeHead)"/>
                <!-- Má hồng nhẹ -->
                <ellipse cx="15.2" cy="24.2" rx="1.6" ry="1" fill="#FB7185" opacity="0.55"/>
                <ellipse cx="20.4" cy="24.2" rx="1.6" ry="1" fill="#FB7185" opacity="0.55"/>
                <!-- Đôi mắt cười thân thiện -->
                <path d="M14.4 21.6 C14.9 20.5, 16.1 20.5, 16.6 21.6" stroke="#18181B" stroke-width="1.35" stroke-linecap="round"/>
                <path d="M18.8 21.6 C19.3 20.5, 20.5 20.5, 21 21.6" stroke="#18181B" stroke-width="1.35" stroke-linecap="round"/>
                <!-- Râu ong mảnh -->
                <path d="M16.2 16.6 C15.2 13.6, 13.4 12.6, 12 13" stroke="#57341B" stroke-width="1.35" stroke-linecap="round"/>
                <circle cx="11.8" cy="13" r="1.2" fill="#57341B"/>
                <path d="M19.2 16.4 C19 13.4, 17.8 12, 16.5 11.8" stroke="#57341B" stroke-width="1.35" stroke-linecap="round"/>
                <circle cx="16.3" cy="11.8" r="1.2" fill="#57341B"/>

                <!-- Cánh trước (trắng bán trong suốt) -->
                <ellipse class="snp-wing snp-wing-front" cx="25" cy="11.5" rx="6.5" ry="9.5" transform="rotate(10 25 11.5)" fill="url(#snpWingGrad)" stroke="rgba(17,17,17,0.12)" stroke-width="0.8"/>
            </svg>
        </div>
    </div>

    <!-- Layer C: Dynamic User Profile Button (Tương tác mở menu tài khoản / hồ sơ) -->
    <button
        class="snp-profile-btn u040-me w-100 border-0 text-start d-flex align-items-center"
        type="button"
        id="sidebarUserMenuBtn"
        data-bs-toggle="dropdown"
        data-bs-display="static"
        aria-expanded="false"
        aria-label="<?= htmlspecialchars($snpTitleAttr) ?>"
        title="<?= htmlspecialchars($snpTitleAttr) ?>"
    >
        <div class="snp-avatar-3d" aria-hidden="true">
            <?php if ($snpLoggedIn): ?>
                <?= htmlspecialchars($snpInitial) ?>
            <?php else: ?>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            <?php endif; ?>
        </div>
        <span class="snp-profile-text flex-grow-1 overflow-hidden">
            <strong class="snp-name d-block text-truncate"><?= htmlspecialchars($snpName) ?></strong>
            <small class="snp-meta d-block text-truncate"><?= htmlspecialchars($snpMeta) ?></small>
        </span>
        <svg class="u040-chevron flex-shrink-0 ms-auto" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"></polyline></svg>
    </button>
