<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/page_auth.php';

$pageTitle = 'Messages | PoSTinGO';
$activePage = 'messages';
require __DIR__ . '/includes/header.php';
?>
<div class="page-heading">
    <div>
        <p class="eyebrow">PRIVATE CONVERSATIONS</p>
        <h1>Messages</h1>
    </div>
</div>
<section class="empty-state">
    <span class="empty-state-icon"><i class="bi bi-chat-dots" aria-hidden="true"></i></span>
    <h2>Messaging is not available yet</h2>
    <p>The existing database has no messages table. No conversations have been fabricated or stored.</p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
