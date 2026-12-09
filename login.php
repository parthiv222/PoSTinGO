<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$loginError = '';
$email = '';

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && !app_verify_csrf($_POST['csrf_token'] ?? null)
) {
    $loginError = 'Invalid email or password.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedEmail = $_POST['email'] ?? null;
    $password = $_POST['password'] ?? null;

    if (!is_string($postedEmail) || !is_string($password)) {
        $loginError = 'Invalid email or password.';
    } else {
        $email = trim($postedEmail);

        if (
            $email === ''
            || strlen($email) > 255
            || filter_var($email, FILTER_VALIDATE_EMAIL) === false
            || $password === ''
            || strlen($password) > 72
        ) {
            $loginError = 'Invalid email or password.';
        } else {
            try {
                require __DIR__ . '/config/database.php';
            } catch (RuntimeException $exception) {
                $loginError = 'Login is temporarily unavailable. Please try again later.';
            }

            if ($loginError === '') {
                try {
                    $statement = $pdo->prepare(
                        'SELECT user_id, password, account_status
                         FROM users
                         WHERE email = :email
                         LIMIT 1'
                    );
                    $statement->execute(['email' => $email]);
                    $user = $statement->fetch();
                } catch (PDOException $exception) {
                    error_log('PoSTinGO login query failed: ' . $exception->getMessage());
                    $loginError = 'Login is temporarily unavailable. Please try again later.';
                }
            }

            if ($loginError === '') {
                if (
                    $user === false
                    || $user['account_status'] !== 'active'
                    || !password_verify($password, $user['password'])
                ) {
                    $loginError = 'Invalid email or password.';
                } else {
                    $secureCookie = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
                    $sessionStarted = session_status() === PHP_SESSION_ACTIVE
                        || session_start([
                            'use_strict_mode' => 1,
                            'use_only_cookies' => 1,
                            'cookie_httponly' => 1,
                            'cookie_secure' => $secureCookie,
                            'cookie_samesite' => 'Lax',
                        ]);

                    if (!$sessionStarted) {
                        error_log('PoSTinGO login failed: unable to start session.');
                        $loginError = 'Login is temporarily unavailable. Please try again later.';
                    } elseif (!session_regenerate_id(true)) {
                        error_log('PoSTinGO login failed: unable to regenerate session ID.');
                        $loginError = 'Login is temporarily unavailable. Please try again later.';
                    } else {
                        $_SESSION = [];
                        $_SESSION['user_id'] = (int) $user['user_id'];
                        header('Location: index.php');
                        exit;
                    }
                }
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
    <title>Login | PoSTinGO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/auth.css" rel="stylesheet">
</head>
<body>
    <main class="auth-page">
        <section class="auth-card" aria-labelledby="login-title">
            <a class="brand" href="index.php" aria-label="PoSTinGO home">
                <span class="brand-mark" aria-hidden="true">P</span>
                <span class="brand-name">PoSTinGO</span>
            </a>

            <div class="auth-heading">
                <p class="auth-eyebrow">WELCOME BACK</p>
                <h1 id="login-title">Log in to your account</h1>
                <p class="auth-subtitle">Catch up with the moments that matter.</p>
            </div>

            <?php if ($loginError !== ''): ?>
                <div class="alert alert-danger" role="alert">
                    <?= htmlspecialchars($loginError, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= app_escape($_SESSION['csrf_token']) ?>">
                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <input class="form-control" type="email" id="email" name="email"
                           placeholder="you@example.com" autocomplete="email"
                           value="<?= htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                           required>
                </div>

                <div class="mb-4">
                    <label class="form-label" for="password">Password</label>
                    <input class="form-control" type="password" id="password" name="password"
                           placeholder="Enter your password" autocomplete="current-password" required>
                </div>

                <button class="btn auth-button w-100" type="submit">Login</button>
            </form>

            <p class="auth-switch">
                New to PoSTinGO? <a href="register.php">Create an account</a>
            </p>
        </section>
    </main>
</body>
</html>
