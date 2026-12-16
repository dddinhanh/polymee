<?php
/**
 * PolyMee AI Knowledge Service (RAG Hybrid Search)
 * Quản lý kho quy chế nội bộ FPT Polytechnic & tìm kiếm kết hợp BM25/TF (0.6) + Tag/Semantic (0.4).
 */

declare(strict_types=1);

require_once __DIR__ . '/AiSchemaService.php';

class AiKnowledgeService
{
    public static function listDocs(): array
    {
        $pdo = Database::getInstance()->getConnection();
        AiSchemaService::ensure($pdo);
        $rows = $pdo->query("SELECT * FROM ai_knowledge_docs ORDER BY updated_at DESC, id ASC")->fetchAll(PDO::FETCH_ASSOC) ?: [];
        return array_map(static function (array $r): array {
            $r['tags'] = json_decode((string)($r['tags_json'] ?? '[]'), true) ?: [];
            unset($r['tags_json']);
            return $r;
        }, $rows);
    }

    public static function addDoc(string $title, string $category, string $content, array $tags = []): array
    {
        $pdo = Database::getInstance()->getConnection();
        AiSchemaService::ensure($pdo);

        $id = 'DOC-' . substr((string)round(microtime(true) * 1000), -6) . '-' . strtoupper(bin2hex(random_bytes(1)));
        $now = date('Y-m-d H:i:s');
        $cleanTags = array_values(array_filter(array_map(static fn($t): string => trim((string)$t), $tags)));

        $stmt = $pdo->prepare("
            INSERT INTO ai_knowledge_docs (id, title, category, content, tags_json, updated_at)
            VALUES (:id, :title, :cat, :content, :tags, :u)
        ");
        $stmt->execute([
            ':id' => $id,
            ':title' => mb_substr(trim($title), 0, 220, 'UTF-8'),
            ':cat' => mb_substr(trim($category) ?: 'regulation', 0, 60, 'UTF-8'),
            ':content' => trim($content),
            ':tags' => json_encode($cleanTags, JSON_UNESCAPED_UNICODE),
            ':u' => $now,
        ]);

        return [
            'id' => $id,
            'title' => trim($title),
            'category' => trim($category) ?: 'regulation',
            'content' => trim($content),
            'tags' => $cleanTags,
            'updated_at' => $now,
        ];
    }

    public static function deleteDoc(string $id): bool
    {
        $pdo = Database::getInstance()->getConnection();
        AiSchemaService::ensure($pdo);
        $stmt = $pdo->prepare("DELETE FROM ai_knowledge_docs WHERE id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    public static function search(string $query, int $limit = 4): array
    {
        $docs = self::listDocs();
        $normQuery = self::normalizeVi($query);
        $terms = array_values(array_unique(array_filter(preg_split('/\s+/u', $normQuery) ?: [], static fn(string $t): bool => mb_strlen($t, 'UTF-8') >= 2)));

        if (empty($terms)) {
            return array_slice($docs, 0, $limit);
        }

        $scored = [];
        foreach ($docs as $doc) {
            $bodyNorm = self::normalizeVi(($doc['title'] ?? '') . ' ' . ($doc['content'] ?? ''));
            $tagsNorm = self::normalizeVi(implode(' ', $doc['tags'] ?? []) . ' ' . ($doc['category'] ?? ''));

            $tfMatches = 0;
            foreach ($terms as $t) {
                if (str_contains($bodyNorm, $t)) {
                    $tfMatches++;
                }
            }
            $bm25Score = count($terms) > 0 ? ($tfMatches / count($terms)) : 0.0;

            $tagMatches = 0;
            foreach ($terms as $t) {
                if (str_contains($tagsNorm, $t)) {
                    $tagMatches++;
                }
            }
            $semanticScore = count($terms) > 0 ? ($tagMatches / count($terms)) : 0.0;

            $totalScore = round((0.6 * $bm25Score) + (0.4 * $semanticScore), 3);
            if ($totalScore > 0.0) {
                $doc['score'] = $totalScore;
                $doc['citation'] = '[' . $doc['id'] . '] ' . $doc['title'];
                $scored[] = $doc;
            }
        }

        usort($scored, static fn(array $a, array $b): int => ($b['score'] <=> $a['score']));
        return array_slice($scored, 0, max(1, $limit));
    }

    private static function normalizeVi(string $str): string
    {
        $str = mb_strtolower(trim($str), 'UTF-8');
        $map = [
            'a' => '/[àáạảãâầấậẩẫăằắặẳẵ]/u',
            'e' => '/[èéẹẻẽêềếệểễ]/u',
            'i' => '/[ìíịỉĩ]/u',
            'o' => '/[òóọỏõôồốộổỗơờớợởỡ]/u',
            'u' => '/[ùúụủũưừứựửữ]/u',
            'y' => '/[ỳýỵỷỹ]/u',
            'd' => '/[đ]/u',
        ];
        foreach ($map as $rep => $rx) {
            $str = (string)preg_replace($rx, $rep, $str);
        }
        $str = (string)preg_replace('/[^a-z0-9\s]/u', ' ', $str);
        return trim((string)preg_replace('/\s+/u', ' ', $str));
    }
}
