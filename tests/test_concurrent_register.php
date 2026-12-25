<?php
/**
 * PolyMee - Kiểm thử tranh chấp đăng ký ca trực đồng thời (Race Condition / Overbooking)
 * Mô phỏng 2 CTV bấm đăng ký cùng 1 ca chỉ còn đúng 1 slot tại cùng thời điểm bằng 2 tiến trình PHP song song.
 */

declare(strict_types=1);

chdir(dirname(__DIR__));
require_once 'config/config.php';
require_once 'config/database.php';
require_once APP_ROOT . '/core/Database.php';
require_once APP_ROOT . '/app/models/BaseModel.php';
require_once APP_ROOT . '/app/models/ShiftModel.php';

// Chế độ worker con: thực thi đăng ký ngay tại thời điểm đồng bộ
if (($argv[1] ?? '') === '--worker') {
    $shiftId = (int)($argv[2] ?? 0);
    $userId = (int)($argv[3] ?? 0);
    $startAt = (float)($argv[4] ?? 0);
    while (microtime(true) < $startAt) {
        usleep(1000);
    }
    $model = new ShiftModel();
    $res = $model->registerUserForShift($shiftId, $userId);
    echo json_encode($res, JSON_UNESCAPED_UNICODE);
    exit(0);
}

echo "========================================================\n";
echo "  POLYMEE - KIỂM THỬ ĐĂNG KÝ CA ĐỒNG THỜI (2 CTV / 1 SLOT)\n";
echo "========================================================\n\n";

$db = Database::getInstance()->getConnection();
$eventId = (int)$db->query("SELECT id FROM events ORDER BY id ASC LIMIT 1")->fetchColumn();
$users = $db->query("SELECT id FROM users WHERE role_id IN (4, 6) AND is_active = 1 ORDER BY id ASC LIMIT 2")->fetchAll(PDO::FETCH_COLUMN);

if ($eventId <= 0 || count($users) < 2) {
    echo "[FAIL] Không đủ dữ liệu sự kiện hoặc CTV để chạy kiểm thử.\n";
    exit(1);
}

$u1 = (int)$users[0];
$u2 = (int)$users[1];

// Tạo 1 ca trực thử nghiệm chỉ có đúng target_qty = 1 vào thời điểm không trùng lịch ai
$stmt = $db->prepare("INSERT INTO shifts (event_id, name, start_time, end_time, target_qty, approved_qty, shift_type) VALUES (:eid, 'Ca Test Race Condition', '2029-05-01 08:00:00', '2029-05-01 11:00:00', 1, 0, 'FACILITY')");
$stmt->execute([':eid' => $eventId]);
$testShiftId = (int)$db->lastInsertId();

try {
    $syncTime = microtime(true) + 0.25;
    $phpBin = escapeshellarg(PHP_BINARY);
    $script = escapeshellarg(__FILE__);

    $pipes1 = [];
    $pipes2 = [];
    $p1 = proc_open("{$phpBin} {$script} --worker {$testShiftId} {$u1} {$syncTime}", [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes1);
    $p2 = proc_open("{$phpBin} {$script} --worker {$testShiftId} {$u2} {$syncTime}", [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes2);

    $out1 = stream_get_contents($pipes1[1]);
    $out2 = stream_get_contents($pipes2[1]);
    fclose($pipes1[1]);
    fclose($pipes1[2]);
    fclose($pipes2[1]);
    fclose($pipes2[2]);
    proc_close($p1);
    proc_close($p2);

    $r1 = json_decode(trim((string)$out1), true) ?: [];
    $r2 = json_decode(trim((string)$out2), true) ?: [];

    $statuses = [$r1['status'] ?? null, $r2['status'] ?? null];
    sort($statuses);

    $approvedCount = (int)$db->query("SELECT COUNT(*) FROM shift_assignments WHERE shift_id = {$testShiftId} AND status = 'Approved'")->fetchColumn();
    $waitlistCount = (int)$db->query("SELECT COUNT(*) FROM shift_assignments WHERE shift_id = {$testShiftId} AND status = 'Waitlist'")->fetchColumn();
    $shiftApprovedQty = (int)$db->query("SELECT approved_qty FROM shifts WHERE id = {$testShiftId}")->fetchColumn();

    $pass1 = (!empty($r1['success']) && !empty($r2['success']));
    $pass2 = ($statuses === ['Approved', 'Waitlist']);
    $pass3 = ($approvedCount === 1 && $waitlistCount === 1 && $shiftApprovedQty === 1);

    echo ($pass1 ? "[PASS]" : "[FAIL]") . " Cả 2 tiến trình CTV xử lý hoàn tất không lỗi khóa DB\n";
    echo ($pass2 ? "[PASS]" : "[FAIL]") . " 1 CTV vào chính thức (Approved), 1 CTV vào dự phòng (Waitlist): " . json_encode($statuses) . "\n";
    echo ($pass3 ? "[PASS]" : "[FAIL]") . " Không bị overbooking (approved={$approvedCount}, waitlist={$waitlistCount}, shifts.approved_qty={$shiftApprovedQty}, target=1)\n";

    // Kiểm tra thêm: CTV bấm đúp cùng 1 ca lần nữa bị chặn an toàn
    $dupRes = (new ShiftModel())->registerUserForShift($testShiftId, $u1);
    $pass4 = empty($dupRes['success']);
    echo ($pass4 ? "[PASS]" : "[FAIL]") . " Chặn đăng ký trùng lặp cùng 1 CTV: " . ($dupRes['message'] ?? '') . "\n";

    $ok = $pass1 && $pass2 && $pass3 && $pass4;
} finally {
    // Dọn sạch dữ liệu thử nghiệm
    $db->prepare("DELETE FROM shift_assignments WHERE shift_id = :sid")->execute([':sid' => $testShiftId]);
    $db->prepare("DELETE FROM shifts WHERE id = :sid")->execute([':sid' => $testShiftId]);
}

echo "\n========================================================\n";
echo $ok ? "  KẾT QUẢ CONCURRENCY: 4 PASS / 0 FAIL\n" : "  KẾT QUẢ CONCURRENCY: FAILED\n";
echo "========================================================\n";
exit($ok ? 0 : 1);
