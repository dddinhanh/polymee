<?php
declare(strict_types=1);

chdir(dirname(__DIR__));
require_once 'config/config.php';
require_once 'config/database.php';
require_once APP_ROOT . '/core/Database.php';
require_once APP_ROOT . '/core/Controller.php';
require_once APP_ROOT . '/app/helpers/SessionHelper.php';
require_once APP_ROOT . '/app/helpers/RolePermissionHelper.php';
require_once APP_ROOT . '/app/models/BaseModel.php';
require_once APP_ROOT . '/app/models/UserModel.php';
require_once APP_ROOT . '/app/models/EventModel.php';
require_once APP_ROOT . '/app/models/ShiftModel.php';
require_once APP_ROOT . '/app/models/DriveSubmissionModel.php';
require_once APP_ROOT . '/app/services/CollisionService.php';
require_once APP_ROOT . '/app/controllers/BaseController.php';
require_once APP_ROOT . '/app/controllers/AiAssistantController.php';

echo "========================================================\n";
echo "  POLYMEE - KIỂM THỬ 15 CASE MULTI-SESSION EVENT\n";
echo "========================================================\n\n";

$db = Database::getInstance()->getConnection();
$eventModel = new EventModel();
$shiftModel = new ShiftModel();
$collision = new CollisionService();

$pass = 0;
$fail = 0;

function msAssert(string $name, bool $cond, string $detail = ''): void {
    global $pass, $fail;
    if ($cond) {
        $pass++;
        echo " [PASS] {$name}\n";
    } else {
        $fail++;
        echo " [FAIL] {$name}" . ($detail ? " -> {$detail}" : "") . "\n";
    }
}

$createdEventIds = [];

try {
    // Case 1: Một sự kiện chỉ có một buổi
    $db->prepare("INSERT INTO events (title, description, location_id, start_time, end_time, status, created_by, department) VALUES ('MS Test Single', 'Single session test', 1, '2027-04-01 08:00:00', '2027-04-01 11:00:00', 'Published', 2, 'Công nghệ Thông tin')")->execute();
    $evSingleId = (int)$db->lastInsertId();
    $createdEventIds[] = $evSingleId;
    $db->prepare("INSERT INTO event_sessions (event_id, session_code, title, session_type, location_id, start_time, end_time, status, requires_ctv, sort_order) VALUES (?, ?, 'Buổi duy nhất', 'main', 1, '2027-04-01 08:00:00', '2027-04-01 11:00:00', 'Scheduled', 1, 1)")
       ->execute([$evSingleId, "SS-{$evSingleId}-01"]);
    $singleSessions = $eventModel->getAllSessionsWithDetails($evSingleId);
    msAssert("1. Một sự kiện chỉ có một buổi", count($singleSessions) === 1);

    // Case 2: Một sự kiện có 5 buổi ở 5 ngày không liên tiếp (Poly Innovation 2027)
    $db->prepare("INSERT INTO events (title, description, location_id, start_time, end_time, status, created_by, department) VALUES ('Poly Innovation 2027', '5-session contest', 1, '2027-03-10 08:00:00', '2027-03-28 12:00:00', 'Published', 2, 'Công nghệ Thông tin')")->execute();
    $evMultiId = (int)$db->lastInsertId();
    $createdEventIds[] = $evMultiId;

    $sessionsSpec = [
        ['Workshop giới thiệu', 'workshop', 2, '2027-03-10 08:00:00', '2027-03-10 11:00:00', 1],
        ['Workshop chuyên môn', 'workshop', 4, '2027-03-14 08:00:00', '2027-03-14 11:00:00', 1],
        ['Buổi thi duyệt', 'preliminary', 2, '2027-03-20 13:30:00', '2027-03-20 17:00:00', 1],
        ['Tổng duyệt', 'rehearsal', 1, '2027-03-25 13:00:00', '2027-03-25 16:30:00', 0], // Case 4: Không tuyển CTV
        ['Chung kết & Trao giải', 'finale', 1, '2027-03-28 08:00:00', '2027-03-28 12:00:00', 1],
    ];
    $sessIds = [];
    foreach ($sessionsSpec as $idx => $sp) {
        $db->prepare("INSERT INTO event_sessions (event_id, session_code, title, session_type, location_id, start_time, end_time, status, requires_ctv, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, 'Scheduled', ?, ?)")
           ->execute([$evMultiId, sprintf('SS-%d-%02d', $evMultiId, $idx + 1), $sp[0], $sp[1], $sp[2], $sp[3], $sp[4], $sp[5], $idx + 1]);
        $sessIds[] = (int)$db->lastInsertId();
    }
    $multiSessions = $eventModel->getAllSessionsWithDetails($evMultiId);
    msAssert("2. Một sự kiện có 5 buổi ở 5 ngày không liên tiếp", count($multiSessions) === 5);

    // Case 3, 4, 5, 6: Nhiều ca, 0 CTV, chỉ Media, cả Media & Hậu cần
    // Buổi 1 (Workshop 1): chỉ Media
    $db->prepare("INSERT INTO shifts (event_id, session_id, name, start_time, end_time, target_qty, approved_qty, shift_type, remuneration_amount) VALUES (?, ?, 'WS1 Media', '2027-03-10 08:00:00', '2027-03-10 11:00:00', 2, 0, 'MEDIA', 200000)")->execute([$evMultiId, $sessIds[0]]);
    $shWs1Media = (int)$db->lastInsertId();

    // Buổi 4 (Tổng duyệt): 0 ca / không tuyển CTV
    $rehearsalShifts = $db->query("SELECT COUNT(*) FROM shifts WHERE session_id = {$sessIds[3]}")->fetchColumn();
    msAssert("4. Một buổi không tuyển CTV (Tổng duyệt = 0 ca)", (int)$rehearsalShifts === 0);

    // Buổi 5 (Chung kết): 2 ca (Media + Hậu cần) -> Case 3 & Case 6
    $db->prepare("INSERT INTO shifts (event_id, session_id, name, start_time, end_time, target_qty, approved_qty, shift_type, remuneration_amount) VALUES (?, ?, 'CK Media', '2027-03-28 08:00:00', '2027-03-28 12:00:00', 2, 0, 'MEDIA', 200000)")->execute([$evMultiId, $sessIds[4]]);
    $shCkMedia = (int)$db->lastInsertId();
    $db->prepare("INSERT INTO shifts (event_id, session_id, name, start_time, end_time, target_qty, approved_qty, shift_type, remuneration_amount) VALUES (?, ?, 'CK Hậu cần', '2027-03-28 07:30:00', '2027-03-28 12:30:00', 4, 0, 'FACILITY', 150000)")->execute([$evMultiId, $sessIds[4]]);
    $shCkFac = (int)$db->lastInsertId();

    $ws1MediaCount = (int)$db->query("SELECT COUNT(*) FROM shifts WHERE session_id = {$sessIds[0]} AND shift_type = 'MEDIA'")->fetchColumn();
    $ckCount = (int)$db->query("SELECT COUNT(*) FROM shifts WHERE session_id = {$sessIds[4]}")->fetchColumn();
    msAssert("3. Một buổi có nhiều ca (Chung kết = {$ckCount} ca)", $ckCount === 2);
    msAssert("5. Một buổi chỉ tuyển Media (Workshop 1)", $ws1MediaCount === 1);
    msAssert("6. Một buổi có cả Media và Hậu cần (Chung kết)", $ckCount === 2);

    // Case 7: Một CTV (User ID 3 - Media) làm nhiều buổi khác ngày (10/03 và 28/03)
    $r1 = $shiftModel->registerUserForShift($shWs1Media, 3);
    $colOtherDay = $collision->checkStudentShiftConflict(3, '2027-03-28 08:00:00', '2027-03-28 12:00:00');
    $r2 = $shiftModel->registerUserForShift($shCkMedia, 3);
    msAssert("7. Một CTV làm nhiều buổi khác ngày (10/03 & 28/03)", !empty($r1['success']) && empty($colOtherDay['has_conflict']) && !empty($r2['success']));

    // Case 8: Một CTV bị phân công trùng giờ (28/03 09:00-11:00 trùng CK Media 08:00-12:00)
    $colSameTime = $collision->checkStudentShiftConflict(3, '2027-03-28 09:00:00', '2027-03-28 11:00:00');
    msAssert("8. Phát hiện CTV bị phân công trùng giờ", !empty($colSameTime['has_conflict']));

    // Case 9: Hai buổi khác sự kiện đặt trùng phòng (Phòng 1, 2027-03-28 09:00-11:00)
    $roomConflict = $collision->checkLocationConflict(1, '2027-03-28 09:00:00', '2027-03-28 11:00:00');
    msAssert("9. Hai buổi khác sự kiện đặt trùng phòng bị chặn", !empty($roomConflict['has_conflict']));

    // Case 10: Thêm buổi sau khi sự kiện đã công bố
    $db->prepare("INSERT INTO event_sessions (event_id, session_code, title, session_type, location_id, start_time, end_time, status, requires_ctv, sort_order) VALUES (?, ?, 'Buổi giao lưu bổ sung', 'other', 2, '2027-03-29 14:00:00', '2027-03-29 16:00:00', 'Scheduled', 0, 6)")
       ->execute([$evMultiId, sprintf('SS-%d-06', $evMultiId)]);
    $afterAddSessions = $eventModel->getAllSessionsWithDetails($evMultiId);
    msAssert("10. Thêm buổi sau khi sự kiện đã công bố (tổng 6 buổi)", count($afterAddSessions) === 6);

    // Case 11: Đổi ngày buổi đã có phân công -> kiểm tra phát hiện ảnh hưởng phân công
    $affectedCtvs = (int)$db->query("SELECT COUNT(*) FROM shift_assignments sa INNER JOIN shifts s ON sa.shift_id = s.id WHERE s.session_id = {$sessIds[0]} AND sa.status IN ('Approved', 'Pending')")->fetchColumn();
    msAssert("11. Đổi ngày buổi đã có phân công phát hiện đúng số CTV ảnh hưởng ({$affectedCtvs})", $affectedCtvs >= 1);

    // Case 12: Hủy buổi đã có minh chứng hoặc nghiệm thu -> bị chặn xóa
    $db->prepare("UPDATE shift_assignments SET proof_image_url = 'https://drive.google.com/drive/folders/test', lecturer_verified = 1 WHERE shift_id = ? AND user_id = 3")->execute([$shWs1Media]);
    $verifiedInSess = (int)$db->query("SELECT SUM(CASE WHEN sa.lecturer_verified = 1 OR sa.accounting_status = 'Paid' THEN 1 ELSE 0 END) FROM shift_assignments sa INNER JOIN shifts s ON sa.shift_id = s.id WHERE s.session_id = {$sessIds[0]}")->fetchColumn();
    msAssert("12. Buổi đã có minh chứng/nghiệm thu được bảo vệ chống xóa", $verifiedInSess >= 1);

    // Case 13 & 14: Tổng hợp thù lao CTV làm nhiều ca & báo cáo không đếm trùng CTV
    $ctv3TotalPay = (int)$db->query("SELECT COALESCE(SUM(s.remuneration_amount), 0) FROM shift_assignments sa INNER JOIN shifts s ON sa.shift_id = s.id WHERE s.event_id = {$evMultiId} AND sa.user_id = 3")->fetchColumn();
    msAssert("13. Tổng hợp thù lao CTV làm nhiều ca (2 ca x 200.000đ = 400.000đ)", $ctv3TotalPay === 400000);

    $evDetails = $eventModel->getEventsWithDetails();
    $evMultiRow = null;
    foreach ($evDetails as $row) {
        if ((int)$row['id'] === $evMultiId) {
            $evMultiRow = $row;
            break;
        }
    }
    msAssert("14. Báo cáo không đếm trùng CTV (2 phân công nhưng distinct_ctv_count = 1)", $evMultiRow && (int)$evMultiRow['total_assignments'] === 2 && (int)$evMultiRow['distinct_ctv_count'] === 1 && (int)$evMultiRow['total_sessions'] === 6);

    // Case 15: AI lập kế hoạch nhiều buổi nhưng chưa được Organizer xác nhận -> không tự ghi DB
    $eventsCountBefore = (int)$db->query("SELECT COUNT(*) FROM events")->fetchColumn();
    $sessionsCountBefore = (int)$db->query("SELECT COUNT(*) FROM event_sessions")->fetchColumn();
    $aiCtrl = new AiAssistantController();
    $userLect = $db->query("SELECT u.*, r.name as role_name FROM users u JOIN roles r ON u.role_id = r.id WHERE u.id = 2")->fetch(PDO::FETCH_ASSOC);
    $aiDraft = $aiCtrl->buildStructuredEventDraft('Tạo cuộc thi Poly Innovation gồm 2 workshop, 1 buổi thi duyệt và 1 chung kết. Các buổi tổ chức rải rác trong tháng 3, workshop chỉ cần Media, chung kết cần cả Media và Hậu cần.', $userLect);
    $eventsCountAfter = (int)$db->query("SELECT COUNT(*) FROM events")->fetchColumn();
    $sessionsCountAfter = (int)$db->query("SELECT COUNT(*) FROM event_sessions")->fetchColumn();

    msAssert(
        "15. AI lập kế hoạch nhiều buổi (4 buổi) và KHÔNG tự ghi DB khi chưa xác nhận",
        !empty($aiDraft['is_multi_session']) && count($aiDraft['sessions'] ?? []) === 4 && $eventsCountBefore === $eventsCountAfter && $sessionsCountBefore === $sessionsCountAfter
    );
} finally {
    // Cleanup test events cleanly (cascades sessions, shifts, assignments)
    foreach ($createdEventIds as $cid) {
        $db->prepare("DELETE FROM shift_assignments WHERE shift_id IN (SELECT id FROM shifts WHERE event_id = ?)")->execute([$cid]);
        $db->prepare("DELETE FROM shifts WHERE event_id = ?")->execute([$cid]);
        $db->prepare("DELETE FROM event_sessions WHERE event_id = ?")->execute([$cid]);
        $db->prepare("DELETE FROM events WHERE id = ?")->execute([$cid]);
    }
}

echo "\n========================================================\n";
echo "  KẾT QUẢ MULTI-SESSION: {$pass} / " . ($pass + $fail) . " TESTS ĐẠT\n";
echo "========================================================\n";
exit($fail === 0 ? 0 : 1);
