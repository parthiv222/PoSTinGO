<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$errors = [];
$successMessage = '';
$formValues = [
    'full_name' => '',
    'username' => '',
    'email' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $readPostString = static function (string $key): string {
        $value = $_POST[$key] ?? '';
        return is_string($value) ? $value : '';
    };

    $fullName = trim($readPostString('full_name'));
    $username = trim($readPostString('username'));
    $email = trim($readPostString('email'));
    $password = $readPostString('password');
    $confirmPassword = $readPostString('confirm_password');

    $formValues = [
        'full_name' => $fullName,
        'username' => $username,
        'email' => $email,
    ];

    if (!app_verify_csrf($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        $errors[] = 'Your session expired. Refresh the page and try again.';
    }

    if ($fullName === '') {
        $errors[] = 'Please enter your full name.';
    } elseif (mb_strlen($fullName, 'UTF-8') > 100) {
        $errors[] = 'Full name must be 100 characters or fewer.';
    }

    if ($username === '') {
        $errors[] = 'Please choose a username.';
    } elseif (preg_match('/\A[A-Za-z0-9._]{3,50}\z/', $username) !== 1) {
        $errors[] = 'Username must be 3-50 characters and use only letters, numbers, dots, or underscores.';
    }

    if ($email === '' || strlen($email) > 255 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $errors[] = 'Please enter a valid email address (maximum 255 characters).';
    }

    if (mb_strlen($password, 'UTF-8') < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    } elseif (strlen($password) > 72) {
        $errors[] = 'Password must be no more than 72 bytes.';
    }

    if ($confirmPassword === '') {
        $errors[] = 'Please confirm your password.';
    } elseif ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match.';
    }

    if ($errors === []) {
        try {
            require __DIR__ . '/config/database.php';
        } catch (RuntimeException $exception) {
            $errors[] = 'Registration is temporarily unavailable. Please try again later.';
        }
    }

    if ($errors === []) {
        try {
            $pdo->beginTransaction();

            $emailCheck = $pdo->prepare(
                'SELECT user_id FROM users WHERE email = :email LIMIT 1'
            );
            $emailCheck->execute(['email' => $email]);
            if ($emailCheck->fetchColumn() !== false) {
                $errors[] = 'That email address is already registered.';
            }

            $usernameCheck = $pdo->prepare(
                'SELECT profile_id FROM profiles WHERE username = :username LIMIT 1'
            );
            $usernameCheck->execute(['username' => $username]);
            if ($usernameCheck->fetchColumn() !== false) {
                $errors[] = 'That username is already taken.';
            }

            if ($errors !== []) {
                $pdo->rollBack();
            } else {
                $insertUser = $pdo->prepare(
                    'INSERT INTO users (email, password) VALUES (:email, :password)'
                );
                $insertUser->execute([
                    'email' => $email,
                    'password' => password_hash($password, PASSWORD_DEFAULT),
                ]);

                $userId = (int) $pdo->lastInsertId();
                $insertProfile = $pdo->prepare(
                    'INSERT INTO profiles (user_id, username, full_name)
                     VALUES (:user_id, :username, :full_name)'
                );
                $insertProfile->execute([
                    'user_id' => $userId,
                    'username' => $username,
                    'full_name' => $fullName,
                ]);

                $pdo->commit();
                $successMessage = 'Your account has been created. You can now log in.';
                $formValues = [
                    'full_name' => '',
                    'username' => '',
                    'email' => '',
                ];
            }
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $driverErrorCode = (int) ($exception->errorInfo[1] ?? 0);
            if ($driverErrorCode === 1062) {
                $errors[] = 'That username or email address is already registered.';
            } else {
                error_log('PoSTinGO registration failed: ' . $exception->getMessage());
                $errors[] = 'Registration could not be completed. Please try again later.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign up | PoSTinGO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/auth.css" rel="stylesheet">
</head>
<body>
    <main class="auth-page">
        <section class="auth-card" aria-labelledby="register-title">
            <a class="brand" href="index.php" aria-label="PoSTinGO home">
                <span class="brand-mark" aria-hidden="true">P</span>
                <span class="brand-name">PoSTinGO</span>
            </a>

            <div class="auth-heading">
                <p class="auth-eyebrow">JOIN THE COMMUNITY</p>
                <h1 id="register-title">Create your account</h1>
                <p class="auth-subtitle">Share your moments with the world.</p>
            </div>

            <?php if ($successMessage !== ''): ?>
                <div class="alert alert-success" role="status">
                    <?= htmlspecialchars($successMessage, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <?php if ($errors !== []): ?>
                <div class="alert alert-danger" role="alert">
                    <p class="mb-2">Please check the following:</p>
                    <ul class="mb-0">
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= app_escape($_SESSION['csrf_token']) ?>">
                <div class="mb-3">
                    <label class="form-label" for="full-name">Full Name</label>
                    <input class="form-control" type="text" id="full-name" name="full_name"
                           placeholder="Your full name" autocomplete="name" maxlength="100"
                           value="<?= htmlspecialchars($formValues['full_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                           required>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="username">Username</label>
                    <input class="form-control" type="text" id="username" name="username"
                           placeholder="Choose a username" autocomplete="username" minlength="3"
                           maxlength="50" pattern="[A-Za-z0-9._]{3,50}"
                           value="<?= htmlspecialchars($formValues['username'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                           required>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <input class="form-control" type="email" id="email" name="email"
                           placeholder="you@example.com" autocomplete="email" maxlength="255"
                           value="<?= htmlspecialchars($formValues['email'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                           required>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="password">Password</label>
                    <input class="form-control" type="password" id="password" name="password"
                           placeholder="Create a password" autocomplete="new-password"
                           minlength="8" required>
                </div>

                <div class="mb-4">
                    <label class="form-label" for="confirm-password">Confirm Password</label>
                    <input class="form-control" type="password" id="confirm-password"
                           name="confirm_password" placeholder="Enter your password again"
                           autocomplete="new-password" required>
                </div>

                <button class="btn auth-button w-100" type="submit">Create Account</button>
            </form>

            <p class="auth-switch">
                Already have an account? <a href="login.php">Log in</a>
            </p>
        </section>
    </main>
</body>
</html>
