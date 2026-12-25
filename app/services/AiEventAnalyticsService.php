<?php
/**
 * PolyMee - AiEventAnalyticsService
 * Domain service for Pre-Audit Evidence Checks, 1-Click Post-Event Reports, and Smart CTV Matching
 */

declare(strict_types=1);

require_once __DIR__ . '/CollisionService.php';
require_once __DIR__ . '/../helpers/RolePermissionHelper.php';

class AiEventAnalyticsService
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getInstance()->getConnection();
    }

    /**
     * Pre-Audit toàn bộ minh chứng và điều kiện hồ sơ của 1 sự kiện
     */
    public function runPreAuditOnEvent(int $eventId): array
    {
        $stmt = $this->db->prepare("SELECT sa.*, u.full_name, u.student_code, u.role_id, u.phone, u.skills, u.id_card_number, u.vneid_image_url, u.bank_name, u.bank_account_number, u.bank_account_name,
                                     s.name as shift_name, s.shift_type, s.start_time as shift_start, s.end_time as shift_end
                              FROM shift_assignments sa
                              INNER JOIN users u ON sa.user_id = u.id
                              INNER JOIN shifts s ON sa.shift_id = s.id
                              WHERE s.event_id = :eid
                              ORDER BY s.start_time ASC, sa.id ASC");
        $stmt->execute([':eid' => $eventId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $out = [];
        foreach ($rows as $row) {
            $flags = [];
            $link = trim((string)($row['proof_drive_url'] ?: ($row['proof_image_url'] ?? '')));
            if ($link === '') {
                $flags[] = 'Chưa nộp link/ảnh minh chứng';
            } elseif (($row['shift_type'] ?? '') === 'MEDIA' && !preg_match('/https:\/\/(?:drive|docs)\.google\.com\//i', $link)) {
                $flags[] = 'Ca Media nhưng link chưa phải Google Drive';
            }

            if (!empty($row['proof_submitted_at']) && !empty($row['shift_start'])) {
                if (strtotime((string)$row['proof_submitted_at']) < strtotime((string)$row['shift_start'])) {
                    $flags[] = 'Nộp minh chứng trước giờ bắt đầu ca';
                }
            }

            $gate = RolePermissionHelper::evaluateProfileCompleteness($row);
            if (!empty($gate['gateBlocksShift'])) {
                $flags[] = 'Thiếu hồ sơ thanh toán: ' . implode(', ', $gate['missingFields']);
            }

            $qualityReport = null;
            try {
                $auditSvc = new ProofQualityAuditService($this->db);
                $qualityReport = $auditSvc->getLatestReport((int)$row['id']);
                if ($qualityReport && ($qualityReport['status'] ?? '') !== 'PASS') {
                    $flags[] = 'AI Quét ảnh: ' . ($qualityReport['summary_text'] ?? 'Cần kiểm tra chất lượng / Logo FPT');
                }
            } catch (\Throwable $e) {}

            $out[] = [
                'assignment_id' => (int)$row['id'],
                'full_name' => $row['full_name'],
                'student_code' => $row['student_code'],
                'shift_name' => $row['shift_name'],
                'status' => empty($flags) ? 'PASS' : 'WARN',
                'flags' => empty($flags) ? ['Hợp lệ: Đủ hồ sơ & minh chứng đúng quy chuẩn'] : $flags,
                'quality_audit' => $qualityReport ? [
                    'report_id' => (int)$qualityReport['id'],
                    'total_images' => (int)$qualityReport['total_images'],
                    'target_count' => (int)$qualityReport['target_count'],
                    'logo_ok_count' => (int)$qualityReport['logo_ok_count'],
                    'overall_score' => (int)$qualityReport['overall_score'],
                    'status' => (string)$qualityReport['status'],
                ] : null,
            ];
        }
        return $out;
    }

    /**
     * Tổng hợp số liệu thật từ CSDL và sinh cấu trúc Báo cáo tổng kết chuẩn văn bản hành chính
     */
    public function buildPostEventReportData(int $eventId, array $user, string $recipient = 'both'): ?array
    {
        $stmtEv = $this->db->prepare("SELECT e.*, l.name as location_name, l.capacity as location_capacity,
                                       u.full_name as creator_name, u.department as creator_department
                                FROM events e
                                LEFT JOIN locations l ON e.location_id = l.id
                                LEFT JOIN users u ON e.created_by = u.id
                                WHERE e.id = :eid LIMIT 1");
        $stmtEv->execute([':eid' => $eventId]);
        $ev = $stmtEv->fetch(PDO::FETCH_ASSOC);
        if (!$ev) {
            return null;
        }

        $stmtSess = $this->db->prepare("SELECT es.*, l.name as location_name, l.capacity as location_capacity
                                  FROM event_sessions es
                                  LEFT JOIN locations l ON es.location_id = l.id
                                  WHERE es.event_id = :eid AND COALESCE(es.status, 'Scheduled') != 'Cancelled'
                                  ORDER BY es.sort_order ASC, es.start_time ASC, es.id ASC");
        $stmtSess->execute([':eid' => $eventId]);
        $sessions = $stmtSess->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $stmtShifts = $this->db->prepare("SELECT s.* FROM shifts s WHERE s.event_id = :eid ORDER BY s.start_time ASC, s.id ASC");
        $stmtShifts->execute([':eid' => $eventId]);
        $shifts = $stmtShifts->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $stmtAssign = $this->db->prepare("SELECT sa.*,
                                           s.name as shift_name, s.shift_type, s.start_time as shift_start, s.end_time as shift_end,
                                           s.remuneration_amount, s.points as shift_points, s.session_id,
                                           u.full_name, u.student_code, u.email, u.bank_name, u.bank_account_number
                                    FROM shift_assignments sa
                                    INNER JOIN shifts s ON sa.shift_id = s.id
                                    INNER JOIN users u ON sa.user_id = u.id
                                    WHERE s.event_id = :eid AND COALESCE(sa.status, 'Approved') != 'Cancelled'
                                    ORDER BY s.start_time ASC, sa.id ASC");
        $stmtAssign->execute([':eid' => $eventId]);
        $assignments = $stmtAssign->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $totalShifts = count($shifts);
        $mediaShifts = 0;
        $facilityShifts = 0;
        $totalTargetQty = 0;
        $estimatedBudget = 0;
        $shiftsBySession = [];

        foreach ($shifts as $sh) {
            $sType = strtoupper((string)($sh['shift_type'] ?? 'FACILITY'));
            if ($sType === 'MEDIA') {
                $mediaShifts++;
            } else {
                $facilityShifts++;
            }
            $qty = max(0, (int)($sh['target_qty'] ?? 0));
            $pay = max(0, (int)($sh['remuneration_amount'] ?? 0));
            $totalTargetQty += $qty;
            $estimatedBudget += ($qty * $pay);

            $sidKey = (int)($sh['session_id'] ?? 0);
            if (!isset($shiftsBySession[$sidKey])) {
                $shiftsBySession[$sidKey] = [];
            }
            $shiftsBySession[$sidKey][] = $sh;
        }

        $totalAssigned = count($assignments);
        $uniqueCtvIds = [];
        $proofSubmittedCount = 0;
        $lecturerVerifiedCount = 0;
        $paidCount = 0;
        $pendingPayoutCount = 0;
        $totalActualCost = 0;
        $verifiedCost = 0;
        $paidCost = 0;
        $unpaidVerifiedCost = 0;
        $totalPointsAwarded = 0;
        $assignedByShift = [];
        $acceptanceList = [];

        foreach ($assignments as $idx => $a) {
            $uid = (int)$a['user_id'];
            $uniqueCtvIds[$uid] = true;

            $shId = (int)$a['shift_id'];
            $assignedByShift[$shId] = ($assignedByShift[$shId] ?? 0) + 1;

            $hasProof = trim((string)($a['proof_drive_url'] ?: ($a['proof_image_url'] ?? ''))) !== '';
            $isVerified = ((int)($a['lecturer_verified'] ?? 0) === 1);
            $isPaid = (($a['accounting_status'] ?? '') === 'Paid');
            $payAmt = max(0, (int)($a['remuneration_amount'] ?? 0));
            $pts = max(0, (int)($a['shift_points'] ?? 0));

            if ($hasProof) {
                $proofSubmittedCount++;
            }
            $totalActualCost += $payAmt;
            if ($isVerified) {
                $lecturerVerifiedCount++;
                $verifiedCost += $payAmt;
                $totalPointsAwarded += $pts;
                if ($isPaid) {
                    $paidCount++;
                    $paidCost += $payAmt;
                } else {
                    $pendingPayoutCount++;
                    $unpaidVerifiedCost += $payAmt;
                }
            }

            $acceptanceList[] = [
                'stt' => $idx + 1,
                'assignment_id' => (int)$a['id'],
                'full_name' => (string)$a['full_name'],
                'student_code' => (string)($a['student_code'] ?? ''),
                'shift_name' => (string)($a['shift_name'] ?? ''),
                'shift_type' => strtoupper((string)($a['shift_type'] ?? 'FACILITY')),
                'has_proof' => $hasProof,
                'lecturer_verified' => $isVerified,
                'lecturer_verified_at' => $a['lecturer_verified_at'] ?? null,
                'contract_code' => (string)($a['contract_code'] ?? ''),
                'remuneration_amount' => $payAmt,
                'points' => $pts,
                'accounting_status' => (string)($a['accounting_status'] ?? 'Pending'),
                'proof_note' => (string)($a['proof_note'] ?? '')
            ];
        }

        $uniqueCtvCount = count($uniqueCtvIds);
        $participationRatePct = $totalTargetQty > 0 ? round(($totalAssigned / $totalTargetQty) * 100, 1) : 0.0;
        $verificationRatePct = $totalAssigned > 0 ? round(($lecturerVerifiedCount / $totalAssigned) * 100, 1) : 0.0;
        $totalSessions = count($sessions) > 0 ? count($sessions) : ($totalShifts > 0 ? 1 : 0);

        $sessionBreakdown = [];
        if (count($sessions) > 0) {
            foreach ($sessions as $sIdx => $sess) {
                $sid = (int)$sess['id'];
                $sessShifts = $shiftsBySession[$sid] ?? [];
                if ($sIdx === 0 && !empty($shiftsBySession[0])) {
                    $sessShifts = array_merge($sessShifts, $shiftsBySession[0]);
                }
                $sTarget = 0;
                $sAssigned = 0;
                $sCost = 0;
                foreach ($sessShifts as $sh) {
                    $sTarget += max(0, (int)($sh['target_qty'] ?? 0));
                    $cnt = $assignedByShift[(int)$sh['id']] ?? 0;
                    $sAssigned += $cnt;
                    $sCost += ($cnt * max(0, (int)($sh['remuneration_amount'] ?? 0)));
                }
                $sessionBreakdown[] = [
                    'title' => (string)$sess['title'],
                    'location_name' => (string)($sess['location_name'] ?? ($ev['location_name'] ?? 'Hội trường')),
                    'start_time' => (string)$sess['start_time'],
                    'end_time' => (string)$sess['end_time'],
                    'shift_count' => count($sessShifts),
                    'target_qty' => $sTarget,
                    'assigned_qty' => $sAssigned,
                    'cost' => $sCost
                ];
            }
        } else {
            $sessionBreakdown[] = [
                'title' => (string)$ev['title'],
                'location_name' => (string)($ev['location_name'] ?? 'Hội trường'),
                'start_time' => (string)$ev['start_time'],
                'end_time' => (string)$ev['end_time'],
                'shift_count' => $totalShifts,
                'target_qty' => $totalTargetQty,
                'assigned_qty' => $totalAssigned,
                'cost' => $totalActualCost
            ];
        }

        $department = trim((string)($ev['department'] ?? '')) ?: (trim((string)($ev['creator_department'] ?? '')) ?: 'Công nghệ Thông tin');
        $startFmt = !empty($ev['start_time']) ? date('H:i d/m/Y', strtotime((string)$ev['start_time'])) : 'Chưa rõ';
        $endFmt = !empty($ev['end_time']) ? date('H:i d/m/Y', strtotime((string)$ev['end_time'])) : 'Chưa rõ';
        $locName = trim((string)($ev['location_name'] ?? '')) ?: 'Hội trường Trường Cao đẳng FPT Polytechnic';
        $reporterName = trim((string)($user['full_name'] ?? '')) ?: (trim((string)($ev['creator_name'] ?? '')) ?: 'Giảng viên phụ trách');
        $docNumber = sprintf('BC-EV%02d/%s/FPoly', $eventId, date('Y'));
        $reportDateLine = sprintf('Hà Nội, ngày %02d tháng %02d năm %04d', (int)date('d'), (int)date('m'), (int)date('Y'));

        $recipientLabels = [
            'bomon' => "Ban Chủ nhiệm Bộ môn {$department}",
            'ctsv' => 'Phòng Công tác Sinh viên (CTSV)',
            'both' => "Ban Chủ nhiệm Bộ môn {$department} và Phòng Công tác Sinh viên (CTSV)"
        ];

        $isEndedByTime = !empty($ev['end_time']) && strtotime((string)$ev['end_time']) < time();
        $isCompletedStatus = (($ev['status'] ?? '') === 'Completed') || $isEndedByTime;
        $statusContextText = $isCompletedStatus
            ? 'đã hoàn tất tổ chức theo đúng kế hoạch'
            : 'đã triển khai công tác tổ chức và tổng hợp số liệu hiện hành';

        $executiveSummary = sprintf(
            'Sự kiện "%s" do Bộ môn %s chủ trì %s từ %s đến %s tại %s. Trong quá trình triển khai, hệ thống ghi nhận %d buổi hoạt động với tổng cộng %d ca trực (%d ca Hậu cần/Kỹ thuật và %d ca Media/Truyền thông), huy động %d lượt phân công của %d cộng tác viên (CTV) sinh viên, đạt tỷ lệ tham gia %.1f%% so với chỉ tiêu (%d/%d vị trí).',
            (string)$ev['title'],
            $department,
            $statusContextText,
            $startFmt,
            $endFmt,
            $locName,
            $totalSessions,
            $totalShifts,
            $facilityShifts,
            $mediaShifts,
            $totalAssigned,
            $uniqueCtvCount,
            $participationRatePct,
            $totalAssigned,
            $totalTargetQty
        );

        $staffingAnalysis = $totalShifts > 0
            ? sprintf(
                'Công tác điều phối nhân sự được chia thành %d ca trực (%d vị trí chỉ tiêu). Thực tế đã phân công %d lượt CTV (%d cá nhân khác nhau), đạt tỷ lệ lấp đầy %.1f%%. Tỷ lệ nộp minh chứng đạt %d/%d lượt; Giảng viên phụ trách đã thẩm định nghiệm thu %d/%d hồ sơ (%.1f%%), ghi nhận tổng cộng %d điểm uy tín cho sinh viên tham gia.',
                $totalShifts,
                $totalTargetQty,
                $totalAssigned,
                $uniqueCtvCount,
                $participationRatePct,
                $proofSubmittedCount,
                $totalAssigned,
                $lecturerVerifiedCount,
                $totalAssigned,
                $verificationRatePct,
                $totalPointsAwarded
            )
            : 'Sự kiện chưa ghi nhận ca trực CTV phát sinh trên hệ thống.';

        $acceptanceAndCostAnalysis = sprintf(
            'Dự toán ngân sách thù lao theo chỉ tiêu là %s đ. Tổng chi phí thù lao phát sinh theo phân công thực tế là %s đ; trong đó tổng giá trị đã được Giảng viên nghiệm thu hợp lệ đạt %s đ (%d hợp đồng), đã giải ngân chi trả %s đ (%d hồ sơ) và còn %s đ (%d hồ sơ) đang chờ Hành chính hoàn tất quyết toán.',
            number_format($estimatedBudget, 0, ',', '.'),
            number_format($totalActualCost, 0, ',', '.'),
            number_format($verifiedCost, 0, ',', '.'),
            $lecturerVerifiedCount,
            number_format($paidCost, 0, ',', '.'),
            $paidCount,
            number_format($unpaidVerifiedCost, 0, ',', '.'),
            $pendingPayoutCount
        );

        $highlights = [];
        if ($participationRatePct >= 90) {
            $highlights[] = sprintf('Đảm bảo tốt nhân sự hỗ trợ với tỷ lệ CTV tham gia đạt %.1f%% (%d/%d vị trí).', $participationRatePct, $totalAssigned, $totalTargetQty);
        } elseif ($totalAssigned > 0) {
            $highlights[] = sprintf('Đã huy động %d CTV tham gia hỗ trợ xuyên suốt %d ca trực của sự kiện.', $uniqueCtvCount, $totalShifts);
        } else {
            $highlights[] = 'Hoàn tất công tác tổ chức địa điểm và khung chương trình theo kế hoạch.';
        }
        if ($lecturerVerifiedCount > 0) {
            $highlights[] = sprintf('Đã đối soát và nghiệm thu %d hồ sơ minh chứng hợp lệ với mã hợp đồng điện tử đầy đủ.', $lecturerVerifiedCount);
        }
        if ($paidCount > 0) {
            $highlights[] = sprintf('Đã hoàn tất chi trả thù lao %s đ cho %d lượt CTV đúng quy trình.', number_format($paidCost, 0, ',', '.'), $paidCount);
        }

        $recommendations = [];
        $missingProofCount = max(0, $totalAssigned - $proofSubmittedCount);
        $pendingVerifyCount = max(0, $proofSubmittedCount - $lecturerVerifiedCount);
        if ($missingProofCount > 0) {
            $recommendations[] = sprintf('Đôn đốc %d lượt CTV còn thiếu ảnh/link Drive minh chứng khẩn trương bổ sung trước khi khóa sổ quyết toán.', $missingProofCount);
        }
        if ($pendingVerifyCount > 0) {
            $recommendations[] = sprintf('Giảng viên phụ trách hoàn tất thẩm định %d minh chứng đang chờ duyệt để xuất hợp đồng thù lao.', $pendingVerifyCount);
        }
        if ($pendingPayoutCount > 0) {
            $recommendations[] = sprintf('Đề nghị Bộ phận Hành chính – Kế toán duyệt chi %s đ cho %d hợp đồng đã được nghiệm thu.', number_format($unpaidVerifiedCost, 0, ',', '.'), $pendingPayoutCount);
        }
        if ($totalTargetQty > $totalAssigned) {
            $recommendations[] = sprintf('Mở tuyển sớm hơn ở các sự kiện kế tiếp để lấp đầy %d vị trí CTV còn thiếu so với dự kiến.', $totalTargetQty - $totalAssigned);
        }
        if (empty($recommendations)) {
            $recommendations[] = 'Toàn bộ hồ sơ minh chứng, hợp đồng và chi trả thù lao đã hoàn tất đồng bộ; đề nghị Bộ môn và Phòng CTSV ghi nhận kết quả vào báo cáo tổng hợp học kỳ.';
        }

        return [
            'event' => [
                'id' => (int)$ev['id'],
                'code' => sprintf('#EV-%02d', (int)$ev['id']),
                'title' => (string)$ev['title'],
                'department' => $department,
                'location_name' => $locName,
                'start_time' => (string)$ev['start_time'],
                'end_time' => (string)$ev['end_time'],
                'start_fmt' => $startFmt,
                'end_fmt' => $endFmt,
                'status' => (string)($ev['status'] ?? 'Published'),
                'creator_name' => (string)($ev['creator_name'] ?? $reporterName)
            ],
            'meta' => [
                'doc_number' => $docNumber,
                'report_date_line' => $reportDateLine,
                'generated_at' => date('H:i d/m/Y'),
                'recipient' => $recipient,
                'recipient_label' => $recipientLabels[$recipient] ?? $recipientLabels['both'],
                'recipient_labels' => $recipientLabels,
                'reporter_name' => $reporterName
            ],
            'metrics' => [
                'total_sessions' => $totalSessions,
                'total_shifts' => $totalShifts,
                'media_shifts' => $mediaShifts,
                'facility_shifts' => $facilityShifts,
                'total_target_qty' => $totalTargetQty,
                'total_assigned' => $totalAssigned,
                'unique_ctv_count' => $uniqueCtvCount,
                'participation_rate_pct' => $participationRatePct,
                'proof_submitted_count' => $proofSubmittedCount,
                'lecturer_verified_count' => $lecturerVerifiedCount,
                'verification_rate_pct' => $verificationRatePct,
                'paid_count' => $paidCount,
                'pending_payout_count' => $pendingPayoutCount,
                'estimated_budget' => $estimatedBudget,
                'total_actual_cost' => $totalActualCost,
                'verified_cost' => $verifiedCost,
                'paid_cost' => $paidCost,
                'unpaid_verified_cost' => $unpaidVerifiedCost,
                'total_points_awarded' => $totalPointsAwarded
            ],
            'sessions' => $sessionBreakdown,
            'acceptance_list' => $acceptanceList,
            'sections' => [
                'executive_summary' => $executiveSummary,
                'staffing_analysis' => $staffingAnalysis,
                'acceptance_and_cost_analysis' => $acceptanceAndCostAnalysis,
                'highlights' => $highlights,
                'recommendations' => $recommendations
            ]
        ];
    }

    /**
     * Quét DB chấm điểm CTV theo 4 tiêu chí:
     * 1. Không trùng lịch ca khác
     * 2. Đã hoàn thiện hồ sơ CCCD/STK
     * 3. Đúng mảng kỹ năng (Media / Hậu cần + skill_required)
     * 4. Lịch sử hoàn thành & nghiệm thu tốt
     */
    public function buildSmartCtvMatchForShift(int $shiftId): ?array
    {
        $stmtShift = $this->db->prepare("SELECT s.*, e.title as event_title, e.department as event_department, l.name as location_name
                                   FROM shifts s
                                   INNER JOIN events e ON s.event_id = e.id
                                   LEFT JOIN locations l ON e.location_id = l.id
                                   WHERE s.id = :sid LIMIT 1");
        $stmtShift->execute([':sid' => $shiftId]);
        $shift = $stmtShift->fetch(PDO::FETCH_ASSOC);
        if (!$shift) {
            return null;
        }

        $stmtAssigned = $this->db->prepare("SELECT user_id FROM shift_assignments WHERE shift_id = :sid AND COALESCE(status, 'Approved') != 'Cancelled'");
        $stmtAssigned->execute([':sid' => $shiftId]);
        $alreadyAssignedIds = array_map('intval', $stmtAssigned->fetchAll(PDO::FETCH_COLUMN) ?: []);
        $alreadyAssignedLookup = array_flip($alreadyAssignedIds);

        $targetQty = max(1, (int)($shift['target_qty'] ?? 1));
        $filledQty = max(count($alreadyAssignedIds), (int)($shift['approved_qty'] ?? 0));
        $remainingSlots = max(0, $targetQty - $filledQty);

        $stmtHist = $this->db->query("SELECT user_id,
                                       COUNT(*) as total_history,
                                       SUM(CASE WHEN COALESCE(lecturer_verified, 0) = 1 THEN 1 ELSE 0 END) as verified_count,
                                       SUM(CASE WHEN accounting_status = 'Paid' THEN 1 ELSE 0 END) as paid_count
                                FROM shift_assignments
                                WHERE COALESCE(status, 'Approved') != 'Cancelled'
                                GROUP BY user_id");
        $historyByUser = [];
        foreach ($stmtHist->fetchAll(PDO::FETCH_ASSOC) ?: [] as $hRow) {
            $historyByUser[(int)$hRow['user_id']] = [
                'total_history' => (int)$hRow['total_history'],
                'verified_count' => (int)$hRow['verified_count'],
                'paid_count' => (int)$hRow['paid_count']
            ];
        }

        $stmtCtvs = $this->db->query("SELECT u.*, r.name as role_name
                                FROM users u
                                LEFT JOIN roles r ON u.role_id = r.id
                                WHERE u.role_id IN (4, 6) AND u.is_active = 1
                                ORDER BY u.id ASC");
        $allCtvs = $stmtCtvs->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $collision = new CollisionService();
        $shiftType = strtoupper((string)($shift['shift_type'] ?? 'FACILITY'));
        $reqSkillsRaw = mb_strtolower((string)($shift['skill_required'] ?? ''), 'UTF-8');
        $reqSkillTokens = array_values(array_filter(array_map('trim', preg_split('/[,;\/\-•]+/u', $reqSkillsRaw) ?: []), fn($t) => mb_strlen($t, 'UTF-8') >= 2));
        $eventDeptLower = mb_strtolower(trim((string)($shift['event_department'] ?? '')), 'UTF-8');

        $conflictCount = 0;
        $incompleteProfileCount = 0;
        $candidates = [];

        foreach ($allCtvs as $ctv) {
            $uid = (int)$ctv['id'];
            if (isset($alreadyAssignedLookup[$uid])) {
                continue;
            }

            $gate = RolePermissionHelper::evaluateProfileCompleteness($ctv);
            if (!empty($gate['gateBlocksShift'])) {
                $incompleteProfileCount++;
                continue;
            }

            $conflict = $collision->checkStudentShiftConflict($uid, (string)$shift['start_time'], (string)$shift['end_time'], $shiftId);
            if (!empty($conflict['has_conflict'])) {
                $conflictCount++;
                continue;
            }

            $skillsText = trim((string)($ctv['skills'] ?? ''));
            $skillsLower = mb_strtolower($skillsText, 'UTF-8');
            $isMediaCtv = ((int)$ctv['role_id'] === 6) || (bool)preg_match('/media|quay|chụp|dựng|thiết kế|design|livestream|video/iu', $skillsLower);
            $trackMatches = ($shiftType === 'MEDIA') ? $isMediaCtv : !$isMediaCtv;

            $skillHitCount = 0;
            foreach ($reqSkillTokens as $tok) {
                if (str_contains($skillsLower, $tok)) {
                    $skillHitCount++;
                }
            }

            $hist = $historyByUser[$uid] ?? ['total_history' => 0, 'verified_count' => 0, 'paid_count' => 0];
            $totalHist = $hist['total_history'];
            $verifiedCnt = $hist['verified_count'];
            $completionRate = $totalHist > 0 ? round(($verifiedCnt / $totalHist) * 100) : 0;

            $score = 40;
            $reasons = ['Không trùng lịch', 'Đủ CCCD/STK'];

            if ($trackMatches) {
                $score += 30;
                $reasons[] = $shiftType === 'MEDIA' ? 'Đúng mảng Media' : 'Đúng mảng Hậu cần';
            }
            if ($skillHitCount > 0) {
                $score += min(10, $skillHitCount * 5);
                $reasons[] = 'Khớp kỹ năng yêu cầu';
            }

            if ($verifiedCnt >= 3) {
                $score += 20;
                $reasons[] = "Hoàn thành tốt: {$verifiedCnt} ca";
            } elseif ($verifiedCnt >= 1) {
                $score += 14;
                $reasons[] = "Hoàn thành tốt: {$verifiedCnt} ca";
            } elseif ($totalHist === 0) {
                $score += 6;
                $reasons[] = 'CTV mới sẵn sàng nhận ca';
            }

            if ($verifiedCnt > 0 && $verifiedCnt === $totalHist) {
                $score += 5;
            }
            $ctvDeptLower = mb_strtolower(trim((string)($ctv['department'] ?? '')), 'UTF-8');
            if ($eventDeptLower !== '' && $ctvDeptLower !== '' && str_contains($ctvDeptLower, $eventDeptLower)) {
                $score += 5;
            }

            $score = min(100, $score);

            $candidates[] = [
                'id' => $uid,
                'full_name' => (string)$ctv['full_name'],
                'student_code' => (string)($ctv['student_code'] ?? ''),
                'email' => (string)($ctv['email'] ?: (($ctv['student_code'] ?? ('ctv' . $uid)) . '@fpt.edu.vn')),
                'department' => (string)($ctv['department'] ?? ''),
                'skills' => $skillsText !== '' ? $skillsText : ($isMediaCtv ? 'Media' : 'Hậu cần'),
                'track' => $isMediaCtv ? 'MEDIA' : 'FACILITY',
                'track_match' => $trackMatches,
                'verified_count' => $verifiedCnt,
                'total_history' => $totalHist,
                'completion_rate' => $completionRate,
                'match_score' => $score,
                'reasons' => $reasons,
                'recommended_pick' => false
            ];
        }

        usort($candidates, static function (array $a, array $b): int {
            if ($b['match_score'] !== $a['match_score']) {
                return $b['match_score'] <=> $a['match_score'];
            }
            if ($b['verified_count'] !== $a['verified_count']) {
                return $b['verified_count'] <=> $a['verified_count'];
            }
            return $a['id'] <=> $b['id'];
        });

        $pickLimit = max(1, $remainingSlots);
        foreach ($candidates as $idx => &$cand) {
            if ($idx < $pickLimit) {
                $cand['recommended_pick'] = true;
            }
        }
        unset($cand);

        return [
            'shift' => [
                'id' => (int)$shift['id'],
                'event_id' => (int)$shift['event_id'],
                'event_title' => (string)$shift['event_title'],
                'name' => (string)$shift['name'],
                'shift_type' => $shiftType,
                'start_time' => (string)$shift['start_time'],
                'end_time' => (string)$shift['end_time'],
                'target_qty' => $targetQty,
                'filled_qty' => $filledQty,
                'remaining_slots' => $remainingSlots,
                'skill_required' => (string)($shift['skill_required'] ?? 'Chung')
            ],
            'summary' => [
                'eligible_count' => count($candidates),
                'remaining_slots' => $remainingSlots,
                'conflict_count' => $conflictCount,
                'incomplete_profile_count' => $incompleteProfileCount,
                'already_assigned_count' => count($alreadyAssignedIds)
            ],
            'candidates' => $candidates
        ];
    }
}
