<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/page_auth.php';

$pageTitle = 'Explore | PoSTinGO';
$activePage = 'explore';
try {
    $postsQuery = $pdo->prepare(
        "SELECT p.post_id, p.caption, p.created_at, pr.username,
                (SELECT media_type FROM post_media pm WHERE pm.post_id = p.post_id ORDER BY pm.media_order, pm.media_id LIMIT 1) AS media_type,
                (SELECT media_url FROM post_media pm WHERE pm.post_id = p.post_id ORDER BY pm.media_order, pm.media_id LIMIT 1) AS media_url
         FROM posts p
         JOIN profiles pr ON pr.user_id = p.user_id
         JOIN users u ON u.user_id = p.user_id AND u.account_status = 'active'
         WHERE p.visibility = 'public'
         ORDER BY p.created_at DESC, p.post_id DESC
         LIMIT 36"
    );
    $postsQuery->execute();
    $posts = $postsQuery->fetchAll();
} catch (PDOException $exception) {
    error_log('PoSTinGO explore query failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('Explore could not be loaded. Please try again later.');
}

require __DIR__ . '/includes/header.php';
?>
<div class="page-heading">
    <div>
        <p class="eyebrow">DISCOVER</p>
        <h1>Explore</h1>
    </div>
</div>
<?php if ($posts === []): ?>
    <section class="empty-state">
        <h2>No public posts yet</h2>
        <p>Public posts from the community will appear here.</p>
    </section>
<?php else: ?>
    <div class="explore-grid">
        <?php foreach ($posts as $post): ?>
            <?php $mediaUrl = app_safe_media_url($post['media_url'] === null ? null : (string) $post['media_url']); ?>
            <?php if ($mediaUrl !== null): ?>
                <a class="explore-tile" href="profile.php?username=<?= rawurlencode((string) $post['username']) ?>"
                   aria-label="View post by <?= app_escape($post['username']) ?>">
                    <?php if ($post['media_type'] === 'video'): ?>
                        <video muted preload="metadata"><source src="<?= app_escape($mediaUrl) ?>"></video>
                        <span class="tile-video-icon"><i class="bi bi-play-fill"></i></span>
                    <?php else: ?>
                        <img src="<?= app_escape($mediaUrl) ?>" alt="" loading="lazy">
                    <?php endif; ?>
                    <span class="explore-overlay"><strong><?= app_escape($post['username']) ?></strong><?= app_escape($post['caption'] ?? '') ?></span>
                </a>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
