<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/page_auth.php';

$requestedUsername = $_GET['username'] ?? ($currentUser['username'] ?? '');
$requestedUsername = is_string($requestedUsername) ? trim($requestedUsername) : '';
if ($requestedUsername === '') {
    header('Location: login.php');
    exit;
}

try {
    $profileQuery = $pdo->prepare(
        "SELECT p.user_id, p.username, p.full_name, p.bio, p.website, p.profile_picture,
                u.account_status
         FROM profiles p
         JOIN users u ON u.user_id = p.user_id
         WHERE p.username = :username AND u.account_status = 'active'
         LIMIT 1"
    );
    $profileQuery->execute(['username' => $requestedUsername]);
    $profile = $profileQuery->fetch();
    if ($profile === false) {
        http_response_code(404);
        $pageTitle = 'Profile not found | PoSTinGO';
        $activePage = 'profile';
        require __DIR__ . '/includes/header.php';
        echo '<section class="empty-state"><h1>Profile not found</h1><p>This profile is unavailable.</p></section>';
        require __DIR__ . '/includes/footer.php';
        exit;
    }

    $profileId = (int) $profile['user_id'];
    $isOwnProfile = $profileId === $userId;
    $countsQuery = $pdo->prepare(
        "SELECT
            (SELECT COUNT(*) FROM posts WHERE user_id = :posts_user AND (visibility = 'public' OR user_id = :posts_viewer)) AS post_count,
            (SELECT COUNT(*) FROM follows WHERE following_id = :followers_user) AS follower_count,
            (SELECT COUNT(*) FROM follows WHERE follower_id = :following_user) AS following_count,
            EXISTS(SELECT 1 FROM follows WHERE follower_id = :viewer_id AND following_id = :profile_id) AS is_following"
    );
    $countsQuery->execute([
        'posts_user' => $profileId,
        'posts_viewer' => $userId,
        'followers_user' => $profileId,
        'following_user' => $profileId,
        'viewer_id' => $userId,
        'profile_id' => $profileId,
    ]);
    $counts = $countsQuery->fetch();

    $profilePostsQuery = $pdo->prepare(
        "SELECT p.post_id, p.caption,
                (SELECT media_type FROM post_media pm WHERE pm.post_id = p.post_id ORDER BY pm.media_order, pm.media_id LIMIT 1) AS media_type,
                (SELECT media_url FROM post_media pm WHERE pm.post_id = p.post_id ORDER BY pm.media_order, pm.media_id LIMIT 1) AS media_url
         FROM posts p
         WHERE p.user_id = :profile_user
           AND (p.visibility = 'public' OR p.user_id = :viewer_user)
         ORDER BY p.created_at DESC, p.post_id DESC
         LIMIT 60"
    );
    $profilePostsQuery->execute(['profile_user' => $profileId, 'viewer_user' => $userId]);
    $profilePosts = $profilePostsQuery->fetchAll();
} catch (PDOException $exception) {
    error_log('PoSTinGO profile query failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('The profile could not be loaded. Please try again later.');
}

$pageTitle = (string) $profile['username'] . ' | PoSTinGO';
$activePage = $isOwnProfile ? 'profile' : '';
require __DIR__ . '/includes/header.php';
?>
<section class="profile-cover">
    <?= app_avatar((string) $profile['username'], $profile['profile_picture'] ?? null, 'avatar avatar-lg') ?>
    <div class="profile-details">
        <div class="d-flex align-items-center gap-3 flex-wrap">
            <h1><?= app_escape($profile['username']) ?></h1>
            <?php if ($isOwnProfile): ?>
                <a class="btn btn-sm btn-outline-secondary" href="edit_profile.php">Edit profile</a>
            <?php else: ?>
                <button class="btn btn-sm btn-outline-primary follow-button<?= (int) $counts['is_following'] === 1 ? ' is-following' : '' ?>"
                        type="button" data-follow-user="<?= $profileId ?>"
                        data-following="<?= (int) $counts['is_following'] === 1 ? 'true' : 'false' ?>"
                        aria-pressed="<?= (int) $counts['is_following'] === 1 ? 'true' : 'false' ?>">
                    <?= (int) $counts['is_following'] === 1 ? 'Following' : 'Follow' ?>
                </button>
            <?php endif; ?>
        </div>
        <p><?= app_escape($profile['full_name'] ?? '') ?></p>
        <?php if ((string) ($profile['bio'] ?? '') !== ''): ?>
            <p><?= nl2br(app_escape((string) $profile['bio'])) ?></p>
        <?php endif; ?>
        <?php $website = app_safe_media_url($profile['website'] ?? null); ?>
        <?php if ($website !== null): ?>
            <p><a href="<?= app_escape($website) ?>" target="_blank" rel="noopener noreferrer"><?= app_escape($profile['website']) ?></a></p>
        <?php endif; ?>
        <div class="profile-stats">
            <span><strong><?= (int) $counts['post_count'] ?></strong> posts</span>
            <span><strong data-follower-count="<?= $profileId ?>"><?= (int) $counts['follower_count'] ?></strong> followers</span>
            <span><strong><?= (int) $counts['following_count'] ?></strong> following</span>
        </div>
    </div>
</section>
<h2 class="profile-posts-heading">Posts</h2>
<?php if ($profilePosts === []): ?>
    <section class="empty-state">
        <h2>No posts to show</h2>
        <p><?= $isOwnProfile ? 'Your shared posts will appear here.' : 'This profile has not shared any public posts yet.' ?></p>
    </section>
<?php else: ?>
    <div class="profile-grid">
        <?php foreach ($profilePosts as $post): ?>
            <?php $mediaUrl = app_safe_media_url($post['media_url'] === null ? null : (string) $post['media_url']); ?>
            <?php if ($mediaUrl !== null): ?>
                <a href="index.php#post-<?= (int) $post['post_id'] ?>" aria-label="Open post">
                    <?php if ($post['media_type'] === 'video'): ?>
                        <video muted preload="metadata"><source src="<?= app_escape($mediaUrl) ?>"></video>
                    <?php else: ?>
                        <img src="<?= app_escape($mediaUrl) ?>" alt="" loading="lazy">
                    <?php endif; ?>
                </a>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
