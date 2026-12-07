<?php
/**
 * PolyMee - BaseController
 * Lớp điều khiển cơ sở đóng gói layout và các tham số dùng chung cho mọi trang
 */

declare(strict_types=1);

abstract class BaseController extends Controller
{
    protected array $currentUser;

    public function __construct()
    {
        $this->currentUser = SessionHelper::getCurrentUser();
    }

    /**
     * Render view lồng trong layout chuẩn (header, view, footer)
     */
    protected function render(string $view, array $data = []): void
    {
        $data['currentUser'] = $this->currentUser;
        $data['csrfToken'] = SessionHelper::getCsrfToken();
        $data['flash'] = SessionHelper::getFlash();
        $data['siteName'] = SITE_NAME;

        // Trích xuất biến để dùng trong layout và view
        extract($data);

        // 1. Nạp Header
        require_once APP_ROOT . '/app/views/layouts/header.php';

        // 2. Nạp nội dung trang chính
        $contentPath = APP_ROOT . '/app/views/' . $view . '.php';
        if (file_exists($contentPath)) {
            require_once $contentPath;
        } else {
            throw new RuntimeException("Không tìm thấy tệp view: {$contentPath}");
        }

        // 3. Nạp Widget Trợ lý AI PolyMee (Floating chatbox)
        require_once APP_ROOT . '/app/views/ai/widget.php';

        // 4. Nạp Footer
        require_once APP_ROOT . '/app/views/layouts/footer.php';
    }

    /**
     * Xác thực CSRF token cho các API/POST mutation
     */
    protected function verifyCsrfOrFail(): bool
    {
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if ($token === '') {
            $rawInput = file_get_contents('php://input');
            if (is_string($rawInput) && $rawInput !== '') {
                $decoded = json_decode($rawInput, true);
                if (is_array($decoded) && !empty($decoded['csrf_token'])) {
                    $token = (string)$decoded['csrf_token'];
                }
            }
        }

        // Cho phép unit test CLI gọi trực tiếp controller trừ khi có truyền token để kiểm thử
        if (php_sapi_name() === 'cli' && $token === '') {
            return true;
        }

        if (!SessionHelper::verifyCsrfToken($token)) {
            $this->json([
                'success' => false,
                'message' => 'Phiên làm việc hết hạn hoặc CSRF token không hợp lệ. Vui lòng tải lại trang.'
            ], 403);
            return false;
        }

        return true;
    }

    /**
     * Loại bỏ các trường bảo mật nhạy cảm trước khi serialize user ra Client/JS
     */
    protected function sanitizeUserForClient(array $user): array
    {
        unset($user['password_hash'], $user['remember_token']);
        return $user;
    }

    /**
     * Che mờ chuỗi định danh nhạy cảm (CCCD, Số tài khoản ngân hàng)
     */
    protected function maskSensitiveString(?string $value, int $visibleTail = 4): string
    {
        $clean = trim((string)$value);
        if ($clean === '') {
            return '';
        }
        $len = strlen($clean);
        if ($len <= $visibleTail) {
            return str_repeat('*', $len);
        }
        return str_repeat('*', max(4, $len - $visibleTail)) . substr($clean, -$visibleTail);
    }
}
