<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions/helpers.php';
require_once __DIR__ . '/functions/settings.php';
require_once __DIR__ . '/functions/calculations.php';
require_once __DIR__ . '/functions/auth.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function renderPage(string $title, string $subtitle, callable $content, array $options = []): void
{
    $pageTitle = $title;
    $pageSubtitle = $subtitle;
    $searchAction = $options['search_action'] ?? null;
    $hideHeading = !empty($options['hide_heading']);
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= e($title) ?> | Senda Inventory</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="assets/css/style.css">
    </head>
    <body>
        <div class="app-shell">
            <?php require __DIR__ . '/layout/sidebar.php'; ?>
            <div class="main-wrapper">
                <?php require __DIR__ . '/layout/header.php'; ?>
                <main class="main-content">
                    <?php if (!$hideHeading): ?>
                    <div class="page-heading">
                        <div>
                            <h1><?= e($pageTitle) ?></h1>
                            <p><?= e($pageSubtitle) ?></p>
                        </div>
                        <?php if (!empty($options['actions'])): ?>
                            <div class="page-actions"><?= $options['actions'] ?></div>
                        <?php endif; ?>
                    </div>
                    <?php else: ?>
                    <div class="page-heading page-heading-center">
                        <div>
                            <p class="eyebrow">Main Menu</p>
                            <h1><?= e($pageSubtitle) ?></h1>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php $content(); ?>
                </main>
                <?php require __DIR__ . '/layout/footer.php'; ?>
            </div>
        </div>
        <script src="assets/js/app.js"></script>
    </body>
    </html>
    <?php
}

function flashMessage(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);

        return $flash;
    }

    return null;
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function badgeClass(string $status): string
{
    return match (strtoupper($status)) {
        'AVAILABLE', 'DELIVERED', 'RETURNED' => 'badge-success',
        'NOT AVAILABLE', 'CANCELLED' => 'badge-danger',
        'PENALTY', 'PENDING', 'OUT', 'ISSUED' => 'badge-warning',
        'NO PENALTY', 'IN TRANSIT', 'IN_STOCK' => 'badge-info',
        default => 'badge-neutral',
    };
}

function renderFlash(): void
{
    $flash = flashMessage();
    if ($flash === null) {
        return;
    }
    ?>
    <div class="alert alert-<?= e($flash['type']) ?>">
        <?= e($flash['message']) ?>
    </div>
    <?php
}

function renderPagination(array $pagination, array $query = []): void
{
    $page = $pagination['page'];
    $totalPages = $pagination['total_pages'];
    $perPage = $pagination['per_page'];
    $total = $pagination['total'];
    $start = $total === 0 ? 0 : (($page - 1) * $perPage) + 1;
    $end = min($total, $page * $perPage);

    $baseQuery = $query;
    unset($baseQuery['page']);
    ?>
    <div class="table-footer">
        <span>Showing <?= $start ?> to <?= $end ?> of <?= $total ?> entries</span>
        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="?<?= http_build_query(array_merge($baseQuery, ['page' => $page - 1, 'per_page' => $perPage])) ?>" class="page-btn">&lsaquo;</a>
            <?php endif; ?>

            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <a href="?<?= http_build_query(array_merge($baseQuery, ['page' => $i, 'per_page' => $perPage])) ?>"
                   class="page-btn <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
                <a href="?<?= http_build_query(array_merge($baseQuery, ['page' => $page + 1, 'per_page' => $perPage])) ?>" class="page-btn">&rsaquo;</a>
            <?php endif; ?>
        </div>
        <form method="get" class="per-page-form">
            <?php foreach ($baseQuery as $key => $value): ?>
                <input type="hidden" name="<?= e($key) ?>" value="<?= e((string) $value) ?>">
            <?php endforeach; ?>
            <label>
                Rows per page
                <select name="per_page" onchange="this.form.submit()">
                    <?php foreach ([5, 10, 20, 25] as $option): ?>
                        <option value="<?= $option ?>" <?= $perPage === $option ? 'selected' : '' ?>><?= $option ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </form>
    </div>
    <?php
}
