<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/api_auth.php';

$action = $_POST['action'] ?? null;
try {
    if ($action === 'read_all') {
        $statement = $pdo->prepare(
            'UPDATE notifications SET is_read = 1
             WHERE recipient_id = :recipient_id AND is_read = 0'
        );
        $statement->execute(['recipient_id' => $userId]);
        app_json_response(['success' => true]);
    }

    $notificationId = filter_var($_POST['notification_id'] ?? null, FILTER_VALIDATE_INT);
    if ($action !== 'read' || $notificationId === false || $notificationId === null || $notificationId < 1) {
        app_json_response(['error' => 'Invalid notification action.'], 400);
    }

    $statement = $pdo->prepare(
        'UPDATE notifications SET is_read = 1
         WHERE notification_id = :notification_id AND recipient_id = :recipient_id'
    );
    $statement->execute([
        'notification_id' => $notificationId,
        'recipient_id' => $userId,
    ]);
    app_json_response(['success' => true]);
} catch (PDOException $exception) {
    error_log('PoSTinGO notification update failed: ' . $exception->getMessage());
    app_json_response(['error' => 'Notifications could not be updated.'], 500);
}
