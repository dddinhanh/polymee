<?php
/**
 * PolyMee - UiHelper
 * Shared View Component Renderer, XSS Output Escaper & Business Status Metadata SSOT
 */

declare(strict_types=1);

class UiHelper
{
    /**
     * Context-safe HTML output escaping
     */
    public static function e(mixed $value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Safely render an associative array of HTML attributes
     */
    public static function attrs(array $attrs): string
    {
        $parts = [];
        foreach ($attrs as $key => $val) {
            if ($val === null || $val === false) {
                continue;
            }
            $attrName = preg_replace('/[^a-zA-Z0-9\-_:]/', '', (string)$key);
            if ($attrName === '') {
                continue;
            }
            if ($val === true) {
                $parts[] = $attrName;
            } else {
                $parts[] = $attrName . '="' . self::e($val) . '"';
            }
        }
        return implode(' ', $parts);
    }

    /**
     * Single Source of Truth for PolyMee Status Badges
     * @return array{label: string, bg: string, fg: string, icon: string}
     */
    public static function statusMeta(string $status): array
    {
        $key = strtolower(trim($status));
        $map = [
            'published' => ['label' => 'Đã công bố', 'bg' => '#ECFDF5', 'fg' => '#059669', 'icon' => 'bi-broadcast'],
            'completed' => ['label' => 'Đã hoàn thành', 'bg' => '#F4F4F5', 'fg' => '#18181B', 'icon' => 'bi-check2-circle'],
            'draft' => ['label' => 'Bản nháp', 'bg' => '#FEFCE8', 'fg' => '#A16207', 'icon' => 'bi-pencil-square'],
            'cancelled' => ['label' => 'Đã hủy', 'bg' => '#FEF2F2', 'fg' => '#DC2626', 'icon' => 'bi-x-circle'],
            'scheduled' => ['label' => 'Đã lên lịch', 'bg' => '#EFF6FF', 'fg' => '#1D4ED8', 'icon' => 'bi-calendar-check'],
            'approved' => ['label' => 'Đã duyệt', 'bg' => '#ECFDF5', 'fg' => '#059669', 'icon' => 'bi-check-circle-fill'],
            'verified' => ['label' => 'Đã nghiệm thu', 'bg' => '#ECFDF5', 'fg' => '#15803D', 'icon' => 'bi-patch-check-fill'],
            'pending' => ['label' => 'Chờ duyệt', 'bg' => '#FFFBEB', 'fg' => '#B45309', 'icon' => 'bi-hourglass-split'],
            'waitlist' => ['label' => 'Danh sách chờ', 'bg' => '#F1F5F9', 'fg' => '#475569', 'icon' => 'bi-clock'],
            'rejected' => ['label' => 'Cần bổ sung', 'bg' => '#EFF6FF', 'fg' => '#1D4ED8', 'icon' => 'bi-exclamation-circle'],
            'paid' => ['label' => 'Đã chi trả', 'bg' => '#ECFDF5', 'fg' => '#059669', 'icon' => 'bi-cash-coin'],
            'unpaid' => ['label' => 'Chờ chi trả', 'bg' => '#FFF7ED', 'fg' => '#C2410C', 'icon' => 'bi-wallet2'],
        ];

        return $map[$key] ?? [
            'label' => $status !== '' ? $status : '—',
            'bg' => '#F1F5F9',
            'fg' => '#475569',
            'icon' => 'bi-dot'
        ];
    }

    /**
     * Render a shared component from app/views/components/<name>.php
     */
    public static function render(string $component, array $props = []): void
    {
        $safeName = preg_replace('/[^a-zA-Z0-9_\-]/', '', $component);
        $path = APP_ROOT . '/app/views/components/' . $safeName . '.php';
        if (!file_exists($path)) {
            throw new RuntimeException("Shared UI component not found: {$safeName}");
        }

        (static function (string $__path, array $props): void {
            include $__path;
        })($path, $props);
    }
}
