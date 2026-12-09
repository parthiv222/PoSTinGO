<?php
$activePage = $activePage ?? '';
$navItems = [
    ['key' => 'home', 'label' => 'Home', 'href' => 'index.php', 'icon' => 'house-door'],
    ['key' => 'search', 'label' => 'Search', 'href' => 'search.php', 'icon' => 'search'],
    ['key' => 'explore', 'label' => 'Explore', 'href' => 'explore.php', 'icon' => 'compass'],
    ['key' => 'reels', 'label' => 'Reels', 'href' => 'reels.php', 'icon' => 'play-btn'],
    ['key' => 'notifications', 'label' => 'Notifications', 'href' => 'notifications.php', 'icon' => 'bell'],
    ['key' => 'messages', 'label' => 'Messages', 'href' => 'messages.php', 'icon' => 'chat-dots'],
    ['key' => 'profile', 'label' => 'Profile', 'href' => 'profile.php', 'icon' => 'person-circle'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= app_escape($csrfToken) ?>">
    <title><?= app_escape($pageTitle ?? 'PoSTinGO') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/app.css" rel="stylesheet">
</head>
<body>
<div class="app-shell">
    <aside class="app-sidebar">
        <a class="brand app-brand" href="index.php">
            <span class="brand-mark" aria-hidden="true">P</span>
            <span class="brand-name">PoSTinGO</span>
        </a>
        <nav class="primary-nav" aria-label="Main navigation">
            <?php foreach ($navItems as $item): ?>
                <a class="nav-item<?= $activePage === $item['key'] ? ' active' : '' ?>"
                   href="<?= app_escape($item['href']) ?>"
                   <?= $activePage === $item['key'] ? 'aria-current="page"' : '' ?>>
                    <i class="bi bi-<?= app_escape($item['icon']) ?>" aria-hidden="true"></i>
                    <span><?= app_escape($item['label']) ?></span>
                    <?php if ($item['key'] === 'notifications' && $unreadNotificationCount > 0): ?>
                        <span class="nav-count"><?= $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
            <a class="nav-item nav-create<?= $activePage === 'create' ? ' active' : '' ?>" href="create_post.php">
                <i class="bi bi-plus-square" aria-hidden="true"></i>
                <span>Create Post</span>
            </a>
            <form class="logout-form" method="post" action="logout.php">
                <input type="hidden" name="csrf_token" value="<?= app_escape($csrfToken) ?>">
                <button class="nav-item nav-logout" type="submit">
                    <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                    <span>Log out</span>
                </button>
            </form>
        </nav>
        <a class="sidebar-user" href="profile.php">
            <?= app_avatar((string) ($currentUser['username'] ?? ''), $currentUser['profile_picture'] ?? null) ?>
            <span class="sidebar-user-copy">
                <strong><?= app_escape($currentUser['username'] ?? 'Your profile') ?></strong>
                <small>View profile</small>
            </span>
        </a>
    </aside>
    <main class="main-content">
        <div class="page-wrap">
            <?php if (!empty($_SESSION['flash_success']) && is_string($_SESSION['flash_success'])): ?>
                <div class="alert alert-success" role="status"><?= app_escape($_SESSION['flash_success']) ?></div>
                <?php unset($_SESSION['flash_success']); ?>
            <?php endif; ?>
