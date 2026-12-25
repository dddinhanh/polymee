<?php
/**
 * PolyMee - ShiftModel
 * Quản lý ca trực sự kiện và thực thi giao dịch đăng ký CTV
 */

declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

class ShiftModel extends BaseModel
{
    protected string $table = 'shifts';

    /**
     * Lấy thông tin ca trực kèm thông tin sự kiện
     */
    public function findWithEvent(int $shiftId): ?array
    {
        $sql = "SELECT s.*, e.title as event_title, e.location_id, l.name as location_name 
                FROM shifts s
                INNER JOIN events e ON s.event_id = e.id
                LEFT JOIN locations l ON e.location_id = l.id
                WHERE s.id = :id LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $shiftId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Đăng ký ca trực cho sinh viên với cơ chế khóa dòng (Pessimistic Locking) chống Race Condition / Overbooking:
     * - MySQL/MariaDB: SELECT ... FOR UPDATE khóa độc quyền dòng shifts.id trong Transaction
     * - SQLite: PRAGMA busy_timeout + BEGIN IMMEDIATE khóa ghi ngay từ đầu
     * - SQL Server: WITH (UPDLOCK, ROWLOCK)
     */
    public function registerUserForShift(int $shiftId, int $userId): array
    {
        $driver = (string)$this->db->getAttribute(PDO::ATTR_DRIVER_NAME);
        $maxAttempts = 3;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            $startedManualSqliteTx = false;

            try {
                if ($driver === 'sqlite') {
                    $this->db->exec('PRAGMA busy_timeout = 5000;');
                    $this->db->exec('BEGIN IMMEDIATE;');
                    $startedManualSqliteTx = true;
                } else {
                    $this->db->beginTransaction();
                }

                // 1. Khóa dòng ca trực tương ứng với hệ quản trị CSDL để tuần tự hóa các yêu cầu đồng thời
                if ($driver === 'mysql') {
                    $sqlLock = "SELECT * FROM shifts WHERE id = :id LIMIT 1 FOR UPDATE";
                } elseif ($driver === 'sqlsrv') {
                    $sqlLock = "SELECT TOP (1) * FROM shifts WITH (UPDLOCK, ROWLOCK) WHERE id = :id";
                } else {
                    $sqlLock = "SELECT * FROM shifts WHERE id = :id LIMIT 1";
                }
                $stmtLock = $this->db->prepare($sqlLock);
                $stmtLock->bindValue(':id', $shiftId, PDO::PARAM_INT);
                $stmtLock->execute();
                $shift = $stmtLock->fetch(PDO::FETCH_ASSOC) ?: null;

                if (!$shift) {
                    $this->rollbackTx($startedManualSqliteTx);
                    return ['success' => false, 'message' => 'Ca trực không tồn tại.'];
                }

                // 2. Kiểm tra xem user đã đăng ký ca này chưa
                $sqlCheck = "SELECT id, status FROM shift_assignments WHERE shift_id = :shift_id AND user_id = :user_id";
                $stmtCheck = $this->db->prepare($sqlCheck);
                $stmtCheck->execute([':shift_id' => $shiftId, ':user_id' => $userId]);
                $existing = $stmtCheck->fetch(PDO::FETCH_ASSOC);

                if ($existing) {
                    $this->rollbackTx($startedManualSqliteTx);
                    return ['success' => false, 'message' => 'Bạn đã đăng ký ca trực này rồi (Trạng thái: ' . $existing['status'] . ').'];
                }

                // 2b. Kiểm tra lại xung đột giờ trực của chính CTV ngay trong vùng khóa (chuẩn hóa T -> khoảng trắng)
                $normStart = date('Y-m-d H:i:s', strtotime(str_replace('T', ' ', (string)$shift['start_time'])) ?: time());
                $normEnd = date('Y-m-d H:i:s', strtotime(str_replace('T', ' ', (string)$shift['end_time'])) ?: time());
                $sqlOverlap = "SELECT s.id, s.name
                               FROM shift_assignments sa
                               INNER JOIN shifts s ON sa.shift_id = s.id
                               INNER JOIN events e ON s.event_id = e.id
                               WHERE sa.user_id = :user_id
                                 AND sa.shift_id != :shift_id
                                 AND sa.status IN ('Approved', 'Pending')
                                 AND e.status != 'Cancelled'
                                 AND REPLACE(s.start_time, 'T', ' ') < :end_time
                                 AND REPLACE(s.end_time, 'T', ' ') > :start_time";
                $stmtOverlap = $this->db->prepare($sqlOverlap);
                $stmtOverlap->execute([
                    ':user_id' => $userId,
                    ':shift_id' => $shiftId,
                    ':start_time' => $normStart,
                    ':end_time' => $normEnd,
                ]);
                $overlap = $stmtOverlap->fetch(PDO::FETCH_ASSOC);
                if ($overlap) {
                    $this->rollbackTx($startedManualSqliteTx);
                    return [
                        'success' => false,
                        'is_conflict' => true,
                        'message' => 'Xung đột lịch trực! Bạn đã có ca trực trùng khung giờ (' . $overlap['name'] . ').'
                    ];
                }

                // 3. Đếm số lượng CTV hiện tại đã duyệt dưới khóa độc quyền — TỪ CHỐI TUYỆT ĐỐI nếu đã đủ chỉ tiêu
                $sqlCount = "SELECT COUNT(*) FROM shift_assignments WHERE shift_id = :shift_id AND status = 'Approved'";
                $stmtCount = $this->db->prepare($sqlCount);
                $stmtCount->execute([':shift_id' => $shiftId]);
                $currentApproved = (int)$stmtCount->fetchColumn();
                $targetQty = max(1, (int)$shift['target_qty']);

                if ($currentApproved >= $targetQty) {
                    $this->rollbackTx($startedManualSqliteTx);
                    return [
                        'success' => false,
                        'is_full' => true,
                        'approved_qty' => $currentApproved,
                        'target_qty' => $targetQty,
                        'message' => "Ca trực đã đủ chỉ tiêu ({$currentApproved}/{$targetQty} CTV), không thể đăng ký thêm."
                    ];
                }

                $newStatus = 'Approved';

                // 4. Lưu bản ghi phân công
                $sqlInsert = "INSERT INTO shift_assignments (shift_id, user_id, status, assigned_at) VALUES (:shift_id, :user_id, :status, :assigned_at)";
                $stmtInsert = $this->db->prepare($sqlInsert);
                $stmtInsert->execute([
                    ':shift_id' => $shiftId,
                    ':user_id' => $userId,
                    ':status' => $newStatus,
                    ':assigned_at' => date('Y-m-d H:i:s')
                ]);
                $assignmentId = (int)$this->db->lastInsertId();

                // 5. Đồng bộ chính xác approved_qty trên bảng shifts (không bao giờ vượt quá target_qty)
                $sqlUpdate = "UPDATE shifts SET approved_qty = :new_qty WHERE id = :shift_id";
                $stmtUpdate = $this->db->prepare($sqlUpdate);
                $stmtUpdate->execute([
                    ':new_qty' => $currentApproved + 1,
                    ':shift_id' => $shiftId
                ]);

                $this->commitTx($startedManualSqliteTx);

                return [
                    'success' => true,
                    'status' => $newStatus,
                    'assignment_id' => $assignmentId,
                    'approved_qty' => $currentApproved + 1,
                    'target_qty' => $targetQty,
                    'message' => 'Đăng ký ca trực thành công! Bạn đã được duyệt vào danh sách chính thức.'
                ];

            } catch (PDOException $e) {
                $this->rollbackTx($startedManualSqliteTx);
                $sqlState = (string)$e->getCode();
                $msg = $e->getMessage();

                // Chặn trùng đăng ký nếu 1 user bấm đúp liên tiếp (UNIQUE uk_shift_user)
                if ($sqlState === '23000' || stripos($msg, 'UNIQUE constraint') !== false || stripos($msg, 'Duplicate entry') !== false) {
                    return ['success' => false, 'message' => 'Bạn đã đăng ký ca trực này rồi.'];
                }

                // Tự động thử lại khi gặp tranh chấp khóa ngắn hạn (Deadlock / SQLITE_BUSY)
                $isTransientLock = ($sqlState === '40001')
                    || stripos($msg, 'database is locked') !== false
                    || stripos($msg, 'Deadlock') !== false
                    || stripos($msg, 'Lock wait timeout') !== false;
                if ($isTransientLock && $attempt < $maxAttempts) {
                    usleep(random_int(40000, 120000));
                    continue;
                }

                error_log('[ShiftModel Concurrency Error] ' . $msg);
                return ['success' => false, 'message' => 'Hệ thống đang xử lý lượt đăng ký khác, vui lòng thử lại sau giây lát.'];
            } catch (Exception $e) {
                $this->rollbackTx($startedManualSqliteTx);
                error_log('[ShiftModel Error] ' . $e->getMessage());
                return ['success' => false, 'message' => 'Đã xảy ra lỗi trong quá trình lưu dữ liệu: ' . $e->getMessage()];
            }
        }

        return ['success' => false, 'message' => 'Hệ thống đang bận xử lý đăng ký đồng thời, vui lòng thử lại.'];
    }

    private function commitTx(bool $manualSqlite): void
    {
        if ($manualSqlite) {
            $this->db->exec('COMMIT;');
        } elseif ($this->db->inTransaction()) {
            $this->db->commit();
        }
    }

    private function rollbackTx(bool $manualSqlite): void
    {
        try {
            if ($manualSqlite) {
                $this->db->exec('ROLLBACK;');
            } elseif ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
        } catch (Throwable $ignore) {
        }
    }

    /**
     * Lấy danh sách phân công của một ca trực
     */
    public function getAssignmentsByShift(int $shiftId): array
    {
        $sql = "SELECT sa.*, u.full_name, u.student_code, u.email, u.phone
                FROM shift_assignments sa
                INNER JOIN users u ON sa.user_id = u.id
                WHERE sa.shift_id = :shift_id
                ORDER BY sa.assigned_at ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':shift_id', $shiftId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
