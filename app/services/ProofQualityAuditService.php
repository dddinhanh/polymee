<?php
/**
 * PolyMee - Proof Quality & FPT Logo Audit Service
 * Pipeline quét số lượng (đủ 50 files), chất lượng hình ảnh (nét/sáng/độ phân giải/trùng dHash/EXIF)
 * và nhận diện Logo FPT Polytechnic ở 4 góc ảnh bằng PHP GD.
 */
declare(strict_types=1);

require_once __DIR__ . '/ai/VisionClient.php';

class ProofQualityAuditService
{
    public const DEFAULT_TARGET_COUNT = 50;
    public const MIN_WIDTH = 1000;
    public const MIN_HEIGHT = 650;
    public const DARK_THRESHOLD = 38.0;
    public const BRIGHT_THRESHOLD = 235.0;
    public const BLUR_THRESHOLD = 45.0;
    public const DHASH_DUP_DISTANCE = 5;

    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?: Database::getInstance()->getConnection();
        AiSchemaService::ensure($this->db);
    }

    /**
     * Quét minh chứng cho 1 hồ sơ phân công ca trực (assignment_id).
     * Hỗ trợ nguồn: $options['local_dir'], $options['files'], $options['drive_url'], hoặc từ DB.
     */
    public function auditAssignment(int $assignmentId, array $options = []): array
    {
        $stmt = $this->db->prepare("
            SELECT sa.*, s.name AS shift_name, s.start_time AS shift_start, s.end_time AS shift_end,
                   s.event_id, e.title AS event_title, u.full_name AS ctv_name, u.student_code
            FROM shift_assignments sa
            INNER JOIN shifts s ON sa.shift_id = s.id
            INNER JOIN events e ON s.event_id = e.id
            INNER JOIN users u ON sa.user_id = u.id
            WHERE sa.id = :id
            LIMIT 1
        ");
        $stmt->execute([':id' => $assignmentId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row && empty($options['local_dir']) && empty($options['files']) && empty($options['drive_url'])) {
            return ['success' => false, 'error' => "Không tìm thấy hồ sơ phân công #{$assignmentId}."];
        }

        $targetCount = max(1, (int)($options['target_count'] ?? self::DEFAULT_TARGET_COUNT));
        $auditedBy = (int)($options['audited_by'] ?? 0);
        $eventId = (int)($row['event_id'] ?? ($options['event_id'] ?? 0));
        $shiftWindow = [
            'start' => $row['shift_start'] ?? '',
            'end' => $row['shift_end'] ?? '',
        ];

        $sourceType = 'drive';
        $sourceRef = trim((string)($options['drive_url'] ?? ($row['proof_drive_url'] ?? '')));
        $collectedFiles = [];
        $fetchWarning = '';

        if (!empty($options['files']) && is_array($options['files'])) {
            $sourceType = 'batch_files';
            $sourceRef = (string)($options['source_ref'] ?? 'explicit_batch');
            $collectedFiles = $options['files'];
        } elseif (!empty($options['local_dir'])) {
            $sourceType = 'local_dir';
            $sourceRef = (string)$options['local_dir'];
            $collectedFiles = $this->collectImagesFromLocalDir($sourceRef);
        } elseif ($sourceRef !== '') {
            $driveRes = $this->collectImagesFromDriveUrl($sourceRef, $targetCount + 10);
            $collectedFiles = $driveRes['files'] ?? [];
            $fetchWarning = (string)($driveRes['warning'] ?? '');
        } elseif (!empty($row['proof_image_url'])) {
            $sourceType = 'single_image';
            $sourceRef = (string)$row['proof_image_url'];
            $collectedFiles = $this->collectSingleImageRef($sourceRef);
        }

        $historicalHashes = $assignmentId > 0 ? $this->loadHistoricalHashes($assignmentId) : [];

        $report = $this->auditBatch($collectedFiles, [
            'assignment_id' => $assignmentId,
            'event_id' => $eventId,
            'source_type' => $sourceType,
            'source_ref' => $sourceRef,
            'target_count' => $targetCount,
            'shift_window' => $shiftWindow,
            'fetch_warning' => $fetchWarning,
            'ctv_name' => $row['ctv_name'] ?? '',
            'shift_name' => $row['shift_name'] ?? '',
            'event_title' => $row['event_title'] ?? '',
            'historical_hashes' => $historicalHashes,
        ]);

        if (!empty($options['persist'] ?? true) && $assignmentId > 0) {
            $reportId = $this->saveReport($report, $auditedBy);
            $report['report_id'] = $reportId;
        }

        return $report;
    }

    /**
     * Quét 1 lô ảnh đã thu thập (hàm thuần phục vụ cả API lẫn unit test).
     */
    public function auditBatch(array $files, array $meta = []): array
    {
        $targetCount = max(1, (int)($meta['target_count'] ?? self::DEFAULT_TARGET_COUNT));
        $shiftWindow = $meta['shift_window'] ?? [];
        $historicalHashes = $meta['historical_hashes'] ?? [];
        $seenHashes = [];
        $seenMd5 = [];
        $checks = [];
        $rawBytesByIdx = [];

        $blurryCount = 0;
        $darkCount = 0;
        $overexposedCount = 0;
        $lowResCount = 0;
        $duplicateCount = 0;
        $reusedCount = 0;
        $logoOkCount = 0;
        $logoUncertainCount = 0;
        $logoMissingCount = 0;
        $passedImages = 0;
        $cornerCounts = [];

        foreach ($files as $idx => $item) {
            $fileName = (string)($item['name'] ?? ('image_' . ($idx + 1) . '.jpg'));
            $fileRef = (string)($item['ref'] ?? ($item['path'] ?? $fileName));
            $rawBytes = $this->resolveImageBytes($item);

            if ($rawBytes === '') {
                $checks[] = [
                    'file_name' => $fileName,
                    'file_ref' => $fileRef,
                    'width' => 0,
                    'height' => 0,
                    'brightness' => 0.0,
                    'sharpness' => 0.0,
                    'dhash' => '',
                    'is_duplicate' => false,
                    'logo_status' => 'LOGO_MISSING',
                    'logo_corner' => null,
                    'logo_score' => 0.0,
                    'exif_time' => null,
                    'flags' => ['UNREADABLE_IMAGE'],
                    'verdict' => 'FAIL',
                ];
                $logoMissingCount++;
                continue;
            }

            $md5 = md5($rawBytes);
            $isExactMd5Dup = isset($seenMd5[$md5]);
            $seenMd5[$md5] = true;

            $analysis = $this->analyzeImage($rawBytes, $fileName, $shiftWindow, $seenHashes);
            if (!empty($item['orig_width']) && !empty($item['orig_height'])) {
                $analysis['width'] = (int)$item['orig_width'];
                $analysis['height'] = (int)$item['orig_height'];
                $analysis['flags'] = array_values(array_diff($analysis['flags'], ['LOW_RES']));
                if (max($analysis['width'], $analysis['height']) < self::MIN_WIDTH || min($analysis['width'], $analysis['height']) < self::MIN_HEIGHT) {
                    $analysis['flags'][] = 'LOW_RES';
                }
            }
            if ($isExactMd5Dup && !in_array('DUPLICATE_SHOT', $analysis['flags'], true)) {
                $analysis['flags'][] = 'DUPLICATE_SHOT';
                $analysis['is_duplicate'] = true;
            }
            if ($analysis['dhash'] !== '' && !empty($historicalHashes)) {
                foreach ($historicalHashes as $prev) {
                    if ($this->hammingDistanceHex($analysis['dhash'], (string)$prev['dhash']) <= self::DHASH_DUP_DISTANCE) {
                        $analysis['flags'][] = 'REUSED_FROM_PREVIOUS_EVENT';
                        $analysis['verdict'] = 'FAIL';
                        $reusedCount++;
                        break;
                    }
                }
            }
            $analysis['file_ref'] = $fileRef;
            $rawBytesByIdx[$idx] = $rawBytes;

            if (in_array('BLURRY', $analysis['flags'], true)) {
                $blurryCount++;
            }
            if (in_array('TOO_DARK', $analysis['flags'], true)) {
                $darkCount++;
            }
            if (in_array('OVEREXPOSED', $analysis['flags'], true)) {
                $overexposedCount++;
            }
            if (in_array('LOW_RES', $analysis['flags'], true)) {
                $lowResCount++;
            }
            if (!empty($analysis['is_duplicate'])) {
                $duplicateCount++;
            }

            if ($analysis['logo_status'] === 'LOGO_OK') {
                $logoOkCount++;
                $corner = (string)($analysis['logo_corner'] ?? '');
                if ($corner !== '') {
                    $cornerCounts[$corner] = ($cornerCounts[$corner] ?? 0) + 1;
                }
            } elseif ($analysis['logo_status'] === 'LOGO_UNCERTAIN') {
                $logoUncertainCount++;
            } else {
                $logoMissingCount++;
            }

            if ($analysis['verdict'] === 'PASS') {
                $passedImages++;
            }

            $checks[] = $analysis;
        }

        $totalImages = count($checks);
        $quantityOk = $totalImages >= $targetCount;
        arsort($cornerCounts);
        $dominantCorner = $cornerCounts ? (string)array_key_first($cornerCounts) : null;

        $cornerMismatchCount = 0;
        if ($dominantCorner !== null) {
            foreach ($checks as $chk) {
                if ($chk['logo_status'] === 'LOGO_OK' && !empty($chk['logo_corner']) && $chk['logo_corner'] !== $dominantCorner) {
                    $cornerMismatchCount++;
                }
            }
        }

        // Tầng 3 + Lớp 2 Logo: Vision AI Semantic Audit (chỉ chạy khi có GEMINI_API_KEY)
        $sampleForVision = [];
        $uncertainForVision = [];
        foreach ($checks as $cIdx => $chk) {
            $b = $rawBytesByIdx[$cIdx] ?? '';
            if ($b === '') {
                continue;
            }
            if ($chk['logo_status'] === 'LOGO_UNCERTAIN' && count($uncertainForVision) < 6) {
                $uncertainForVision[] = ['name' => $chk['file_name'], 'bytes' => $b, 'mime' => 'image/jpeg'];
            } elseif ($chk['verdict'] === 'PASS' && count($sampleForVision) < 8) {
                $sampleForVision[] = ['name' => $chk['file_name'], 'bytes' => $b, 'mime' => 'image/jpeg'];
            }
        }
        $visionAudit = VisionClient::auditEventAndLogos($sampleForVision, $uncertainForVision, [
            'event_title' => $meta['event_title'] ?? 'Sự kiện FPT Polytechnic',
        ]);
        if (!empty($visionAudit['available']) && !empty($visionAudit['uncertain_logo_verdicts'])) {
            $verdictMap = [];
            foreach ($visionAudit['uncertain_logo_verdicts'] as $vv) {
                if (!empty($vv['file_name'])) {
                    $verdictMap[(string)$vv['file_name']] = $vv;
                }
            }
            foreach ($checks as &$chk) {
                $fn = (string)$chk['file_name'];
                if ($chk['logo_status'] === 'LOGO_UNCERTAIN' && isset($verdictMap[$fn])) {
                    $vv = $verdictMap[$fn];
                    if (!empty($vv['has_fpt_logo']) && ($vv['is_fpt_poly'] ?? true)) {
                        $chk['logo_status'] = 'LOGO_OK';
                        $chk['logo_corner'] = $vv['corner'] ?? $chk['logo_corner'];
                        $chk['flags'] = array_values(array_diff($chk['flags'], ['LOGO_UNCERTAIN']));
                        if (empty($chk['flags'])) {
                            $chk['verdict'] = 'PASS';
                            $passedImages++;
                        }
                        $logoUncertainCount = max(0, $logoUncertainCount - 1);
                        $logoOkCount++;
                    } else {
                        $chk['logo_status'] = 'LOGO_MISSING';
                        $chk['flags'] = array_values(array_diff($chk['flags'], ['LOGO_UNCERTAIN']));
                        $chk['flags'][] = 'LOGO_MISSING';
                        $chk['verdict'] = 'FAIL';
                        $logoUncertainCount = max(0, $logoUncertainCount - 1);
                        $logoMissingCount++;
                    }
                }
            }
            unset($chk);
        }

        // Chấm điểm tổng hợp 0..100: Số lượng (35đ) + Chất lượng kỹ thuật (35đ) + Logo FPT (30đ)
        $qtyScore = $totalImages > 0 ? min(35.0, ($totalImages / $targetCount) * 35.0) : 0.0;
        $qualityCleanCount = 0;
        foreach ($checks as $chk) {
            $techBad = array_intersect($chk['flags'], ['BLURRY', 'TOO_DARK', 'OVEREXPOSED', 'LOW_RES', 'DUPLICATE_SHOT', 'REUSED_FROM_PREVIOUS_EVENT', 'UNREADABLE_IMAGE']);
            if (empty($techBad)) {
                $qualityCleanCount++;
            }
        }
        $techScore = $totalImages > 0 ? ($qualityCleanCount / $totalImages) * 35.0 : 0.0;
        $logoScorePts = $totalImages > 0
            ? (($logoOkCount + ($logoUncertainCount * 0.5)) / $totalImages) * 30.0
            : 0.0;
        $overallScore = (int)round(min(100.0, $qtyScore + $techScore + $logoScorePts));

        $status = 'PASS';
        if (!$quantityOk || $reusedCount > 0 || $logoMissingCount > max(2, (int)floor($totalImages * 0.15)) || $overallScore < 65) {
            $status = 'FAIL';
        } elseif ($overallScore < 85 || $blurryCount > 0 || $duplicateCount > 0 || $logoUncertainCount > 0 || $cornerMismatchCount > 0) {
            $status = 'WARN';
        }

        $summaryParts = [
            "Số lượng: {$totalImages}/{$targetCount} ảnh" . ($quantityOk ? ' (Đạt)' : ' (Thiếu ' . max(0, $targetCount - $totalImages) . ' ảnh)'),
            "Logo FPT: {$logoOkCount}/{$totalImages} đạt" . ($logoMissingCount > 0 ? ", {$logoMissingCount} thiếu logo" : ''),
            "Chất lượng đạt chuẩn: {$qualityCleanCount}/{$totalImages}",
        ];
        if ($blurryCount > 0) {
            $summaryParts[] = "{$blurryCount} ảnh mờ";
        }
        if ($darkCount > 0) {
            $summaryParts[] = "{$darkCount} ảnh tối";
        }
        if ($lowResCount > 0) {
            $summaryParts[] = "{$lowResCount} ảnh độ phân giải thấp";
        }
        if ($duplicateCount > 0) {
            $summaryParts[] = "{$duplicateCount} ảnh trùng góc (dHash)";
        }
        if ($reusedCount > 0) {
            $summaryParts[] = "{$reusedCount} ảnh nghi tái sử dụng từ sự kiện trước";
        }
        if (!empty($meta['fetch_warning'])) {
            $summaryParts[] = (string)$meta['fetch_warning'];
        }

        $flaggedItems = array_values(array_filter($checks, static fn($c) => $c['verdict'] !== 'PASS' || !empty($c['flags'])));

        return [
            'success' => true,
            'assignment_id' => (int)($meta['assignment_id'] ?? 0),
            'event_id' => (int)($meta['event_id'] ?? 0),
            'source_type' => (string)($meta['source_type'] ?? 'batch_files'),
            'source_ref' => (string)($meta['source_ref'] ?? ''),
            'target_count' => $targetCount,
            'total_images' => $totalImages,
            'quantity_ok' => $quantityOk,
            'passed_images' => $passedImages,
            'blurry_count' => $blurryCount,
            'dark_count' => $darkCount,
            'overexposed_count' => $overexposedCount,
            'low_res_count' => $lowResCount,
            'duplicate_count' => $duplicateCount,
            'reused_count' => $reusedCount,
            'logo_ok_count' => $logoOkCount,
            'logo_uncertain_count' => $logoUncertainCount,
            'logo_missing_count' => $logoMissingCount,
            'dominant_logo_corner' => $dominantCorner,
            'corner_mismatch_count' => $cornerMismatchCount,
            'overall_score' => $overallScore,
            'status' => $status,
            'summary_text' => implode(' · ', $summaryParts),
            'vision_audit' => $visionAudit,
            'flagged_items' => array_slice($flaggedItems, 0, 50),
            'items' => $checks,
        ];
    }

    /**
     * Phân tích 1 file ảnh đơn lẻ bằng PHP GD + EXIF.
     */
    public function analyzeImage(string $rawBytes, string $fileName, array $shiftWindow = [], array &$seenHashes = []): array
    {
        if (!function_exists('imagecreatefromstring')) {
            return [
                'file_name' => $fileName,
                'width' => 0,
                'height' => 0,
                'brightness' => 0.0,
                'sharpness' => 0.0,
                'dhash' => '',
                'is_duplicate' => false,
                'logo_status' => 'LOGO_UNCERTAIN',
                'logo_corner' => null,
                'logo_score' => 0.0,
                'exif_time' => null,
                'flags' => ['GD_UNAVAILABLE'],
                'verdict' => 'WARN',
            ];
        }

        $img = @imagecreatefromstring($rawBytes);
        if (!$img) {
            return [
                'file_name' => $fileName,
                'width' => 0,
                'height' => 0,
                'brightness' => 0.0,
                'sharpness' => 0.0,
                'dhash' => '',
                'is_duplicate' => false,
                'logo_status' => 'LOGO_MISSING',
                'logo_corner' => null,
                'logo_score' => 0.0,
                'exif_time' => null,
                'flags' => ['UNREADABLE_IMAGE'],
                'verdict' => 'FAIL',
            ];
        }

        $w = imagesx($img);
        $h = imagesy($img);
        $flags = [];

        if (max($w, $h) < self::MIN_WIDTH || min($w, $h) < self::MIN_HEIGHT) {
            $flags[] = 'LOW_RES';
        }

        $brightness = $this->computeMeanBrightness($img, $w, $h);
        if ($brightness < self::DARK_THRESHOLD) {
            $flags[] = 'TOO_DARK';
        } elseif ($brightness > self::BRIGHT_THRESHOLD) {
            $flags[] = 'OVEREXPOSED';
        }

        $sharpness = $this->computeLaplacianVariance($img, $w, $h);
        if ($sharpness < self::BLUR_THRESHOLD) {
            $flags[] = 'BLURRY';
        }

        $dhash = $this->computeDHash($img, $w, $h);
        $isDuplicate = false;
        foreach ($seenHashes as $prevHash) {
            if ($this->hammingDistanceHex($dhash, $prevHash) <= self::DHASH_DUP_DISTANCE) {
                $isDuplicate = true;
                break;
            }
        }
        $seenHashes[] = $dhash;
        if ($isDuplicate) {
            $flags[] = 'DUPLICATE_SHOT';
        }

        $exifTime = $this->extractExifDateTime($rawBytes);
        if ($exifTime !== null && !empty($shiftWindow['start']) && !empty($shiftWindow['end'])) {
            $ts = strtotime($exifTime);
            $sTs = strtotime((string)$shiftWindow['start']) - 7200; // Cho phép trước giờ ca 2 tiếng (setup)
            $eTs = strtotime((string)$shiftWindow['end']) + 14400;  // Cho phép sau ca 4 tiếng
            if ($ts !== false && ($ts < $sTs || $ts > $eTs)) {
                $flags[] = 'EXIF_OUTSIDE_SHIFT';
            }
        }

        $logo = $this->detectFptLogoInCorners($img, $w, $h);
        if ($logo['status'] === 'LOGO_MISSING') {
            $flags[] = 'LOGO_MISSING';
        } elseif ($logo['status'] === 'LOGO_UNCERTAIN') {
            $flags[] = 'LOGO_UNCERTAIN';
        }

        unset($img);

        $verdict = 'PASS';
        if (array_intersect($flags, ['BLURRY', 'TOO_DARK', 'OVEREXPOSED', 'LOW_RES', 'DUPLICATE_SHOT', 'LOGO_MISSING'])) {
            $verdict = 'FAIL';
        } elseif (!empty($flags)) {
            $verdict = 'WARN';
        }

        return [
            'file_name' => $fileName,
            'width' => $w,
            'height' => $h,
            'brightness' => round($brightness, 2),
            'sharpness' => round($sharpness, 2),
            'dhash' => $dhash,
            'is_duplicate' => $isDuplicate,
            'logo_status' => $logo['status'],
            'logo_corner' => $logo['corner'],
            'logo_score' => round($logo['score'], 2),
            'exif_time' => $exifTime,
            'flags' => $flags,
            'verdict' => $verdict,
        ];
    }

    /**
     * Phát hiện Logo FPT Polytechnic ở 4 góc ảnh:
     * - Nhận diện cụm 3 màu nhận diện FPT (Xanh dương #0066B3 + Cam #F37021 + Xanh lá #0FA958)
     * - Hoặc watermark đơn sắc độ tương phản cao trên nền góc.
     */
    private function detectFptLogoInCorners($img, int $w, int $h): array
    {
        $cw = max(24, (int)round($w * 0.24));
        $ch = max(24, (int)round($h * 0.18));

        $corners = [
            'top-left' => [0, 0, $cw, $ch],
            'top-right' => [max(0, $w - $cw), 0, $cw, $ch],
            'bottom-left' => [0, max(0, $h - $ch), $cw, $ch],
            'bottom-right' => [max(0, $w - $cw), max(0, $h - $ch), $cw, $ch],
        ];

        $bestCorner = null;
        $bestScore = 0.0;

        foreach ($corners as $name => [$x0, $y0, $rw, $rh]) {
            $stepX = max(1, (int)floor($rw / 48));
            $stepY = max(1, (int)floor($rh / 36));

            $blueHits = 0;
            $orangeHits = 0;
            $greenHits = 0;
            $whiteHits = 0;
            $samples = 0;

            for ($y = $y0; $y < $y0 + $rh; $y += $stepY) {
                for ($x = $x0; $x < $x0 + $rw; $x += $stepX) {
                    $rgb = imagecolorat($img, $x, $y);
                    $r = ($rgb >> 16) & 0xFF;
                    $g = ($rgb >> 8) & 0xFF;
                    $b = $rgb & 0xFF;
                    $samples++;

                    if ($b > $r + 25 && $b > 90 && $g >= 35 && $r < 120) {
                        $blueHits++;
                    } elseif ($r > 155 && $g >= 50 && $g <= 170 && $b < 95 && ($r - $b) > 65) {
                        $orangeHits++;
                    } elseif ($g > $r + 15 && $g > $b + 10 && $g > 85 && $r < 140) {
                        $greenHits++;
                    } elseif ($r > 235 && $g > 235 && $b > 235) {
                        $whiteHits++;
                    }
                }
            }

            if ($samples === 0) {
                continue;
            }

            $minCluster = max(2, (int)floor($samples * 0.004));
            $hasBlue = $blueHits >= $minCluster;
            $hasOrange = $orangeHits >= $minCluster;
            $hasGreen = $greenHits >= $minCluster;
            $colorTripletCount = (int)$hasBlue + (int)$hasOrange + (int)$hasGreen;

            $score = 0.0;
            if ($colorTripletCount === 3) {
                $density = ($blueHits + $orangeHits + $greenHits) / $samples;
                $score = min(0.98, 0.78 + min(0.20, $density * 2.5));
            } elseif ($colorTripletCount === 2) {
                $score = 0.56;
            } elseif ($whiteHits >= max(8, (int)floor($samples * 0.04)) && $whiteHits < (int)floor($samples * 0.65)) {
                // Khả năng là logo trắng đơn sắc trên nền tối
                $score = 0.48;
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $bestCorner = $name;
            }
        }

        if ($bestScore >= 0.70) {
            return ['status' => 'LOGO_OK', 'corner' => $bestCorner, 'score' => $bestScore];
        }
        if ($bestScore >= 0.42) {
            return ['status' => 'LOGO_UNCERTAIN', 'corner' => $bestCorner, 'score' => $bestScore];
        }
        return ['status' => 'LOGO_MISSING', 'corner' => null, 'score' => $bestScore];
    }

    private function computeMeanBrightness($img, int $w, int $h): float
    {
        $sample = imagecreatetruecolor(64, 64);
        imagecopyresampled($sample, $img, 0, 0, 0, 0, 64, 64, $w, $h);
        $sum = 0.0;
        for ($y = 0; $y < 64; $y++) {
            for ($x = 0; $x < 64; $x++) {
                $rgb = imagecolorat($sample, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;
                $sum += (0.299 * $r) + (0.587 * $g) + (0.114 * $b);
            }
        }
        unset($sample);
        return $sum / 4096.0;
    }

    private function computeLaplacianVariance($img, int $w, int $h): float
    {
        $n = 128;
        $sample = imagecreatetruecolor($n, $n);
        imagecopyresampled($sample, $img, 0, 0, 0, 0, $n, $n, $w, $h);

        $gray = [];
        for ($y = 0; $y < $n; $y++) {
            $gray[$y] = [];
            for ($x = 0; $x < $n; $x++) {
                $rgb = imagecolorat($sample, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;
                $gray[$y][$x] = (0.299 * $r) + (0.587 * $g) + (0.114 * $b);
            }
        }
        unset($sample);

        $laps = [];
        $sum = 0.0;
        for ($y = 1; $y < $n - 1; $y++) {
            for ($x = 1; $x < $n - 1; $x++) {
                $val = $gray[$y - 1][$x] + $gray[$y + 1][$x] + $gray[$y][$x - 1] + $gray[$y][$x + 1] - (4.0 * $gray[$y][$x]);
                $laps[] = $val;
                $sum += $val;
            }
        }
        $cnt = count($laps);
        if ($cnt === 0) {
            return 0.0;
        }
        $mean = $sum / $cnt;
        $varSum = 0.0;
        foreach ($laps as $v) {
            $d = $v - $mean;
            $varSum += $d * $d;
        }
        return $varSum / $cnt;
    }

    /**
     * Tính dHash 64-bit (9x8 grayscale -> 16 ký tự hex).
     */
    private function computeDHash($img, int $w, int $h): string
    {
        $sample = imagecreatetruecolor(9, 8);
        imagecopyresampled($sample, $img, 0, 0, 0, 0, 9, 8, $w, $h);
        $bits = '';
        for ($y = 0; $y < 8; $y++) {
            for ($x = 0; $x < 8; $x++) {
                $rgb1 = imagecolorat($sample, $x, $y);
                $rgb2 = imagecolorat($sample, $x + 1, $y);
                $l1 = (0.299 * (($rgb1 >> 16) & 0xFF)) + (0.587 * (($rgb1 >> 8) & 0xFF)) + (0.114 * ($rgb1 & 0xFF));
                $l2 = (0.299 * (($rgb2 >> 16) & 0xFF)) + (0.587 * (($rgb2 >> 8) & 0xFF)) + (0.114 * ($rgb2 & 0xFF));
                $bits .= ($l1 > $l2) ? '1' : '0';
            }
        }
        unset($sample);

        $hex = '';
        for ($i = 0; $i < 64; $i += 4) {
            $hex .= dechex(bindec(substr($bits, $i, 4)));
        }
        return $hex;
    }

    private function hammingDistanceHex(string $h1, string $h2): int
    {
        if (strlen($h1) !== 16 || strlen($h2) !== 16) {
            return 64;
        }
        $dist = 0;
        for ($i = 0; $i < 16; $i++) {
            $xor = hexdec($h1[$i]) ^ hexdec($h2[$i]);
            while ($xor > 0) {
                $dist += ($xor & 1);
                $xor >>= 1;
            }
        }
        return $dist;
    }

    private function extractExifDateTime(string $rawBytes): ?string
    {
        if (!function_exists('exif_read_data') || !str_starts_with($rawBytes, "\xFF\xD8")) {
            return null;
        }
        $stream = @fopen('php://memory', 'rb+');
        if (!$stream) {
            return null;
        }
        fwrite($stream, $rawBytes);
        rewind($stream);
        $exif = @exif_read_data($stream, 'EXIF', true);
        fclose($stream);
        if (!is_array($exif)) {
            return null;
        }
        $dt = $exif['EXIF']['DateTimeOriginal'] ?? ($exif['IFD0']['DateTime'] ?? null);
        if (!$dt || !is_string($dt)) {
            return null;
        }
        return str_replace(':', '-', substr($dt, 0, 10)) . substr($dt, 10);
    }

    private function collectImagesFromLocalDir(string $dir): array
    {
        if (!is_dir($dir)) {
            return [];
        }
        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        $items = [];
        $entries = scandir($dir) ?: [];
        sort($entries);
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $path = rtrim($dir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $entry;
            if (!is_file($path)) {
                continue;
            }
            $ext = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed, true)) {
                continue;
            }
            $items[] = ['name' => $entry, 'path' => $path, 'ref' => $path];
        }
        return $items;
    }

    private function collectSingleImageRef(string $url): array
    {
        $bytes = $this->resolveImageBytes(['ref' => $url]);
        if ($bytes === '') {
            return [];
        }
        return [['name' => basename(parse_url($url, PHP_URL_PATH) ?: 'proof.jpg'), 'bytes' => $bytes, 'ref' => $url]];
    }

    /**
     * Lấy danh sách ảnh từ Google Drive Folder URL (hỗ trợ Google Drive API v3 khi có GOOGLE_DRIVE_API_KEY).
     */
    private function collectImagesFromDriveUrl(string $url, int $limit = 60): array
    {
        if (!preg_match('/(?:folders\/|id=)([a-zA-Z0-9_-]{15,})/', $url, $m)) {
            // Có thể là link ảnh đơn
            $single = $this->collectSingleImageRef($url);
            return ['files' => $single, 'warning' => empty($single) ? 'Không đọc được folder/ảnh từ URL Drive.' : ''];
        }
        $folderId = $m[1];
        $apiKey = defined('GOOGLE_DRIVE_API_KEY') ? (string)GOOGLE_DRIVE_API_KEY : (string)getenv('GOOGLE_DRIVE_API_KEY');
        $oauthToken = defined('GOOGLE_DRIVE_ACCESS_TOKEN') ? (string)GOOGLE_DRIVE_ACCESS_TOKEN : (string)getenv('GOOGLE_DRIVE_ACCESS_TOKEN');

        if ($apiKey === '' && $oauthToken === '') {
            return [
                'files' => [],
                'warning' => "Đã nhận diện Folder Drive ({$folderId}), cần cấu hình GOOGLE_DRIVE_API_KEY trong .env để tải tự động 50 ảnh từ Google Drive.",
            ];
        }

        $q = urlencode("'{$folderId}' in parents and mimeType contains 'image/' and trashed = false");
        $apiUrl = "https://www.googleapis.com/drive/v3/files?q={$q}&pageSize={$limit}&fields=files(id,name,mimeType,size,md5Checksum,thumbnailLink,imageMediaMetadata)" . ($apiKey !== '' ? '&key=' . urlencode($apiKey) : '');
        $headers = $oauthToken !== '' ? ["Authorization: Bearer {$oauthToken}"] : [];
        $jsonStr = $this->httpGet($apiUrl, $headers);
        $data = json_decode((string)$jsonStr, true);
        if (!is_array($data) || empty($data['files'])) {
            return ['files' => [], 'warning' => 'Không lấy được danh sách ảnh từ Google Drive API (kiểm tra quyền chia sẻ công khai của thư mục).'];
        }

        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/heic', 'image/jpg'];
        $seenDriveMd5 = [];
        $files = [];
        foreach ($data['files'] as $f) {
            $fid = (string)($f['id'] ?? '');
            $mime = strtolower((string)($f['mimeType'] ?? ''));
            $size = (int)($f['size'] ?? 1);
            $md5 = (string)($f['md5Checksum'] ?? '');
            if ($fid === '' || $size <= 0 || ($mime !== '' && !in_array($mime, $allowedMimes, true))) {
                continue;
            }
            if ($md5 !== '' && isset($seenDriveMd5[$md5])) {
                continue;
            }
            if ($md5 !== '') {
                $seenDriveMd5[$md5] = true;
            }

            $thumb = (string)($f['thumbnailLink'] ?? '');
            if ($thumb !== '') {
                $thumb = preg_replace('/=s\d+$/', '=s800', $thumb) ?: $thumb;
            }
            $dlUrl = $thumb !== '' ? $thumb : ("https://www.googleapis.com/drive/v3/files/{$fid}?alt=media" . ($apiKey !== '' ? '&key=' . urlencode($apiKey) : ''));
            $metaImg = $f['imageMediaMetadata'] ?? [];
            $files[] = [
                'name' => (string)($f['name'] ?? ($fid . '.jpg')),
                'ref' => "https://drive.google.com/file/d/{$fid}/view",
                'url' => $dlUrl,
                'orig_width' => (int)($metaImg['width'] ?? 0),
                'orig_height' => (int)($metaImg['height'] ?? 0),
            ];
        }
        return ['files' => $files, 'warning' => ''];
    }

    private function resolveImageBytes(array $item): string
    {
        if (!empty($item['bytes']) && is_string($item['bytes'])) {
            return $item['bytes'];
        }
        if (!empty($item['path']) && is_file((string)$item['path'])) {
            return (string)@file_get_contents((string)$item['path']);
        }
        $url = (string)($item['url'] ?? ($item['ref'] ?? ''));
        if ($url !== '' && str_starts_with($url, '/')) {
            $localPath = (defined('APP_ROOT') ? APP_ROOT : dirname(__DIR__, 2)) . '/public' . $url;
            if (is_file($localPath)) {
                return (string)@file_get_contents($localPath);
            }
        }
        if ($url !== '' && preg_match('/^https?:\/\//i', $url)) {
            return (string)$this->httpGet($url);
        }
        return '';
    }

    private function loadHistoricalHashes(int $excludeAssignmentId): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT pic.dhash, r.assignment_id
                FROM proof_image_checks pic
                INNER JOIN proof_audit_reports r ON pic.report_id = r.id
                WHERE r.assignment_id != :aid AND pic.dhash IS NOT NULL AND pic.dhash != ''
                ORDER BY pic.id DESC
                LIMIT 500
            ");
            $stmt->execute([':aid' => $excludeAssignmentId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function httpGet(string $url, array $headers = []): string
    {
        if (!function_exists('curl_init')) {
            return '';
        }
        $ch = curl_init($url);
        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_SSL_VERIFYPEER => true,
        ];
        if (!empty($headers)) {
            $opts[CURLOPT_HTTPHEADER] = $headers;
        }
        curl_setopt_array($ch, $opts);
        $res = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        unset($ch);
        return ($res !== false && $code >= 200 && $code < 300) ? (string)$res : '';
    }

    public function saveReport(array $report, int $auditedBy = 0): int
    {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->db->prepare("
            INSERT INTO proof_audit_reports
            (assignment_id, event_id, source_type, source_ref, target_count, total_images, passed_images,
             blurry_count, dark_count, overexposed_count, low_res_count, duplicate_count,
             logo_ok_count, logo_uncertain_count, logo_missing_count, dominant_logo_corner,
             overall_score, status, summary_text, details_json, audited_by, created_at)
            VALUES
            (:aid, :eid, :stype, :sref, :tcnt, :tot, :pass,
             :blur, :dark, :over, :lowr, :dup,
             :lok, :lunc, :lmis, :dcor,
             :score, :st, :sum, :det, :aby, :cat)
        ");
        $stmt->execute([
            ':aid' => (int)($report['assignment_id'] ?? 0),
            ':eid' => (int)($report['event_id'] ?? 0),
            ':stype' => (string)($report['source_type'] ?? 'drive'),
            ':sref' => (string)($report['source_ref'] ?? ''),
            ':tcnt' => (int)($report['target_count'] ?? 50),
            ':tot' => (int)($report['total_images'] ?? 0),
            ':pass' => (int)($report['passed_images'] ?? 0),
            ':blur' => (int)($report['blurry_count'] ?? 0),
            ':dark' => (int)($report['dark_count'] ?? 0),
            ':over' => (int)($report['overexposed_count'] ?? 0),
            ':lowr' => (int)($report['low_res_count'] ?? 0),
            ':dup' => (int)($report['duplicate_count'] ?? 0),
            ':lok' => (int)($report['logo_ok_count'] ?? 0),
            ':lunc' => (int)($report['logo_uncertain_count'] ?? 0),
            ':lmis' => (int)($report['logo_missing_count'] ?? 0),
            ':dcor' => $report['dominant_logo_corner'] ?? null,
            ':score' => (int)($report['overall_score'] ?? 0),
            ':st' => (string)($report['status'] ?? 'WARN'),
            ':sum' => (string)($report['summary_text'] ?? ''),
            ':det' => json_encode([
                'quantity_ok' => !empty($report['quantity_ok']),
                'corner_mismatch_count' => (int)($report['corner_mismatch_count'] ?? 0),
                'reused_count' => (int)($report['reused_count'] ?? 0),
                'vision_audit' => $report['vision_audit'] ?? null,
            ], JSON_UNESCAPED_UNICODE),
            ':aby' => $auditedBy,
            ':cat' => $now,
        ]);
        $reportId = (int)$this->db->lastInsertId();

        $insItem = $this->db->prepare("
            INSERT INTO proof_image_checks
            (report_id, file_name, file_ref, width, height, brightness, sharpness, dhash, is_duplicate,
             logo_status, logo_corner, logo_score, exif_time, flags_json, verdict, created_at)
            VALUES
            (:rid, :fn, :fr, :w, :h, :br, :sh, :dh, :dup, :ls, :lc, :lsc, :ex, :fl, :vd, :cat)
        ");
        foreach ($report['items'] ?? [] as $item) {
            $insItem->execute([
                ':rid' => $reportId,
                ':fn' => (string)($item['file_name'] ?? 'image.jpg'),
                ':fr' => (string)($item['file_ref'] ?? ''),
                ':w' => (int)($item['width'] ?? 0),
                ':h' => (int)($item['height'] ?? 0),
                ':br' => (float)($item['brightness'] ?? 0),
                ':sh' => (float)($item['sharpness'] ?? 0),
                ':dh' => (string)($item['dhash'] ?? ''),
                ':dup' => !empty($item['is_duplicate']) ? 1 : 0,
                ':ls' => (string)($item['logo_status'] ?? 'LOGO_MISSING'),
                ':lc' => $item['logo_corner'] ?? null,
                ':lsc' => (float)($item['logo_score'] ?? 0),
                ':ex' => $item['exif_time'] ?? null,
                ':fl' => json_encode($item['flags'] ?? [], JSON_UNESCAPED_UNICODE),
                ':vd' => (string)($item['verdict'] ?? 'PASS'),
                ':cat' => $now,
            ]);
        }

        return $reportId;
    }

    public function getLatestReport(int $assignmentId): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM proof_audit_reports WHERE assignment_id = :aid ORDER BY id DESC LIMIT 1");
        $stmt->execute([':aid' => $assignmentId]);
        $rep = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$rep) {
            return null;
        }
        $stmtItems = $this->db->prepare("SELECT * FROM proof_image_checks WHERE report_id = :rid ORDER BY id ASC");
        $stmtItems->execute([':rid' => (int)$rep['id']]);
        $items = $stmtItems->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($items as &$it) {
            $it['flags'] = json_decode((string)($it['flags_json'] ?? '[]'), true) ?: [];
            $it['is_duplicate'] = !empty($it['is_duplicate']);
        }
        unset($it);

        $details = json_decode((string)($rep['details_json'] ?? '{}'), true) ?: [];
        $rep['items'] = $items;
        $rep['flagged_items'] = array_values(array_filter($items, static fn($c) => ($c['verdict'] ?? 'PASS') !== 'PASS' || !empty($c['flags'])));
        $rep['quantity_ok'] = (int)$rep['total_images'] >= (int)$rep['target_count'];
        $rep['reused_count'] = (int)($details['reused_count'] ?? 0);
        $rep['vision_audit'] = $details['vision_audit'] ?? null;
        return $rep;
    }
}
