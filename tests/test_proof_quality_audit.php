<?php
/**
 * PolyMee - Kiểm thử AI Quét 50 ảnh minh chứng, Chất lượng hình ảnh & Logo FPT Polytechnic
 * Chạy: php tests/test_proof_quality_audit.php
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../app/helpers/RolePermissionHelper.php';
require_once __DIR__ . '/../app/services/ActivityLogService.php';
require_once __DIR__ . '/../app/services/AiEventAnalyticsService.php';
require_once __DIR__ . '/../app/services/ProofQualityAuditService.php';
require_once __DIR__ . '/../app/services/ai/AiSchemaService.php';
require_once __DIR__ . '/../app/services/ai/AiPolicyEngine.php';
require_once __DIR__ . '/../app/services/ai/AiEventBus.php';
require_once __DIR__ . '/../app/services/ai/AiKnowledgeService.php';
require_once __DIR__ . '/../app/services/ai/AiToolRegistry.php';
require_once __DIR__ . '/../app/services/ai/AiToolGateway.php';

$pass = 0;
$fail = 0;

function pqAssert(string $name, bool $cond, string $detail = ''): void
{
    global $pass, $fail;
    if ($cond) {
        $pass++;
        echo " [PASS] {$name}\n";
    } else {
        $fail++;
        echo " [FAIL] {$name}" . ($detail !== '' ? " -> {$detail}" : '') . "\n";
    }
}

/**
 * Tạo ảnh PNG tổng hợp bằng GD với các thông số kiểm soát được (độ phân giải, độ sáng, độ nét, logo FPT 3 màu).
 */
function makeSyntheticProofImage(int $w, int $h, array $opts = []): string
{
    $img = imagecreatetruecolor($w, $h);
    $mode = $opts['mode'] ?? 'sharp';
    $seed = (int)($opts['seed'] ?? 1);

    if ($mode === 'dark') {
        $bg = imagecolorallocate($img, 12, 14, 18);
        imagefilledrectangle($img, 0, 0, $w - 1, $h - 1, $bg);
    } elseif ($mode === 'overexposed') {
        $bg = imagecolorallocate($img, 250, 250, 252);
        imagefilledrectangle($img, 0, 0, $w - 1, $h - 1, $bg);
    } elseif ($mode === 'blurry') {
        $bg = imagecolorallocate($img, 128, 130, 134);
        imagefilledrectangle($img, 0, 0, $w - 1, $h - 1, $bg);
        $soft = imagecolorallocate($img, 132, 133, 136);
        imagefilledrectangle($img, (int)($w * 0.2), (int)($h * 0.2), (int)($w * 0.8), (int)($h * 0.8), $soft);
    } else {
        // Ảnh sắc nét với họa tiết khác nhau theo seed để dHash không bị trùng
        $bg = imagecolorallocate($img, 115 + ($seed % 30), 120 + (($seed * 3) % 30), 130);
        imagefilledrectangle($img, 0, 0, $w - 1, $h - 1, $bg);
        $c1 = imagecolorallocate($img, 220, 225, 235);
        $c2 = imagecolorallocate($img, 45, 50, 62);
        for ($i = 0; $i < 18; $i++) {
            $x1 = (($seed * 73 + $i * 67) % max(10, $w - 120)) + 20;
            $y1 = (($seed * 41 + $i * 53) % max(10, $h - 120)) + 60;
            $color = ($i % 2 === 0) ? $c1 : $c2;
            imagefilledrectangle($img, $x1, $y1, min($w - 1, $x1 + 55), min($h - 1, $y1 + 45), $color);
        }
        // Tạo pattern 8 vùng phân tách theo bit của seed để mỗi ảnh có dHash khác nhau rõ rệt
        for ($b = 0; $b < 8; $b++) {
            $colIdx = $b % 4;
            $rowIdx = intdiv($b, 4);
            $bw = intdiv($w, 4);
            $bh = intdiv($h - 140, 2);
            $bx = $colIdx * $bw;
            $by = 140 + ($rowIdx * $bh);
            $fill = ((($seed * 37) >> $b) & 1) ? $c1 : $c2;
            imagefilledrectangle($img, $bx + 8, $by + 8, $bx + $bw - 8, $by + $bh - 8, $fill);
        }
    }

    // Gắn Logo FPT 3 màu (Xanh dương #0066B3, Cam #F37021, Xanh lá #0FA958) vào góc
    if (!empty($opts['with_fpt_logo'])) {
        $corner = $opts['logo_corner'] ?? 'top-left';
        $lw = max(36, (int)round($w * 0.12));
        $lh = max(18, (int)round($h * 0.06));
        $ox = str_contains($corner, 'right') ? ($w - $lw - 12) : 12;
        $oy = str_contains($corner, 'bottom') ? ($h - $lh - 12) : 12;

        $blue = imagecolorallocate($img, 0, 102, 179);
        $orange = imagecolorallocate($img, 243, 112, 33);
        $green = imagecolorallocate($img, 15, 169, 88);
        $third = max(10, (int)floor($lw / 3));

        imagefilledrectangle($img, $ox, $oy, $ox + $third - 2, $oy + $lh, $blue);
        imagefilledrectangle($img, $ox + $third, $oy, $ox + ($third * 2) - 2, $oy + $lh, $orange);
        imagefilledrectangle($img, $ox + ($third * 2), $oy, $ox + $lw, $oy + $lh, $green);
    }

    ob_start();
    imagepng($img);
    $bytes = (string)ob_get_clean();
    unset($img);
    return $bytes;
}

echo "========================================================\n";
echo "  POLYMEE - TEST AI QUÉT 50 ẢNH, CHẤT LƯỢNG & LOGO FPT\n";
echo "========================================================\n\n";

$pdo = Database::getInstance()->getConnection();
AiSchemaService::ensure($pdo);
$svc = new ProofQualityAuditService($pdo);

$tmpDirPass = sys_get_temp_dir() . '/polymee_proof_pass_' . uniqid('', true);
$tmpDirFail = sys_get_temp_dir() . '/polymee_proof_fail_' . uniqid('', true);
@mkdir($tmpDirPass, 0777, true);
@mkdir($tmpDirFail, 0777, true);

$createdReportIds = [];

try {
    // ---------------------------------------------------------
    // CASE 1: Bộ 50 ảnh đạt chuẩn (1280x720, sắc nét, không trùng, đủ Logo FPT góc trên trái)
    // ---------------------------------------------------------
    for ($i = 1; $i <= 50; $i++) {
        $png = makeSyntheticProofImage(1280, 720, [
            'mode' => 'sharp',
            'seed' => $i * 17,
            'with_fpt_logo' => true,
            'logo_corner' => 'top-left',
        ]);
        file_put_contents($tmpDirPass . sprintf('/event_%02d.png', $i), $png);
    }

    $resPass = $svc->auditAssignment(1, [
        'local_dir' => $tmpDirPass,
        'target_count' => 50,
        'audited_by' => 1,
        'persist' => true,
    ]);
    if (!empty($resPass['report_id'])) {
        $createdReportIds[] = (int)$resPass['report_id'];
    }

    pqAssert('1a. Quét đủ 50/50 ảnh từ thư mục', ($resPass['total_images'] ?? 0) === 50 && !empty($resPass['quantity_ok']), 'Total=' . ($resPass['total_images'] ?? 0));
    pqAssert('1b. Tất cả 50/50 ảnh nhận diện đúng Logo FPT', ($resPass['logo_ok_count'] ?? 0) === 50, 'LogoOK=' . ($resPass['logo_ok_count'] ?? 0));
    pqAssert('1c. Nhận diện đúng góc gắn Logo chủ đạo (top-left)', ($resPass['dominant_logo_corner'] ?? '') === 'top-left');
    pqAssert('1d. Không có ảnh mờ / tối / độ phân giải thấp / trùng góc', ($resPass['blurry_count'] ?? 1) === 0 && ($resPass['dark_count'] ?? 1) === 0 && ($resPass['low_res_count'] ?? 1) === 0 && ($resPass['duplicate_count'] ?? 1) === 0);
    pqAssert('1e. Trạng thái tổng hợp PASS & Điểm >= 95', ($resPass['status'] ?? '') === 'PASS' && (int)($resPass['overall_score'] ?? 0) >= 95, 'Status=' . ($resPass['status'] ?? '') . ' Score=' . ($resPass['overall_score'] ?? 0));

    // ---------------------------------------------------------
    // CASE 2: Bộ ảnh lỗi (Thiếu số lượng 10/50, mờ, tối, cháy sáng, độ phân giải thấp, trùng dHash, thiếu Logo FPT)
    // ---------------------------------------------------------
    $defectiveSpecs = [
        '01_low_res.png'     => makeSyntheticProofImage(320, 240, ['mode' => 'sharp', 'seed' => 1, 'with_fpt_logo' => true]),
        '02_dark.png'        => makeSyntheticProofImage(1280, 720, ['mode' => 'dark', 'seed' => 2, 'with_fpt_logo' => false]),
        '03_overexposed.png' => makeSyntheticProofImage(1280, 720, ['mode' => 'overexposed', 'seed' => 3, 'with_fpt_logo' => false]),
        '04_blurry.png'      => makeSyntheticProofImage(1280, 720, ['mode' => 'blurry', 'seed' => 4, 'with_fpt_logo' => true]),
        '05_dup_a.png'       => makeSyntheticProofImage(1280, 720, ['mode' => 'sharp', 'seed' => 99, 'with_fpt_logo' => true]),
        '06_dup_b.png'       => makeSyntheticProofImage(1280, 720, ['mode' => 'sharp', 'seed' => 99, 'with_fpt_logo' => true]),
        '07_no_logo_1.png'   => makeSyntheticProofImage(1280, 720, ['mode' => 'sharp', 'seed' => 11, 'with_fpt_logo' => false]),
        '08_no_logo_2.png'   => makeSyntheticProofImage(1280, 720, ['mode' => 'sharp', 'seed' => 22, 'with_fpt_logo' => false]),
        '09_ok_1.png'        => makeSyntheticProofImage(1280, 720, ['mode' => 'sharp', 'seed' => 33, 'with_fpt_logo' => true, 'logo_corner' => 'bottom-right']),
        '10_ok_2.png'        => makeSyntheticProofImage(1280, 720, ['mode' => 'sharp', 'seed' => 44, 'with_fpt_logo' => true, 'logo_corner' => 'bottom-right']),
    ];
    foreach ($defectiveSpecs as $fname => $bytes) {
        file_put_contents($tmpDirFail . '/' . $fname, $bytes);
    }

    $resFail = $svc->auditAssignment(1, [
        'local_dir' => $tmpDirFail,
        'target_count' => 50,
        'audited_by' => 1,
        'persist' => true,
    ]);
    if (!empty($resFail['report_id'])) {
        $createdReportIds[] = (int)$resFail['report_id'];
    }

    pqAssert('2a. Phát hiện thiếu số lượng (< 50 files)', ($resFail['total_images'] ?? 0) === 10 && empty($resFail['quantity_ok']));
    pqAssert('2b. Phát hiện ảnh độ phân giải thấp (LOW_RES)', ($resFail['low_res_count'] ?? 0) >= 1);
    pqAssert('2c. Phát hiện ảnh quá tối (TOO_DARK)', ($resFail['dark_count'] ?? 0) >= 1);
    pqAssert('2d. Phát hiện ảnh cháy sáng (OVEREXPOSED)', ($resFail['overexposed_count'] ?? 0) >= 1);
    pqAssert('2e. Phát hiện ảnh mờ nhòe (BLURRY)', ($resFail['blurry_count'] ?? 0) >= 1);
    pqAssert('2f. Phát hiện ảnh trùng góc chụp (DUPLICATE_SHOT)', ($resFail['duplicate_count'] ?? 0) >= 1);
    pqAssert('2g. Phát hiện các ảnh thiếu Logo FPT (LOGO_MISSING)', ($resFail['logo_missing_count'] ?? 0) >= 4, 'Missing=' . ($resFail['logo_missing_count'] ?? 0));
    pqAssert('2h. Trạng thái tổng hợp FAIL cho bộ ảnh lỗi', ($resFail['status'] ?? '') === 'FAIL');

    // ---------------------------------------------------------
    // CASE 3: Kiểm tra lưu DB & đọc lại getLatestReport()
    // ---------------------------------------------------------
    $latest = $svc->getLatestReport(1);
    pqAssert('3. Lưu & truy xuất báo cáo quét ảnh từ CSDL (proof_audit_reports + proof_image_checks)', !empty($latest) && (int)$latest['id'] === (int)($resFail['report_id'] ?? 0) && count($latest['items'] ?? []) === 10);

    // ---------------------------------------------------------
    // CASE 4: Kiểm tra RBAC qua AiToolGateway
    // ---------------------------------------------------------
    $adminActor = ['id' => 1, 'role_id' => 1, 'role_name' => 'Admin', 'full_name' => 'Admin'];
    $adminPerms = RolePermissionHelper::getPermissions($adminActor);
    $ctvActor = ['id' => 3, 'role_id' => 4, 'role_name' => 'Student', 'full_name' => 'CTV'];
    $ctvPerms = RolePermissionHelper::getPermissions($ctvActor);

    $gwAdmin = AiToolGateway::invoke('audit_proof_images_quality', ['assignment_id' => 1, 'local_dir' => $tmpDirPass, 'target_count' => 50], $adminActor, $adminPerms, 'test');
    if (!empty($gwAdmin['data']['report_id'])) {
        $createdReportIds[] = (int)$gwAdmin['data']['report_id'];
    }
    pqAssert('4a. AiToolGateway cho phép Admin/Giảng viên gọi audit_proof_images_quality', ($gwAdmin['status'] ?? '') === 'executed' && ($gwAdmin['data']['status'] ?? '') === 'PASS');

    $gwCtv = AiToolGateway::invoke('audit_proof_images_quality', ['assignment_id' => 1], $ctvActor, $ctvPerms, 'test');
    pqAssert('4b. AiToolGateway chặn CTV gọi audit_proof_images_quality (RBAC denied_rbac)', ($gwCtv['status'] ?? '') === 'denied' && ($gwCtv['policy_decision'] ?? '') === 'denied_rbac');

    // ---------------------------------------------------------
    // CASE 5: Chống tái sử dụng ảnh từ sự kiện/hồ sơ trước (Cross-event dHash Reuse)
    // ---------------------------------------------------------
    $reuseDir = sys_get_temp_dir() . '/polymee_proof_reuse_' . uniqid('', true);
    @mkdir($reuseDir, 0777, true);
    copy($tmpDirPass . '/event_01.png', $reuseDir . '/reused_from_prev.png');
    $resReuse = $svc->auditAssignment(2, [
        'local_dir' => $reuseDir,
        'target_count' => 1,
        'audited_by' => 1,
        'persist' => true,
    ]);
    if (!empty($resReuse['report_id'])) {
        $createdReportIds[] = (int)$resReuse['report_id'];
    }
    $reusedFlags = $resReuse['items'][0]['flags'] ?? [];
    pqAssert('5. Phát hiện ảnh tái sử dụng từ hồ sơ/sự kiện trước (REUSED_FROM_PREVIOUS_EVENT)', ($resReuse['reused_count'] ?? 0) >= 1 && in_array('REUSED_FROM_PREVIOUS_EVENT', $reusedFlags, true));
    foreach (glob($reuseDir . '/*') ?: [] as $rf) { @unlink($rf); }
    @rmdir($reuseDir);

    // ---------------------------------------------------------
    // CASE 6: Proactive Event Bus tự động quét & phát cảnh báo khi CTV nộp minh chứng
    // ---------------------------------------------------------
    $busRes = AiEventBus::emit('proof.submitted', 'test_proof_audit', [
        'assignment_id' => 1,
        'shift_name' => 'Ca Media Test',
        'run_quality_audit' => true,
        'local_dir' => $tmpDirFail,
        'target_count' => 50,
    ]);
    $createdAlertId = $busRes['alert']['id'] ?? '';
    $createdEvtId = $busRes['event']['id'] ?? '';
    if (!empty($busRes['alert'])) {
        // Dọn report tạm vừa sinh nếu có
        $lastRep = $svc->getLatestReport(1);
        if (!empty($lastRep['id'])) {
            $createdReportIds[] = (int)$lastRep['id'];
        }
    }
    pqAssert('6. AiEventBus proof.submitted tự động quét & sinh cảnh báo ai_alerts', !empty($createdAlertId) && str_contains((string)($busRes['alert']['title'] ?? ''), '10/50'));
    if ($createdAlertId !== '') {
        $pdo->prepare("DELETE FROM ai_alerts WHERE id = :id")->execute([':id' => $createdAlertId]);
    }
    if ($createdEvtId !== '') {
        $pdo->prepare("DELETE FROM system_events WHERE id = :id")->execute([':id' => $createdEvtId]);
    }

    // ---------------------------------------------------------
    // CASE 7: VisionClient trả cấu trúc fallback an toàn
    // ---------------------------------------------------------
    pqAssert('7. VisionClient tích hợp trong báo cáo (vision_audit metadata)', isset($resPass['vision_audit']) && array_key_exists('available', $resPass['vision_audit']));
} finally {
    // Dọn dẹp thư mục ảnh tạm & bản ghi DB kiểm thử
    foreach ([$tmpDirPass, $tmpDirFail] as $dir) {
        if (is_dir($dir)) {
            foreach (glob($dir . '/*') ?: [] as $f) {
                @unlink($f);
            }
            @rmdir($dir);
        }
    }
    foreach ($createdReportIds as $rid) {
        $pdo->prepare("DELETE FROM proof_image_checks WHERE report_id = :rid")->execute([':rid' => $rid]);
        $pdo->prepare("DELETE FROM proof_audit_reports WHERE id = :rid")->execute([':rid' => $rid]);
    }
    try {
        $pdo->exec("DELETE FROM ai_audit_logs WHERE tool_name = 'audit_proof_images_quality' AND source = 'test'");
    } catch (\Throwable $e) {}
}

echo "\n========================================================\n";
echo "  KẾT QUẢ KIỂM THỬ QUÉT 50 ẢNH & LOGO FPT: {$pass} PASS / {$fail} FAIL\n";
echo "========================================================\n";
exit($fail > 0 ? 1 : 0);
