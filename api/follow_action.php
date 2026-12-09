<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/api_auth.php';

$targetId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
if ($targetId === false || $targetId === null || $targetId < 1) {
    app_json_response(['error' => 'Select a valid profile.'], 400);
}
if ($targetId === $userId) {
    app_json_response(['error' => 'You cannot follow your own profile.'], 422);
}

try {
    $targetQuery = $pdo->prepare(
        "SELECT p.user_id FROM profiles p
         JOIN users u ON u.user_id = p.user_id AND u.account_status = 'active'
         WHERE p.user_id = :target_id
         LIMIT 1"
    );
    $targetQuery->execute(['target_id' => $targetId]);
    if ($targetQuery->fetchColumn() === false) {
        app_json_response(['error' => 'That profile is not available.'], 404);
    }

    $followQuery = $pdo->prepare(
        'SELECT follow_id FROM follows
         WHERE follower_id = :follower_id AND following_id = :following_id
         LIMIT 1'
    );
    $followQuery->execute(['follower_id' => $userId, 'following_id' => $targetId]);
    $followId = $followQuery->fetchColumn();

    $pdo->beginTransaction();
    if ($followId !== false) {
        $deleteFollow = $pdo->prepare(
            'DELETE FROM follows WHERE follower_id = :follower_id AND following_id = :following_id'
        );
        $deleteFollow->execute(['follower_id' => $userId, 'following_id' => $targetId]);
        $following = false;
    } else {
        $insertFollow = $pdo->prepare(
            'INSERT INTO follows (follower_id, following_id) VALUES (:follower_id, :following_id)'
        );
        $insertFollow->execute(['follower_id' => $userId, 'following_id' => $targetId]);
        $notification = $pdo->prepare(
            "INSERT INTO notifications (recipient_id, sender_id, notification_type)
             VALUES (:recipient_id, :sender_id, 'follow')"
        );
        $notification->execute(['recipient_id' => $targetId, 'sender_id' => $userId]);
        $following = true;
    }
    $pdo->commit();

    $countQuery = $pdo->prepare('SELECT COUNT(*) FROM follows WHERE following_id = :user_id');
    $countQuery->execute(['user_id' => $targetId]);
    app_json_response([
        'success' => true,
        'following' => $following,
        'followers' => (int) $countQuery->fetchColumn(),
    ]);
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
        app_json_response(['error' => 'You already follow this profile.'], 409);
    }
    error_log('PoSTinGO follow action failed: ' . $exception->getMessage());
    app_json_response(['error' => 'The follow action could not be completed.'], 500);
}
