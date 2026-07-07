<?php

declare(strict_types=1);

/** @var string $currentPage */
$currentPage = $currentPage ?? currentPage();

$navItems = [
    ['page' => 'home.php', 'label' => 'Main Menu', 'icon' => 'home', 'roles' => ['admin', 'manager', 'stores_staff']],
    ['page' => 'index.php', 'label' => 'Dashboard', 'icon' => 'dashboard', 'roles' => ['admin', 'manager', 'stores_staff']],
    ['page' => 'delivery.php', 'label' => 'Deliveries', 'icon' => 'delivery', 'roles' => ['admin', 'manager', 'stores_staff']],
    ['page' => 'management.php', 'label' => 'Management', 'icon' => 'management', 'roles' => ['admin', 'manager', 'stores_staff']],
    ['page' => 'stock.php', 'label' => 'Stock', 'icon' => 'stock', 'roles' => ['admin', 'manager', 'stores_staff']],
    ['page' => 'alerts.php', 'label' => 'Alerts', 'icon' => 'alerts', 'roles' => ['admin', 'manager']],
    ['page' => 'reports.php', 'label' => 'Reports', 'icon' => 'reports', 'roles' => ['admin', 'manager']],
    ['page' => 'admin.php', 'label' => 'Administration', 'icon' => 'admin', 'roles' => ['admin']],
];

$user = currentUser();
?>
<aside class="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon" aria-hidden="true">S</div>
        <div>
            <strong>Senda</strong>
            <span>Automated Inventory System</span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <?php foreach ($navItems as $item): ?>
            <?php if ($user && in_array($user['role'], $item['roles'], true)): ?>
                <a href="<?= e($item['page']) ?>" class="nav-item <?= isActivePage($item['page']) ? 'active' : '' ?>">
                    <span class="nav-icon nav-icon-<?= e($item['icon']) ?>" aria-hidden="true"></span>
                    <?= e($item['label']) ?>
                </a>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-promo">
        <p>Track laptops with real-time inventory updates.</p>
        <a href="stock.php" class="btn btn-accent btn-sm">View Stock</a>
    </div>
</aside>
