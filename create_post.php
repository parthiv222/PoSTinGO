<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/page_auth.php';

$pageTitle = 'Create post | PoSTinGO';
$activePage = 'create';
$errors = [];
$caption = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $captionValue = $_POST['caption'] ?? '';
    $caption = is_string($captionValue) ? trim($captionValue) : '';

    if (!app_verify_csrf($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        $errors[] = 'Your session expired. Refresh the page and try again.';
    } elseif (mb_strlen($caption, 'UTF-8') > 2200) {
        $errors[] = 'Caption must be 2200 characters or fewer.';
    }

    $file = $_FILES['media'] ?? null;
    if (!is_array($file) || !isset($file['error'], $file['tmp_name'], $file['name'], $file['size'])) {
        $errors[] = 'Choose an image or video to upload.';
    } elseif (
        !is_numeric($file['error'])
        || !is_string($file['tmp_name'])
        || !is_string($file['name'])
        || !is_numeric($file['size'])
    ) {
        $errors[] = 'The uploaded file could not be verified.';
    } elseif ((int) $file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = match ((int) $file['error']) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The selected file is too large.',
            UPLOAD_ERR_NO_FILE => 'Choose an image or video to upload.',
            default => 'The upload could not be completed. Please try again.',
        };
    } elseif ((int) $file['size'] < 1 || (int) $file['size'] > 25 * 1024 * 1024) {
        $errors[] = 'Media must be no larger than 25 MB.';
    } elseif (!is_uploaded_file((string) $file['tmp_name'])) {
        $errors[] = 'The uploaded file could not be verified.';
    }

    $extension = '';
    $mediaType = '';
    if ($errors === [] && is_array($file)) {
        $extension = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        $allowedTypes = [
            'jpg' => ['image/jpeg', 'image'],
            'jpeg' => ['image/jpeg', 'image'],
            'png' => ['image/png', 'image'],
            'gif' => ['image/gif', 'image'],
            'webp' => ['image/webp', 'image'],
            'mp4' => ['video/mp4', 'video'],
            'webm' => ['video/webm', 'video'],
        ];

        if (!isset($allowedTypes[$extension])) {
            $errors[] = 'Use a JPG, PNG, GIF, WEBP, MP4, or WEBM file.';
        } else {
            $fileInfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($fileInfo === false) {
                error_log('PoSTinGO upload validation failed: fileinfo is unavailable.');
                $errors[] = 'Uploads are temporarily unavailable.';
            } else {
                $detectedMime = finfo_file($fileInfo, (string) $file['tmp_name']);
                finfo_close($fileInfo);
                if (!is_string($detectedMime) || $detectedMime !== $allowedTypes[$extension][0]) {
                    $errors[] = 'The file contents do not match an allowed media type.';
                } else {
                    $mediaType = $allowedTypes[$extension][1];
                }
            }
        }
    }

    if ($errors === [] && is_array($file)) {
        $uploadDirectory = __DIR__ . '/uploads/posts';
        if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
            error_log('PoSTinGO upload directory could not be created.');
            $errors[] = 'Uploads are temporarily unavailable.';
        } else {
            $storedName = bin2hex(random_bytes(16)) . '.' . $extension;
            $destination = $uploadDirectory . '/' . $storedName;
            $mediaUrl = 'uploads/posts/' . $storedName;

            if (!move_uploaded_file((string) $file['tmp_name'], $destination)) {
                $errors[] = 'The media file could not be saved. Please try again.';
            } else {
                try {
                    $pdo->beginTransaction();
                    $insertPost = $pdo->prepare(
                        'INSERT INTO posts (user_id, caption) VALUES (:user_id, :caption)'
                    );
                    $insertPost->execute([
                        'user_id' => $userId,
                        'caption' => $caption === '' ? null : $caption,
                    ]);
                    $postId = (int) $pdo->lastInsertId();

                    $insertMedia = $pdo->prepare(
                        'INSERT INTO post_media (post_id, media_type, media_url)
                         VALUES (:post_id, :media_type, :media_url)'
                    );
                    $insertMedia->execute([
                        'post_id' => $postId,
                        'media_type' => $mediaType,
                        'media_url' => $mediaUrl,
                    ]);
                    $pdo->commit();
                    $_SESSION['flash_success'] = 'Your post has been shared.';
                    header('Location: index.php');
                    exit;
                } catch (PDOException $exception) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    if (is_file($destination)) {
                        unlink($destination);
                    }
                    error_log('PoSTinGO post creation failed: ' . $exception->getMessage());
                    $errors[] = 'Your post could not be saved. Please try again later.';
                }
            }
        }
    }
}

require __DIR__ . '/includes/header.php';
?>
<div class="page-heading">
    <div>
        <p class="eyebrow">SHARE A MOMENT</p>
        <h1>Create a post</h1>
    </div>
</div>
<section class="content-card form-card">
    <?php if ($errors !== []): ?>
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                    <li><?= app_escape($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= app_escape($csrfToken) ?>">
        <div class="mb-3">
            <label class="form-label" for="media">Photo or video</label>
            <input class="form-control" type="file" id="media" name="media"
                   accept="image/jpeg,image/png,image/gif,image/webp,video/mp4,video/webm" required>
            <div class="form-help mt-2">JPG, PNG, GIF, WEBP, MP4, or WEBM. Maximum 25 MB.</div>
        </div>
        <div class="mb-4">
            <label class="form-label" for="caption">Caption</label>
            <textarea class="form-control" id="caption" name="caption" rows="4" maxlength="2200"
                      placeholder="Write a caption..."><?= app_escape($caption) ?></textarea>
        </div>
        <button class="btn btn-primary app-primary-button" type="submit">Share post</button>
    </form>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
