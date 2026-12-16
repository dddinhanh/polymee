<?php
/**
 * PolyMee - Core App (Router / Request Dispatcher)
 * Định tuyến tập trung URL sang Controller và Action tương ứng theo chuẩn MVC
 */

declare(strict_types=1);

class App
{
    protected object|string $controller = 'HomeController';
    protected string $action = 'index';
    protected array $params = [];

    public function __construct()
    {
        $url = $this->parseUrl();

        // 1. Tìm và nạp Controller (trả 404 thật nếu route không tồn tại)
        if (!empty($url[0])) {
            $segment = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$url[0]);
            $controllerName = ucfirst($segment) . 'Controller';
            $controllerPath = APP_ROOT . '/app/controllers/' . $controllerName . '.php';

            if (!file_exists($controllerPath)) {
                $this->renderNotFound();
                return;
            }
            $this->controller = $controllerName;
            unset($url[0]);
        }

        require_once APP_ROOT . '/app/controllers/' . $this->controller . '.php';
        $this->controller = new $this->controller();

        // 2. Tìm và gọi Action (Method)
        if (isset($url[1]) && $url[1] !== '') {
            $actionName = (string)$url[1];
            $blocked = ['__construct', 'json', 'view', 'redirect', 'verifyCsrfOrFail', 'renderBootstrapDashboard'];
            if (
                in_array($actionName, $blocked, true)
                || !method_exists($this->controller, $actionName)
                || !(new ReflectionMethod($this->controller, $actionName))->isPublic()
            ) {
                $this->renderNotFound();
                return;
            }
            $this->action = $actionName;
            unset($url[1]);
        }

        // 3. Lấy danh sách tham số (Parameters)
        $this->params = $url ? array_values($url) : [];

        // 4. Kích hoạt Action kèm tham số
        call_user_func_array([$this->controller, $this->action], $this->params);
    }

    /**
     * Trả mã HTTP 404 Not Found cho đường dẫn không tồn tại
     */
    private function renderNotFound(): void
    {
        if (php_sapi_name() !== 'cli' && !headers_sent()) {
            http_response_code(404);
            header('Content-Type: text/html; charset=UTF-8');
        }
        $notFoundView = APP_ROOT . '/app/views/errors/404.php';
        if (file_exists($notFoundView)) {
            require $notFoundView;
            return;
        }
        echo '404 Not Found';
    }

    /**
     * Phân tích URL từ Request
     */
    private function parseUrl(): array
    {
        $uri = '';

        // Ưu tiên lấy từ query param 'url' do .htaccess chuyển qua
        if (isset($_GET['url'])) {
            $uri = $_GET['url'];
        } else {
            // Hoặc lấy trực tiếp từ REQUEST_URI (khi chạy php -S)
            $requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
            $uri = trim($requestUri, '/');
        }

        if (!empty($uri)) {
            $filtered = filter_var(rtrim($uri, '/'), FILTER_SANITIZE_URL);
            return explode('/', $filtered);
        }

        return [];
    }
}
