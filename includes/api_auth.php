<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (!isset($_SESSION['user_id']) || !is_numeric($_SESSION['user_id'])) {
    app_json_response(['error' => 'Please log in to continue.'], 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    app_json_response(['error' => 'Method not allowed.'], 405);
}

$csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? null);
if (!app_verify_csrf($csrfToken)) {
    app_json_response(['error' => 'Your session expired. Refresh the page and try again.'], 403);
}

$userId = (int) $_SESSION['user_id'];

try {
    require_once __DIR__ . '/../config/database.php';
    $accountQuery = $pdo->prepare(
        'SELECT account_status FROM users WHERE user_id = :user_id LIMIT 1'
    );
    $accountQuery->execute(['user_id' => $userId]);
    $accountStatus = $accountQuery->fetchColumn();
    if ($accountStatus !== 'active') {
        $_SESSION = [];
        session_destroy();
        app_json_response(['error' => 'Please log in to continue.'], 401);
    }
} catch (PDOException | RuntimeException $exception) {
    error_log('PoSTinGO API initialization failed: ' . $exception->getMessage());
    app_json_response(['error' => 'The request could not be completed. Please try again later.'], 500);
}
