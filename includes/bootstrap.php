<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    $secureCookie = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    if (!session_start([
        'use_strict_mode' => 1,
        'use_only_cookies' => 1,
        'cookie_httponly' => 1,
        'cookie_secure' => $secureCookie,
        'cookie_samesite' => 'Lax',
    ])) {
        error_log('PoSTinGO session could not be started.');
        http_response_code(500);
        exit('The request could not be completed. Please try again later.');
    }
}

if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function app_escape(string|int|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function app_verify_csrf(mixed $token): bool
{
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && is_string($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function app_json_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $json = json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE);
    if ($json === false) {
        error_log('PoSTinGO could not encode an API response.');
        echo '{"error":"Request could not be completed."}';
        exit;
    }
    echo $json;
    exit;
}

function app_safe_media_url(?string $url): ?string
{
    if ($url === null || $url === '') {
        return null;
    }

    if (
        preg_match('#\Auploads/[A-Za-z0-9._/-]+\z#', $url) === 1
        && !str_contains($url, '../')
        && !str_contains($url, '/..')
    ) {
        return $url;
    }

    $parts = parse_url($url);
    if (
        is_array($parts)
        && isset($parts['scheme'], $parts['host'])
        && filter_var($url, FILTER_VALIDATE_URL) !== false
        && in_array(strtolower($parts['scheme']), ['http', 'https'], true)
    ) {
        return $url;
    }

    return null;
}

function app_avatar(string $username, ?string $picture, string $class = 'avatar'): string
{
    $safePicture = app_safe_media_url($picture);
    $initial = mb_substr($username !== '' ? $username : '?', 0, 1, 'UTF-8');
    $markup = '<span class="' . app_escape($class) . '" aria-hidden="true">';

    if ($safePicture !== null) {
        $markup .= '<img src="' . app_escape($safePicture) . '" alt="" loading="lazy">';
    } else {
        $markup .= '<span>' . app_escape(mb_strtoupper($initial, 'UTF-8')) . '</span>';
    }

    return $markup . '</span>';
}

function app_time_ago(string $timestamp): string
{
    $time = strtotime($timestamp);
    if ($time === false) {
        return 'Recently';
    }

    $seconds = max(0, time() - $time);
    if ($seconds < 60) {
        return 'Just now';
    }
    if ($seconds < 3600) {
        return (string) floor($seconds / 60) . 'm';
    }
    if ($seconds < 86400) {
        return (string) floor($seconds / 3600) . 'h';
    }
    if ($seconds < 604800) {
        return (string) floor($seconds / 86400) . 'd';
    }

    return date('M j, Y', $time);
}
