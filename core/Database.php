<?php
/**
 * PolyMee - PDO Database Connection (Singleton Pattern)
 * Tuân thủ chuẩn OOP và môn học WEB212 FPT Polytechnic (Nghiêm cấm mysqli)
 */

declare(strict_types=1);

class Database
{
    private static ?Database $instance = null;
    private static bool $schemaEnsured = false;
    private ?PDO $pdo = null;
    private string $activeDriver = 'sqlite';

    private function __construct()
    {
        $connection = DB_CONNECTION;
        $fallbackToSqlite = defined('DB_FALLBACK_TO_SQLITE') ? (bool)DB_FALLBACK_TO_SQLITE : true;

        try {
            if ($connection === 'mysql') {
                try {
                    $this->connectMysql();
                } catch (PDOException $mysqlEx) {
                    if (!$fallbackToSqlite) {
                        throw $mysqlEx;
                    }
                    error_log('[PolyMee Database Fallback] Không thể kết nối MySQL (' . $mysqlEx->getMessage() . '). Đang chuyển sang SQLite dự phòng.');
                    $this->connectSqlite();
                }
            } elseif ($connection === 'sqlite') {
                $this->connectSqlite();
            } elseif ($connection === 'sqlsrv') {
                $dsn = sprintf(
                    'sqlsrv:Server=%s,%s;Database=%s;Encrypt=0;TrustServerCertificate=1',
                    DB_SQLSRV_HOST,
                    DB_SQLSRV_PORT,
                    DB_SQLSRV_DB
                );
                $this->pdo = new PDO($dsn, DB_SQLSRV_USER, DB_SQLSRV_PASS);
                $this->activeDriver = 'sqlsrv';
            } else {
                throw new RuntimeException("Cơ chế kết nối không được hỗ trợ: {$connection}");
            }

            // Thiết lập các thuộc tính chuẩn bảo mật cho PDO
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $this->pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

            if ($this->activeDriver === 'mysql') {
                // Đồng bộ múi giờ Việt Nam (+07:00) cho NOW() của MySQL/MariaDB
                $this->pdo->exec("SET time_zone = '+07:00';");
            }

            $this->ensureSchemaCompatibility($this->activeDriver);

        } catch (PDOException $e) {
            // Khi lỗi, ghi log an toàn và đưa ra thông báo rõ ràng
            error_log('[PolyMee Database Error] ' . $e->getMessage());
            die('Lỗi kết nối Cơ sở dữ liệu: ' . htmlspecialchars($e->getMessage()));
        }
    }

    private function connectMysql(): void
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            DB_HOST,
            DB_PORT,
            DB_DATABASE
        );
        $timeout = defined('DB_MYSQL_TIMEOUT') ? max(1, (int)DB_MYSQL_TIMEOUT) : 2;
        $this->pdo = new PDO($dsn, DB_USERNAME, DB_PASSWORD, [
            PDO::ATTR_TIMEOUT => $timeout,
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $this->activeDriver = 'mysql';
    }

    private function connectSqlite(): void
    {
        $dbDir = dirname(DB_SQLITE_PATH);
        if (!is_dir($dbDir)) {
            mkdir($dbDir, 0777, true);
        }
        $dsn = 'sqlite:' . DB_SQLITE_PATH;
        $this->pdo = new PDO($dsn);
        // Bật ràng buộc khóa ngoại cho SQLite
        $this->pdo->exec('PRAGMA foreign_keys = ON;');
        $this->activeDriver = 'sqlite';
    }

    public function getActiveDriver(): string
    {
        return $this->activeDriver;
    }

    /**
     * Biểu thức SQL lấy ngày giờ hiện tại theo múi giờ Việt Nam tương thích mọi CSDL.
     */
    public static function nowExpr(?PDO $pdo = null): string
    {
        if ($pdo !== null) {
            $driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        } elseif (self::$instance !== null) {
            $driver = self::$instance->getActiveDriver();
        } else {
            $driver = DB_CONNECTION;
        }
        return match ($driver) {
            'mysql' => 'NOW()',
            'sqlsrv' => 'GETDATE()',
            default => "datetime('now', 'localtime')",
        };
    }

    /**
     * Đồng bộ an toàn các bảng/cột bổ sung (không xóa dữ liệu) cho CSDL hiện có.
     */
    private function ensureSchemaCompatibility(string $connection): void
    {
        if (self::$schemaEnsured || $this->pdo === null) {
            return;
        }

        try {
            if ($connection === 'sqlite') {
                $hasUsers = (bool)$this->pdo->query("SELECT 1 FROM sqlite_master WHERE type='table' AND name='users'")->fetchColumn();
                if (!$hasUsers) {
                    return;
                }
                $cols = $this->pdo->query("PRAGMA table_info(users)")->fetchAll(PDO::FETCH_COLUMN, 1) ?: [];
                if (!in_array('updated_at', $cols, true)) {
                    $this->pdo->exec("ALTER TABLE users ADD COLUMN updated_at DATETIME NULL;");
                }
                require_once APP_ROOT . '/app/services/ai/AiSchemaService.php';
                AiSchemaService::ensure($this->pdo);
                self::$schemaEnsured = true;
                return;
            }

            if ($connection !== 'mysql') {
                self::$schemaEnsured = true;
                return;
            }

            $marker = rtrim(sys_get_temp_dir(), '/\\') . '/polymee_schema_' . md5(DB_HOST . ':' . DB_PORT . ':' . DB_DATABASE . ':v20261207') . '.ok';
            if (is_file($marker)) {
                self::$schemaEnsured = true;
                return;
            }

            $hasUsers = (bool)$this->pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn();
            if (!$hasUsers) {
                return;
            }

            $this->pdo->exec(
                "CREATE TABLE IF NOT EXISTS event_sessions (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    event_id INT NOT NULL,
                    session_code VARCHAR(30) NULL,
                    title VARCHAR(200) NOT NULL,
                    session_type VARCHAR(40) NOT NULL DEFAULT 'workshop',
                    location_id INT NOT NULL,
                    start_time DATETIME NOT NULL,
                    end_time DATETIME NOT NULL,
                    status VARCHAR(30) NOT NULL DEFAULT 'Scheduled',
                    requires_ctv TINYINT(1) NOT NULL DEFAULT 1,
                    notes TEXT NULL,
                    equipment_required TEXT NULL,
                    sort_order INT NOT NULL DEFAULT 1,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    CONSTRAINT fk_sessions_events FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
                    CONSTRAINT fk_sessions_locations FOREIGN KEY (location_id) REFERENCES locations(id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;"
            );

            $colRows = $this->pdo->query(
                "SELECT TABLE_NAME, COLUMN_NAME
                 FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME IN ('users', 'locations', 'events', 'shifts', 'shift_assignments')"
            )->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $existing = [];
            foreach ($colRows as $r) {
                $existing[$r['TABLE_NAME']][$r['COLUMN_NAME']] = true;
            }

            $migrations = [
                'users' => [
                    'department' => "ALTER TABLE users ADD COLUMN department VARCHAR(100) NULL",
                    'id_card_number' => "ALTER TABLE users ADD COLUMN id_card_number VARCHAR(20) NULL",
                    'vneid_image_url' => "ALTER TABLE users ADD COLUMN vneid_image_url VARCHAR(500) NULL",
                    'bank_name' => "ALTER TABLE users ADD COLUMN bank_name VARCHAR(100) NULL",
                    'bank_account_number' => "ALTER TABLE users ADD COLUMN bank_account_number VARCHAR(50) NULL",
                    'bank_account_name' => "ALTER TABLE users ADD COLUMN bank_account_name VARCHAR(100) NULL",
                    'google_sub' => "ALTER TABLE users ADD COLUMN google_sub VARCHAR(64) NULL UNIQUE",
                    'auth_provider' => "ALTER TABLE users ADD COLUMN auth_provider VARCHAR(20) NOT NULL DEFAULT 'local'",
                    'google_linked_at' => "ALTER TABLE users ADD COLUMN google_linked_at DATETIME NULL",
                    'avatar_url' => "ALTER TABLE users ADD COLUMN avatar_url VARCHAR(500) NULL",
                    'updated_at' => "ALTER TABLE users ADD COLUMN updated_at DATETIME NULL",
                ],
                'locations' => [
                    'room_type' => "ALTER TABLE locations ADD COLUMN room_type VARCHAR(80) NOT NULL DEFAULT 'Phòng chuyên đề'",
                    'campus' => "ALTER TABLE locations ADD COLUMN campus VARCHAR(120) NOT NULL DEFAULT 'FPT Polytechnic Đồng Nai'",
                    'equipment' => "ALTER TABLE locations ADD COLUMN equipment TEXT NULL",
                ],
                'events' => [
                    'department' => "ALTER TABLE events ADD COLUMN department VARCHAR(100) DEFAULT 'Công nghệ Thông tin'",
                ],
                'shifts' => [
                    'session_id' => "ALTER TABLE shifts ADD COLUMN session_id INT NULL",
                    'remuneration_amount' => "ALTER TABLE shifts ADD COLUMN remuneration_amount INT DEFAULT 150000",
                    'shift_type' => "ALTER TABLE shifts ADD COLUMN shift_type VARCHAR(30) DEFAULT 'FACILITY'",
                ],
                'shift_assignments' => [
                    'ctv_type' => "ALTER TABLE shift_assignments ADD COLUMN ctv_type VARCHAR(30) DEFAULT 'FACILITY'",
                    'proof_drive_url' => "ALTER TABLE shift_assignments ADD COLUMN proof_drive_url VARCHAR(500) NULL",
                ],
            ];

            foreach ($migrations as $table => $columns) {
                if (empty($existing[$table])) {
                    continue;
                }
                foreach ($columns as $col => $ddl) {
                    if (empty($existing[$table][$col])) {
                        $this->pdo->exec($ddl);
                    }
                }
            }

            // Đảm bảo mọi sự kiện hiện có đều có ít nhất 1 buổi hoạt động và ca trực được gắn buổi
            $this->pdo->exec(
                "INSERT INTO event_sessions (event_id, session_code, title, session_type, location_id, start_time, end_time, status, requires_ctv, sort_order)
                 SELECT e.id, CONCAT('SS-', e.id, '-01'), e.title, 'main', e.location_id, e.start_time, e.end_time,
                        CASE WHEN e.status = 'Cancelled' THEN 'Cancelled' ELSE 'Scheduled' END, 1, 1
                 FROM events e
                 WHERE NOT EXISTS (SELECT 1 FROM event_sessions es WHERE es.event_id = e.id);"
            );
            $this->pdo->exec(
                "UPDATE shifts s
                 SET s.session_id = (
                     SELECT es.id FROM event_sessions es
                     WHERE es.event_id = s.event_id
                     ORDER BY es.sort_order ASC, es.id ASC
                     LIMIT 1
                 )
                 WHERE s.session_id IS NULL;"
            );

            require_once APP_ROOT . '/app/services/ai/AiSchemaService.php';
            AiSchemaService::ensure($this->pdo);
            self::$schemaEnsured = true;
            @file_put_contents($marker, '1');
        } catch (\Throwable $e) {
            error_log('[PolyMee Schema Sync Warning] ' . $e->getMessage());
        }
    }

    public static function getInstance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection(): PDO
    {
        return $this->pdo;
    }

    // Ngăn chặn clone và serialize theo Singleton Pattern
    private function __clone() {}
    public function __wakeup()
    {
        throw new RuntimeException("Không thể khôi phục thể hiện Singleton.");
    }
}
