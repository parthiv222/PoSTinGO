<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/api_auth.php';

$action = $_POST['action'] ?? null;
$postId = filter_var($_POST['post_id'] ?? null, FILTER_VALIDATE_INT);
if (!is_string($action) || !in_array($action, ['like', 'save', 'comment'], true) || $postId === false || $postId === null || $postId < 1) {
    app_json_response(['error' => 'Invalid post action.'], 400);
}

try {
    $postQuery = $pdo->prepare(
        "SELECT user_id FROM posts
         WHERE post_id = :post_id
           AND (visibility = 'public' OR user_id = :viewer_id)
         LIMIT 1"
    );
    $postQuery->execute(['post_id' => $postId, 'viewer_id' => $userId]);
    $post = $postQuery->fetch();
    if ($post === false) {
        app_json_response(['error' => 'This post is no longer available.'], 404);
    }

    $postOwnerId = (int) $post['user_id'];

    if ($action === 'comment') {
        $commentText = $_POST['comment'] ?? null;
        if (!is_string($commentText)) {
            app_json_response(['error' => 'Enter a comment before posting.'], 422);
        }
        $commentText = trim($commentText);
        if ($commentText === '' || mb_strlen($commentText, 'UTF-8') > 2000) {
            app_json_response(['error' => 'Comments must contain 1-2000 characters.'], 422);
        }

        $pdo->beginTransaction();
        $insertComment = $pdo->prepare(
            'INSERT INTO post_comments (post_id, user_id, comment_text)
             VALUES (:post_id, :user_id, :comment_text)'
        );
        $insertComment->execute([
            'post_id' => $postId,
            'user_id' => $userId,
            'comment_text' => $commentText,
        ]);
        $commentId = (int) $pdo->lastInsertId();

        if ($postOwnerId !== $userId) {
            $notification = $pdo->prepare(
                "INSERT INTO notifications (recipient_id, sender_id, notification_type, post_id)
                 VALUES (:recipient_id, :sender_id, 'comment', :post_id)"
            );
            $notification->execute([
                'recipient_id' => $postOwnerId,
                'sender_id' => $userId,
                'post_id' => $postId,
            ]);
        }

        $commentQuery = $pdo->prepare(
            'SELECT c.comment_id, c.comment_text, c.created_at,
                    p.username, p.profile_picture
             FROM post_comments c
             JOIN profiles p ON p.user_id = c.user_id
             WHERE c.comment_id = :comment_id'
        );
        $commentQuery->execute(['comment_id' => $commentId]);
        $comment = $commentQuery->fetch();
        if ($comment === false) {
            throw new RuntimeException('Inserted comment could not be read.');
        }
        $pdo->commit();
        app_json_response([
            'success' => true,
            'comment' => [
                'id' => (int) $comment['comment_id'],
                'username' => (string) $comment['username'],
                'text' => (string) $comment['comment_text'],
                'created_at' => app_time_ago((string) $comment['created_at']),
                'created_at_raw' => (string) $comment['created_at'],
                'profile_picture' => app_safe_media_url($comment['profile_picture'] ?? null),
            ],
        ], 201);
    }

    $table = $action === 'like' ? 'post_likes' : 'saved_posts';
    $idColumn = $action === 'like' ? 'like_id' : 'saved_id';
    $existsQuery = $pdo->prepare(
        "SELECT $idColumn FROM $table WHERE post_id = :post_id AND user_id = :user_id LIMIT 1"
    );
    $existsQuery->execute(['post_id' => $postId, 'user_id' => $userId]);
    $existingId = $existsQuery->fetchColumn();

    $pdo->beginTransaction();
    if ($existingId !== false) {
        $deleteQuery = $pdo->prepare(
            "DELETE FROM $table WHERE post_id = :post_id AND user_id = :user_id"
        );
        $deleteQuery->execute(['post_id' => $postId, 'user_id' => $userId]);
        $active = false;
    } else {
        $insertQuery = $pdo->prepare(
            "INSERT INTO $table (post_id, user_id) VALUES (:post_id, :user_id)"
        );
        $insertQuery->execute(['post_id' => $postId, 'user_id' => $userId]);
        $active = true;

        if ($action === 'like' && $postOwnerId !== $userId) {
            $notification = $pdo->prepare(
                "INSERT INTO notifications (recipient_id, sender_id, notification_type, post_id)
                 VALUES (:recipient_id, :sender_id, 'like', :post_id)"
            );
            $notification->execute([
                'recipient_id' => $postOwnerId,
                'sender_id' => $userId,
                'post_id' => $postId,
            ]);
        }
    }
    $pdo->commit();

    if ($action === 'like') {
        $countQuery = $pdo->prepare('SELECT COUNT(*) FROM post_likes WHERE post_id = :post_id');
        $countQuery->execute(['post_id' => $postId]);
        $response = ['success' => true, 'active' => $active, 'count' => (int) $countQuery->fetchColumn()];
    } else {
        $response = ['success' => true, 'active' => $active];
    }

    app_json_response($response);
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
        app_json_response(['error' => 'This action was already recorded. Refresh and try again.'], 409);
    }

    error_log('PoSTinGO post action failed: ' . $exception->getMessage());
    app_json_response(['error' => 'The action could not be completed. Please try again.'], 500);
} catch (RuntimeException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('PoSTinGO post action failed: ' . $exception->getMessage());
    app_json_response(['error' => 'The action could not be completed. Please try again.'], 500);
}
