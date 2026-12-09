<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/page_auth.php';

$pageTitle = 'Reels | PoSTinGO';
$activePage = 'reels';
try {
    $reelsQuery = $pdo->prepare(
        "SELECT r.reel_id, r.user_id, r.caption, r.video_url, r.thumbnail_url, r.created_at,
                p.username, p.profile_picture
         FROM reels r
         JOIN profiles p ON p.user_id = r.user_id
         JOIN users u ON u.user_id = r.user_id AND u.account_status = 'active'
         WHERE r.visibility = 'public' OR r.user_id = :viewer_id
         ORDER BY r.created_at DESC, r.reel_id DESC
         LIMIT 30"
    );
    $reelsQuery->execute(['viewer_id' => $userId]);
    $reels = $reelsQuery->fetchAll();
} catch (PDOException $exception) {
    error_log('PoSTinGO reels query failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('Reels could not be loaded. Please try again later.');
}

require __DIR__ . '/includes/header.php';
?>
<div class="page-heading">
    <div>
        <p class="eyebrow">SHORT VIDEOS</p>
        <h1>Reels</h1>
    </div>
</div>
<?php if ($reels === []): ?>
    <section class="empty-state">
        <span class="empty-state-icon"><i class="bi bi-play-btn" aria-hidden="true"></i></span>
        <h2>No reels yet</h2>
        <p>Videos stored in the reels table will appear here.</p>
    </section>
<?php else: ?>
    <div class="reel-list">
        <?php foreach ($reels as $reel): ?>
            <?php $videoUrl = app_safe_media_url((string) $reel['video_url']); ?>
            <?php if ($videoUrl !== null): ?>
                <article class="reel-card">
                    <video controls playsinline preload="metadata"
                           poster="<?= app_escape(app_safe_media_url($reel['thumbnail_url'] ?? null) ?? '') ?>">
                        <source src="<?= app_escape($videoUrl) ?>">
                        Your browser does not support video playback.
                    </video>
                    <div class="reel-card-body">
                        <a class="post-author" href="profile.php?username=<?= rawurlencode((string) $reel['username']) ?>">
                            <?= app_avatar((string) $reel['username'], $reel['profile_picture'] ?? null) ?>
                            <span><strong><?= app_escape($reel['username']) ?></strong></span>
                        </a>
                        <?php if ((string) ($reel['caption'] ?? '') !== ''): ?>
                            <p class="mt-3 mb-0"><?= nl2br(app_escape((string) $reel['caption'])) ?></p>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
