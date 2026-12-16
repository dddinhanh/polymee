<?php
/**
 * PolyMee AI Event Bus
 * Phát sự kiện nghiệp vụ thời gian thực và kích hoạt Proactive AI Engine.
 */

declare(strict_types=1);

require_once __DIR__ . '/AiSchemaService.php';
require_once __DIR__ . '/AiProactiveEngine.php';

class AiEventBus
{
    public static function emit(string $eventType, string $source, array $payload): array
    {
        $pdo = Database::getInstance()->getConnection();
        AiSchemaService::ensure($pdo);

        $id = 'EVT-' . substr((string)round(microtime(true) * 1000), -6) . '-' . strtoupper(bin2hex(random_bytes(2)));
        $now = date('Y-m-d H:i:s');

        $stmt = $pdo->prepare("
            INSERT INTO system_events (id, event_type, source, payload_json, created_at)
            VALUES (:id, :etype, :src, :payload, :created_at)
        ");
        $stmt->execute([
            ':id' => $id,
            ':etype' => $eventType,
            ':src' => $source,
            ':payload' => json_encode($payload, JSON_UNESCAPED_UNICODE),
            ':created_at' => $now,
        ]);

        $event = [
            'id' => $id,
            'event_type' => $eventType,
            'source' => $source,
            'payload' => $payload,
            'created_at' => $now,
        ];

        $alert = AiProactiveEngine::handleEvent($event);

        return ['event' => $event, 'alert' => $alert];
    }

    public static function listRecent(int $limit = 25): array
    {
        $pdo = Database::getInstance()->getConnection();
        AiSchemaService::ensure($pdo);

        $stmt = $pdo->prepare("SELECT * FROM system_events ORDER BY created_at DESC LIMIT :lim");
        $stmt->bindValue(':lim', max(1, min(100, $limit)), PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return array_map(static function (array $r): array {
            $r['payload'] = json_decode((string)$r['payload_json'], true) ?: [];
            unset($r['payload_json']);
            return $r;
        }, $rows);
    }
}
