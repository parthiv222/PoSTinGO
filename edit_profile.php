<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/page_auth.php';

$pageTitle = 'Edit profile | PoSTinGO';
$activePage = 'profile';
$errors = [];
$fullName = (string) ($currentUser['full_name'] ?? '');
$bio = (string) ($currentUser['bio'] ?? '');
$website = (string) ($currentUser['website'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullNameValue = $_POST['full_name'] ?? '';
    $bioValue = $_POST['bio'] ?? '';
    $websiteValue = $_POST['website'] ?? '';

    if (!app_verify_csrf($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        $errors[] = 'Your session expired. Refresh the page and try again.';
    } elseif (!is_string($fullNameValue) || !is_string($bioValue) || !is_string($websiteValue)) {
        $errors[] = 'Profile fields must contain text values.';
    } else {
        $fullName = trim($fullNameValue);
        $bio = trim($bioValue);
        $website = trim($websiteValue);
    }

    if ($errors === [] && mb_strlen($fullName, 'UTF-8') > 100) {
        $errors[] = 'Full name must be 100 characters or fewer.';
    } elseif ($errors === [] && mb_strlen($bio, 'UTF-8') > 500) {
        $errors[] = 'Bio must be 500 characters or fewer.';
    } elseif ($errors === [] && strlen($website) > 255) {
        $errors[] = 'Website must be 255 characters or fewer.';
    } elseif ($errors === [] && $website !== '' && (
        filter_var($website, FILTER_VALIDATE_URL) === false
        || !in_array(strtolower((string) parse_url($website, PHP_URL_SCHEME)), ['http', 'https'], true)
    )) {
        $errors[] = 'Enter a valid website URL beginning with http:// or https://.';
    }

    if ($errors === []) {
        try {
            $updateProfile = $pdo->prepare(
                'UPDATE profiles
                 SET full_name = :full_name, bio = :bio, website = :website
                 WHERE user_id = :user_id'
            );
            $updateProfile->execute([
                'full_name' => $fullName === '' ? null : $fullName,
                'bio' => $bio === '' ? null : $bio,
                'website' => $website === '' ? null : $website,
                'user_id' => $userId,
            ]);
            $_SESSION['flash_success'] = 'Your profile has been updated.';
            header('Location: profile.php');
            exit;
        } catch (PDOException $exception) {
            error_log('PoSTinGO profile update failed: ' . $exception->getMessage());
            $errors[] = 'Your profile could not be updated. Please try again.';
        }
    }
}

require __DIR__ . '/includes/header.php';
?>
<div class="page-heading">
    <div>
        <p class="eyebrow">YOUR ACCOUNT</p>
        <h1>Edit profile</h1>
    </div>
</div>
<section class="content-card">
    <?php if ($errors !== []): ?>
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
                <?php foreach ($errors as $error): ?><li><?= app_escape($error) ?></li><?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= app_escape($csrfToken) ?>">
        <div class="mb-3">
            <label class="form-label" for="full-name">Full name</label>
            <input class="form-control" id="full-name" name="full_name" maxlength="100" value="<?= app_escape($fullName) ?>">
        </div>
        <div class="mb-3">
            <label class="form-label" for="bio">Bio</label>
            <textarea class="form-control" id="bio" name="bio" rows="4" maxlength="500"><?= app_escape($bio) ?></textarea>
        </div>
        <div class="mb-4">
            <label class="form-label" for="website">Website</label>
            <input class="form-control" type="url" id="website" name="website" maxlength="255"
                   placeholder="https://example.com" value="<?= app_escape($website) ?>">
        </div>
        <button class="btn btn-primary app-primary-button" type="submit">Save changes</button>
        <a class="btn btn-outline-secondary ms-2" href="profile.php">Cancel</a>
    </form>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
