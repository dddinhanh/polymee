<?php
/**
 * PolyMee AI-Native Schema Service
 * Khởi tạo an toàn và idempotent các bảng hạ tầng AI-Native (SQLite / MySQL):
 * ai_settings, ai_tasks, ai_approvals, ai_audit_logs, system_events, ai_alerts, ai_workflows
 */

declare(strict_types=1);

class AiSchemaService
{
    private static bool $ensured = false;

    public static function ensure(PDO $pdo): void
    {
        if (self::$ensured) {
            return;
        }

        $driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if (!in_array($driver, ['sqlite', 'mysql'], true)) {
            self::$ensured = true;
            return;
        }

        $isMysql = ($driver === 'mysql');
        $pkText = $isMysql ? 'VARCHAR(64) PRIMARY KEY' : 'TEXT PRIMARY KEY';
        $pkInt = $isMysql ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
        $textType = 'TEXT';
        $dtType = 'DATETIME';
        $intType = 'INTEGER';
        $suffix = $isMysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';

        $ddls = [
            "CREATE TABLE IF NOT EXISTS ai_settings (
                setting_key {$pkText},
                setting_value {$textType} NOT NULL,
                updated_at {$dtType} NULL
            ){$suffix}",

            "CREATE TABLE IF NOT EXISTS ai_tasks (
                id {$pkText},
                user_id {$intType} NOT NULL DEFAULT 0,
                role_code VARCHAR(32) NOT NULL DEFAULT 'CTV',
                goal {$textType} NOT NULL,
                context_json {$textType} NULL,
                state VARCHAR(32) NOT NULL DEFAULT 'PENDING',
                plan_json {$textType} NULL,
                outputs_json {$textType} NULL,
                trace_json {$textType} NULL,
                error_message {$textType} NULL,
                created_at {$dtType} NOT NULL,
                updated_at {$dtType} NOT NULL
            ){$suffix}",

            "CREATE TABLE IF NOT EXISTS ai_approvals (
                id {$pkText},
                task_id VARCHAR(64) NULL,
                tool_name VARCHAR(100) NOT NULL,
                arguments_json {$textType} NOT NULL,
                actor_id {$intType} NOT NULL DEFAULT 0,
                actor_name VARCHAR(150) NOT NULL DEFAULT '',
                actor_role VARCHAR(32) NOT NULL DEFAULT 'CTV',
                reason {$textType} NOT NULL,
                risk_level VARCHAR(20) NOT NULL DEFAULT 'medium',
                before_json {$textType} NULL,
                after_json {$textType} NULL,
                status VARCHAR(24) NOT NULL DEFAULT 'pending',
                decided_by {$intType} NULL,
                decided_by_name VARCHAR(150) NULL,
                decided_at {$dtType} NULL,
                created_at {$dtType} NOT NULL
            ){$suffix}",

            "CREATE TABLE IF NOT EXISTS ai_audit_logs (
                id {$pkText},
                task_id VARCHAR(64) NULL,
                actor_id {$intType} NOT NULL DEFAULT 0,
                actor_name VARCHAR(150) NOT NULL DEFAULT '',
                actor_role VARCHAR(32) NOT NULL DEFAULT 'CTV',
                source VARCHAR(50) NOT NULL DEFAULT 'copilot',
                tool_name VARCHAR(100) NOT NULL,
                arguments_json {$textType} NOT NULL,
                policy_decision VARCHAR(40) NOT NULL,
                risk_level VARCHAR(20) NOT NULL DEFAULT 'read',
                result_summary {$textType} NULL,
                before_json {$textType} NULL,
                after_json {$textType} NULL,
                rollback_status VARCHAR(24) NOT NULL DEFAULT 'none',
                duration_ms {$intType} NOT NULL DEFAULT 0,
                created_at {$dtType} NOT NULL
            ){$suffix}",

            "CREATE TABLE IF NOT EXISTS system_events (
                id {$pkText},
                event_type VARCHAR(80) NOT NULL,
                source VARCHAR(60) NOT NULL DEFAULT 'system',
                payload_json {$textType} NOT NULL,
                created_at {$dtType} NOT NULL
            ){$suffix}",

            "CREATE TABLE IF NOT EXISTS ai_alerts (
                id {$pkText},
                event_id VARCHAR(64) NULL,
                severity VARCHAR(20) NOT NULL DEFAULT 'info',
                title VARCHAR(255) NOT NULL,
                analysis {$textType} NOT NULL,
                recommended_action {$textType} NOT NULL,
                target_page VARCHAR(64) NULL,
                target_id {$intType} NULL,
                status VARCHAR(24) NOT NULL DEFAULT 'open',
                created_at {$dtType} NOT NULL
            ){$suffix}",

            "CREATE TABLE IF NOT EXISTS ai_workflows (
                id {$pkText},
                name VARCHAR(180) NOT NULL,
                trigger_type VARCHAR(80) NOT NULL,
                description {$textType} NOT NULL,
                action_summary {$textType} NOT NULL,
                is_enabled {$intType} NOT NULL DEFAULT 1,
                last_run_at {$dtType} NULL
            ){$suffix}",

            "CREATE TABLE IF NOT EXISTS ai_knowledge_docs (
                id {$pkText},
                title VARCHAR(220) NOT NULL,
                category VARCHAR(60) NOT NULL DEFAULT 'regulation',
                content {$textType} NOT NULL,
                tags_json {$textType} NULL,
                updated_at {$dtType} NOT NULL
            ){$suffix}",

            "CREATE TABLE IF NOT EXISTS ai_memories (
                id {$pkText},
                scope_type VARCHAR(30) NOT NULL DEFAULT 'user',
                scope_id VARCHAR(80) NOT NULL DEFAULT '0',
                mem_key VARCHAR(120) NOT NULL,
                mem_value {$textType} NOT NULL,
                created_by {$intType} NOT NULL DEFAULT 0,
                updated_at {$dtType} NOT NULL
            ){$suffix}",

            "CREATE TABLE IF NOT EXISTS proof_audit_reports (
                id {$pkInt},
                assignment_id {$intType} NOT NULL,
                event_id {$intType} NOT NULL DEFAULT 0,
                source_type VARCHAR(30) NOT NULL DEFAULT 'drive',
                source_ref {$textType} NULL,
                target_count {$intType} NOT NULL DEFAULT 50,
                total_images {$intType} NOT NULL DEFAULT 0,
                passed_images {$intType} NOT NULL DEFAULT 0,
                blurry_count {$intType} NOT NULL DEFAULT 0,
                dark_count {$intType} NOT NULL DEFAULT 0,
                overexposed_count {$intType} NOT NULL DEFAULT 0,
                low_res_count {$intType} NOT NULL DEFAULT 0,
                duplicate_count {$intType} NOT NULL DEFAULT 0,
                logo_ok_count {$intType} NOT NULL DEFAULT 0,
                logo_uncertain_count {$intType} NOT NULL DEFAULT 0,
                logo_missing_count {$intType} NOT NULL DEFAULT 0,
                dominant_logo_corner VARCHAR(30) NULL,
                overall_score {$intType} NOT NULL DEFAULT 0,
                status VARCHAR(20) NOT NULL DEFAULT 'WARN',
                summary_text {$textType} NULL,
                details_json {$textType} NULL,
                audited_by {$intType} NOT NULL DEFAULT 0,
                created_at {$dtType} NOT NULL
            ){$suffix}",

            "CREATE TABLE IF NOT EXISTS proof_image_checks (
                id {$pkInt},
                report_id {$intType} NOT NULL,
                file_name VARCHAR(255) NOT NULL,
                file_ref {$textType} NULL,
                width {$intType} NOT NULL DEFAULT 0,
                height {$intType} NOT NULL DEFAULT 0,
                brightness REAL NOT NULL DEFAULT 0,
                sharpness REAL NOT NULL DEFAULT 0,
                dhash VARCHAR(32) NULL,
                is_duplicate {$intType} NOT NULL DEFAULT 0,
                logo_status VARCHAR(25) NOT NULL DEFAULT 'LOGO_MISSING',
                logo_corner VARCHAR(30) NULL,
                logo_score REAL NOT NULL DEFAULT 0,
                exif_time VARCHAR(40) NULL,
                flags_json {$textType} NULL,
                verdict VARCHAR(20) NOT NULL DEFAULT 'PASS',
                created_at {$dtType} NOT NULL
            ){$suffix}",
        ];

        foreach ($ddls as $ddl) {
            $pdo->exec($ddl);
        }

        // Bổ sung cột trace_json cho bảng ai_tasks nếu đã tồn tại từ trước
        if (!$isMysql) {
            $taskCols = $pdo->query("PRAGMA table_info(ai_tasks)")->fetchAll(PDO::FETCH_COLUMN, 1) ?: [];
            if (!in_array('trace_json', $taskCols, true)) {
                $pdo->exec("ALTER TABLE ai_tasks ADD COLUMN trace_json TEXT NULL");
            }
        } else {
            $chkCol = $pdo->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ai_tasks' AND COLUMN_NAME = 'trace_json'")->fetchColumn();
            if ((int)$chkCol === 0) {
                $pdo->exec("ALTER TABLE ai_tasks ADD COLUMN trace_json TEXT NULL");
            }
        }

        self::seedDefaults($pdo);
        self::$ensured = true;
    }

    private static function seedDefaults(PDO $pdo): void
    {
        $now = date('Y-m-d H:i:s');
        $defaults = [
            'policy_mode' => 'balanced',
            'kill_switch' => '0',
            'offline_mode' => '0',
            'active_model' => defined('DEEPSEEK_MODEL') ? DEEPSEEK_MODEL : 'deepseek-flash',
        ];

        $checkSetting = $pdo->prepare("SELECT COUNT(*) FROM ai_settings WHERE setting_key = :k");
        $insSetting = $pdo->prepare("INSERT INTO ai_settings (setting_key, setting_value, updated_at) VALUES (:k, :v, :u)");
        foreach ($defaults as $k => $v) {
            $checkSetting->execute([':k' => $k]);
            if ((int)$checkSetting->fetchColumn() === 0) {
                $insSetting->execute([':k' => $k, ':v' => $v, ':u' => $now]);
            }
        }

        $workflows = [
            [
                'id' => 'WF_SHIFT_UNDERSTAFFED',
                'name' => 'Cảnh báo ca trực thiếu CTV & gợi ý ghép đôi',
                'trigger_type' => 'shift.understaffed',
                'description' => 'Tự động phát hiện các ca trực chưa đủ chỉ tiêu CTV và đề xuất chạy Smart CTV Matching.',
                'action_summary' => 'Tạo cảnh báo + Gợi ý danh sách CTV phù hợp kỹ năng & không trùng lịch',
            ],
            [
                'id' => 'WF_MISSING_VNEID',
                'name' => 'Đối soát CCCD / VNeID / Ngân hàng trước quyết toán',
                'trigger_type' => 'proof.missing_vneid',
                'description' => 'Phát hiện CTV đã nhận ca hoặc nộp minh chứng nhưng thiếu hồ sơ định danh / STK ngân hàng.',
                'action_summary' => 'Gắn cờ PRE-AUDIT + Nhắc hoàn thiện hồ sơ trước khi trình ký',
            ],
            [
                'id' => 'WF_COLLISION_GUARD',
                'name' => 'Giám sát xung đột phòng & ca trực CTV',
                'trigger_type' => 'shift.collision_detected',
                'description' => 'Ghi nhận sự kiện chồng lấn thời gian phòng hoặc sinh viên để xử lý kịp thời.',
                'action_summary' => 'Tạo cảnh báo mức độ cao + Đề xuất khung giờ/phòng thay thế',
            ],
            [
                'id' => 'WF_EVENT_CREATED',
                'name' => 'Điều phối tự động sau khi tạo sự kiện mới',
                'trigger_type' => 'event.created',
                'description' => 'Ngay khi có sự kiện mới, kích hoạt quy trình rà soát ca trực và mời CTV phù hợp.',
                'action_summary' => 'Ghi nhật ký Event Bus + Đề xuất Smart Matching & Email Invite',
            ],
            [
                'id' => 'WF_POLICY_GUARD',
                'name' => 'Bảo vệ Prompt Injection & Vượt quyền RBAC',
                'trigger_type' => 'ai.policy_blocked',
                'description' => 'Phát hiện và chặn các yêu cầu vượt quyền hoặc chèn lệnh phá hoại vào AI Orchestrator.',
                'action_summary' => 'Chặn thực thi + Ghi AI Audit Trail + Phát cảnh báo bảo mật',
            ],
            [
                'id' => 'WF_PROOF_PREAUDIT',
                'name' => 'Tiền kiểm tra minh chứng ngay khi CTV nộp bài',
                'trigger_type' => 'proof.submitted',
                'description' => 'Khi CTV nộp ảnh hiện trường hoặc link Google Drive, tự động chạy kiểm tra tính hợp lệ.',
                'action_summary' => 'Kiểm tra chuẩn link Drive Media, dấu thời gian và hồ sơ VNeID',
            ],
            [
                'id' => 'WF_PAYOUT_READY',
                'name' => 'Thông báo Hành chính khi Giảng viên đã nghiệm thu',
                'trigger_type' => 'lecturer.verified',
                'description' => 'Ngay sau khi Giảng viên xác nhận nghiệm thu và sinh mã hợp đồng, nhắc Hành chính ký duyệt chi trả.',
                'action_summary' => 'Tạo thông báo sẵn sàng ký duyệt hợp đồng & quyết toán',
            ],
            [
                'id' => 'WF_APPROVAL_REMINDER',
                'name' => 'Nhắc phê duyệt tác vụ AI rủi ro cao',
                'trigger_type' => 'ai.approval_pending',
                'description' => 'Khi có thao tác AI đang chờ tại Approval Center, phát cảnh báo nhắc người phụ trách xử lý.',
                'action_summary' => 'Cập nhật badge Approval Center & ghi nhận Event Bus',
            ],
        ];

        $checkWf = $pdo->prepare("SELECT COUNT(*) FROM ai_workflows WHERE id = :id");
        $insWf = $pdo->prepare("INSERT INTO ai_workflows (id, name, trigger_type, description, action_summary, is_enabled, last_run_at) VALUES (:id, :name, :trig, :desc, :act, 1, NULL)");
        foreach ($workflows as $wf) {
            $checkWf->execute([':id' => $wf['id']]);
            if ((int)$checkWf->fetchColumn() === 0) {
                $insWf->execute([
                    ':id' => $wf['id'],
                    ':name' => $wf['name'],
                    ':trig' => $wf['trigger_type'],
                    ':desc' => $wf['description'],
                    ':act' => $wf['action_summary'],
                ]);
            }
        }

        // Seed 6 tài liệu quy chế FPT Polytechnic cho RAG Hybrid Search
        $docs = [
            [
                'id' => 'DOC_POSITIVE_POINTS',
                'title' => 'Quy chế Điểm tích cực CTV FPT Polytechnic',
                'category' => 'points',
                'content' => 'Sinh viên tham gia hỗ trợ sự kiện được cộng từ 10 đến 20 điểm tích cực tùy theo tính chất ca trực. Điểm tích cực chỉ được ghi nhận chính thức sau khi Giảng viên / Ban tổ chức xác nhận nghiệm thu (lecturer_verified = 1).',
                'tags' => ['điểm tích cực', 'đrl', 'uy tín', 'nghiệm thu', 'ctv'],
            ],
            [
                'id' => 'DOC_FACILITY_PROOF',
                'title' => 'Quy chuẩn ảnh hiện trường CTV Hậu cần (FACILITY)',
                'category' => 'proof',
                'content' => 'CTV Hậu cần / Bàn ghế / Check-in bắt buộc chụp ảnh hiện trường rõ mặt hoặc khu vực phụ trách sau khi hoàn tất setup/thu dọn, nộp trực tiếp tại mục Việc Của Tôi kèm ghi chú bàn giao thiết bị.',
                'tags' => ['ảnh hiện trường', 'hậu cần', 'facility', 'minh chứng'],
            ],
            [
                'id' => 'DOC_MEDIA_DRIVE',
                'title' => 'Quy chuẩn nộp link Google Drive CTV Media',
                'category' => 'proof',
                'content' => 'CTV Media quay chụp phải chỉnh sửa ánh sáng cơ bản, gắn logo FPT Polytechnic đúng quy chuẩn nhận diện, gom vào thư mục Google Drive mở quyền xem (https://drive.google.com/...) và nộp link trước hạn nghiệm thu.',
                'tags' => ['google drive', 'media', 'logo fpt', 'ảnh', 'video'],
            ],
            [
                'id' => 'DOC_REMUNERATION',
                'title' => 'Định mức thù lao & Hợp đồng điện tử HDNT-2026-FPLY',
                'category' => 'accounting',
                'content' => 'Định mức thù lao tham chiếu: Ca Hậu cần / Đón tiếp 150.000đ/ca; Ca Media quay chụp 200.000đ/ca. Sau khi Giảng viên nghiệm thu, hệ thống tự sinh mã hợp đồng điện tử dạng HDNT-2026-FPLY-xxx để Cán bộ Hành chính ký duyệt chi trả (Signed_Paid).',
                'tags' => ['thù lao', 'hợp đồng', 'quyết toán', 'hdnt', 'chi trả'],
            ],
            [
                'id' => 'DOC_VNEID_PROFILE',
                'title' => 'Điều kiện hồ sơ CCCD, ảnh VNeID & Tài khoản ngân hàng',
                'category' => 'profile',
                'content' => 'CTV và Media bắt buộc hoàn thiện đầy đủ: Số CCCD, ảnh chụp màn hình VNeID định danh mức 2, Tên ngân hàng, Số tài khoản, Chủ tài khoản viết hoa không dấu, SĐT và Kỹ năng trước khi đăng ký nhận ca mới hoặc xuất hợp đồng thanh toán.',
                'tags' => ['cccd', 'vneid', 'ngân hàng', 'stk', 'hồ sơ'],
            ],
            [
                'id' => 'DOC_COLLISION_FREEZE',
                'title' => 'Quy định chống trùng phòng, trùng ca & khóa hủy trước 2 giờ',
                'category' => 'operations',
                'content' => 'Hệ thống tự động chặn đặt trùng phòng hội trường theo từng buổi hoạt động và chặn CTV nhận 2 ca trùng khung giờ. Sinh viên không được tự hủy ca trực trong vòng 2 giờ trước giờ bắt đầu ca.',
                'tags' => ['trùng lịch', 'chống xung đột', 'hủy ca', '2 giờ', 'đặt phòng'],
            ],
            [
                'id' => 'DOC_FPT_LOGO_50_FILES',
                'title' => 'Quy chuẩn 50 ảnh minh chứng Media & gắn Logo FPT Polytechnic',
                'category' => 'proof',
                'content' => 'Mỗi ca Media sự kiện phải nộp tối thiểu 50 ảnh chất lượng cao (không mờ nhòe, không thiếu sáng/cháy sáng, không trùng lặp góc chụp) trong thư mục Google Drive. Toàn bộ ảnh phải gắn Logo FPT Polytechnic đồng bộ ở 1 góc (khuyến nghị góc trên trái hoặc trên phải), không kéo méo tỷ lệ và không che mặt nhân vật.',
                'tags' => ['50 ảnh', 'logo fpt', 'fpt polytechnic', 'chất lượng ảnh', 'media'],
            ],
        ];

        $checkDoc = $pdo->prepare("SELECT COUNT(*) FROM ai_knowledge_docs WHERE id = :id");
        $insDoc = $pdo->prepare("INSERT INTO ai_knowledge_docs (id, title, category, content, tags_json, updated_at) VALUES (:id, :title, :cat, :content, :tags, :u)");
        foreach ($docs as $d) {
            $checkDoc->execute([':id' => $d['id']]);
            if ((int)$checkDoc->fetchColumn() === 0) {
                $insDoc->execute([
                    ':id' => $d['id'],
                    ':title' => $d['title'],
                    ':cat' => $d['category'],
                    ':content' => $d['content'],
                    ':tags' => json_encode($d['tags'], JSON_UNESCAPED_UNICODE),
                    ':u' => $now,
                ]);
            }
        }

        // Seed 2 Persistent Memories mặc định
        $memories = [
            [
                'id' => 'MEM_DEPT_CNTT',
                'scope_type' => 'department',
                'scope_id' => 'Công nghệ Thông tin',
                'mem_key' => 'workshop_default_ratio',
                'mem_value' => 'Các Workshop/TechDay bộ môn CNTT trên 100 sinh viên ưu tiên Hội trường lớn và bố trí tối thiểu 3 CTV Hậu cần + 2 CTV Media.',
            ],
            [
                'id' => 'MEM_GLOBAL_PAYOUT',
                'scope_type' => 'global',
                'scope_id' => 'all',
                'mem_key' => 'vneid_before_signing',
                'mem_value' => 'Luôn nhắc kiểm tra CCCD, ảnh VNeID và số tài khoản ngân hàng của CTV trước khi trình ký hợp đồng quyết toán.',
            ],
        ];

        $checkMem = $pdo->prepare("SELECT COUNT(*) FROM ai_memories WHERE id = :id");
        $insMem = $pdo->prepare("INSERT INTO ai_memories (id, scope_type, scope_id, mem_key, mem_value, created_by, updated_at) VALUES (:id, :st, :sid, :k, :v, 1, :u)");
        foreach ($memories as $m) {
            $checkMem->execute([':id' => $m['id']]);
            if ((int)$checkMem->fetchColumn() === 0) {
                $insMem->execute([
                    ':id' => $m['id'],
                    ':st' => $m['scope_type'],
                    ':sid' => $m['scope_id'],
                    ':k' => $m['mem_key'],
                    ':v' => $m['mem_value'],
                    ':u' => $now,
                ]);
            }
        }
    }
}
