<?php
/**
 * PolyMee AI Persistent Memory Service
 * Lưu trữ và tiêm ngữ cảnh dài hạn theo User / Bộ môn / Toàn trường vào AI Orchestrator.
 */

declare(strict_types=1);

require_once __DIR__ . '/AiSchemaService.php';

class AiMemoryService
{
    public static function listMemories(?int $userId = null, ?string $department = null): array
    {
        $pdo = Database::getInstance()->getConnection();
        AiSchemaService::ensure($pdo);

        if ($userId === null && $department === null) {
            return $pdo->query("SELECT * FROM ai_memories ORDER BY updated_at DESC, id ASC")->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }

        $stmt = $pdo->prepare("
            SELECT * FROM ai_memories
            WHERE scope_type = 'global'
               OR (scope_type = 'user' AND scope_id = :uid)
               OR (scope_type = 'department' AND scope_id = :dept)
            ORDER BY updated_at DESC, id ASC
        ");
        $stmt->execute([
            ':uid' => (string)($userId ?? 0),
            ':dept' => (string)($department ?? ''),
        ]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function saveMemory(
        string $scopeType,
        string $scopeId,
        string $key,
        string $value,
        int $createdBy = 0
    ): array {
        $pdo = Database::getInstance()->getConnection();
        AiSchemaService::ensure($pdo);

        $scopeType = in_array($scopeType, ['user', 'department', 'global'], true) ? $scopeType : 'user';
        $id = 'MEM-' . substr((string)round(microtime(true) * 1000), -6) . '-' . strtoupper(bin2hex(random_bytes(1)));
        $now = date('Y-m-d H:i:s');

        $stmt = $pdo->prepare("
            INSERT INTO ai_memories (id, scope_type, scope_id, mem_key, mem_value, created_by, updated_at)
            VALUES (:id, :st, :sid, :k, :v, :cb, :u)
        ");
        $stmt->execute([
            ':id' => $id,
            ':st' => $scopeType,
            ':sid' => trim($scopeId) !== '' ? trim($scopeId) : '0',
            ':k' => mb_substr(trim($key), 0, 120, 'UTF-8'),
            ':v' => trim($value),
            ':cb' => $createdBy,
            ':u' => $now,
        ]);

        return [
            'id' => $id,
            'scope_type' => $scopeType,
            'scope_id' => trim($scopeId) !== '' ? trim($scopeId) : '0',
            'mem_key' => trim($key),
            'mem_value' => trim($value),
            'created_by' => $createdBy,
            'updated_at' => $now,
        ];
    }

    public static function deleteMemory(string $id): bool
    {
        $pdo = Database::getInstance()->getConnection();
        AiSchemaService::ensure($pdo);
        $stmt = $pdo->prepare("DELETE FROM ai_memories WHERE id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    public static function getPromptContext(int $userId, string $department = ''): string
    {
        $rows = self::listMemories($userId, $department);
        if (empty($rows)) {
            return '';
        }
        $lines = [];
        foreach (array_slice($rows, 0, 8) as $m) {
            $lines[] = "- [{$m['scope_type']}:{$m['mem_key']}] {$m['mem_value']}";
        }
        return "Ghi nhớ dài hạn đang áp dụng:\n" . implode("\n", $lines);
    }
}
