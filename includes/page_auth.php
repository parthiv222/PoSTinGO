<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

if (!isset($_SESSION['user_id']) || !is_numeric($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];

try {
    require_once __DIR__ . '/../config/database.php';
    $currentUserQuery = $pdo->prepare(
        'SELECT u.user_id, u.email, u.account_status, p.username, p.full_name,
                p.profile_picture, p.bio, p.website
         FROM users u
         LEFT JOIN profiles p ON p.user_id = u.user_id
         WHERE u.user_id = :user_id
         LIMIT 1'
    );
    $currentUserQuery->execute(['user_id' => $userId]);
    $currentUser = $currentUserQuery->fetch();

    if ($currentUser === false || $currentUser['account_status'] !== 'active') {
        $_SESSION = [];
        session_destroy();
        header('Location: login.php');
        exit;
    }

    $unreadCountQuery = $pdo->prepare(
        'SELECT COUNT(*) FROM notifications
         WHERE recipient_id = :user_id AND is_read = 0'
    );
    $unreadCountQuery->execute(['user_id' => $userId]);
    $unreadNotificationCount = (int) $unreadCountQuery->fetchColumn();
} catch (PDOException | RuntimeException $exception) {
    error_log('PoSTinGO page initialization failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('The page could not be loaded. Please try again later.');
}

$csrfToken = $_SESSION['csrf_token'];
