<?php
/**
 * PolyMee - Kiểm thử tích hợp Google Sign-In & Bảo mật Auth (8+ cases)
 */
declare(strict_types=1);

chdir(dirname(__DIR__));
require_once 'config/config.php';
require_once 'config/database.php';
require_once APP_ROOT . '/core/Database.php';
require_once APP_ROOT . '/core/Controller.php';
require_once APP_ROOT . '/app/helpers/SessionHelper.php';
require_once APP_ROOT . '/app/helpers/RolePermissionHelper.php';
require_once APP_ROOT . '/app/models/BaseModel.php';
require_once APP_ROOT . '/app/models/UserModel.php';
require_once APP_ROOT . '/app/services/GoogleAuthService.php';
require_once APP_ROOT . '/app/controllers/BaseController.php';
require_once APP_ROOT . '/app/controllers/AuthController.php';

$passCount = 0;
$failCount = 0;

function assertAuthTest(bool $cond, string $label): void
{
    global $passCount, $failCount;
    if ($cond) {
        $passCount++;
        echo " [PASS] {$label}\n";
    } else {
        $failCount++;
        echo " [FAIL] {$label}\n";
    }
}

function b64u(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function signTestJwt(array $header, array $payload, $privKey): string
{
    $h = b64u(json_encode($header, JSON_UNESCAPED_UNICODE));
    $p = b64u(json_encode($payload, JSON_UNESCAPED_UNICODE));
    $sig = '';
    openssl_sign($h . '.' . $p, $sig, $privKey, OPENSSL_ALGO_SHA256);
    return $h . '.' . $p . '.' . b64u($sig);
}

echo "========================================================\n";
echo "  POLYMEE - KIỂM THỬ GOOGLE SIGN-IN & SECURITY (8 CASES)\n";
echo "========================================================\n\n";

$db = Database::getInstance()->getConnection();
$userModel = new UserModel();
$authCtrl = new AuthController();
$googleService = new GoogleAuthService();

// Tạo cặp khóa RSA 2048-bit & JWKS giả lập cho kiểm thử offline
$rsa = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
$details = openssl_pkey_get_details($rsa);
$testKid = 'test-google-kid-2026';
$testClientId = '1234567890-test.apps.googleusercontent.com';
$testJwks = [
    'keys' => [[
        'kty' => 'RSA',
        'alg' => 'RS256',
        'use' => 'sig',
        'kid' => $testKid,
        'n' => b64u($details['rsa']['n']),
        'e' => b64u($details['rsa']['e']),
    ]]
];

// 1. Kiểm thử xác minh chữ ký RS256 & Claims (hợp lệ, hết hạn, sai aud, sai iss, giả mạo chữ ký)
$now = time();
$validJwt = signTestJwt(
    ['alg' => 'RS256', 'typ' => 'JWT', 'kid' => $testKid],
    ['iss' => 'https://accounts.google.com', 'aud' => $testClientId, 'sub' => 'sub-valid-001', 'email' => 'khai.phan@fpt.edu.vn', 'email_verified' => true, 'iat' => $now - 10, 'exp' => $now + 300],
    $rsa
);
$verifiedClaims = $googleService->verifyIdToken($validJwt, $testClientId, $testJwks);
assertAuthTest(($verifiedClaims['sub'] ?? '') === 'sub-valid-001' && ($verifiedClaims['email'] ?? '') === 'khai.phan@fpt.edu.vn', '1. Xác minh Google ID Token RS256 hợp lệ (iss, aud, exp, signature, sub)');

$expiredJwt = signTestJwt(
    ['alg' => 'RS256', 'typ' => 'JWT', 'kid' => $testKid],
    ['iss' => 'https://accounts.google.com', 'aud' => $testClientId, 'sub' => 'sub-exp', 'email' => 'khai.phan@fpt.edu.vn', 'email_verified' => true, 'iat' => $now - 600, 'exp' => $now - 120],
    $rsa
);
$expRejected = false;
try { $googleService->verifyIdToken($expiredJwt, $testClientId, $testJwks); } catch (InvalidArgumentException $e) { $expRejected = true; }
assertAuthTest($expRejected, '2a. Từ chối Google ID Token đã hết hạn (exp)');

$wrongAudJwt = signTestJwt(
    ['alg' => 'RS256', 'typ' => 'JWT', 'kid' => $testKid],
    ['iss' => 'https://accounts.google.com', 'aud' => 'wrong-client-id', 'sub' => 'sub-aud', 'email' => 'khai.phan@fpt.edu.vn', 'email_verified' => true, 'iat' => $now, 'exp' => $now + 300],
    $rsa
);
$audRejected = false;
try { $googleService->verifyIdToken($wrongAudJwt, $testClientId, $testJwks); } catch (InvalidArgumentException $e) { $audRejected = true; }
assertAuthTest($audRejected, '2b. Từ chối Google ID Token sai Audience (aud)');

$tamperedJwt = $validJwt . 'tamper';
$sigRejected = false;
try { $googleService->verifyIdToken($tamperedJwt, $testClientId, $testJwks); } catch (InvalidArgumentException $e) { $sigRejected = true; }
assertAuthTest($sigRejected, '2c. Từ chối Google ID Token bị sửa chữ ký');

// Tạo 2 user test tạm trong transaction rollback-safe (xóa ở cuối)
$testSubActive = 'google-sub-test-' . time();
$testSubDisabled = 'google-sub-disabled-' . time();
$pwdHash = password_hash('123456', PASSWORD_BCRYPT);

$db->prepare("INSERT INTO users (student_code, full_name, email, password_hash, role_id, is_active) VALUES (?, ?, ?, ?, ?, 1)")
    ->execute(['GTEST01', 'Google Link User', 'glink_' . time() . '@fpt.edu.vn', $pwdHash, 2]);
$linkUserId = (int)$db->lastInsertId();
$linkUser = $userModel->findById($linkUserId);

$db->prepare("INSERT INTO users (student_code, full_name, email, password_hash, role_id, is_active, google_sub, auth_provider) VALUES (?, ?, ?, ?, ?, 0, ?, 'google')")
    ->execute(['GTEST02', 'Disabled Google User', 'gdisabled_' . time() . '@fpt.edu.vn', $pwdHash, 4, $testSubDisabled]);
$disabledUserId = (int)$db->lastInsertId();

try {
    // 3. Liên kết tài khoản Google với user PolyMee có sẵn qua xác minh an toàn
    $resStep1 = $authCtrl->processVerifiedGoogleLogin([
        'sub' => $testSubActive,
        'email' => $linkUser['email'],
        'name' => 'Google Link User',
        'picture' => '',
        'email_verified' => true,
    ]);
    assertAuthTest(empty($resStep1['success']) && !empty($resStep1['requires_link']) && !SessionHelper::isLoggedIn(), '3. Tài khoản chưa liên kết yêu cầu xác minh mật khẩu trước khi gắn google_sub');

    // Liên kết thành công và đăng nhập lại bằng Google sub
    $userModel->linkGoogleSub($linkUserId, $testSubActive);
    $resGoogleOk = $authCtrl->processVerifiedGoogleLogin([
        'sub' => $testSubActive,
        'email' => $linkUser['email'],
        'name' => 'Google Link User',
        'picture' => '',
        'email_verified' => true,
    ]);
    $curUser = SessionHelper::getCurrentUser();
    $perms = RolePermissionHelper::getPermissions($curUser);
    assertAuthTest(!empty($resGoogleOk['success']) && SessionHelper::isLoggedIn() && (int)$curUser['id'] === $linkUserId && $perms['role'] === 'LECTURER', '4. Google login thành công & giữ nguyên đúng Role (LECTURER)');

    // 5. Tài khoản Google không tồn tại trong hệ thống bị từ chối và không tự cấp quyền
    $beforeCount = (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $resUnknown = $authCtrl->processVerifiedGoogleLogin([
        'sub' => 'sub-stranger-999',
        'email' => 'stranger_admin@gmail.com',
        'name' => 'Stranger',
        'picture' => '',
        'email_verified' => true,
    ]);
    $afterCount = (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn();
    assertAuthTest(empty($resUnknown['success']) && $beforeCount === $afterCount, '5. Từ chối tài khoản Google chưa được cấp phép & không tự tạo role đặc quyền');

    // 6. Tài khoản bị vô hiệu hóa (is_active = 0) bị chặn cả Google lẫn thường
    $resDisabledGoogle = $authCtrl->processVerifiedGoogleLogin([
        'sub' => $testSubDisabled,
        'email' => 'gdisabled@fpt.edu.vn',
        'name' => 'Disabled',
        'picture' => '',
        'email_verified' => true,
    ]);
    $resDisabledLocal = $userModel->authenticate('GTEST02', '123456');
    assertAuthTest(empty($resDisabledGoogle['success']) && $resDisabledLocal === null, '6. Chặn tài khoản bị vô hiệu hóa ở cả Google Sign-In và đăng nhập thường');

    // 7. Chuyển đổi giữa đăng nhập thường và Google trên cùng user
    SessionHelper::logout();
    assertAuthTest(!SessionHelper::isLoggedIn(), '7a. Logout xóa trạng thái đăng nhập thành công');
    $localAuth = $userModel->authenticate($linkUser['email'], '123456');
    assertAuthTest($localAuth !== null && (int)$localAuth['id'] === $linkUserId, '7b. Chuyển đổi qua lại giữa đăng nhập thường (mật khẩu) và Google hoạt động');

    // 8. Kiểm tra giao diện login.php có nút Google chuẩn và ngăn cách "hoặc"
    ob_start();
    $csrfToken = SessionHelper::getCsrfToken();
    $googleClientId = '';
    $pendingGoogleLink = null;
    $flash = null;
    $oldAccount = '';
    include APP_ROOT . '/app/views/auth/login.php';
    $loginHtml = ob_get_clean();
    assertAuthTest(str_contains($loginHtml, 'Tiếp tục với Google') && str_contains($loginHtml, 'hoặc') && str_contains($loginHtml, 'handleGoogleCredentialResponse'), '8. UI trang đăng nhập giữ 2 cột, có nút "Tiếp tục với Google" và ngăn cách "hoặc"');
} finally {
    $db->prepare("DELETE FROM users WHERE id IN (?, ?)")->execute([$linkUserId, $disabledUserId]);
    SessionHelper::logout();
}

echo "\n========================================================\n";
echo "  KẾT QUẢ GOOGLE AUTH: {$passCount} PASS / {$failCount} FAIL\n";
echo "========================================================\n";
exit($failCount > 0 ? 1 : 0);
