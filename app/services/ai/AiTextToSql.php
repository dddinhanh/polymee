<?php
/**
 * PolyMee AI Data Query (Text-to-SQL)
 * Chuyển câu hỏi tiếng Việt thành câu SQL chỉ đọc an toàn (SELECT/WITH) với AST/Regex Guard
 * và lớp bảo vệ cột nhạy cảm (PII/Password).
 */

declare(strict_types=1);

require_once __DIR__ . '/../AiService.php';
require_once __DIR__ . '/AiPolicyEngine.php';
require_once __DIR__ . '/DeepSeekClient.php';

class AiTextToSql
{
    private const SEMANTIC_LAYER = <<<TXT
Database Schema - PolyMee (Quản trị Sự kiện & Điều phối CTV FPT Polytechnic):
1. roles(id, name, description)
2. users(id, student_code, full_name, email, phone, role_id, skills, department, is_active, created_at)
3. locations(id, name, address, capacity, status, room_type, campus)
4. events(id, title, description, location_id, start_time, end_time, status, created_by, department, created_at)
5. event_sessions(id, event_id, session_code, title, session_type, location_id, start_time, end_time, status, requires_ctv)
6. shifts(id, event_id, session_id, name, start_time, end_time, target_qty, approved_qty, skill_required, points, remuneration_amount, shift_type)
7. shift_assignments(id, shift_id, user_id, status, assigned_at, accounting_status, proof_image_url, proof_drive_url, lecturer_verified, contract_code, school_status, ctv_type)
8. drive_submissions(id, assignment_id, drive_url, summary, status, submitted_at, reviewed_at)
9. calendar_notes(id, event_id, date, title, content, author, color, type, is_public)
10. activity_logs(id, user_id, user_name, user_role, action, target_type, target_id, details, created_at)

Quy tắc nghiệp vụ:
- Tuyệt đối không truy vấn password_hash, remember_token, id_card_number, bank_account_number.
- Chỉ dùng SELECT hoặc WITH, tương thích SQLite & MySQL chuẩn.
- Ngân sách dự kiến = SUM(shifts.target_qty * COALESCE(shifts.remuneration_amount, 150000)).
- Ngân sách thực chi = SUM(COALESCE(shifts.remuneration_amount, 150000)) khi shift_assignments.accounting_status = 'Paid'.
- Điểm tích cực đã xác nhận = SUM(shifts.points) khi shift_assignments.lecturer_verified = 1.
TXT;

    public static function validateReadOnly(string $sql, array $perms = []): string
    {
        $clean = trim(rtrim(trim($sql), ';'));
        if ($clean === '') {
            throw new InvalidArgumentException('Câu SQL rỗng.');
        }
        if (str_contains($clean, ';')) {
            throw new InvalidArgumentException('Text-to-SQL chỉ cho phép thực thi 1 câu lệnh SELECT duy nhất.');
        }
        if (!preg_match('/^(SELECT|WITH)\b/i', $clean)) {
            throw new InvalidArgumentException('Text-to-SQL chỉ cho phép câu lệnh SELECT hoặc WITH.');
        }
        if (preg_match('/\b(INSERT|UPDATE|DELETE|DROP|ALTER|CREATE|REPLACE|PRAGMA|ATTACH|DETACH|VACUUM|INTO\s+OUTFILE|LOAD_FILE)\b/i', $clean)) {
            throw new InvalidArgumentException('Từ khóa ghi/phá hủy dữ liệu bị chặn bởi lớp bảo mật chỉ đọc.');
        }
        if (preg_match('/\b(password_hash|remember_token|sqlite_master|sqlite_schema)\b/i', $clean)) {
            throw new InvalidArgumentException('Không được phép truy cập cột bảo mật hoặc metadata hệ thống.');
        }

        $isAdminOrStaff = in_array($perms['role'] ?? '', ['ADMIN', 'STAFF'], true);
        if (!$isAdminOrStaff && preg_match('/\b(id_card_number|bank_account_number|vneid_image_url)\b/i', $clean)) {
            throw new InvalidArgumentException('Thông tin CCCD/STK ngân hàng chỉ mở cho Hành chính & Quản trị viên.');
        }

        if (!preg_match('/\bLIMIT\s+\d+/i', $clean)) {
            $clean .= ' LIMIT 50';
        }

        return $clean;
    }

    public static function query(string $question, array $perms = []): array
    {
        $settings = AiPolicyEngine::getSettings();
        $sql = '';
        $explanation = '';
        $mode = 'offline_fallback';

        $isAdminOrStaff = in_array($perms['role'] ?? '', ['ADMIN', 'STAFF'], true);
        $piiRule = $isAdminOrStaff
            ? ''
            : "\nQUAN TRỌNG: Vai trò hiện tại KHÔNG phải ADMIN/STAFF, tuyệt đối KHÔNG chọn các cột id_card_number, bank_account_number, vneid_image_url.";

        if (empty($settings['offline_mode']) && DeepSeekClient::isConfigured()) {
            $ds = DeepSeekClient::chat([
                'response_format' => 'json_object',
                'temperature' => 0.1,
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => "Bạn là AI Data Query (Text-to-SQL) cho hệ thống quản trị sự kiện PolyMee.\n"
                            . self::SEMANTIC_LAYER
                            . $piiRule
                            . "\nTrả về JSON: {\"sql\": \"SELECT ...\", \"explanation\": \"Giải thích ngắn tiếng Việt\"}",
                    ],
                    ['role' => 'user', 'content' => $question],
                ],
            ]);
            if ($ds['mode'] === 'live_deepseek') {
                $parsed = json_decode((string)$ds['content'], true) ?: [];
                if (!empty($parsed['sql']) && is_string($parsed['sql'])) {
                    $sql = $parsed['sql'];
                    $explanation = (string)($parsed['explanation'] ?? 'Truy vấn từ DeepSeek Text-to-SQL.');
                    $mode = 'live_deepseek';
                }
            }
        }

        if ($sql === '' && empty($settings['offline_mode'])) {
            $aiService = new AiService();
            if ($aiService->isLiveLlmConfigured()) {
                $parsed = $aiService->generateJson(
                    "Bạn là AI Data Query (Text-to-SQL) cho hệ thống quản trị sự kiện PolyMee.\n"
                    . self::SEMANTIC_LAYER
                    . "\nTrả về JSON: {\"sql\": \"SELECT ...\", \"explanation\": \"Giải thích ngắn tiếng Việt\"}",
                    $question,
                    0.1
                );
                if (!empty($parsed['sql']) && is_string($parsed['sql'])) {
                    $sql = $parsed['sql'];
                    $explanation = (string)($parsed['explanation'] ?? 'Truy vấn từ Gemini Text-to-SQL.');
                    $mode = 'live_llm';
                }
            }
        }

        if ($sql === '') {
            [$sql, $explanation] = self::deterministicSqlFallback($question);
        }

        $safeSql = self::validateReadOnly($sql, $perms);
        $pdo = Database::getInstance()->getConnection();
        $rows = $pdo->query($safeSql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $columns = !empty($rows) ? array_keys($rows[0]) : [];
        $chartSpec = self::buildChartSpec($columns, $rows);

        return [
            'question' => $question,
            'sql' => $safeSql,
            'explanation' => $explanation,
            'mode' => $mode,
            'columns' => $columns,
            'rows' => $rows,
            'row_count' => count($rows),
            'chart_spec' => $chartSpec,
        ];
    }

    private static function buildChartSpec(array $columns, array $rows): ?array
    {
        if (count($rows) < 2 || count($columns) < 2) {
            return null;
        }
        $labelCol = null;
        $valueCol = null;
        foreach ($columns as $col) {
            $sample = $rows[0][$col] ?? null;
            if ($labelCol === null && is_string($sample) && !is_numeric($sample)) {
                $labelCol = $col;
            } elseif ($valueCol === null && is_numeric($sample)) {
                $valueCol = $col;
            }
        }
        if ($labelCol === null || $valueCol === null) {
            return null;
        }
        $items = [];
        foreach (array_slice($rows, 0, 10) as $r) {
            $items[] = [
                'label' => (string)($r[$labelCol] ?? ''),
                'value' => (float)($r[$valueCol] ?? 0),
            ];
        }
        return ['label_col' => $labelCol, 'value_col' => $valueCol, 'items' => $items];
    }

    private static function deterministicSqlFallback(string $question): array
    {
        $q = mb_strtolower($question, 'UTF-8');

        if (str_contains($q, 'thiếu ctv') || str_contains($q, 'chưa đủ') || str_contains($q, 'tuyển')) {
            return [
                "SELECT e.title AS su_kien, s.name AS ca_truc, s.shift_type AS loai_ca, s.approved_qty AS da_nhan, s.target_qty AS chi_tieu, (s.target_qty - s.approved_qty) AS con_thieu, s.remuneration_amount AS thu_lao_vnd FROM shifts s INNER JOIN events e ON s.event_id = e.id WHERE s.approved_qty < s.target_qty ORDER BY con_thieu DESC LIMIT 30",
                'Danh sách các ca trực hiện đang thiếu chỉ tiêu cộng tác viên.'
            ];
        }

        if (str_contains($q, 'thù lao') || str_contains($q, 'quyết toán') || str_contains($q, 'thanh toán') || str_contains($q, 'ngân sách') || str_contains($q, 'chi trả') || str_contains($q, 'tiền')) {
            return [
                "SELECT e.title AS su_kien, COUNT(sa.id) AS so_luot_ctv, SUM(CASE WHEN sa.lecturer_verified = 1 THEN 1 ELSE 0 END) AS da_nghiem_thu, SUM(CASE WHEN sa.accounting_status = 'Paid' THEN COALESCE(s.remuneration_amount, 150000) ELSE 0 END) AS da_chi_vnd, SUM(COALESCE(s.remuneration_amount, 150000)) AS du_kien_vnd FROM events e LEFT JOIN shifts s ON s.event_id = e.id LEFT JOIN shift_assignments sa ON sa.shift_id = s.id GROUP BY e.id, e.title ORDER BY du_kien_vnd DESC LIMIT 30",
                'Tổng hợp tình hình nghiệm thu và ngân sách thù lao theo từng sự kiện.'
            ];
        }

        if (str_contains($q, 'phòng') || str_contains($q, 'hội trường') || str_contains($q, 'địa điểm')) {
            return [
                "SELECT l.name AS phong, l.room_type AS loai_phong, l.capacity AS suc_chua, l.status AS trang_thai, COUNT(e.id) AS so_su_kien FROM locations l LEFT JOIN events e ON e.location_id = l.id GROUP BY l.id, l.name, l.room_type, l.capacity, l.status ORDER BY so_su_kien DESC LIMIT 30",
                'Thống kê danh sách phòng/hội trường, sức chứa và tần suất tổ chức sự kiện.'
            ];
        }

        if (str_contains($q, 'ctv') || str_contains($q, 'cộng tác viên') || str_contains($q, 'sinh viên') || str_contains($q, 'nhân sự')) {
            return [
                "SELECT u.student_code AS ma_sv, u.full_name AS ho_ten, r.name AS vai_tro, COALESCE(u.department, 'Chưa rõ') AS bo_mon, COUNT(sa.id) AS so_ca_nhan, SUM(CASE WHEN sa.lecturer_verified = 1 THEN s.points ELSE 0 END) AS diem_tich_cuc FROM users u INNER JOIN roles r ON u.role_id = r.id LEFT JOIN shift_assignments sa ON sa.user_id = u.id LEFT JOIN shifts s ON sa.shift_id = s.id WHERE u.role_id IN (4, 5, 6) GROUP BY u.id, u.student_code, u.full_name, r.name, u.department ORDER BY diem_tich_cuc DESC LIMIT 30",
                'Bảng tổng hợp hoạt động và điểm tích cực của sinh viên CTV / Media.'
            ];
        }

        if (str_contains($q, 'audit') || str_contains($q, 'nhật ký') || str_contains($q, 'log')) {
            return [
                "SELECT id, user_name AS nguoi_thuc_hien, user_role AS vai_tro, action AS hanh_dong, details AS chi_tiet, created_at AS thoi_gian FROM activity_logs ORDER BY id DESC LIMIT 25",
                'Nhật ký thao tác hệ thống gần nhất trong activity_logs.'
            ];
        }

        return [
            "SELECT e.id, e.title AS su_kien, e.department AS bo_mon, l.name AS dia_diem, e.start_time AS bat_dau, e.status AS trang_thai, COUNT(DISTINCT s.id) AS so_ca, COALESCE(SUM(s.approved_qty), 0) AS ctv_da_duyet, COALESCE(SUM(s.target_qty), 0) AS ctv_chi_tieu FROM events e LEFT JOIN locations l ON e.location_id = l.id LEFT JOIN shifts s ON s.event_id = e.id GROUP BY e.id, e.title, e.department, l.name, e.start_time, e.status ORDER BY e.start_time ASC LIMIT 30",
            'Thống kê tổng quan các sự kiện, địa điểm và tiến độ tuyển CTV.'
        ];
    }
}
