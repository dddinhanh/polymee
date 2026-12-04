<?php
/**
 * PolyMee — BeeSidebarAnimation
 * Micro-animation chú ong Apple-style tối giản bay nhẹ trong khoảng trống Sidebar
 */
?>
<div class="bee-sidebar-stage" aria-hidden="true">
    <!-- Đường bay nét đứt mảnh ngắn phía sau -->
    <svg class="bee-flight-trail" viewBox="0 0 180 88" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path
            class="bee-trail-path"
            d="M28 48 C54 16, 86 16, 94 44 C102 72, 134 72, 154 40 C134 18, 104 22, 92 44 C80 66, 48 68, 28 48 Z"
            stroke="currentColor"
            stroke-width="1.25"
            stroke-linecap="round"
            stroke-dasharray="3 5"
        />
    </svg>

    <!-- Chú ong Vector 2D mềm mại (GPU-composited transform) -->
    <div class="bee-flight-mover">
        <svg class="bee-actor" viewBox="0 0 40 32" fill="none" xmlns="http://www.w3.org/2000/svg">
            <!-- Cánh sau (trắng trong mờ) -->
            <ellipse class="bee-wing bee-wing-back" cx="18" cy="10" rx="5.5" ry="7.5" transform="rotate(-18 18 10)" fill="rgba(255,255,255,0.72)" stroke="rgba(24,24,27,0.14)" stroke-width="0.9"/>
            <!-- Ngòi nhỏ mềm -->
            <path d="M8.5 18.5 L5.5 19.2 L8.8 20.5 Z" fill="#18181B"/>
            <!-- Thân ong vàng ấm -->
            <ellipse cx="18.5" cy="19" rx="10.2" ry="7" fill="#FBBF24"/>
            <!-- Sọc đen tối giản -->
            <path d="M14 12.6 C13.2 16.5, 13.2 21.5, 14 25.4" stroke="#18181B" stroke-width="2.4" stroke-linecap="round"/>
            <path d="M19.2 12.1 C18.5 16.4, 18.5 21.6, 19.2 25.9" stroke="#18181B" stroke-width="2.4" stroke-linecap="round"/>
            <!-- Đầu ong & mắt -->
            <circle cx="27.2" cy="18.5" r="4.4" fill="#18181B"/>
            <circle cx="28.6" cy="17.8" r="1" fill="#FFFFFF"/>
            <!-- Râu ong mảnh -->
            <path d="M28.5 14.5 C29.5 12.2, 31.2 11.4, 32.2 11.6" stroke="#18181B" stroke-width="1.1" stroke-linecap="round"/>
            <path d="M26.8 14.3 C27.2 12, 28.4 10.8, 29.6 10.7" stroke="#18181B" stroke-width="1.1" stroke-linecap="round"/>
            <!-- Cánh trước (trắng trong mờ) -->
            <ellipse class="bee-wing bee-wing-front" cx="20.5" cy="11" rx="6" ry="8" transform="rotate(14 20.5 11)" fill="rgba(255,255,255,0.88)" stroke="rgba(24,24,27,0.16)" stroke-width="0.9"/>
        </svg>
    </div>

    <!-- Biểu tượng tĩnh khi Sidebar thu gọn -->
    <div class="bee-collapsed-static" title="PolyMee">
        <svg viewBox="0 0 40 32" width="22" height="18" fill="none" xmlns="http://www.w3.org/2000/svg">
            <ellipse cx="18.5" cy="19" rx="10.2" ry="7" fill="#FBBF24"/>
            <path d="M14 12.6 C13.2 16.5, 13.2 21.5, 14 25.4" stroke="#18181B" stroke-width="2.4" stroke-linecap="round"/>
            <path d="M19.2 12.1 C18.5 16.4, 18.5 21.6, 19.2 25.9" stroke="#18181B" stroke-width="2.4" stroke-linecap="round"/>
            <circle cx="27.2" cy="18.5" r="4.4" fill="#18181B"/>
            <ellipse cx="20.5" cy="11" rx="6" ry="8" transform="rotate(14 20.5 11)" fill="rgba(255,255,255,0.88)" stroke="rgba(24,24,27,0.16)" stroke-width="0.9"/>
        </svg>
    </div>
</div>
