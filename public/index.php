<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

requireLogin();

$db = db();
$stats = getDashboardStats($db);
$stockMap = getStockMap($db);
$notifications = getDashboardNotifications($db);
$search = getSearchTerm();

$sql = 'SELECT * FROM deliveries';
$params = [];

if ($search !== '') {
    $sql .= ' WHERE brand LIKE :q OR model LIKE :q OR serial_no LIKE :q OR deliverer LIKE :q OR receiver LIKE :q';
    $params['q'] = '%' . $search . '%';
}

$sql .= ' ORDER BY laptop_no DESC LIMIT 8';

$stmt = $db->prepare($sql);
$stmt->execute($params);
$recentDeliveries = $stmt->fetchAll();

renderPage(
    'Dashboard',
    'Overview of Senda inventory operations.',
    function () use ($stats, $recentDeliveries, $stockMap, $notifications) {
        renderFlash();
        ?>
        <?php if ($notifications !== []): ?>
            <section class="notification-banner">
                <?php foreach (array_slice($notifications, 0, 3) as $note): ?>
                    <div class="alert alert-<?= e($note['type']) ?>"><?= e($note['message']) ?></div>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>

        <section class="kpi-grid">
            <article class="kpi-card">
                <div class="label">Total Deliveries</div>
                <div class="value"><?= $stats['total_deliveries'] ?></div>
                <div class="meta">Registered laptops in system</div>
            </article>
            <article class="kpi-card kpi-accent">
                <div class="label">Laptops Out Now</div>
                <div class="value"><?= $stats['laptops_out_now'] ?></div>
                <div class="meta">Currently issued to staff</div>
            </article>
            <article class="kpi-card">
                <div class="label">Overdue Returns</div>
                <div class="value"><?= $stats['overdue_returns'] ?></div>
                <div class="meta">Issued before today and not returned</div>
            </article>
            <article class="kpi-card">
                <div class="label">Available in Stock</div>
                <div class="value"><?= $stats['available_stock'] ?></div>
                <div class="meta"><?= $stats['low_stock_count'] ?> brand(s) at low stock</div>
            </article>
        </section>

        <?php if ($stats['low_stock_brands'] !== []): ?>
            <section class="card card-compact">
                <div class="card-header"><h2>Low Stock Brands</h2></div>
                <div class="chip-row">
                    <?php foreach ($stats['low_stock_brands'] as $brand): ?>
                        <span class="chip chip-warning"><?= e($brand['type']) ?>: <?= (int) $brand['available'] ?> left</span>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <section class="card">
            <div class="card-header">
                <h2>Recent Deliveries</h2>
                <?php if (canManageDeliveries()): ?>
                    <a href="delivery.php" class="btn btn-primary">View All</a>
                <?php endif; ?>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Laptop</th>
                            <th>Brand</th>
                            <th>Model</th>
                            <th>Receiver</th>
                            <th>Days in Store</th>
                            <th>Stock Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($recentDeliveries === []): ?>
                            <tr><td colspan="6">No delivery records found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recentDeliveries as $row): ?>
                                <?php $status = getAvailability($row['brand'], $stockMap); ?>
                                <tr>
                                    <td class="link-id">#<?= (int) $row['laptop_no'] ?></td>
                                    <td><?= e($row['brand']) ?></td>
                                    <td><?= e($row['model']) ?></td>
                                    <td><?= e($row['receiver']) ?></td>
                                    <td><?= getDaysInStore($row['delivery_date']) ?></td>
                                    <td><span class="badge <?= badgeClass($status) ?>"><?= e($status) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
        <?php
    }
);
