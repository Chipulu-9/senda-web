<?php

declare(strict_types=1);

$user = currentUser();
$notifications = isLoggedIn() ? getDashboardNotifications(db()) : [];
?>
<header class="topbar">
    <form class="search-form" method="get" action="<?= e($searchAction ?? currentPage()) ?>">
        <span class="search-icon" aria-hidden="true"></span>
        <input
            type="search"
            name="q"
            placeholder="Search laptops, staff, serial numbers..."
            value="<?= e(getSearchTerm()) ?>"
        >
        <kbd>Ctrl + K</kbd>
    </form>

    <div class="topbar-actions">
        <div class="topbar-date">
            <span class="icon-calendar" aria-hidden="true"></span>
            <?= e(date('F j, Y')) ?>
        </div>

        <?php if ($notifications !== []): ?>
            <div class="notification-wrap">
                <button type="button" class="icon-btn notification-btn" aria-label="Notifications">
                    <span class="notification-dot"></span>
                </button>
                <div class="notification-panel">
                    <?php foreach (array_slice($notifications, 0, 5) as $note): ?>
                        <div class="notification-item notification-<?= e($note['type']) ?>">
                            <?= e($note['message']) ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php else: ?>
            <button type="button" class="icon-btn notification-btn" aria-label="No notifications"></button>
        <?php endif; ?>

        <?php if ($user): ?>
            <div class="user-profile">
                <div class="avatar"><?= e(strtoupper(substr($user['full_name'], 0, 2))) ?></div>
                <div>
                    <strong><?= e($user['full_name']) ?></strong>
                    <span><?= e(ucwords(str_replace('_', ' ', $user['role']))) ?></span>
                </div>
                <a href="logout.php" class="btn btn-secondary btn-sm">Logout</a>
            </div>
        <?php endif; ?>
    </div>
</header>
