<?php
/**
 * PolyMee - SessionHelper
 * Quản lý phiên đăng nhập an toàn, phân quyền Role, CSRF Token và Flash Message
 */

declare(strict_types=1);

class SessionHelper
{
    /**
     * Lấy thông tin người dùng hiện tại đang đăng nhập
     * Nếu chưa đăng nhập, trả về tài khoản Khách Vãng Lai (Guest)
     */
    public static function getCurrentUser(): array
    {
        if (isset($_SESSION['user']) && is_array($_SESSION['user']) && empty($_SESSION['is_logged_out'])) {
            return $_SESSION['user'];
        }

        return [
            'id' => 0,
            'student_code' => 'GUEST',
            'full_name' => 'Khách Vãng Lai',
            'email' => '',
            'role_id' => 0,
            'role_name' => 'Guest',
            'skills' => ''
        ];
    }

    public static function setCurrentUser(array $user): void
    {
        unset($user['password_hash'], $_SESSION['is_logged_out'], $_SESSION['pending_google_link']);
        $_SESSION['user'] = $user;
        if (session_status() === PHP_SESSION_ACTIVE) {
            @session_regenerate_id(true); // Phòng chống Session Fixation
        }
    }

    public static function logout(): void
    {
        unset($_SESSION['user'], $_SESSION['pending_google_link']);
        $_SESSION['is_logged_out'] = true;
        if (session_status() === PHP_SESSION_ACTIVE) {
            @session_regenerate_id(true);
        }
    }

    public static function isLoggedIn(): bool
    {
        return isset($_SESSION['user']) && empty($_SESSION['is_logged_out']) && (($_SESSION['user']['id'] ?? 0) > 0);
    }

    public static function isAdmin(): bool
    {
        $user = self::getCurrentUser();
        return in_array((int)($user['role_id'] ?? 4), [1, 2], true);
    }

    public static function switchUser(int $userId): void
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT u.*, r.name as role_name FROM users u LEFT JOIN roles r ON u.role_id = r.id WHERE u.id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user && (int)($user['is_active'] ?? 1) === 1) {
            unset($user['password_hash']);
            self::setCurrentUser($user);
        }
    }

    /**
     * Sinh mã CSRF Token bảo mật
     */
    public static function getCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Thẩm định mã CSRF Token
     */
    public static function verifyCsrfToken(?string $token): bool
    {
        if (empty($token) || empty($_SESSION['csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Flash Message (Thông báo tức thì sau khi redirect)
     */
    public static function setFlash(string $type, string $message): void
    {
        $_SESSION['flash'] = [
            'type' => $type, // 'success', 'error', 'warning', 'info'
            'message' => $message
        ];
    }

    public static function getFlash(): ?array
    {
        if (isset($_SESSION['flash'])) {
            $flash = $_SESSION['flash'];
            unset($_SESSION['flash']);
            return $flash;
        }
        return null;
    }
}
