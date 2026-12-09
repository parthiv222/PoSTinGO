<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/page_auth.php';

$pageTitle = 'Home | PoSTinGO';
$activePage = 'home';
$pageScript = 'assets/js/feed.js';
$pageNumber = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
$pageNumber = is_int($pageNumber) && $pageNumber > 0 ? $pageNumber : 1;
$pageSize = 10;

try {
    $countQuery = $pdo->prepare(
        "SELECT COUNT(*) FROM posts p
         JOIN users u ON u.user_id = p.user_id AND u.account_status = 'active'
         WHERE p.visibility = 'public' OR p.user_id = :viewer_id"
    );
    $countQuery->execute(['viewer_id' => $userId]);
    $totalPosts = (int) $countQuery->fetchColumn();
    $totalPages = max(1, (int) ceil($totalPosts / $pageSize));
    $pageNumber = min($pageNumber, $totalPages);
    $offset = ($pageNumber - 1) * $pageSize;

    $postQuery = $pdo->prepare(
        "SELECT p.post_id, p.user_id, p.caption, p.visibility, p.created_at,
                pr.username, pr.full_name, pr.profile_picture,
                (SELECT COUNT(*) FROM post_likes pl WHERE pl.post_id = p.post_id) AS like_count,
                (SELECT COUNT(*) FROM post_comments pc WHERE pc.post_id = p.post_id) AS comment_count,
                EXISTS(
                    SELECT 1 FROM post_likes viewer_like
                    WHERE viewer_like.post_id = p.post_id AND viewer_like.user_id = :like_viewer
                ) AS is_liked,
                EXISTS(
                    SELECT 1 FROM saved_posts viewer_save
                    WHERE viewer_save.post_id = p.post_id AND viewer_save.user_id = :save_viewer
                ) AS is_saved
         FROM posts p
         JOIN users u ON u.user_id = p.user_id AND u.account_status = 'active'
         JOIN profiles pr ON pr.user_id = p.user_id
         WHERE p.visibility = 'public' OR p.user_id = :owner_viewer
         ORDER BY p.created_at DESC, p.post_id DESC
         LIMIT :page_size OFFSET :page_offset"
    );
    $postQuery->bindValue(':like_viewer', $userId, PDO::PARAM_INT);
    $postQuery->bindValue(':save_viewer', $userId, PDO::PARAM_INT);
    $postQuery->bindValue(':owner_viewer', $userId, PDO::PARAM_INT);
    $postQuery->bindValue(':page_size', $pageSize, PDO::PARAM_INT);
    $postQuery->bindValue(':page_offset', $offset, PDO::PARAM_INT);
    $postQuery->execute();
    $posts = $postQuery->fetchAll();

    $mediaByPost = [];
    if ($posts !== []) {
        $postIds = array_map(static fn(array $post): int => (int) $post['post_id'], $posts);
        $mediaPlaceholders = implode(',', array_fill(0, count($postIds), '?'));
        $mediaQuery = $pdo->prepare(
            "SELECT post_id, media_type, media_url, media_order
             FROM post_media
             WHERE post_id IN ($mediaPlaceholders)
             ORDER BY post_id, media_order, media_id"
        );
        $mediaQuery->execute($postIds);
        foreach ($mediaQuery->fetchAll() as $media) {
            $mediaByPost[(int) $media['post_id']][] = $media;
        }
    }

    $commentsByPost = [];
    foreach ($posts as $post) {
        $commentQuery = $pdo->prepare(
            'SELECT c.comment_id, c.comment_text, c.created_at,
                    pr.username, pr.profile_picture
             FROM post_comments c
             JOIN profiles pr ON pr.user_id = c.user_id
             WHERE c.post_id = :post_id
             ORDER BY c.created_at DESC, c.comment_id DESC
             LIMIT 3'
        );
        $commentQuery->execute(['post_id' => (int) $post['post_id']]);
        $commentsByPost[(int) $post['post_id']] = array_reverse($commentQuery->fetchAll());
    }

    $suggestionQuery = $pdo->prepare(
        "SELECT p.user_id, p.username, p.full_name, p.profile_picture
         FROM profiles p
         JOIN users u ON u.user_id = p.user_id AND u.account_status = 'active'
         WHERE p.user_id <> :viewer_id
           AND NOT EXISTS (
               SELECT 1 FROM follows f
               WHERE f.follower_id = :follower_id AND f.following_id = p.user_id
           )
         ORDER BY p.username
         LIMIT 5"
    );
    $suggestionQuery->execute([
        'viewer_id' => $userId,
        'follower_id' => $userId,
    ]);
    $suggestions = $suggestionQuery->fetchAll();
} catch (PDOException $exception) {
    error_log('PoSTinGO feed query failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('The feed could not be loaded. Please try again later.');
}

$flashMessage = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_success']);

require __DIR__ . '/includes/header.php';
?>
<div class="feed-layout" data-feed>
    <section class="feed-column">
        <div class="feed-heading">
            <div>
                <p class="eyebrow">YOUR COMMUNITY</p>
                <h1>Home feed</h1>
            </div>
            <a class="btn btn-primary app-primary-button" href="create_post.php">
                <i class="bi bi-plus-lg" aria-hidden="true"></i> Create post
            </a>
        </div>

        <?php if (is_string($flashMessage) && $flashMessage !== ''): ?>
            <div class="alert alert-success" role="status"><?= app_escape($flashMessage) ?></div>
        <?php endif; ?>

        <section class="stories-panel" aria-labelledby="stories-title">
            <div class="section-title-row">
                <h2 id="stories-title">Stories</h2>
                <button class="text-button" type="button" data-bs-toggle="modal" data-bs-target="#storiesUnavailable">
                    Add story
                </button>
            </div>
            <div class="stories-unavailable">
                <span class="story-add-avatar"><?= app_avatar((string) ($currentUser['username'] ?? ''), $currentUser['profile_picture'] ?? null, 'avatar avatar-lg') ?></span>
                <div>
                    <strong>Your story</strong>
                    <p>Stories are unavailable because this database has no stories table.</p>
                </div>
                <button class="btn btn-sm btn-outline-primary ms-auto" type="button"
                        data-bs-toggle="modal" data-bs-target="#storiesUnavailable">Add story</button>
            </div>
        </section>

        <div class="modal fade" id="storiesUnavailable" tabindex="-1" aria-labelledby="storiesUnavailableTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content app-modal">
                    <div class="modal-header">
                        <h2 class="modal-title fs-5" id="storiesUnavailableTitle">Stories aren't set up yet</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        The current database schema has no stories table, so stories cannot be created or viewed without an approved schema change.
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-primary app-primary-button" data-bs-dismiss="modal">Got it</button>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($posts === []): ?>
            <section class="empty-state">
                <span class="empty-state-icon"><i class="bi bi-camera" aria-hidden="true"></i></span>
                <h2>Your feed is ready for its first post</h2>
                <p>Share a photo or video to get the conversation started.</p>
                <a class="btn btn-primary app-primary-button" href="create_post.php">Create a post</a>
            </section>
        <?php else: ?>
            <div class="post-list">
                <?php foreach ($posts as $post): ?>
                    <?php
                    $postId = (int) $post['post_id'];
                    $authorName = (string) $post['username'];
                    $postMedia = $mediaByPost[$postId] ?? [];
                    ?>
                    <article class="post-card" id="post-<?= $postId ?>" data-post-card data-post-id="<?= $postId ?>">
                        <header class="post-header">
                            <a class="post-author" href="profile.php?username=<?= rawurlencode($authorName) ?>">
                                <?= app_avatar($authorName, $post['profile_picture'] ?? null) ?>
                                <span>
                                    <strong><?= app_escape($authorName) ?></strong>
                                    <small title="<?= app_escape($post['created_at']) ?>"><?= app_escape(app_time_ago((string) $post['created_at'])) ?></small>
                                </span>
                            </a>
                            <?php if ((int) $post['user_id'] === $userId && $post['visibility'] === 'private'): ?>
                                <span class="post-visibility"><i class="bi bi-lock" aria-hidden="true"></i> Only you</span>
                            <?php endif; ?>
                        </header>

                        <?php if ($postMedia !== []): ?>
                            <div class="post-media">
                                <?php foreach ($postMedia as $media): ?>
                                    <?php $mediaUrl = app_safe_media_url((string) $media['media_url']); ?>
                                    <?php if ($mediaUrl !== null && $media['media_type'] === 'image'): ?>
                                        <img src="<?= app_escape($mediaUrl) ?>" alt="Post by <?= app_escape($authorName) ?>" loading="lazy">
                                    <?php elseif ($mediaUrl !== null && $media['media_type'] === 'video'): ?>
                                        <video controls preload="metadata" playsinline>
                                            <source src="<?= app_escape($mediaUrl) ?>"
                                                    type="<?= preg_match('/\.webm\z/i', $mediaUrl) === 1 ? 'video/webm' : 'video/mp4' ?>">
                                            Your browser does not support video playback.
                                        </video>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <?php if ((string) ($post['caption'] ?? '') !== ''): ?>
                            <div class="post-caption">
                                <a href="profile.php?username=<?= rawurlencode($authorName) ?>"><strong><?= app_escape($authorName) ?></strong></a>
                                <span><?= nl2br(app_escape((string) $post['caption'])) ?></span>
                            </div>
                        <?php endif; ?>

                        <div class="post-actions">
                            <button class="post-action like-action<?= (int) $post['is_liked'] === 1 ? ' is-active' : '' ?>"
                                    type="button" data-action="like" aria-pressed="<?= (int) $post['is_liked'] === 1 ? 'true' : 'false' ?>">
                                <i class="bi bi-heart" aria-hidden="true"></i>
                                <span class="action-label">Like</span>
                                <span class="like-count"><?= (int) $post['like_count'] ?></span>
                            </button>
                            <button class="post-action" type="button" data-focus-comment>
                                <i class="bi bi-chat" aria-hidden="true"></i>
                                <span class="action-label">Comment</span>
                                <span class="comment-count"><?= (int) $post['comment_count'] ?></span>
                            </button>
                            <button class="post-action save-action<?= (int) $post['is_saved'] === 1 ? ' is-active' : '' ?>"
                                    type="button" data-action="save" aria-pressed="<?= (int) $post['is_saved'] === 1 ? 'true' : 'false' ?>">
                                <i class="bi bi-bookmark" aria-hidden="true"></i>
                                <span class="action-label"><?= (int) $post['is_saved'] === 1 ? 'Saved' : 'Save' ?></span>
                            </button>
                        </div>

                        <div class="post-comments">
                            <div class="comment-list">
                                <?php foreach ($commentsByPost[$postId] ?? [] as $comment): ?>
                                    <p class="comment-item">
                                        <strong><?= app_escape($comment['username']) ?></strong>
                                        <span><?= app_escape($comment['comment_text']) ?></span>
                                        <time title="<?= app_escape($comment['created_at']) ?>"><?= app_escape(app_time_ago((string) $comment['created_at'])) ?></time>
                                    </p>
                                <?php endforeach; ?>
                            </div>
                            <form class="comment-form" data-comment-form>
                                <input type="hidden" name="csrf_token" value="<?= app_escape($csrfToken) ?>">
                                <label class="visually-hidden" for="comment-<?= $postId ?>">Add a comment</label>
                                <input id="comment-<?= $postId ?>" type="text" name="comment"
                                       placeholder="Write a comment..." maxlength="2000" required>
                                <button type="submit">Post</button>
                            </form>
                            <p class="feed-action-error" aria-live="polite"></p>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <?php if ($totalPages > 1): ?>
                <nav class="feed-pagination" aria-label="Feed pages">
                    <?php if ($pageNumber > 1): ?>
                        <a class="btn btn-outline-secondary" href="?page=<?= $pageNumber - 1 ?>">Newer posts</a>
                    <?php endif; ?>
                    <span>Page <?= $pageNumber ?> of <?= $totalPages ?></span>
                    <?php if ($pageNumber < $totalPages): ?>
                        <a class="btn btn-outline-secondary" href="?page=<?= $pageNumber + 1 ?>">Older posts</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </section>

    <aside class="right-sidebar">
        <section class="current-user-card">
            <a class="profile-summary" href="profile.php">
                <?= app_avatar((string) ($currentUser['username'] ?? ''), $currentUser['profile_picture'] ?? null, 'avatar avatar-lg') ?>
                <span>
                    <strong><?= app_escape($currentUser['username'] ?? '') ?></strong>
                    <small><?= app_escape($currentUser['full_name'] ?? '') ?></small>
                </span>
            </a>
            <a class="small-link" href="edit_profile.php">Edit profile</a>
        </section>

        <section class="suggestions-card">
            <div class="section-title-row">
                <h2>Suggested for you</h2>
                <a class="small-link" href="search.php">See all</a>
            </div>
            <?php if ($suggestions === []): ?>
                <p class="muted-copy">You're all caught up with suggested accounts.</p>
            <?php else: ?>
                <ul class="suggestion-list">
                    <?php foreach ($suggestions as $suggestion): ?>
                        <li class="suggestion-item">
                            <a class="suggestion-user" href="profile.php?username=<?= rawurlencode((string) $suggestion['username']) ?>">
                                <?= app_avatar((string) $suggestion['username'], $suggestion['profile_picture'] ?? null) ?>
                                <span>
                                    <strong><?= app_escape($suggestion['username']) ?></strong>
                                    <small><?= app_escape($suggestion['full_name'] ?? 'PoSTinGO member') ?></small>
                                </span>
                            </a>
                            <button class="text-button" type="button" data-follow-user="<?= (int) $suggestion['user_id'] ?>"
                                    data-following="false">Follow</button>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
        <p class="sidebar-note">Share your moments with the world.</p>
    </aside>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
