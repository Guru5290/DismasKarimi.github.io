<?php
declare(strict_types=1);

namespace DK;

final class InteractionController
{
    private static function postBySlug(string $slug): array
    {
        $stmt = Api::db()->prepare(
            "SELECT id,comments_enabled FROM posts
             WHERE slug=:slug AND status='published'
               AND published_at IS NOT NULL AND published_at<=UTC_TIMESTAMP()
             LIMIT 1"
        );
        $stmt->execute(['slug' => $slug]);
        $post = $stmt->fetch();
        if (!$post) Api::fail('Article not found.', 404);
        return $post;
    }

    private static function visitorToken(): string
    {
        $token = (string)($_COOKIE['dk_visitor'] ?? '');
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            $token = bin2hex(random_bytes(32));
            $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
                (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
            setcookie('dk_visitor', $token, [
                'expires' => time() + 60 * 60 * 24 * 365,
                'path' => '/',
                'secure' => $secure,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            $_COOKIE['dk_visitor'] = $token;
        }
        return hash_hmac('sha256', $token, Api::appSecret());
    }

    public static function likes(string $slug, bool $create): never
    {
        $post = self::postBySlug($slug);
        $hash = self::visitorToken();

        if ($create) {
            Api::requireSameOrigin();
            $stmt = Api::db()->prepare(
                'INSERT IGNORE INTO likes (post_id,visitor_hash) VALUES (:post_id,:visitor_hash)'
            );
            $stmt->execute(['post_id' => $post['id'], 'visitor_hash' => $hash]);
        }

        $stmt = Api::db()->prepare('SELECT COUNT(*) FROM likes WHERE post_id=:id');
        $stmt->execute(['id' => $post['id']]);
        $count = (int)$stmt->fetchColumn();

        $stmt = Api::db()->prepare('SELECT id FROM likes WHERE post_id=:id AND visitor_hash=:hash LIMIT 1');
        $stmt->execute(['id' => $post['id'], 'hash' => $hash]);
        Api::respond([
            'liked' => (bool)$stmt->fetch(),
            'like_count' => $count,
        ]);
    }

    public static function comments(string $slug, bool $create, array $data = []): never
    {
        $post = self::postBySlug($slug);
        if ($create) {
            Api::requireCsrf();
            if ((int)$post['comments_enabled'] !== 1) Api::fail('Comments are closed for this article.', 403);

            // Bots commonly fill hidden honeypot fields. Accept silently without storing.
            if (!empty($data['website'])) Api::respond(['submitted' => true, 'status' => 'pending'], 202);

            $name = Api::text($data['name'] ?? null, 'Name', 120, true);
            $email = Api::text($data['email'] ?? null, 'Email', 254, true);
            $body = Api::text($data['comment'] ?? null, 'Comment', 3000, true);

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) Api::fail('Enter a valid email address.', 422);
            if (mb_strlen((string)$body) < 10) Api::fail('Comment must contain at least 10 characters.', 422);

            preg_match_all('~https?://|www\.~i', (string)$body, $links);
            if (count($links[0]) > 3 || preg_match('/(.)\1{14,}/u', (string)$body)) {
                Api::fail('Your comment could not be accepted. Please revise it and try again.', 422);
            }

            $ipHash = Api::ipHash();
            $rate = Api::db()->prepare(
                "SELECT COUNT(*) FROM comments
                 WHERE submitter_ip_hash=:ip AND created_at >= (UTC_TIMESTAMP() - INTERVAL 10 MINUTE)"
            );
            $rate->execute(['ip' => $ipHash]);
            if ((int)$rate->fetchColumn() >= 3) {
                Api::fail('Please wait before submitting another comment.', 429);
            }

            $stmt = Api::db()->prepare(
                "INSERT INTO comments (post_id,name,email,body,status,submitter_ip_hash)
                 VALUES (:post_id,:name,:email,:body,'pending',:ip)"
            );
            $stmt->execute([
                'post_id' => $post['id'],
                'name' => $name,
                'email' => $email,
                'body' => $body,
                'ip' => $ipHash,
            ]);
            Api::respond(['submitted' => true, 'status' => 'pending'], 202);
        }

        if ((int)$post['comments_enabled'] !== 1) {
            Api::respond(['items' => [], 'comment_count' => null]);
        }

        $stmt = Api::db()->prepare(
            "SELECT id,name,body,created_at FROM comments
             WHERE post_id=:id AND status='approved'
             ORDER BY created_at ASC LIMIT 100"
        );
        $stmt->execute(['id' => $post['id']]);
        $items = $stmt->fetchAll();

        $countStmt = Api::db()->prepare(
            "SELECT COUNT(*) FROM comments WHERE post_id=:id AND status='approved'"
        );
        $countStmt->execute(['id' => $post['id']]);
        $count = (int)$countStmt->fetchColumn();

        Api::respond([
            'items' => $items,
            'comment_count' => $count >= 2 ? $count : null,
        ]);
    }

    public static function adminComments(): never
    {
        Api::requireAdmin();
        $status = $_GET['status'] ?? 'pending';
        if (!in_array($status, ['pending','approved','rejected','all'], true)) {
            Api::fail('Invalid moderation filter.', 422);
        }
        $where = $status === 'all' ? '' : 'WHERE c.status=:status';
        $stmt = Api::db()->prepare(
            "SELECT c.id,c.post_id,c.name,c.email,c.body,c.status,c.created_at,c.moderated_at,
                    p.title AS post_title,p.slug AS post_slug
             FROM comments c JOIN posts p ON p.id=c.post_id
             $where ORDER BY c.created_at DESC LIMIT 200"
        );
        $stmt->execute($status === 'all' ? [] : ['status' => $status]);
        Api::respond(['items' => $stmt->fetchAll()]);
    }

    public static function moderate(int $id, array $data): never
    {
        $admin = Api::requireAdmin();
        $status = $data['status'] ?? '';
        if (!in_array($status, ['approved','rejected','pending'], true)) {
            Api::fail('Invalid moderation status.', 422);
        }
        $note = Api::text($data['moderation_note'] ?? null, 'Moderation note', 500);
        $stmt = Api::db()->prepare(
            'UPDATE comments SET status=:status,moderated_by=:admin,
             moderated_at=UTC_TIMESTAMP(),moderation_note=:note WHERE id=:id'
        );
        $stmt->execute(['status' => $status,'admin' => $admin['id'],'note' => $note,'id' => $id]);
        if ($stmt->rowCount() < 1) {
            $check = Api::db()->prepare('SELECT id FROM comments WHERE id=:id');
            $check->execute(['id' => $id]);
            if (!$check->fetch()) Api::fail('Comment not found.', 404);
        }
        Api::respond(['saved' => true]);
    }

    public static function deleteComment(int $id): never
    {
        Api::requireAdmin();
        $stmt = Api::db()->prepare('DELETE FROM comments WHERE id=:id');
        $stmt->execute(['id' => $id]);
        if ($stmt->rowCount() < 1) Api::fail('Comment not found.', 404);
        Api::respond(['deleted' => true]);
    }
}
