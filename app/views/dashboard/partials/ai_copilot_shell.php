<?php
/**
 * PolyMee AI-Native Copilot Drawer & ⌘K Command Bar
 * - Context-Aware Right Copilot Panel (có thể mở rộng 420px -> 740px, ghi nhớ sessionStorage, hỗ trợ giọng nói vi-VN)
 * - Global ⌘K Command Bar để ra lệnh bằng ngôn ngữ tự nhiên từ bất kỳ màn hình nào
 */
declare(strict_types=1);
$aiRoleCode = $perms['role'] ?? 'CTV';
$aiPolicyMode = $aiNativeState['settings']['policy_mode'] ?? 'balanced';
$aiKillSwitch = !empty($aiNativeState['settings']['kill_switch']);
?>

<!-- =========================================================
     0. FLOATING AI COPILOT & ⌘K LAUNCHER (ACCESSIBLE EVERYWHERE)
     ========================================================= -->
<div class="position-fixed d-flex align-items-center gap-2" style="right: 20px; bottom: 20px; z-index: 1045;">
    <button type="button" class="btn btn-white bg-white border shadow-sm rounded-pill px-3 py-2 d-none d-md-inline-flex align-items-center gap-1.5 fw-semibold" style="font-size: 12px; color: #111827;" onclick="PolyMeeAiNative.openCommandBar()" title="Mở AI Command Bar (⌘K / Ctrl+K)">
        <i class="bi bi-command"></i>
        <span>⌘K</span>
    </button>
    <button type="button" class="btn btn-dark shadow-sm rounded-pill px-3.5 py-2 d-inline-flex align-items-center gap-2 fw-semibold" style="font-size: 12.5px; background: #111111;" onclick="PolyMeeAiNative.openCopilot()" title="Mở AI Copilot theo ngữ cảnh">
        <i class="bi bi-stars" style="color: #FB923C;"></i>
        <span>AI Copilot</span>
    </button>
</div>

<!-- =========================================================
     1. CONTEXTUAL AI COPILOT DRAWER (SLIDE-OVER & EXPANDABLE)
     ========================================================= -->
<div class="offcanvas offcanvas-end border-0 shadow-lg" tabindex="-1" id="aiCopilotDrawer" aria-labelledby="aiCopilotDrawerLabel" style="width: 440px; max-width: 96vw; background: #FFFFFF;">
    <div class="offcanvas-header border-bottom px-3.5 py-3" style="background: #111111; color: #FFFFFF;">
        <div class="d-flex align-items-center gap-2.5 min-w-0">
            <span class="rounded-3 d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 34px; height: 34px; background: var(--color-primary); color: #FFFFFF;">
                <i class="bi bi-stars"></i>
            </span>
            <div class="min-w-0">
                <div class="d-flex align-items-center gap-1.5">
                    <h6 class="offcanvas-title fw-bold mb-0 text-white text-truncate" id="aiCopilotDrawerLabel" style="font-size: 14px;">PolyMee AI Copilot</h6>
                    <span id="aiCopilotContextBadge" class="badge rounded-pill" style="background: rgba(255,255,255,0.14); color: #FDBA74; font-size: 10px;">Lịch Hoạt Động</span>
                    <span id="aiCopilotSelectionBadge" class="badge rounded-pill d-none" style="background: rgba(16,185,129,0.22); color: #A7F3D0; font-size: 10px;">0 bản ghi</span>
                </div>
                <div class="d-flex align-items-center gap-2 text-white-50" style="font-size: 10.5px;">
                    <span>Model: <strong id="aiCopilotModelText" class="text-white"><?= UiHelper::e((string)($aiNativeState['settings']['active_model'] ?? 'deepseek-flash')) ?></strong></span>
                    <span>•</span>
                    <span>Policy: <strong id="aiCopilotPolicyText" class="text-white"><?= UiHelper::e(strtoupper((string)$aiPolicyMode)) ?></strong></span>
                    <span>•</span>
                    <span id="aiCopilotKillIndicator"><?= $aiKillSwitch ? 'Kill Switch: ON' : 'Tool Gateway Ready' ?></span>
                </div>
            </div>
        </div>
        <div class="d-flex align-items-center gap-1 flex-shrink-0">
            <button type="button" class="btn btn-sm text-white-50 border-0 px-2" id="aiCopilotExpandBtn" onclick="PolyMeeAiNative.toggleCopilotWidth()" title="Mở rộng / Thu gọn khung chat" style="background: rgba(255,255,255,0.08); border-radius: 8px; font-size: 11px;">
                ⤢ Mở rộng
            </button>
            <button type="button" class="btn btn-sm text-white-50 border-0 px-2" onclick="PolyMeeAiNative.clearCopilotHistory()" title="Làm mới hội thoại" style="background: rgba(255,255,255,0.08); border-radius: 8px; font-size: 11px;">
                Làm mới
            </button>
            <button type="button" class="btn-close btn-close-white ms-1" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
    </div>

    <div class="offcanvas-body d-flex flex-column p-0 overflow-hidden" style="background: #F8FAFC;">
        <!-- Quick Context Prompts -->
        <div id="aiCopilotQuickPrompts" class="px-3 py-2 bg-white border-bottom d-flex flex-wrap gap-1.5 flex-shrink-0" style="border-color: var(--color-border) !important;"></div>

        <!-- Messages Stream -->
        <div id="aiCopilotMessages" class="flex-1 overflow-y-auto p-3 d-flex flex-column gap-2.5"></div>

        <!-- Composer -->
        <form onsubmit="event.preventDefault(); PolyMeeAiNative.submitCopilot();" class="p-3 bg-white border-top flex-shrink-0" style="border-color: var(--color-border) !important;">
            <div class="d-flex align-items-center justify-content-between mb-1.5 text-muted" style="font-size: 10.5px;">
                <span>Ngữ cảnh trang tự động · Generative UI · ⌘K</span>
                <span class="font-monospace">Enter để gửi</span>
            </div>
            <div class="d-flex align-items-end gap-2">
                <button type="button" id="aiCopilotVoiceBtn" onclick="PolyMeeAiNative.startVoiceInput()" class="btn btn-light border flex-shrink-0 d-inline-flex align-items-center justify-content-center" style="width: 36px; height: 36px; border-radius: 10px;" title="Nhập bằng giọng nói tiếng Việt">
                    <i class="bi bi-mic"></i>
                </button>
                <textarea id="aiCopilotInput" rows="2" class="form-control" style="font-size: 12.5px; resize: none; border-radius: 10px;" placeholder="Ra lệnh cho AI (VD: Thống kê ca thiếu CTV, kiểm tra phòng trống, tạo sự kiện...)..." onkeydown="if (event.key === 'Enter' && !event.shiftKey) { event.preventDefault(); PolyMeeAiNative.submitCopilot(); }"></textarea>
                <button type="submit" id="aiCopilotSendBtn" class="btn btn-dark flex-shrink-0 px-3 fw-semibold" style="height: 36px; border-radius: 10px; font-size: 12.5px;">
                    Gửi
                </button>
            </div>
        </form>
    </div>
</div>

<!-- =========================================================
     2. GLOBAL ⌘K COMMAND BAR MODAL
     ========================================================= -->
<div class="modal fade" id="aiCommandBarModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg overflow-hidden" style="border-radius: 18px;">
            <div class="p-3 border-bottom bg-white d-flex align-items-center gap-2.5">
                <i class="bi bi-search text-muted fs-5"></i>
                <input type="text" id="aiCommandBarInput" class="form-control border-0 shadow-none px-1" style="font-size: 14px;" placeholder="Nhập mục tiêu bằng tiếng Việt (VD: 'Thống kê ca thiếu CTV', 'Phòng nào đang trống?', 'Pre-Audit minh chứng')..." onkeydown="if (event.key === 'Enter') { event.preventDefault(); PolyMeeAiNative.submitCommandBar(); }">
                <kbd class="bg-light text-dark border px-2 py-1 rounded-2" style="font-size: 11px;">ESC</kbd>
                <button type="button" class="btn btn-dark btn-sm rounded-pill px-3 fw-semibold" onclick="PolyMeeAiNative.submitCommandBar()">Thực thi</button>
            </div>
            <div class="p-3 bg-light" style="max-height: 420px; overflow-y: auto;">
                <div class="text-muted fw-semibold text-uppercase mb-2" style="font-size: 10.5px; letter-spacing: 0.04em;">Lệnh nhanh theo ngữ cảnh</div>
                <div id="aiCommandBarPresets" class="d-flex flex-wrap gap-1.5 mb-3"></div>
                <div id="aiCommandBarResult" class="d-flex flex-column gap-2"></div>
            </div>
        </div>
    </div>
</div>
