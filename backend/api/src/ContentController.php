<?php
declare(strict_types=1);

namespace DK;

final class ContentController
{
    private static function listing(string $table, bool $admin): array
    {
        $params = [];
        $where = '';
        if (!$admin) {
            $where = "WHERE c.status='published' AND c.published_at IS NOT NULL AND c.published_at <= UTC_TIMESTAMP()";
        } elseif (isset($_GET['status']) && in_array($_GET['status'], ['draft','published'], true)) {
            $where = 'WHERE c.status=:status';
            $params['status'] = $_GET['status'];
        }

        $limit = min(100, max(1, (int)($_GET['limit'] ?? 50)));
        $offset = max(0, (int)($_GET['offset'] ?? 0));

        if ($table === 'projects') {
            $sql = "SELECT c.id,c.slug,c.title,c.category,c.summary,c.cover_image,c.is_featured,c.sort_order,c.status,c.published_at,c.updated_at
                    FROM projects c $where
                    ORDER BY c.is_featured DESC,c.sort_order ASC,c.published_at DESC,c.id DESC
                    LIMIT $limit OFFSET $offset";
        } else {
            $sql = "SELECT c.id,c.slug,c.title,c.excerpt,c.category,c.tags_json,c.cover_image,c.status,c.comments_enabled,c.published_at,c.updated_at,
                    (SELECT COUNT(*) FROM likes l WHERE l.post_id=c.id) AS like_count,
                    (SELECT COUNT(*) FROM comments cm WHERE cm.post_id=c.id AND cm.status='approved') AS approved_comment_count
                    FROM posts c $where
                    ORDER BY c.published_at DESC,c.id DESC
                    LIMIT $limit OFFSET $offset";
        }

        $stmt = Api::db()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            if ($table === 'posts') {
                $count = (int)$row['approved_comment_count'];
                $row['comment_count'] = $count >= 2 ? $count : null;
                unset($row['approved_comment_count']);
                $row['like_count'] = (int)$row['like_count'];
                $row['tags'] = json_decode((string)($row['tags_json'] ?? '[]'), true) ?: [];
                unset($row['tags_json']);
            } else {
                $row['is_featured'] = (bool)$row['is_featured'];
            }
        }
        unset($row);
        return $rows;
    }

    public static function listPublic(string $table): never
    {
        Api::respond(['items' => self::listing($table, false)]);
    }

    public static function listAdmin(string $table): never
    {
        Api::requireAdmin();
        Api::respond(['items' => self::listing($table, true)]);
    }

    public static function readPublic(string $table, string $slug): never
    {
        if (!Api::validSlug($slug)) {
            Api::fail('Content not found.', 404);
        }

        $stmt = Api::db()->prepare(
            "SELECT * FROM $table
             WHERE slug=:slug AND status='published'
               AND published_at IS NOT NULL AND published_at<=UTC_TIMESTAMP()
             LIMIT 1"
        );
        $stmt->execute(['slug' => $slug]);
        $item = $stmt->fetch();
        if (!$item) {
            Api::fail('Content not found.', 404);
        }

        if ($table === 'projects') {
            $item['is_featured'] = (bool)$item['is_featured'];
            $item['gallery'] = json_decode((string)($item['gallery_json'] ?? '[]'), true) ?: [];
            unset($item['gallery_json']);
        } else {
            $item['tags'] = json_decode((string)($item['tags_json'] ?? '[]'), true) ?: [];
            unset($item['tags_json']);
            $countStmt = Api::db()->prepare("SELECT COUNT(*) FROM comments WHERE post_id=:id AND status='approved'");
            $countStmt->execute(['id' => $item['id']]);
            $count = (int)$countStmt->fetchColumn();
            $item['comment_count'] = $count >= 2 ? $count : null;
            $likeStmt = Api::db()->prepare('SELECT COUNT(*) FROM likes WHERE post_id=:id');
            $likeStmt->execute(['id' => $item['id']]);
            $item['like_count'] = (int)$likeStmt->fetchColumn();
        }
        Api::respond(['item' => $item]);
    }

    private static function cleanProject(array $data): array
    {
        $title = Api::text($data['title'] ?? null, 'Title', 255, true);
        $slug = Api::text($data['slug'] ?? Api::slugify((string)$title), 'Slug', 180, true);
        $slug = Api::slugify((string)$slug);
        if (!Api::validSlug($slug)) Api::fail('Slug must contain lowercase letters, numbers and hyphens.', 422);

        $status = $data['status'] ?? 'draft';
        if (!in_array($status, ['draft','published'], true)) Api::fail('Invalid project status.', 422);

        $gallery = $data['gallery'] ?? [];
        if (!is_array($gallery) || count($gallery) > 50) Api::fail('Gallery must be an array of at most 50 items.', 422);
        foreach ($gallery as $entry) {
            if (!is_string($entry) || strlen($entry) > 512 || !str_starts_with($entry, '/uploads/')) {
                Api::fail('Gallery entries must reference files in /uploads/.', 422);
            }
        }

        return [
            'slug' => $slug,
            'title' => $title,
            'category' => Api::text($data['category'] ?? null, 'Category', 150, true),
            'summary' => Api::text($data['summary'] ?? null, 'Summary', 600, true),
            'body_markdown' => Api::text($data['body_markdown'] ?? null, 'Project content', 1000000, true),
            'role_description' => Api::text($data['role_description'] ?? null, 'Role description', 10000),
            'technology_stack' => Api::text($data['technology_stack'] ?? null, 'Technology stack', 1000),
            'repository_url' => Api::optionalUrl($data['repository_url'] ?? null),
            'demo_url' => Api::optionalUrl($data['demo_url'] ?? null),
            'cover_image' => Api::text($data['cover_image'] ?? null, 'Cover image', 512),
            'gallery_json' => json_encode(array_values($gallery), JSON_UNESCAPED_SLASHES),
            'is_featured' => !empty($data['is_featured']) ? 1 : 0,
            'sort_order' => max(-10000, min(10000, (int)($data['sort_order'] ?? 0))),
            'status' => $status,
            'published_at' => $status === 'published' ? gmdate('Y-m-d H:i:s') : null,
        ];
    }

    private static function cleanPost(array $data): array
    {
        $title = Api::text($data['title'] ?? null, 'Title', 255, true);
        $slug = Api::text($data['slug'] ?? Api::slugify((string)$title), 'Slug', 180, true);
        $slug = Api::slugify((string)$slug);
        if (!Api::validSlug($slug)) Api::fail('Slug must contain lowercase letters, numbers and hyphens.', 422);

        $status = $data['status'] ?? 'draft';
        if (!in_array($status, ['draft','published'], true)) Api::fail('Invalid post status.', 422);

        $tags = $data['tags'] ?? [];
        if (!is_array($tags) || count($tags) > 30) Api::fail('Tags must be an array of at most 30 items.', 422);
        $tags = array_values(array_filter(array_map(
            static fn($tag) => is_string($tag) ? mb_substr(trim($tag), 0, 60) : '',
            $tags
        )));

        return [
            'slug' => $slug,
            'title' => $title,
            'excerpt' => Api::text($data['excerpt'] ?? null, 'Excerpt', 700, true),
            'body_markdown' => Api::text($data['body_markdown'] ?? null, 'Article content', 1500000, true),
            'category' => Api::text($data['category'] ?? null, 'Category', 120),
            'tags_json' => json_encode($tags, JSON_UNESCAPED_UNICODE),
            'cover_image' => Api::text($data['cover_image'] ?? null, 'Cover image', 512),
            'status' => $status,
            'comments_enabled' => !empty($data['comments_enabled']) ? 1 : 0,
            'published_at' => $status === 'published' ? gmdate('Y-m-d H:i:s') : null,
        ];
    }

    public static function save(string $table, ?int $id, array $data): never
    {
        $admin = Api::requireAdmin();
        $fields = $table === 'projects' ? self::cleanProject($data) : self::cleanPost($data);
        $pdo = Api::db();

        if ($id === null) {
            if ($table === 'projects') {
                $fields['created_by'] = (int)$admin['id'];
                $columns = array_keys($fields);
                $sql = 'INSERT INTO projects (' . implode(',', $columns) . ') VALUES (:' . implode(',:', $columns) . ')';
            } else {
                $fields['author_id'] = (int)$admin['id'];
                $columns = array_keys($fields);
                $sql = 'INSERT INTO posts (' . implode(',', $columns) . ') VALUES (:' . implode(',:', $columns) . ')';
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute($fields);
            Api::respond(['id' => (int)$pdo->lastInsertId(), 'saved' => true], 201);
        }

        $stmt = $pdo->prepare("SELECT id FROM $table WHERE id=:id LIMIT 1");
        $stmt->execute(['id' => $id]);
        if (!$stmt->fetch()) Api::fail('Content not found.', 404);

        $sets = [];
        foreach (array_keys($fields) as $key) $sets[] = "$key=:$key";
        $fields['id'] = $id;
        $stmt = $pdo->prepare("UPDATE $table SET " . implode(',', $sets) . " WHERE id=:id");
        $stmt->execute($fields);
        Api::respond(['id' => $id, 'saved' => true]);
    }

    public static function readAdmin(string $table, int $id): never
    {
        Api::requireAdmin();
        $stmt = Api::db()->prepare("SELECT * FROM $table WHERE id=:id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $item = $stmt->fetch();
        if (!$item) Api::fail('Content not found.', 404);

        if ($table === 'projects') {
            $item['gallery'] = json_decode((string)($item['gallery_json'] ?? '[]'), true) ?: [];
            unset($item['gallery_json']);
        } else {
            $item['tags'] = json_decode((string)($item['tags_json'] ?? '[]'), true) ?: [];
            unset($item['tags_json']);
        }
        Api::respond(['item' => $item]);
    }

    public static function delete(string $table, int $id): never
    {
        Api::requireAdmin();
        $stmt = Api::db()->prepare("DELETE FROM $table WHERE id=:id");
        $stmt->execute(['id' => $id]);
        if ($stmt->rowCount() < 1) Api::fail('Content not found.', 404);
        Api::respond(['deleted' => true]);
    }
}
