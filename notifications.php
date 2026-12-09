<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/page_auth.php';

$pageTitle = 'Notifications | PoSTinGO';
$activePage = 'notifications';
try {
    $notificationQuery = $pdo->prepare(
        'SELECT n.notification_id, n.notification_type, n.post_id, n.reel_id,
                n.is_read, n.created_at, p.username, p.profile_picture
         FROM notifications n
         LEFT JOIN profiles p ON p.user_id = n.sender_id
         WHERE n.recipient_id = :recipient_id
         ORDER BY n.created_at DESC, n.notification_id DESC
         LIMIT 50'
    );
    $notificationQuery->execute(['recipient_id' => $userId]);
    $notifications = $notificationQuery->fetchAll();
} catch (PDOException $exception) {
    error_log('PoSTinGO notifications query failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('Notifications could not be loaded. Please try again later.');
}

require __DIR__ . '/includes/header.php';
?>
<div class="page-heading">
    <div>
        <p class="eyebrow">WHAT'S HAPPENING</p>
        <h1>Notifications</h1>
    </div>
    <?php if ($unreadNotificationCount > 0): ?>
        <button class="btn btn-sm btn-outline-secondary" type="button" data-mark-all-read>Mark all read</button>
    <?php endif; ?>
</div>
<?php if ($notifications === []): ?>
    <section class="empty-state">
        <span class="empty-state-icon"><i class="bi bi-bell" aria-hidden="true"></i></span>
        <h2>You're all caught up</h2>
        <p>New likes, comments, and follows will appear here.</p>
    </section>
<?php else: ?>
    <div class="notification-list">
        <?php foreach ($notifications as $notification): ?>
            <?php
            $sender = (string) ($notification['username'] ?? 'PoSTinGO member');
            $type = (string) $notification['notification_type'];
            $message = match ($type) {
                'like' => 'liked your post.',
                'comment' => 'commented on your post.',
                'follow' => 'started following you.',
                default => 'interacted with you.',
            };
            $destination = $type === 'follow' && $notification['username'] !== null
                ? 'profile.php?username=' . rawurlencode($sender)
                : 'index.php#post-' . (int) ($notification['post_id'] ?? 0);
            ?>
            <article class="notification-card<?= (int) $notification['is_read'] === 0 ? ' is-unread' : '' ?>">
                <?= app_avatar($sender, $notification['profile_picture'] ?? null) ?>
                <p><a href="<?= app_escape($destination) ?>"><strong><?= app_escape($sender) ?></strong> <?= app_escape($message) ?></a></p>
                <time title="<?= app_escape($notification['created_at']) ?>"><?= app_escape(app_time_ago((string) $notification['created_at'])) ?></time>
                <?php if ((int) $notification['is_read'] === 0): ?>
                    <button class="text-button" type="button"
                            data-notification-read="<?= (int) $notification['notification_id'] ?>">Mark read</button>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
