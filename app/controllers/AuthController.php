<?php
/**
 * PolyMee - AuthController
 * Xử lý xác thực người dùng: Đăng nhập, Đăng ký CTV, Đăng xuất và Chuyển đổi tài khoản nhanh
 * Tuân thủ tiêu chuẩn bảo mật CSRF, Password Hashing BCRYPT, Session Fixation Prevention
 */

declare(strict_types=1);

require_once __DIR__ . '/BaseController.php';
require_once dirname(__DIR__) . '/services/GoogleAuthService.php';

class AuthController extends BaseController
{
    private UserModel $userModel;

    public function __construct()
    {
        parent::__construct();
        $this->userModel = new UserModel();
    }

    /**
     * Màn hình đăng nhập (GET) & Xử lý đăng nhập (POST)
     */
    public function login(): void
    {
        // Nếu đã đăng nhập thì chuyển thẳng vào Dashboard
        if (SessionHelper::isLoggedIn() && ($this->currentUser['id'] ?? 0) > 0) {
            $this->redirect('/dashboard');
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $csrfToken = $_POST['csrf_token'] ?? '';
            if (!SessionHelper::verifyCsrfToken($csrfToken)) {
                SessionHelper::setFlash('error', 'Phiên làm việc hết hạn hoặc yêu cầu không hợp lệ (CSRF Token).');
                $this->redirect('/auth/login');
                return;
            }

            $account = trim($_POST['account'] ?? '');
            $password = trim($_POST['password'] ?? '');

            if (empty($account) || empty($password)) {
                SessionHelper::setFlash('error', 'Vui lòng điền đầy đủ Email/Mã sinh viên và Mật khẩu.');
                $this->renderAuthView('auth/login', [
                    'pageTitle' => 'Đăng Nhập PolyMee - FPT Polytechnic',
                    'oldAccount' => $account,
                    'googleClientId' => defined('GOOGLE_CLIENT_ID') ? GOOGLE_CLIENT_ID : '',
                    'pendingGoogleLink' => null
                ]);
                return;
            }

            $user = $this->userModel->authenticate($account, $password);

            if ($user) {
                SessionHelper::setCurrentUser($user);
                SessionHelper::setFlash('success', 'Đăng nhập thành công! Chào mừng ' . $user['full_name']);
                $this->redirect('/dashboard');
                return;
            } else {
                SessionHelper::setFlash('error', 'Thông tin đăng nhập không chính xác. Mật khẩu mặc định demo là: 123456');
                $this->renderAuthView('auth/login', [
                    'pageTitle' => 'Đăng Nhập PolyMee - FPT Polytechnic',
                    'oldAccount' => $account,
                    'googleClientId' => defined('GOOGLE_CLIENT_ID') ? GOOGLE_CLIENT_ID : '',
                    'pendingGoogleLink' => null
                ]);
                return;
            }
        }

        // Render màn hình đăng nhập
        $pendingLink = $_SESSION['pending_google_link'] ?? null;
        if (is_array($pendingLink) && (int)($pendingLink['expires_at'] ?? 0) < time()) {
            unset($_SESSION['pending_google_link']);
            $pendingLink = null;
        }
        $this->renderAuthView('auth/login', [
            'pageTitle' => 'Đăng Nhập PolyMee - FPT Polytechnic',
            'oldAccount' => '',
            'googleClientId' => defined('GOOGLE_CLIENT_ID') ? GOOGLE_CLIENT_ID : '',
            'pendingGoogleLink' => $pendingLink
        ]);
    }

    /**
     * Endpoint xác thực Google Sign-In (POST /auth/googleCallback)
     * Nhận Google ID Token từ Google Identity Services, xác minh chữ ký & claims
     */
    public function googleCallback(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['success' => false, 'message' => 'Phương thức không hợp lệ.'], 405);
            return;
        }

        $rawBody = file_get_contents('php://input');
        $jsonBody = json_decode($rawBody ?: '', true);
        $csrfToken = $_POST['csrf_token'] ?? ($jsonBody['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
        if (!SessionHelper::verifyCsrfToken((string)$csrfToken)) {
            $this->jsonResponse(['success' => false, 'message' => 'Phiên làm việc hết hạn hoặc CSRF Token không hợp lệ.'], 403);
            return;
        }

        $credential = trim((string)($_POST['credential'] ?? ($jsonBody['credential'] ?? '')));
        try {
            $googleService = new GoogleAuthService();
            $claims = $googleService->verifyIdToken($credential);
            $result = $this->processVerifiedGoogleLogin($claims);
            $status = (int)($result['status'] ?? ($result['success'] ? 200 : 403));
            unset($result['status']);
            $this->jsonResponse($result, $status);
        } catch (InvalidArgumentException $e) {
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 401);
        } catch (Throwable $e) {
            $this->jsonResponse(['success' => false, 'message' => 'Không thể xác minh Google Sign-In: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Xử lý nghiệp vụ đăng nhập / liên kết an toàn sau khi Google ID Token đã được xác minh
     * Tách riêng để dễ kiểm thử đơn vị và tái sử dụng nhất quán
     */
    public function processVerifiedGoogleLogin(array $claims): array
    {
        $sub = trim((string)($claims['sub'] ?? ''));
        $email = strtolower(trim((string)($claims['email'] ?? '')));
        $picture = trim((string)($claims['picture'] ?? ''));

        if ($sub === '' || $email === '' || empty($claims['email_verified'])) {
            return ['success' => false, 'status' => 401, 'message' => 'Dữ liệu định danh Google không hợp lệ.'];
        }

        // 1. Ưu tiên tra cứu theo Google sub ổn định
        $userBySub = $this->userModel->findByGoogleSub($sub);
        if ($userBySub) {
            if ((int)($userBySub['is_active'] ?? 1) !== 1) {
                return ['success' => false, 'status' => 403, 'message' => 'Tài khoản PolyMee của bạn đã bị vô hiệu hóa.'];
            }
            SessionHelper::setCurrentUser($userBySub);
            SessionHelper::setFlash('success', 'Đăng nhập Google thành công! Chào mừng ' . $userBySub['full_name']);
            return [
                'success' => true,
                'status' => 200,
                'redirect' => '/dashboard',
                'message' => 'Đăng nhập Google thành công!',
                'role' => $userBySub['role_name'] ?? ''
            ];
        }

        // 2. Nếu chưa liên kết sub, kiểm tra user hiện có theo email -> yêu cầu xác minh mật khẩu PolyMee 1 lần
        $userByEmail = $this->userModel->findByEmail($email);
        if ($userByEmail) {
            if ((int)($userByEmail['is_active'] ?? 1) !== 1) {
                return ['success' => false, 'status' => 403, 'message' => 'Tài khoản PolyMee của bạn đã bị vô hiệu hóa.'];
            }
            $existingSub = trim((string)($userByEmail['google_sub'] ?? ''));
            if ($existingSub !== '' && !hash_equals($existingSub, $sub)) {
                return ['success' => false, 'status' => 403, 'message' => 'Tài khoản PolyMee này đã liên kết với một tài khoản Google khác.'];
            }

            $_SESSION['pending_google_link'] = [
                'user_id' => (int)$userByEmail['id'],
                'sub' => $sub,
                'email' => $email,
                'name' => (string)($claims['name'] ?? $userByEmail['full_name']),
                'picture' => $picture,
                'expires_at' => time() + 300,
            ];

            return [
                'success' => false,
                'status' => 200,
                'requires_link' => true,
                'email' => $email,
                'full_name' => $userByEmail['full_name'],
                'message' => 'Tìm thấy tài khoản PolyMee khớp email. Vui lòng nhập mật khẩu hiện tại để liên kết tài khoản Google an toàn.'
            ];
        }

        // 3. Không tự tạo tài khoản Organizer/Admin/Staff hoặc cấp quyền đặc quyền qua email Google
        return [
            'success' => false,
            'status' => 403,
            'message' => 'Tài khoản Google (' . $email . ') chưa được cấp quyền truy cập PolyMee. Vui lòng đăng ký tài khoản CTV hoặc liên hệ Quản trị viên.'
        ];
    }

    /**
     * Hoàn tất liên kết tài khoản Google với user PolyMee hiện có sau khi xác minh mật khẩu (POST /auth/linkGoogle)
     */
    public function linkGoogle(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['success' => false, 'message' => 'Phương thức không hợp lệ.'], 405);
            return;
        }

        $rawBody = file_get_contents('php://input');
        $jsonBody = json_decode($rawBody ?: '', true);
        $csrfToken = $_POST['csrf_token'] ?? ($jsonBody['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
        if (!SessionHelper::verifyCsrfToken((string)$csrfToken)) {
            $this->jsonResponse(['success' => false, 'message' => 'CSRF Token không hợp lệ.'], 403);
            return;
        }

        $pending = $_SESSION['pending_google_link'] ?? null;
        if (!is_array($pending) || (int)($pending['expires_at'] ?? 0) < time()) {
            unset($_SESSION['pending_google_link']);
            $this->jsonResponse(['success' => false, 'message' => 'Phiên liên kết Google đã hết hạn. Vui lòng bấm Tiếp tục với Google lại.'], 400);
            return;
        }

        $password = (string)($_POST['password'] ?? ($jsonBody['password'] ?? ''));
        if ($password === '') {
            $this->jsonResponse(['success' => false, 'message' => 'Vui lòng nhập mật khẩu PolyMee để xác nhận liên kết.'], 422);
            return;
        }

        $user = $this->userModel->findById((int)$pending['user_id']);
        if (!$user || (int)($user['is_active'] ?? 1) !== 1) {
            unset($_SESSION['pending_google_link']);
            $this->jsonResponse(['success' => false, 'message' => 'Tài khoản không tồn tại hoặc đã bị vô hiệu hóa.'], 403);
            return;
        }

        if (!password_verify($password, (string)($user['password_hash'] ?? ''))) {
            $this->jsonResponse(['success' => false, 'message' => 'Mật khẩu PolyMee không chính xác.'], 401);
            return;
        }

        $this->userModel->linkGoogleSub((int)$user['id'], (string)$pending['sub'], (string)($pending['picture'] ?? ''));
        unset($_SESSION['pending_google_link']);

        $freshUser = $this->userModel->findById((int)$user['id']);
        SessionHelper::setCurrentUser($freshUser);
        SessionHelper::setFlash('success', 'Đã liên kết Google và đăng nhập thành công! Chào mừng ' . $freshUser['full_name']);

        $this->jsonResponse([
            'success' => true,
            'redirect' => '/dashboard',
            'message' => 'Đã liên kết tài khoản Google thành công!'
        ]);
    }

    /**
     * Màn hình đăng ký CTV (GET) & Xử lý đăng ký CTV mới (POST)
     */
    public function register(): void
    {
        if (SessionHelper::isLoggedIn() && ($this->currentUser['id'] ?? 0) > 0) {
            $this->redirect('/dashboard');
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $csrfToken = $_POST['csrf_token'] ?? '';
            if (!SessionHelper::verifyCsrfToken($csrfToken)) {
                SessionHelper::setFlash('error', 'Mã xác thực CSRF không hợp lệ.');
                $this->redirect('/auth/register');
                return;
            }

            $fullName = trim($_POST['full_name'] ?? '');
            $studentCode = strtoupper(trim($_POST['student_code'] ?? ''));
            $email = strtolower(trim($_POST['email'] ?? ''));
            $phone = trim($_POST['phone'] ?? '');
            $idCardNumber = trim($_POST['id_card_number'] ?? '');
            $bankName = trim($_POST['bank_name'] ?? '');
            $bankAccountNumber = trim($_POST['bank_account_number'] ?? '');
            $bankAccountName = strtoupper(trim($_POST['bank_account_name'] ?? ''));
            $skills = trim($_POST['skills'] ?? '');
            $password = $_POST['password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';

            // Validation kiểm tra hợp lệ
            $errors = [];
            if (empty($fullName) || mb_strlen($fullName) < 3) {
                $errors[] = 'Họ và tên phải có ít nhất 3 ký tự.';
            }
            if (empty($studentCode)) {
                $errors[] = 'Vui lòng nhập Mã số sinh viên (MSSV).';
            }
            if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Địa chỉ Email không đúng định dạng.';
            }
            if (strlen($password) < 6) {
                $errors[] = 'Mật khẩu phải có độ dài từ 6 ký tự trở lên.';
            }
            if ($password !== $confirmPassword) {
                $errors[] = 'Xác nhận mật khẩu không trùng khớp.';
            }

            // Kiểm tra trùng lặp email hoặc MSSV
            if (empty($errors)) {
                if ($this->userModel->findByEmail($email)) {
                    $errors[] = 'Email này đã được sử dụng bởi một tài khoản khác.';
                }
                if ($this->userModel->findByStudentCode($studentCode)) {
                    $errors[] = 'Mã sinh viên này đã đăng ký trên hệ thống.';
                }
            }

            if (!empty($errors)) {
                SessionHelper::setFlash('error', implode('<br>', $errors));
                $this->renderAuthView('auth/register', [
                    'pageTitle' => 'Đăng Ký Cộng Tác Viên - PolyMee',
                    'old' => $_POST
                ]);
                return;
            }

            // Mã hóa mật khẩu an toàn
            $passwordHash = password_hash($password, PASSWORD_BCRYPT);

            $newUserId = $this->userModel->register([
                'student_code' => $studentCode,
                'full_name' => $fullName,
                'email' => $email,
                'password_hash' => $passwordHash,
                'phone' => $phone,
                'role_id' => 4, // Role Sinh viên CTV
                'skills' => !empty($skills) ? $skills : 'CTV Hỗ trợ sự kiện',
                'id_card_number' => !empty($idCardNumber) ? $idCardNumber : null,
                'vneid_image_url' => 'https://images.unsplash.com/photo-1544717305-2782549b5136?w=600&auto=format&fit=crop&q=80',
                'bank_name' => $bankName,
                'bank_account_number' => $bankAccountNumber,
                'bank_account_name' => !empty($bankAccountName) ? $bankAccountName : $fullName
            ]);

            if ($newUserId) {
                // Tự động đăng nhập cho user mới
                SessionHelper::switchUser($newUserId);
                SessionHelper::setFlash('success', 'Đăng ký tài khoản CTV thành công! Chào mừng ' . $fullName . ' gia nhập PolyMee.');
                $this->redirect('/dashboard');
                return;
            } else {
                SessionHelper::setFlash('error', 'Có lỗi xảy ra khi tạo tài khoản. Vui lòng thử lại.');
                $this->renderAuthView('auth/register', [
                    'pageTitle' => 'Đăng Ký Cộng Tác Viên - PolyMee',
                    'old' => $_POST
                ]);
                return;
            }
        }

        $this->renderAuthView('auth/register', [
            'pageTitle' => 'Đăng Ký Cộng Tác Viên - PolyMee',
            'old' => []
        ]);
    }

    /**
     * Đăng xuất an toàn khỏi hệ thống (GET)
     */
    public function logout(): void
    {
        SessionHelper::logout();
        SessionHelper::setFlash('info', 'Bạn đã đăng xuất an toàn khỏi hệ thống PolyMee.');
        $this->redirect('/auth/login');
    }

    /**
     * Chức năng chuyển đổi nhanh tài khoản mẫu (Dành cho Giảng viên / Hội đồng chấm thi)
     */
    public function quickLogin($userId = 3): void
    {
        $id = (int)$userId;
        if ($id <= 0) {
            $id = 3;
        }
        SessionHelper::switchUser($id);
        $user = SessionHelper::getCurrentUser();
        $name = $user['full_name'] ?? ('Tài khoản #' . $id);
        SessionHelper::setFlash('success', 'Đã chuyển đổi sang tài khoản: ' . $name . ' thành công.');
        $this->redirect('/dashboard');
    }

    /**
     * Render view Auth chuyên biệt (Bootstrap 5.3 + FPT Theme + Clean Layout)
     */
    private function renderAuthView(string $view, array $data = []): void
    {
        $data['csrfToken'] = SessionHelper::getCsrfToken();
        $data['flash'] = SessionHelper::getFlash();
        $data['currentUser'] = SessionHelper::getCurrentUser();
        $data['siteName'] = SITE_NAME;

        extract($data);
        $viewFile = APP_ROOT . '/app/views/' . $view . '.php';

        if (file_exists($viewFile)) {
            require_once $viewFile;
        } else {
            throw new RuntimeException("Không tìm thấy view Auth: {$viewFile}");
        }
    }

    /**
     * Endpoint xóa tài khoản cá nhân
     */
    public function deleteAccount(): void
    {
        $dashboardCtrl = new DashboardController();
        $dashboardCtrl->deleteAccount();
    }
}
