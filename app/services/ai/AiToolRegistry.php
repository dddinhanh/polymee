<?php
/**
 * PolyMee AI Tool Registry
 * Đăng ký toàn bộ nghiệp vụ dưới dạng AI Tools có JSON Schema, Risk Level và RBAC Capability Flags.
 * Nguyên tắc: Every Feature is a Tool.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../models/EventModel.php';
require_once __DIR__ . '/../../models/ShiftModel.php';
require_once __DIR__ . '/../../models/UserModel.php';
require_once __DIR__ . '/../../models/DriveSubmissionModel.php';
require_once __DIR__ . '/../CollisionService.php';
require_once __DIR__ . '/../AiEventAnalyticsService.php';
require_once __DIR__ . '/../ActivityLogService.php';
require_once __DIR__ . '/../ShiftAssignmentService.php';
require_once __DIR__ . '/AiTextToSql.php';
require_once __DIR__ . '/AiKnowledgeService.php';

class AiToolRegistry
{
    public static function all(): array
    {
        return [
            'get_events_overview' => [
                'name' => 'get_events_overview',
                'group' => 'Events',
                'description' => 'Lấy danh sách các sự kiện đang mở và sắp diễn ra kèm địa điểm, số ca trực và tỷ lệ lấp đầy CTV.',
                'required_capabilities' => [],
                'risk_level' => 'read',
                'reversible' => false,
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'keyword' => ['type' => 'string'],
                    ],
                ],
                'execute' => static function (array $args): array {
                    $eventModel = new EventModel();
                    $kw = isset($args['keyword']) ? trim((string)$args['keyword']) : null;
                    $events = $eventModel->getEventsWithDetails($kw ?: null);
                    $compact = array_map(static fn(array $e): array => [
                        'id' => (int)($e['id'] ?? 0),
                        'title' => (string)($e['title'] ?? ''),
                        'department' => (string)($e['department'] ?? ''),
                        'location_name' => (string)($e['location_name'] ?? ''),
                        'start_time' => (string)($e['start_time'] ?? ''),
                        'end_time' => (string)($e['end_time'] ?? ''),
                        'status' => (string)($e['status'] ?? ''),
                        'total_shifts' => (int)($e['total_shifts'] ?? 0),
                        'total_ctv_approved' => (int)($e['total_ctv_approved'] ?? 0),
                        'total_ctv_target' => (int)($e['total_ctv_target'] ?? 0),
                        'verified_assignments' => (int)($e['verified_assignments'] ?? 0),
                        'total_assignments' => (int)($e['total_assignments'] ?? 0),
                        'estimated_budget' => (int)($e['estimated_budget'] ?? 0),
                        'paid_budget' => (int)($e['paid_budget'] ?? 0),
                    ], array_slice($events, 0, 12));
                    return [
                        'stats' => $eventModel->getDashboardStats(),
                        'events' => $compact,
                    ];
                },
            ],

            'check_available_rooms' => [
                'name' => 'check_available_rooms',
                'group' => 'Rooms',
                'description' => 'Tra cứu tình trạng các phòng học, hội trường, lab khả dụng tại FPT Polytechnic và kiểm tra lịch đang chiếm dụng.',
                'required_capabilities' => ['canViewCalendar'],
                'risk_level' => 'read',
                'reversible' => false,
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'date' => ['type' => 'string', 'description' => 'YYYY-MM-DD (tùy chọn)'],
                    ],
                ],
                'execute' => static function (array $args): array {
                    $pdo = Database::getInstance()->getConnection();
                    $rooms = $pdo->query("SELECT id, name, address, capacity, status, room_type, campus FROM locations ORDER BY capacity DESC")->fetchAll(PDO::FETCH_ASSOC) ?: [];
                    $date = trim((string)($args['date'] ?? ''));
                    $bookings = [];
                    if ($date !== '') {
                        $stmt = $pdo->prepare("SELECT e.title, e.start_time, e.end_time, l.name as location_name FROM events e INNER JOIN locations l ON e.location_id = l.id WHERE substr(e.start_time, 1, 10) = :d ORDER BY e.start_time ASC");
                        $stmt->execute([':d' => $date]);
                        $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
                    }
                    return ['rooms' => $rooms, 'bookings' => $bookings, 'date' => $date];
                },
            ],

            'get_my_shifts' => [
                'name' => 'get_my_shifts',
                'group' => 'CTV',
                'description' => 'Tra cứu danh sách các ca trực mà sinh viên/CTV hiện tại đã đăng ký, trạng thái minh chứng và thù lao.',
                'required_capabilities' => ['canViewMyShifts'],
                'risk_level' => 'read',
                'reversible' => false,
                'parameters' => ['type' => 'object', 'properties' => (object)[]],
                'execute' => static function (array $args, array $actor): array {
                    $pdo = Database::getInstance()->getConnection();
                    $stmt = $pdo->prepare("
                        SELECT e.id as event_id, e.title as event_title, l.name as location_name,
                               s.id as shift_id, s.name as shift_name, s.start_time, s.end_time,
                               s.points, COALESCE(s.remuneration_amount, 150000) as remuneration_amount,
                               sa.status, sa.lecturer_verified, sa.accounting_status, sa.proof_drive_url, sa.proof_image_url
                        FROM shift_assignments sa
                        INNER JOIN shifts s ON sa.shift_id = s.id
                        INNER JOIN events e ON s.event_id = e.id
                        LEFT JOIN locations l ON e.location_id = l.id
                        WHERE sa.user_id = :uid
                        ORDER BY s.start_time DESC
                        LIMIT 20
                    ");
                    $stmt->execute([':uid' => (int)($actor['id'] ?? 0)]);
                    return ['shifts' => $stmt->fetchAll(PDO::FETCH_ASSOC) ?: []];
                },
            ],

            'get_positive_points' => [
                'name' => 'get_positive_points',
                'group' => 'CTV',
                'description' => 'Tra cứu điểm tích cực, số ca đã nghiệm thu và mức độ uy tín của CTV.',
                'required_capabilities' => ['isLoggedIn'],
                'risk_level' => 'read',
                'reversible' => false,
                'parameters' => ['type' => 'object', 'properties' => (object)[]],
                'execute' => static function (array $args, array $actor): array {
                    $pdo = Database::getInstance()->getConnection();
                    $stmt = $pdo->prepare("
                        SELECT COALESCE(SUM(CASE WHEN sa.lecturer_verified = 1 THEN s.points ELSE 0 END), 0) as verified_points,
                               COUNT(sa.id) as total_shifts,
                               SUM(CASE WHEN sa.lecturer_verified = 1 THEN 1 ELSE 0 END) as verified_shifts
                        FROM shift_assignments sa
                        INNER JOIN shifts s ON sa.shift_id = s.id
                        WHERE sa.user_id = :uid
                    ");
                    $stmt->execute([':uid' => (int)($actor['id'] ?? 0)]);
                    $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['verified_points' => 0, 'total_shifts' => 0, 'verified_shifts' => 0];
                    return $row;
                },
            ],

            'check_available_ctvs' => [
                'name' => 'check_available_ctvs',
                'group' => 'CTV',
                'description' => 'Lọc danh sách CTV/Media đang hoạt động, theo kỹ năng (Media, Hậu cần, Check-in...).',
                'required_capabilities' => ['canManageCtvProfiles'],
                'risk_level' => 'read',
                'reversible' => false,
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'skill' => ['type' => 'string'],
                    ],
                ],
                'execute' => static function (array $args): array {
                    $pdo = Database::getInstance()->getConnection();
                    $skill = mb_strtolower(trim((string)($args['skill'] ?? '')), 'UTF-8');
                    $rows = $pdo->query("
                        SELECT u.id, u.student_code, u.full_name, u.email, u.skills, u.department, r.name as role_name,
                               (SELECT COUNT(*) FROM shift_assignments sa WHERE sa.user_id = u.id AND sa.status = 'Approved') as assigned_count
                        FROM users u
                        INNER JOIN roles r ON u.role_id = r.id
                        WHERE u.is_active = 1 AND u.role_id IN (4, 5, 6)
                        ORDER BY assigned_count ASC, u.id ASC
                    ")->fetchAll(PDO::FETCH_ASSOC) ?: [];

                    if ($skill !== '') {
                        $rows = array_values(array_filter($rows, static function (array $r) use ($skill): bool {
                            $hay = mb_strtolower(($r['skills'] ?? '') . ' ' . ($r['role_name'] ?? ''), 'UTF-8');
                            return str_contains($hay, $skill);
                        }));
                    }
                    return ['ctvs' => array_slice($rows, 0, 20), 'total' => count($rows)];
                },
            ],

            'smart_match_ctvs' => [
                'name' => 'smart_match_ctvs',
                'group' => 'CTV',
                'description' => 'Chấm điểm & xếp hạng CTV phù hợp nhất cho một ca trực (kiểm tra trùng lịch, kỹ năng, uy tín).',
                'required_capabilities' => ['canManageCtvProfiles'],
                'risk_level' => 'read',
                'reversible' => false,
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'shift_id' => ['type' => 'integer'],
                    ],
                ],
                'execute' => static function (array $args): array {
                    $pdo = Database::getInstance()->getConnection();
                    $shiftId = (int)($args['shift_id'] ?? 0);
                    if ($shiftId <= 0) {
                        $shiftId = (int)$pdo->query("SELECT id FROM shifts WHERE approved_qty < target_qty ORDER BY start_time ASC LIMIT 1")->fetchColumn();
                    }
                    if ($shiftId <= 0) {
                        $shiftId = (int)$pdo->query("SELECT id FROM shifts ORDER BY start_time DESC LIMIT 1")->fetchColumn();
                    }
                    if ($shiftId <= 0) {
                        return ['error' => 'Chưa có ca trực nào trong hệ thống.'];
                    }
                    $svc = new AiEventAnalyticsService($pdo);
                    $res = $svc->buildSmartCtvMatchForShift($shiftId);
                    return $res ?: ['error' => 'Không tìm thấy ca trực #' . $shiftId];
                },
            ],

            'pre_audit_event_proofs' => [
                'name' => 'pre_audit_event_proofs',
                'group' => 'Audit',
                'description' => 'Tiền kiểm tra minh chứng, dấu thời gian, link Drive và điều kiện CCCD/VNeID của toàn bộ CTV trong 1 sự kiện.',
                'required_capabilities' => ['canVerifyLecturer'],
                'risk_level' => 'read',
                'reversible' => false,
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'event_id' => ['type' => 'integer'],
                    ],
                ],
                'execute' => static function (array $args): array {
                    $pdo = Database::getInstance()->getConnection();
                    $eventId = (int)($args['event_id'] ?? 0);
                    if ($eventId <= 0) {
                        $eventId = (int)$pdo->query("SELECT id FROM events ORDER BY id DESC LIMIT 1")->fetchColumn();
                    }
                    if ($eventId <= 0) {
                        return ['items' => [], 'event_id' => 0];
                    }
                    $svc = new AiEventAnalyticsService($pdo);
                    $items = $svc->runPreAuditOnEvent($eventId);
                    return ['event_id' => $eventId, 'items' => $items];
                },
            ],

            'generate_post_event_report' => [
                'name' => 'generate_post_event_report',
                'group' => 'Analytics',
                'description' => 'Tổng hợp báo cáo tổng kết sau sự kiện từ dữ liệu thực tế (nhân sự, minh chứng, ngân sách).',
                'required_capabilities' => ['anyOf' => ['canCreateEvent', 'canVerifyLecturer', 'canViewAccounting']],
                'risk_level' => 'read',
                'reversible' => false,
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'event_id' => ['type' => 'integer'],
                        'recipient' => ['type' => 'string', 'enum' => ['bomon', 'ctsv', 'both']],
                    ],
                ],
                'execute' => static function (array $args, array $actor): array {
                    $pdo = Database::getInstance()->getConnection();
                    $eventId = (int)($args['event_id'] ?? 0);
                    if ($eventId <= 0) {
                        $eventId = (int)$pdo->query("SELECT id FROM events ORDER BY id DESC LIMIT 1")->fetchColumn();
                    }
                    $recipient = in_array($args['recipient'] ?? 'both', ['bomon', 'ctsv', 'both'], true) ? $args['recipient'] : 'both';
                    $svc = new AiEventAnalyticsService($pdo);
                    $rep = $svc->buildPostEventReportData($eventId, $actor, $recipient);
                    return $rep ?: ['error' => 'Không tìm thấy sự kiện #' . $eventId];
                },
            ],

            'run_readonly_sql' => [
                'name' => 'run_readonly_sql',
                'group' => 'Analytics',
                'description' => 'Chuyển câu hỏi tiếng Việt thành truy vấn SQL chỉ đọc (Text-to-SQL) trên dữ liệu sự kiện, ca trực, CTV và quyết toán.',
                'required_capabilities' => ['anyOf' => ['canCreateEvent', 'canViewAccounting', 'canViewAuditLogs']],
                'risk_level' => 'read',
                'reversible' => false,
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'question' => ['type' => 'string'],
                    ],
                    'required' => ['question'],
                ],
                'execute' => static function (array $args, array $actor, array $perms): array {
                    $q = trim((string)($args['question'] ?? 'Thống kê tổng quan sự kiện'));
                    return AiTextToSql::query($q, $perms);
                },
            ],

            'create_calendar_note' => [
                'name' => 'create_calendar_note',
                'group' => 'Calendar',
                'description' => 'Tạo ghi chú / nhắc lịch toàn trường trên Bảng Lịch PolyMee.',
                'required_capabilities' => ['canCreateNote'],
                'risk_level' => 'low',
                'reversible' => true,
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'date' => ['type' => 'string'],
                        'title' => ['type' => 'string'],
                        'content' => ['type' => 'string'],
                    ],
                    'required' => ['title'],
                ],
                'execute' => static function (array $args, array $actor): array {
                    $pdo = Database::getInstance()->getConnection();
                    $date = trim((string)($args['date'] ?? date('Y-m-d')));
                    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                        $date = date('Y-m-d');
                    }
                    $title = mb_substr(trim((string)($args['title'] ?? 'Ghi chú AI')), 0, 180, 'UTF-8');
                    $content = trim((string)($args['content'] ?? 'Tạo bởi AI Copilot'));

                    $stmt = $pdo->prepare("INSERT INTO calendar_notes (date, title, content, author, color, type, is_public) VALUES (:d, :t, :c, :a, '#EA580C', 'EVENT_REMINDER', 1)");
                    $stmt->execute([
                        ':d' => $date,
                        ':t' => $title,
                        ':c' => $content,
                        ':a' => (string)($actor['full_name'] ?? 'PolyMee AI'),
                    ]);
                    $noteId = (int)$pdo->lastInsertId();
                    ActivityLogService::log($actor, 'CREATE_NOTE', 'calendar_notes', $noteId, "AI tạo ghi chú lịch '{$title}' ngày {$date}");

                    return [
                        'note_id' => $noteId,
                        'date' => $date,
                        'title' => $title,
                        'after' => ['note_id' => $noteId, 'date' => $date, 'title' => $title],
                    ];
                },
            ],

            'open_create_event_form' => [
                'name' => 'open_create_event_form',
                'group' => 'Events',
                'description' => 'Hiển thị biểu mẫu (form) tương tác trực tiếp ngay trong khung chat Copilot để người dùng điền thông tin tạo sự kiện mới cùng danh sách ca trực. Gọi tool này khi người dùng muốn tạo sự kiện, hỏi cần cung cấp những thông tin gì để tạo sự kiện, hoặc yêu cầu mở form tạo sự kiện.',
                'required_capabilities' => ['canCreateEvent'],
                'risk_level' => 'read',
                'reversible' => false,
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'title' => ['type' => 'string', 'description' => 'Tên sự kiện gợi ý (nếu người dùng đã nêu)'],
                        'date' => ['type' => 'string', 'description' => 'Ngày diễn ra YYYY-MM-DD'],
                        'start_hour' => ['type' => 'string', 'description' => 'Giờ bắt đầu HH:MM'],
                        'end_hour' => ['type' => 'string', 'description' => 'Giờ kết thúc HH:MM'],
                        'location_id' => ['type' => 'integer', 'description' => 'ID phòng/hội trường mặc định'],
                        'department' => ['type' => 'string', 'description' => 'Bộ môn / Khoa phụ trách'],
                        'description' => ['type' => 'string', 'description' => 'Mô tả ngắn về sự kiện'],
                    ],
                ],
                'execute' => static function (array $args, array $actor): array {
                    $pdo = Database::getInstance()->getConnection();
                    $locations = $pdo->query("SELECT id, name, capacity, room_type FROM locations ORDER BY capacity DESC, id ASC")->fetchAll(PDO::FETCH_ASSOC) ?: [];
                    $date = trim((string)($args['date'] ?? ''));
                    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                        $date = date('Y-m-d', strtotime('+1 day'));
                    }
                    $startHour = trim((string)($args['start_hour'] ?? '08:00'));
                    if (preg_match('/^(\d{2}:\d{2})/', $startHour, $m)) {
                        $startHour = $m[1];
                    } else {
                        $startHour = '08:00';
                    }
                    $endHour = trim((string)($args['end_hour'] ?? '11:30'));
                    if (preg_match('/^(\d{2}:\d{2})/', $endHour, $m)) {
                        $endHour = $m[1];
                    } else {
                        $endHour = '11:30';
                    }
                    return [
                        'locations' => $locations,
                        'defaults' => [
                            'title' => trim((string)($args['title'] ?? '')),
                            'date' => $date,
                            'start_hour' => $startHour,
                            'end_hour' => $endHour,
                            'location_id' => (int)($args['location_id'] ?? ($locations[0]['id'] ?? 1)),
                            'department' => trim((string)($args['department'] ?? ($actor['department'] ?? 'Công nghệ Thông tin'))) ?: 'Công nghệ Thông tin',
                            'description' => trim((string)($args['description'] ?? '')),
                        ],
                    ];
                },
            ],

            'auto_book_event' => [
                'name' => 'auto_book_event',
                'group' => 'Events',
                'description' => 'Tự động đặt lịch sự kiện mới kèm kiểm tra trùng phòng và tạo sẵn các ca trực.',
                'required_capabilities' => ['canCreateEvent'],
                'risk_level' => 'high',
                'reversible' => true,
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'title' => ['type' => 'string'],
                        'date' => ['type' => 'string'],
                        'start_hour' => ['type' => 'string'],
                        'end_hour' => ['type' => 'string'],
                        'location_id' => ['type' => 'integer'],
                        'description' => ['type' => 'string'],
                    ],
                    'required' => ['title'],
                ],
                'execute' => static function (array $args, array $actor): array {
                    $pdo = Database::getInstance()->getConnection();
                    $title = mb_substr(trim((string)($args['title'] ?? 'Sự kiện PolyMee mới')), 0, 180, 'UTF-8');
                    $date = trim((string)($args['date'] ?? date('Y-m-d', strtotime('+3 days'))));
                    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                        $date = date('Y-m-d', strtotime('+3 days'));
                    }
                    $startHour = trim((string)($args['start_hour'] ?? '08:00:00'));
                    $endHour = trim((string)($args['end_hour'] ?? '11:30:00'));
                    $start = "{$date} {$startHour}";
                    $end = "{$date} {$endHour}";

                    $locationId = (int)($args['location_id'] ?? 0);
                    $collision = new CollisionService();
                    if ($locationId <= 0) {
                        $locs = $pdo->query("SELECT id, name FROM locations ORDER BY capacity DESC")->fetchAll(PDO::FETCH_ASSOC) ?: [];
                        foreach ($locs as $l) {
                            $chk = $collision->checkLocationConflict((int)$l['id'], $start, $end);
                            if (empty($chk['has_conflict'])) {
                                $locationId = (int)$l['id'];
                                break;
                            }
                        }
                        if ($locationId <= 0 && !empty($locs)) {
                            $locationId = (int)$locs[0]['id'];
                        }
                    } else {
                        $chk = $collision->checkLocationConflict($locationId, $start, $end);
                        if (!empty($chk['has_conflict'])) {
                            return ['conflict' => true, 'message' => $chk['message'] ?? 'Phòng đã có sự kiện trùng lịch.'];
                        }
                    }

                    $pdo->beginTransaction();
                    try {
                        $stmtEv = $pdo->prepare("
                            INSERT INTO events (title, description, location_id, start_time, end_time, status, created_by, department)
                            VALUES (:t, :d, :lid, :st, :et, 'Published', :uid, :dept)
                        ");
                        $stmtEv->execute([
                            ':t' => $title,
                            ':d' => (string)($args['description'] ?? 'Sự kiện được lập lịch tự động qua AI Orchestrator'),
                            ':lid' => $locationId,
                            ':st' => $start,
                            ':et' => $end,
                            ':uid' => (int)($actor['id'] ?? 1),
                            ':dept' => (string)($actor['department'] ?? 'Công nghệ Thông tin'),
                        ]);
                        $eventId = (int)$pdo->lastInsertId();

                        $stmtSess = $pdo->prepare("
                            INSERT INTO event_sessions (event_id, session_code, title, session_type, location_id, start_time, end_time, status, requires_ctv, sort_order)
                            VALUES (:eid, :code, :title, 'main', :lid, :st, :et, 'Scheduled', 1, 1)
                        ");
                        $stmtSess->execute([
                            ':eid' => $eventId,
                            ':code' => "SS-{$eventId}-01",
                            ':title' => $title,
                            ':lid' => $locationId,
                            ':st' => $start,
                            ':et' => $end,
                        ]);
                        $sessionId = (int)$pdo->lastInsertId();

                        $stmtShift = $pdo->prepare("
                            INSERT INTO shifts (event_id, session_id, name, start_time, end_time, target_qty, approved_qty, skill_required, points, remuneration_amount, shift_type)
                            VALUES (:eid, :sid, :name, :st, :et, :qty, 0, :skill, 15, :rem, :stype)
                        ");
                        $stmtShift->execute([
                            ':eid' => $eventId,
                            ':sid' => $sessionId,
                            ':name' => 'Ca 1: Đón tiếp & Hậu cần',
                            ':st' => $start,
                            ':et' => $end,
                            ':qty' => 3,
                            ':skill' => 'Hậu cần, Check-in',
                            ':rem' => 150000,
                            ':stype' => 'FACILITY',
                        ]);
                        $stmtShift->execute([
                            ':eid' => $eventId,
                            ':sid' => $sessionId,
                            ':name' => 'Ca 2: Media Chụp ảnh & Quay phim',
                            ':st' => $start,
                            ':et' => $end,
                            ':qty' => 2,
                            ':skill' => 'Media, Chụp ảnh',
                            ':rem' => 200000,
                            ':stype' => 'MEDIA',
                        ]);

                        $pdo->commit();
                    } catch (Throwable $e) {
                        if ($pdo->inTransaction()) {
                            $pdo->rollBack();
                        }
                        throw $e;
                    }

                    ActivityLogService::log($actor, 'AI_AUTO_BOOK_EVENT', 'events', $eventId, "AI đặt lịch sự kiện '{$title}' ngày {$date}");

                    return [
                        'event_id' => $eventId,
                        'title' => $title,
                        'start_time' => $start,
                        'end_time' => $end,
                        'location_id' => $locationId,
                        'shift_count' => 2,
                        'after' => ['event_id' => $eventId, 'title' => $title],
                    ];
                },
            ],

            'submit_drive_proof' => [
                'name' => 'submit_drive_proof',
                'group' => 'CTV',
                'description' => 'Nộp link Google Drive minh chứng bàn giao sản phẩm Media / ca trực.',
                'required_capabilities' => ['canSubmitProof'],
                'risk_level' => 'low',
                'reversible' => false,
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'drive_url' => ['type' => 'string'],
                        'summary' => ['type' => 'string'],
                    ],
                    'required' => ['drive_url'],
                ],
                'execute' => static function (array $args, array $actor): array {
                    $url = trim((string)($args['drive_url'] ?? ''));
                    if (!preg_match('/^https:\/\/(?:drive|docs)\.google\.com\/[^\s]+$/i', $url)) {
                        return ['error' => 'Link nộp minh chứng phải là URL https://drive.google.com hoặc docs.google.com hợp lệ.'];
                    }
                    $pdo = Database::getInstance()->getConnection();
                    $uid = (int)($actor['id'] ?? 0);
                    $stmt = $pdo->prepare("
                        SELECT sa.id, s.name as shift_name, e.title as event_title
                        FROM shift_assignments sa
                        INNER JOIN shifts s ON sa.shift_id = s.id
                        INNER JOIN events e ON s.event_id = e.id
                        WHERE sa.user_id = :uid
                        ORDER BY sa.assigned_at DESC
                        LIMIT 1
                    ");
                    $stmt->execute([':uid' => $uid]);
                    $assign = $stmt->fetch(PDO::FETCH_ASSOC);
                    if (!$assign) {
                        return ['error' => 'Bạn chưa có ca trực nào được phân công để gắn link Google Drive.'];
                    }

                    $driveModel = new DriveSubmissionModel();
                    $driveModel->createSubmission((int)$assign['id'], $url, (string)($args['summary'] ?? 'Nộp qua AI Copilot'));
                    $pdo->prepare("UPDATE shift_assignments SET proof_drive_url = :url, proof_submitted_at = :dt WHERE id = :id")
                        ->execute([':url' => $url, ':dt' => date('Y-m-d H:i:s'), ':id' => (int)$assign['id']]);

                    return [
                        'assignment_id' => (int)$assign['id'],
                        'shift_name' => $assign['shift_name'],
                        'event_title' => $assign['event_title'],
                        'drive_url' => $url,
                    ];
                },
            ],

            'draft_event_from_document' => [
                'name' => 'draft_event_from_document',
                'group' => 'Events',
                'description' => 'Phân tích văn bản/biên bản họp thành bản dự thảo sự kiện đa buổi & ca trực (chỉ đọc, chưa ghi DB).',
                'required_capabilities' => ['canCreateEvent'],
                'risk_level' => 'read',
                'reversible' => false,
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'prompt' => ['type' => 'string'],
                    ],
                    'required' => ['prompt'],
                ],
                'execute' => static function (array $args, array $actor): array {
                    require_once __DIR__ . '/../../controllers/AiAssistantController.php';
                    $ctrl = new AiAssistantController();
                    return $ctrl->buildStructuredEventDraft((string)($args['prompt'] ?? ''), $actor);
                },
            ],

            'create_event_session' => [
                'name' => 'create_event_session',
                'group' => 'Events',
                'description' => 'Thêm buổi hoạt động mới cho sự kiện đa buổi kèm kiểm tra trùng phòng.',
                'required_capabilities' => ['canCreateEvent'],
                'risk_level' => 'medium',
                'reversible' => true,
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'event_id' => ['type' => 'integer'],
                        'title' => ['type' => 'string'],
                        'location_id' => ['type' => 'integer'],
                        'start_time' => ['type' => 'string'],
                        'end_time' => ['type' => 'string'],
                    ],
                    'required' => ['event_id', 'title', 'start_time', 'end_time'],
                ],
                'execute' => static function (array $args, array $actor): array {
                    $pdo = Database::getInstance()->getConnection();
                    $eventId = (int)($args['event_id'] ?? 0);
                    $locId = (int)($args['location_id'] ?? 1);
                    $st = (string)($args['start_time'] ?? '');
                    $et = (string)($args['end_time'] ?? '');
                    $collision = new CollisionService();
                    $chk = $collision->checkLocationConflict($locId, $st, $et);
                    if (!empty($chk['has_conflict'])) {
                        return ['conflict' => true, 'message' => $chk['message']];
                    }
                    $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM event_sessions WHERE event_id = :eid");
                    $cntStmt->execute([':eid' => $eventId]);
                    $ord = ((int)$cntStmt->fetchColumn()) + 1;
                    $scode = sprintf('SS-%d-%02d', $eventId, $ord);
                    $pdo->prepare("INSERT INTO event_sessions (event_id, session_code, title, session_type, location_id, start_time, end_time, status, requires_ctv, sort_order) VALUES (:eid, :sc, :t, 'workshop', :lid, :st, :et, 'Scheduled', 1, :ord)")
                        ->execute([':eid' => $eventId, ':sc' => $scode, ':t' => (string)$args['title'], ':lid' => $locId, ':st' => $st, ':et' => $et, ':ord' => $ord]);
                    $sid = (int)$pdo->lastInsertId();
                    ActivityLogService::log($actor, 'CREATE_SESSION', 'event_sessions', $sid, "AI thêm buổi '{$args['title']}' ({$scode})");
                    return ['session_id' => $sid, 'session_code' => $scode, 'after' => ['session_id' => $sid]];
                },
            ],

            'check_schedule_collisions' => [
                'name' => 'check_schedule_collisions',
                'group' => 'Rooms',
                'description' => 'Quét toàn bộ lịch hiện tại để phát hiện xung đột phòng hội trường hoặc trùng ca trực CTV.',
                'required_capabilities' => ['anyOf' => ['canCreateEvent', 'canViewAuditLogs']],
                'risk_level' => 'read',
                'reversible' => false,
                'parameters' => ['type' => 'object', 'properties' => (object)[]],
                'execute' => static function (): array {
                    $pdo = Database::getInstance()->getConnection();
                    $roomConflicts = $pdo->query("
                        SELECT a.id as session_a, a.title as title_a, b.id as session_b, b.title as title_b, l.name as location_name, a.start_time, a.end_time
                        FROM event_sessions a
                        INNER JOIN event_sessions b ON a.id < b.id AND a.location_id = b.location_id
                        LEFT JOIN locations l ON a.location_id = l.id
                        WHERE a.status != 'Cancelled' AND b.status != 'Cancelled'
                          AND a.start_time < b.end_time AND a.end_time > b.start_time
                        LIMIT 15
                    ")->fetchAll(PDO::FETCH_ASSOC) ?: [];
                    return ['room_conflicts' => $roomConflicts, 'total_conflicts' => count($roomConflicts)];
                },
            ],

            'bulk_assign_ctvs_to_shift' => [
                'name' => 'bulk_assign_ctvs_to_shift',
                'group' => 'CTV',
                'description' => 'Gán hàng loạt CTV đạt chuẩn vào ca trực (kiểm trùng lịch & CCCD/STK).',
                'required_capabilities' => ['canManageCtvProfiles'],
                'risk_level' => 'high',
                'reversible' => true,
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'shift_id' => ['type' => 'integer'],
                        'user_ids' => ['type' => 'array', 'items' => ['type' => 'integer']],
                    ],
                    'required' => ['shift_id', 'user_ids'],
                ],
                'execute' => static function (array $args, array $actor): array {
                    $shiftId = (int)($args['shift_id'] ?? 0);
                    $userIds = array_values(array_filter(array_map('intval', (array)($args['user_ids'] ?? []))));
                    $svc = new ShiftAssignmentService();
                    $res = $svc->bulkAssign($shiftId, $userIds, $actor);
                    $payload = $res['payload'] ?? [];
                    $assignedIds = array_column($payload['assigned'] ?? [], 'user_id');
                    if (!empty($assignedIds)) {
                        $payload['after'] = ['shift_id' => $shiftId, 'assigned_user_ids' => $assignedIds];
                    }
                    return $payload;
                },
            ],

            'bulk_invite_ctvs_to_shift' => [
                'name' => 'bulk_invite_ctvs_to_shift',
                'group' => 'CTV',
                'description' => 'Gửi email mời hàng loạt CTV đăng ký nhận ca trực.',
                'required_capabilities' => ['canManageCtvProfiles'],
                'risk_level' => 'medium',
                'reversible' => false,
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'shift_id' => ['type' => 'integer'],
                        'user_ids' => ['type' => 'array', 'items' => ['type' => 'integer']],
                    ],
                    'required' => ['shift_id', 'user_ids'],
                ],
                'execute' => static function (array $args, array $actor): array {
                    $svc = new ShiftAssignmentService();
                    $res = $svc->bulkInvite((int)($args['shift_id'] ?? 0), array_map('intval', (array)($args['user_ids'] ?? [])), $actor);
                    return $res['payload'] ?? [];
                },
            ],

            'verify_lecturer_acceptance' => [
                'name' => 'verify_lecturer_acceptance',
                'group' => 'Proof',
                'description' => 'Giảng viên xác nhận nghiệm thu minh chứng ca trực & khởi tạo hợp đồng điện tử.',
                'required_capabilities' => ['canVerifyLecturer'],
                'risk_level' => 'high',
                'reversible' => true,
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'assignment_id' => ['type' => 'integer'],
                    ],
                    'required' => ['assignment_id'],
                ],
                'execute' => static function (array $args, array $actor): array {
                    $pdo = Database::getInstance()->getConnection();
                    $aid = (int)($args['assignment_id'] ?? 0);
                    $stmt = $pdo->prepare("SELECT lecturer_verified, lecturer_name, contract_code, accounting_status, school_status FROM shift_assignments WHERE id = :id LIMIT 1");
                    $stmt->execute([':id' => $aid]);
                    $before = $stmt->fetch(PDO::FETCH_ASSOC);
                    if (!$before) {
                        return ['error' => "Không tìm thấy hồ sơ #{$aid}"];
                    }
                    if (($before['school_status'] ?? '') === 'Signed_Paid') {
                        return ['error' => 'Hợp đồng đã ký duyệt chi trả, không thể thay đổi.'];
                    }
                    $ccode = 'HDNT-2026-FPLY-' . str_pad((string)$aid, 3, '0', STR_PAD_LEFT);
                    $lname = (string)($actor['full_name'] ?? 'Giảng viên');
                    $nowSql = Database::nowExpr($pdo);
                    $pdo->prepare("UPDATE shift_assignments SET lecturer_verified = 1, lecturer_name = :ln, lecturer_verified_at = {$nowSql}, contract_code = :cc, accounting_status = 'Approved', school_status = 'Pending' WHERE id = :id")
                        ->execute([':ln' => $lname, ':cc' => $ccode, ':id' => $aid]);
                    ActivityLogService::log($actor, 'VERIFY_PROOF', 'shift_assignment', $aid, "AI Tool nghiệm thu hồ sơ #{$aid} ({$ccode})");
                    return [
                        'assignment_id' => $aid,
                        'contract_code' => $ccode,
                        'before' => $before,
                        'after' => ['assignment_id' => $aid, 'contract_code' => $ccode],
                    ];
                },
            ],

            'remind_proof_submission' => [
                'name' => 'remind_proof_submission',
                'group' => 'Proof',
                'description' => 'Gửi nhắc nhở tới CTV chưa nộp ảnh hiện trường hoặc link Google Drive.',
                'required_capabilities' => ['canVerifyLecturer'],
                'risk_level' => 'medium',
                'reversible' => false,
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'event_id' => ['type' => 'integer'],
                    ],
                ],
                'execute' => static function (array $args, array $actor): array {
                    $pdo = Database::getInstance()->getConnection();
                    $eid = (int)($args['event_id'] ?? 0);
                    $sql = "SELECT sa.id, u.full_name, u.email FROM shift_assignments sa INNER JOIN users u ON sa.user_id = u.id INNER JOIN shifts s ON sa.shift_id = s.id WHERE (sa.proof_image_url IS NULL OR sa.proof_image_url = '') AND (sa.proof_drive_url IS NULL OR sa.proof_drive_url = '')";
                    if ($eid > 0) {
                        $sql .= " AND s.event_id = :eid";
                    }
                    $sql .= " LIMIT 20";
                    $stmt = $pdo->prepare($sql);
                    if ($eid > 0) {
                        $stmt->execute([':eid' => $eid]);
                    } else {
                        $stmt->execute();
                    }
                    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
                    ActivityLogService::log($actor, 'REMIND_PROOF', 'event', $eid, 'AI gửi nhắc nộp minh chứng tới ' . count($rows) . ' CTV.');
                    return ['reminded_count' => count($rows), 'recipients' => $rows];
                },
            ],

            'submit_school_signing' => [
                'name' => 'submit_school_signing',
                'group' => 'Accounting',
                'description' => 'Cán bộ Hành chính xác nhận ký duyệt số hợp đồng & chuyển trạng thái chi trả thù lao.',
                'required_capabilities' => ['canSubmitSchoolSigning'],
                'risk_level' => 'high',
                'reversible' => true,
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'assignment_id' => ['type' => 'integer'],
                    ],
                    'required' => ['assignment_id'],
                ],
                'execute' => static function (array $args, array $actor): array {
                    $pdo = Database::getInstance()->getConnection();
                    $aid = (int)($args['assignment_id'] ?? 0);
                    $stmt = $pdo->prepare("SELECT lecturer_verified, contract_code, school_status, accounting_status FROM shift_assignments WHERE id = :id LIMIT 1");
                    $stmt->execute([':id' => $aid]);
                    $before = $stmt->fetch(PDO::FETCH_ASSOC);
                    if (!$before || empty($before['lecturer_verified'])) {
                        return ['error' => "Hồ sơ #{$aid} chưa được Giảng viên nghiệm thu nên chưa thể ký duyệt."];
                    }
                    $pdo->prepare("UPDATE shift_assignments SET school_status = 'Signed_Paid', accounting_status = 'Paid' WHERE id = :id")
                        ->execute([':id' => $aid]);
                    ActivityLogService::log($actor, 'APPROVE_PAYMENT', 'shift_assignment', $aid, "AI Tool ký duyệt hợp đồng & chi trả #{$aid}");
                    return [
                        'assignment_id' => $aid,
                        'school_status' => 'Signed_Paid',
                        'before' => $before,
                        'after' => ['assignment_id' => $aid, 'school_status' => 'Signed_Paid'],
                    ];
                },
            ],

            'approve_accounting_payout' => [
                'name' => 'approve_accounting_payout',
                'group' => 'Accounting',
                'description' => 'Cập nhật trạng thái quyết toán thù lao kế toán (Approved / Paid / Revision_Required).',
                'required_capabilities' => ['canApproveAccounting'],
                'risk_level' => 'high',
                'reversible' => true,
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'assignment_id' => ['type' => 'integer'],
                        'status' => ['type' => 'string', 'enum' => ['Approved', 'Paid', 'Revision_Required']],
                        'note' => ['type' => 'string'],
                    ],
                    'required' => ['assignment_id', 'status'],
                ],
                'execute' => static function (array $args, array $actor): array {
                    $pdo = Database::getInstance()->getConnection();
                    $aid = (int)($args['assignment_id'] ?? 0);
                    $st = (string)($args['status'] ?? 'Approved');
                    $note = (string)($args['note'] ?? '');
                    $stmt = $pdo->prepare("SELECT accounting_status, accounting_note FROM shift_assignments WHERE id = :id LIMIT 1");
                    $stmt->execute([':id' => $aid]);
                    $before = $stmt->fetch(PDO::FETCH_ASSOC);
                    if (!$before) {
                        return ['error' => "Không tìm thấy hồ sơ #{$aid}"];
                    }
                    $pdo->prepare("UPDATE shift_assignments SET accounting_status = :st, accounting_note = :note WHERE id = :id")
                        ->execute([':st' => $st, ':note' => $note, ':id' => $aid]);
                    ActivityLogService::log($actor, 'UPDATE_ACCOUNTING', 'shift_assignment', $aid, "AI Tool cập nhật quyết toán #{$aid} -> {$st}");
                    return [
                        'assignment_id' => $aid,
                        'accounting_status' => $st,
                        'before' => $before,
                        'after' => ['assignment_id' => $aid, 'accounting_status' => $st],
                    ];
                },
            ],

            'search_policy_knowledge' => [
                'name' => 'search_policy_knowledge',
                'group' => 'Knowledge',
                'description' => 'Tra cứu quy chế FPT Polytechnic (điểm tích cực, ảnh hiện trường, Drive Media, thù lao, CCCD/VNeID) bằng RAG Hybrid Search.',
                'required_capabilities' => ['isLoggedIn'],
                'risk_level' => 'read',
                'reversible' => false,
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'query' => ['type' => 'string'],
                    ],
                    'required' => ['query'],
                ],
                'execute' => static function (array $args): array {
                    $docs = AiKnowledgeService::search((string)($args['query'] ?? ''), 4);
                    return ['query' => (string)($args['query'] ?? ''), 'docs' => $docs];
                },
            ],
        ];
    }

    /**
     * Xuất schema chuẩn OpenAI/DeepSeek Function Calling chỉ chứa các tool được phép theo RBAC
     */
    public static function openAiSchemas(array $perms): array
    {
        $schemas = [];
        foreach (self::all() as $tool) {
            if (!AiPolicyEngine::hasCapabilities($perms, $tool['required_capabilities'] ?? [])) {
                continue;
            }
            $schemas[] = [
                'type' => 'function',
                'function' => [
                    'name' => $tool['name'],
                    'description' => $tool['description'],
                    'parameters' => $tool['parameters'],
                ],
            ];
        }
        return $schemas;
    }

    /**
     * Trả về danh sách tools dạng metadata an toàn (ẩn closure execute) theo quyền user
     */
    public static function listAvailableForUser(array $perms): array
    {
        $out = [];
        foreach (self::all() as $tool) {
            $permitted = AiPolicyEngine::hasCapabilities($perms, $tool['required_capabilities'] ?? []);
            $out[] = [
                'name' => $tool['name'],
                'group' => $tool['group'],
                'description' => $tool['description'],
                'risk_level' => $tool['risk_level'],
                'reversible' => $tool['reversible'],
                'required_capabilities' => $tool['required_capabilities'],
                'permitted' => $permitted,
                'parameters' => $tool['parameters'],
            ];
        }
        return $out;
    }
}
