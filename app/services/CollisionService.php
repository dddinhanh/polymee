<?php
/**
 * PolyMee - CollisionService
 * Thuật toán phát hiện xung đột thời gian thực (Temporal Interval Collision Detection)
 * Ràng buộc toán học: (Start_A < End_B) AND (End_A > Start_B)
 */

declare(strict_types=1);

class CollisionService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Kiểm tra xem sinh viên có bị trùng lịch với ca trực nào khác đã nhận hay không
     * Trả về mảng ['has_conflict' => bool, 'conflict_shift' => ?array]
     */
    public function checkStudentShiftConflict(int $userId, string $newStart, string $newEnd, ?int $excludeShiftId = null): array
    {
        $tsStart = strtotime(str_replace('T', ' ', trim($newStart)));
        $tsEnd = strtotime(str_replace('T', ' ', trim($newEnd)));
        $normStart = $tsStart !== false ? date('Y-m-d H:i:s', $tsStart) : str_replace('T', ' ', trim($newStart));
        $normEnd = $tsEnd !== false ? date('Y-m-d H:i:s', $tsEnd) : str_replace('T', ' ', trim($newEnd));

        $sql = "SELECT s.*, e.title as event_title, es.title as session_title
                FROM shift_assignments sa
                INNER JOIN shifts s ON sa.shift_id = s.id
                INNER JOIN events e ON s.event_id = e.id
                LEFT JOIN event_sessions es ON s.session_id = es.id
                WHERE sa.user_id = :user_id 
                  AND sa.status IN ('Approved', 'Pending')
                  AND e.status != 'Cancelled'
                  AND COALESCE(es.status, 'Scheduled') != 'Cancelled'
                  AND (:new_start < REPLACE(s.end_time, 'T', ' ') AND :new_end > REPLACE(s.start_time, 'T', ' '))";

        if ($excludeShiftId !== null) {
            $sql .= " AND s.id != :exclude_id";
        }

        $sql .= " LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':new_start', $normStart, PDO::PARAM_STR);
        $stmt->bindValue(':new_end', $normEnd, PDO::PARAM_STR);
        if ($excludeShiftId !== null) {
            $stmt->bindValue(':exclude_id', $excludeShiftId, PDO::PARAM_INT);
        }
        $stmt->execute();
        $conflictingShift = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($conflictingShift) {
            return [
                'has_conflict' => true,
                'message' => sprintf(
                    'Xung đột lịch trực! Khung giờ (%s - %s) bị trùng với ca: "%s" thuộc sự kiện: "%s".',
                    date('H:i d/m/Y', strtotime($newStart)),
                    date('H:i d/m/Y', strtotime($newEnd)),
                    $conflictingShift['name'],
                    $conflictingShift['event_title']
                ),
                'conflict_shift' => $conflictingShift
            ];
        }

        return [
            'has_conflict' => false,
            'message' => 'Lịch trực an toàn, không có xung đột.',
            'conflict_shift' => null
        ];
    }

    /**
     * Kiểm tra xem địa điểm hội trường có bị trùng với buổi hoạt động hoặc sự kiện khác hay không
     */
    public function checkLocationConflict(int $locationId, string $start, string $end, ?int $excludeEventId = null, ?int $excludeSessionId = null): array
    {
        $sqlSess = "SELECT es.id as session_id, es.title as session_title, es.start_time, es.end_time,
                           e.id as event_id, e.title as event_title, l.name as location_name
                    FROM event_sessions es
                    INNER JOIN events e ON es.event_id = e.id
                    LEFT JOIN locations l ON es.location_id = l.id
                    WHERE es.location_id = :loc_id
                      AND es.status != 'Cancelled'
                      AND e.status != 'Cancelled'
                      AND (:new_start < es.end_time AND :new_end > es.start_time)";
        if ($excludeSessionId !== null) {
            $sqlSess .= " AND es.id != :exclude_session";
        } elseif ($excludeEventId !== null) {
            $sqlSess .= " AND e.id != :exclude_event";
        }
        $sqlSess .= " LIMIT 1";

        $stmtSess = $this->db->prepare($sqlSess);
        $stmtSess->bindValue(':loc_id', $locationId, PDO::PARAM_INT);
        $stmtSess->bindValue(':new_start', $start, PDO::PARAM_STR);
        $stmtSess->bindValue(':new_end', $end, PDO::PARAM_STR);
        if ($excludeSessionId !== null) {
            $stmtSess->bindValue(':exclude_session', $excludeSessionId, PDO::PARAM_INT);
        } elseif ($excludeEventId !== null) {
            $stmtSess->bindValue(':exclude_event', $excludeEventId, PDO::PARAM_INT);
        }
        $stmtSess->execute();
        $conflictSession = $stmtSess->fetch(PDO::FETCH_ASSOC);

        if ($conflictSession) {
            return [
                'has_conflict' => true,
                'message' => sprintf(
                    'Địa điểm "%s" đã có buổi "%s" (Sự kiện: "%s") diễn ra từ %s đến %s.',
                    $conflictSession['location_name'] ?? 'Phòng',
                    $conflictSession['session_title'],
                    $conflictSession['event_title'],
                    date('H:i d/m/Y', strtotime($conflictSession['start_time'])),
                    date('H:i d/m/Y', strtotime($conflictSession['end_time']))
                ),
                'conflict_event' => $conflictSession
            ];
        }

        // Fallback cho sự kiện cũ chưa có bản ghi event_sessions
        $sql = "SELECT e.*, l.name as location_name 
                FROM events e
                LEFT JOIN locations l ON e.location_id = l.id
                WHERE e.location_id = :loc_id 
                  AND e.status != 'Cancelled'
                  AND NOT EXISTS (SELECT 1 FROM event_sessions es2 WHERE es2.event_id = e.id)
                  AND (:new_start < e.end_time AND :new_end > e.start_time)";

        if ($excludeEventId !== null) {
            $sql .= " AND e.id != :exclude_event";
        }

        $sql .= " LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':loc_id', $locationId, PDO::PARAM_INT);
        $stmt->bindValue(':new_start', $start, PDO::PARAM_STR);
        $stmt->bindValue(':new_end', $end, PDO::PARAM_STR);
        if ($excludeEventId !== null) {
            $stmt->bindValue(':exclude_event', $excludeEventId, PDO::PARAM_INT);
        }
        $stmt->execute();
        $conflictingEvent = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($conflictingEvent) {
            return [
                'has_conflict' => true,
                'message' => sprintf(
                    'Địa điểm "%s" đã có sự kiện: "%s" diễn ra từ %s đến %s.',
                    $conflictingEvent['location_name'],
                    $conflictingEvent['title'],
                    date('H:i d/m/Y', strtotime($conflictingEvent['start_time'])),
                    date('H:i d/m/Y', strtotime($conflictingEvent['end_time']))
                ),
                'conflict_event' => $conflictingEvent
            ];
        }

        return [
            'has_conflict' => false,
            'message' => 'Địa điểm còn trống trong khung giờ này.',
            'conflict_event' => null
        ];
    }
}
