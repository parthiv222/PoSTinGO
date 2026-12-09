        </div>
    </main>
</div>
<nav class="mobile-nav" aria-label="Mobile navigation">
    <a class="<?= $activePage === 'home' ? 'active' : '' ?>" href="index.php" aria-label="Home"><i class="bi bi-house-door"></i></a>
    <a class="<?= $activePage === 'search' ? 'active' : '' ?>" href="search.php" aria-label="Search"><i class="bi bi-search"></i></a>
    <a class="<?= $activePage === 'create' ? 'active' : '' ?>" href="create_post.php" aria-label="Create post"><i class="bi bi-plus-square"></i></a>
    <a class="<?= $activePage === 'notifications' ? 'active' : '' ?>" href="notifications.php" aria-label="Notifications"><i class="bi bi-bell"></i></a>
    <a class="<?= $activePage === 'profile' ? 'active' : '' ?>" href="profile.php" aria-label="Profile"><i class="bi bi-person-circle"></i></a>
    <details class="mobile-more">
        <summary aria-label="More navigation"><i class="bi bi-three-dots"></i></summary>
        <div class="mobile-more-menu">
            <a href="explore.php"><i class="bi bi-compass"></i> Explore</a>
            <a href="reels.php"><i class="bi bi-play-btn"></i> Reels</a>
            <a href="messages.php"><i class="bi bi-chat-dots"></i> Messages</a>
            <form method="post" action="logout.php">
                <input type="hidden" name="csrf_token" value="<?= app_escape($csrfToken) ?>">
                <button type="submit"><i class="bi bi-box-arrow-right"></i> Log out</button>
            </form>
        </div>
    </details>
</nav>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/app.js" defer></script>
<?php if (!empty($pageScript)): ?>
    <script src="<?= app_escape($pageScript) ?>" defer></script>
<?php endif; ?>
</body>
</html>
