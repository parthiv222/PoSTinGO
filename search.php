<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/page_auth.php';

$pageTitle = 'Search | PoSTinGO';
$activePage = 'search';
$searchTerm = $_GET['q'] ?? '';
$searchTerm = is_string($searchTerm) ? trim($searchTerm) : '';
$results = [];
$searchError = '';

if ($searchTerm !== '') {
    if (mb_strlen($searchTerm, 'UTF-8') > 50) {
        $searchError = 'Search must be 50 characters or fewer.';
    } else {
        $escapedTerm = strtr($searchTerm, ['=' => '==', '%' => '=%', '_' => '=_']);
        try {
            $searchQuery = $pdo->prepare(
                "SELECT p.user_id, p.username, p.full_name, p.profile_picture,
                        EXISTS(
                            SELECT 1 FROM follows f
                            WHERE f.follower_id = :viewer_follow AND f.following_id = p.user_id
                        ) AS is_following
                 FROM profiles p
                 JOIN users u ON u.user_id = p.user_id AND u.account_status = 'active'
                 WHERE p.username LIKE :query ESCAPE '='
                 ORDER BY p.username
                 LIMIT 50"
            );
            $searchQuery->execute([
                'viewer_follow' => $userId,
                'query' => '%' . $escapedTerm . '%',
            ]);
            $results = $searchQuery->fetchAll();
        } catch (PDOException $exception) {
            error_log('PoSTinGO user search failed: ' . $exception->getMessage());
            $searchError = 'Search is temporarily unavailable.';
        }
    }
}

require __DIR__ . '/includes/header.php';
?>
<div class="page-heading">
    <div>
        <p class="eyebrow">FIND YOUR PEOPLE</p>
        <h1>Search</h1>
    </div>
</div>
<form class="search-form" method="get" action="search.php">
    <label class="visually-hidden" for="search-query">Search usernames</label>
    <input class="form-control" id="search-query" type="search" name="q" maxlength="50"
           value="<?= app_escape($searchTerm) ?>" placeholder="Search by username">
    <button class="btn btn-primary app-primary-button" type="submit">Search</button>
</form>

<?php if ($searchError !== ''): ?>
    <div class="alert alert-danger" role="alert"><?= app_escape($searchError) ?></div>
<?php elseif ($searchTerm === ''): ?>
    <section class="empty-state">
        <span class="empty-state-icon"><i class="bi bi-search" aria-hidden="true"></i></span>
        <h2>Search PoSTinGO</h2>
        <p>Enter a username to find people in the community.</p>
    </section>
<?php elseif ($results === []): ?>
    <section class="empty-state">
        <h2>No profiles found</h2>
        <p>Try another username.</p>
    </section>
<?php else: ?>
    <div class="search-results">
        <?php foreach ($results as $result): ?>
            <div class="content-card suggestion-item">
                <a class="suggestion-user" href="profile.php?username=<?= rawurlencode((string) $result['username']) ?>">
                    <?= app_avatar((string) $result['username'], $result['profile_picture'] ?? null, 'avatar avatar-lg') ?>
                    <span>
                        <strong><?= app_escape($result['username']) ?></strong>
                        <small><?= app_escape($result['full_name'] ?? '') ?></small>
                    </span>
                </a>
                <?php if ((int) $result['user_id'] !== $userId): ?>
                    <button class="btn btn-sm btn-outline-primary follow-button<?= (int) $result['is_following'] === 1 ? ' is-following' : '' ?>"
                            type="button" data-follow-user="<?= (int) $result['user_id'] ?>"
                            data-following="<?= (int) $result['is_following'] === 1 ? 'true' : 'false' ?>"
                            aria-pressed="<?= (int) $result['is_following'] === 1 ? 'true' : 'false' ?>">
                        <?= (int) $result['is_following'] === 1 ? 'Following' : 'Follow' ?>
                    </button>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
