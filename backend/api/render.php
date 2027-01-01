<?php
declare(strict_types=1);

use DK\Api;
use League\CommonMark\CommonMarkConverter;

require_once __DIR__ . '/bootstrap.php';

try {
    $type = (string)($_GET['type'] ?? '');
    $slug = (string)($_GET['slug'] ?? '');
    if (!in_array($type, ['project','post'], true) || !Api::validSlug($slug)) {
        http_response_code(404);
        exit('Not found.');
    }

    $table = $type === 'project' ? 'projects' : 'posts';
    $stmt = Api::db()->prepare(
        "SELECT * FROM $table
         WHERE slug=:slug AND status='published'
           AND published_at IS NOT NULL AND published_at<=UTC_TIMESTAMP()
         LIMIT 1"
    );
    $stmt->execute(['slug' => $slug]);
    $item = $stmt->fetch();
    if (!$item) {
        http_response_code(404);
        exit('Not found.');
    }

    if (!class_exists(CommonMarkConverter::class)) {
        http_response_code(503);
        exit('The content renderer is not installed.');
    }

    $converter = new CommonMarkConverter([
        'html_input' => 'strip',
        'allow_unsafe_links' => false,
        'max_nesting_level' => 20,
    ]);
    $contentHtml = (string)$converter->convert((string)$item['body_markdown']);

    $base = rtrim((string)(Api::$config['app']['base_url'] ?? 'https://dismaskarimi.com'), '/');
    $canonical = $base . '/' . ($type === 'project' ? 'projects/' : 'blog/') . rawurlencode($slug) . '/';
    $title = htmlspecialchars((string)$item['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $descriptionRaw = $type === 'project' ? (string)$item['summary'] : (string)$item['excerpt'];
    $description = htmlspecialchars($descriptionRaw, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $cover = htmlspecialchars((string)($item['cover_image'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $date = htmlspecialchars((string)$item['published_at'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $email = (string)(Api::$config['app']['public_email'] ?? 'info@dismaskarimi.com');
    $cal = '/consultations/';

    $approved = [];
    $commentCount = 0;
    $gallery = [];
    if ($type === 'project') {
        $decodedGallery = json_decode((string)($item['gallery_json'] ?? '[]'), true);
        if (is_array($decodedGallery)) {
            foreach ($decodedGallery as $mediaPath) {
                $validPath = Api::uploadPath($mediaPath, 'Gallery media');
                if ($validPath !== null) $gallery[] = $validPath;
            }
        }
    }
    if ($type === 'post' && (int)$item['comments_enabled'] === 1) {
        $cs = Api::db()->prepare("SELECT id,name,body,created_at FROM comments WHERE post_id=:id AND status='approved' ORDER BY created_at ASC LIMIT 100");
        $cs->execute(['id' => $item['id']]);
        $approved = $cs->fetchAll();
        $countQuery = Api::db()->prepare("SELECT COUNT(*) FROM comments WHERE post_id=:id AND status='approved'");
        $countQuery->execute(['id' => $item['id']]);
        $commentCount = (int)$countQuery->fetchColumn();
    }
    $csrf = htmlspecialchars(Api::csrfToken(), ENT_QUOTES, 'UTF-8');
    $publicCount = $commentCount >= 2 ? (string)$commentCount : '';

    header('Content-Type: text/html; charset=utf-8');
    header('X-Frame-Options: SAMEORIGIN');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' https: data:; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline'; frame-ancestors 'self'; base-uri 'self'; form-action 'self'");
    ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $title ?> — Dismas Karimi</title>
<meta name="description" content="<?= $description ?>">
<link rel="canonical" href="<?= htmlspecialchars($canonical, ENT_QUOTES, 'UTF-8') ?>">
<meta property="og:type" content="<?= $type === 'post' ? 'article' : 'website' ?>">
<meta property="og:title" content="<?= $title ?>">
<meta property="og:description" content="<?= $description ?>">
<meta property="og:url" content="<?= htmlspecialchars($canonical, ENT_QUOTES, 'UTF-8') ?>">
<?php if ($cover !== ''): ?><meta property="og:image" content="<?= $base . htmlspecialchars($cover, ENT_QUOTES, 'UTF-8') ?>"><?php endif; ?>
<meta name="author" content="Dismas Karimi">
<meta name="email" content="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>">
<style>
:root{--blue:#2257ee;--ink:#11192b;--muted:#505d74;--line:#dde2eb;--paper:#fafbfe}
*{box-sizing:border-box}body{margin:0;background:var(--paper);color:var(--ink);font:500 16px/1.75 Manrope,system-ui,sans-serif}
a{color:inherit}header,footer{background:#fff;border-bottom:1px solid var(--line)}.wrap{width:min(88%,900px);margin:auto}
header .wrap{height:76px;display:flex;align-items:center;justify-content:space-between}.logo{font-weight:800;font-size:26px;text-decoration:none;letter-spacing:-.08em}.logo span,.accent{color:var(--blue)}
main{padding:65px 0 85px}.eyebrow{font:700 12px ui-monospace,monospace;letter-spacing:.12em;text-transform:uppercase;color:var(--blue)}
h1,h2,h3{line-height:1.16;letter-spacing:-.045em}h1{font-size:clamp(38px,6vw,64px);margin:15px 0}h2{font-size:28px;margin:38px 0 12px}
.summary{font-size:20px;color:var(--muted);max-width:760px}.meta{font-size:13px;color:var(--muted);margin:20px 0 30px}
.cover{width:100%;max-height:470px;object-fit:cover;border-radius:18px;margin:24px 0}.media-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin:28px 0}.media-grid img,.media-grid video{width:100%;aspect-ratio:16/9;object-fit:contain;background:#111827;border-radius:12px}.media-grid a{align-self:center}@media(max-width:600px){.media-grid{grid-template-columns:1fr}}
article{font-size:17px}article h2{margin-top:40px}article h3{font-size:22px;margin-top:30px}article a{color:var(--blue)}article pre{overflow:auto;background:#11192b;color:#fff;padding:18px;border-radius:12px}article code{background:#edf0f7;padding:2px 5px;border-radius:4px}article pre code{background:none}
.btn{display:inline-flex;align-items:center;gap:9px;padding:11px 18px;border:1px solid #cfd5df;border-radius:11px;text-decoration:none;background:white;font-weight:700}
.btn.primary{background:var(--blue);color:#fff;border-color:var(--blue)}
hr{border:0;border-top:1px solid var(--line);margin:38px 0}
.interactions{display:flex;justify-content:space-between;align-items:center;gap:20px;flex-wrap:wrap;margin:35px 0}
.likes{display:flex;gap:9px;align-items:center;border:1px solid var(--line);border-radius:30px;padding:9px 15px;background:white;cursor:pointer}
.shares{display:flex;gap:12px;align-items:center}.shares a,.shares button{display:inline-flex;width:34px;height:34px;align-items:center;justify-content:center;border:1px solid var(--line);border-radius:50%;background:white;color:#222;cursor:pointer}.shares svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:1.7}
.comments{margin-top:45px}.comment{padding:16px 0;border-bottom:1px solid var(--line)}.comment p{margin:5px 0}
form{display:grid;gap:12px;margin-top:25px}label{font-weight:700;font-size:14px}input,textarea{width:100%;padding:12px;border:1px solid #cfd5df;border-radius:9px;font:inherit;background:white}textarea{min-height:130px}
.honey{position:absolute;left:-10000px;width:1px;height:1px;overflow:hidden}
.consult{background:white;border:1px solid var(--line);border-radius:15px;padding:22px;margin-top:45px}.consult p{color:var(--muted);margin:6px 0 15px}
footer{border-top:1px solid var(--line);border-bottom:0;padding:28px 0}footer .wrap{display:flex;justify-content:space-between;gap:14px;flex-wrap:wrap;font-size:14px}
@media(max-width:600px){.wrap{width:90%}main{padding:40px 0 60px}.interactions{align-items:flex-start;flex-direction:column}}
</style>
</head>
<body>
<header><div class="wrap"><a class="logo" href="/">DK<span>.</span></a><nav><a href="/projects/">Projects</a> &nbsp; <a href="/blog/">Blog</a> &nbsp; <a href="/consultations/">Consultations</a></nav></div></header>
<main class="wrap">
<div class="eyebrow"><?= $type === 'project' ? 'Engineering case study' : 'Engineering article' ?></div>
<h1><?= $title ?></h1>
<p class="summary"><?= $description ?></p>
<div class="meta"><?= $type === 'project' ? htmlspecialchars((string)$item['category'], ENT_QUOTES, 'UTF-8') : 'Published ' . $date ?></div>
<?php if ($cover !== ''): ?><img class="cover" src="<?= $cover ?>" alt="<?= $title ?>"><?php endif; ?>
<?php if ($type === 'project' && count($gallery) > 0): ?>
<div class="media-grid" aria-label="Project gallery">
<?php foreach ($gallery as $mediaPath):
    $mediaExt = strtolower(pathinfo($mediaPath, PATHINFO_EXTENSION));
    $safeMedia = htmlspecialchars($mediaPath, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    if (in_array($mediaExt, ['mp4','m4v','webm'], true)): ?>
      <video controls playsinline preload="metadata" src="<?= $safeMedia ?>"></video>
    <?php elseif (in_array($mediaExt, ['jpg','jpeg','png','webp','avif','gif'], true)): ?>
      <img loading="lazy" src="<?= $safeMedia ?>" alt="<?= $title ?> project media">
    <?php else: ?>
      <a class="btn" href="<?= $safeMedia ?>" target="_blank" rel="noopener">Open project resource ↗</a>
    <?php endif;
endforeach; ?>
</div>
<?php endif; ?>
<article><?= $contentHtml ?></article>

<?php if ($type === 'project'): ?>
<?php if (!empty($item['repository_url'])): ?><p><a class="btn" rel="noopener noreferrer" target="_blank" href="<?= htmlspecialchars((string)$item['repository_url'], ENT_QUOTES, 'UTF-8') ?>">Source code ↗</a></p><?php endif; ?>
<?php if (!empty($item['demo_url'])): ?><p><a class="btn" rel="noopener noreferrer" target="_blank" href="<?= htmlspecialchars((string)$item['demo_url'], ENT_QUOTES, 'UTF-8') ?>">View demonstration ↗</a></p><?php endif; ?>
<?php else: ?>
<div class="interactions">
<button class="likes" id="likeButton" type="button" aria-pressed="false">♡ <span id="likeLabel">Like</span> <span id="likeCount">0</span></button>
<div class="shares" aria-label="Share article">
<a title="Share on LinkedIn" rel="noopener" target="_blank" href="https://www.linkedin.com/sharing/share-offsite/?url=<?= rawurlencode($canonical) ?>"><svg viewBox="0 0 24 24"><path d="M5 9v10M5 5v.1M10 19v-6a3 3 0 0 1 6 0v6M10 10v9M3 3h18v18H3z"/></svg></a>
<a title="Share on X" rel="noopener" target="_blank" href="https://twitter.com/intent/tweet?url=<?= rawurlencode($canonical) ?>&text=<?= rawurlencode((string)$item['title']) ?>"><svg viewBox="0 0 24 24"><path d="M4 4l16 16M20 4L4 20"/></svg></a>
<a title="Share on WhatsApp" rel="noopener" target="_blank" href="https://wa.me/?text=<?= rawurlencode((string)$item['title'] . ' ' . $canonical) ?>"><svg viewBox="0 0 24 24"><path d="M20 11.5a8 8 0 0 1-11.7 7.1L4 20l1.4-4.1A8 8 0 1 1 20 11.5Z"/><path d="M9 9c.5 2 2 3.5 4 4l1-1 2 1c-.5 2-2 2-4 1-2.5-1-4-3-4-5l1-1Z"/></svg></a>
<button type="button" id="copyLink" title="Copy article link"><svg viewBox="0 0 24 24"><rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/></svg></button>
</div>
</div>
<?php if ((int)$item['comments_enabled'] === 1): ?>
<section class="comments" id="comments">
<?php if ($commentCount >= 2): ?><h2>Discussion <span id="commentCount">(<?= $publicCount ?>)</span></h2><?php endif; ?>
<div id="commentList">
<?php foreach ($approved as $comment): ?>
<div class="comment"><strong><?= htmlspecialchars((string)$comment['name'], ENT_QUOTES, 'UTF-8') ?></strong><div class="meta"><?= htmlspecialchars((string)$comment['created_at'], ENT_QUOTES, 'UTF-8') ?></div><p><?= nl2br(htmlspecialchars((string)$comment['body'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) ?></p></div>
<?php endforeach; ?>
</div>
<form id="commentForm">
<input type="hidden" name="_csrf" value="<?= $csrf ?>">
<div><label for="commentName">Name</label><input id="commentName" name="name" required maxlength="120" autocomplete="name"></div>
<div><label for="commentEmail">Email (not published)</label><input id="commentEmail" name="email" type="email" required maxlength="254" autocomplete="email"></div>
<div><label for="commentBody">Comment</label><textarea id="commentBody" name="comment" required minlength="10" maxlength="3000"></textarea></div>
<div class="honey" aria-hidden="true"><label for="website">Leave this field empty</label><input id="website" name="website" tabindex="-1" autocomplete="off"></div>
<button class="btn primary" type="submit">Submit comment</button>
<p id="commentMessage" role="status" aria-live="polite">Comments are reviewed before appearing publicly.</p>
</form>
</section>
<?php endif; ?>
<div class="consult"><strong>Discuss an engineering challenge</strong><p>Book a consultation to discuss robotics, automation, data or product-development work.</p><a class="btn" href="<?= $cal ?>" target="_blank" rel="noopener">View consultation times ↗</a></div>
<script>
const api='/api';
const slug=<?= json_encode($slug) ?>;
const csrf=<?= json_encode($csrf) ?>;
const likeButton=document.getElementById('likeButton');
async function refreshLikes(){const r=await fetch(api+'/posts/'+encodeURIComponent(slug)+'/likes');if(!r.ok)return;const d=await r.json();document.getElementById('likeCount').textContent=d.like_count;likeButton.setAttribute('aria-pressed',d.liked?'true':'false');document.getElementById('likeLabel').textContent=d.liked?'Liked':'Like';}
if(likeButton){refreshLikes();likeButton.addEventListener('click',async()=>{likeButton.disabled=true;try{const r=await fetch(api+'/posts/'+encodeURIComponent(slug)+'/likes',{method:'POST'});if(r.ok)await refreshLikes();}finally{likeButton.disabled=false;}});}
const copy=document.getElementById('copyLink');if(copy)copy.addEventListener('click',async()=>{await navigator.clipboard.writeText(location.href);copy.setAttribute('aria-label','Link copied');});
const form=document.getElementById('commentForm');if(form)form.addEventListener('submit',async e=>{e.preventDefault();const data=Object.fromEntries(new FormData(form).entries());const message=document.getElementById('commentMessage');try{const r=await fetch(api+'/posts/'+encodeURIComponent(slug)+'/comments',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf},body:JSON.stringify(data)});const d=await r.json();if(!r.ok)throw new Error(d.error||'Unable to submit comment.');form.reset();message.textContent='Thank you. Your comment is pending moderation.';}catch(err){message.textContent=err.message;}});
</script>
<?php endif; ?>
</main>
<footer><div class="wrap"><span>© <?= gmdate('Y') ?> Dismas Karimi</span><a href="mailto:<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?></a></div></footer>
</body>
</html>
<?php
} catch (Throwable $error) {
    error_log('[portfolio-render] ' . $error->getMessage());
    http_response_code(500);
    echo 'Unable to display this page right now.';
}
