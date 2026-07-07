<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

requireLogin();

if (!hasRole('admin', 'stores_staff', 'manager')) {
    setFlash('error', 'You do not have permission to access that page.');
    redirect('index.php');
}

$db = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id']) && canDeleteRecords()) {
    $deleteId = (int) $_POST['delete_id'];
    $stmt = $db->prepare('DELETE FROM deliveries WHERE id = :id');
    $stmt->execute(['id' => $deleteId]);
    logAudit($db, 'DELETE', 'delivery', $deleteId, 'Deleted delivery record');
    setFlash('success', 'Delivery record deleted.');
    redirect('delivery.php');
}

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $stmt = $db->query('SELECT * FROM deliveries ORDER BY laptop_no');
    $rows = [];
    foreach ($stmt->fetchAll() as $row) {
        $rows[] = [
            $row['laptop_no'],
            $row['brand'],
            $row['serial_no'],
            $row['model'],
            $row['deliverer'],
            $row['receiver'],
            $row['delivery_date'],
            getDaysInStore($row['delivery_date']),
        ];
    }

    exportCsv(
        'deliveries.csv',
        ['LAPTOP', 'BRAND NAME', 'SERIAL NO', 'MODEL', 'DELIVERER', 'RECIEVER', 'DELIVERY DATE', 'DAYS IN STORE'],
        $rows
    );
}

$search = getSearchTerm();
$page = getQueryInt('page', 1);
$perPage = getQueryInt('per_page', 10);

$countSql = 'SELECT COUNT(*) FROM deliveries';
$listSql = 'SELECT * FROM deliveries';
$params = [];

if ($search !== '') {
    $where = ' WHERE brand LIKE :q OR model LIKE :q OR serial_no LIKE :q OR deliverer LIKE :q OR receiver LIKE :q OR CAST(laptop_no AS CHAR) LIKE :q';
    $countSql .= $where;
    $listSql .= $where;
    $params['q'] = '%' . $search . '%';
}

$countStmt = $db->prepare($countSql);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$pagination = paginate($total, $page, $perPage);

$listSql .= ' ORDER BY laptop_no LIMIT :limit OFFSET :offset';
$stmt = $db->prepare($listSql);
foreach ($params as $key => $value) {
    $stmt->bindValue(':' . $key, $value);
}
$stmt->bindValue(':limit', $pagination['per_page'], PDO::PARAM_INT);
$stmt->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
$stmt->execute();
$deliveries = $stmt->fetchAll();

renderPage(
    'Deliveries',
    'Delivery module — incoming laptop registry.',
    function () use ($deliveries, $pagination, $search) {
        renderFlash();
        ?>
        <section class="card">
            <div class="card-header">
                <h2>Delivery Records</h2>
                <div class="page-actions">
                    <?php if (canViewReports()): ?>
                        <a href="delivery.php?export=csv" class="btn btn-secondary">Export</a>
                    <?php endif; ?>
                    <?php if (canManageDeliveries()): ?>
                        <a href="delivery_form.php" class="btn btn-primary">Add Delivery</a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Laptop</th>
                            <th>Brand Name</th>
                            <th>Serial No</th>
                            <th>Model</th>
                            <th>Deliverer</th>
                            <th>Reciever</th>
                            <th>Delivery Date</th>
                            <th>Days in Store</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($deliveries === []): ?>
                            <tr><td colspan="9">No deliveries found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($deliveries as $row): ?>
                                <tr>
                                    <td><?= (int) $row['laptop_no'] ?></td>
                                    <td><?= e($row['brand']) ?></td>
                                    <td><?= e($row['serial_no']) ?></td>
                                    <td><?= e($row['model']) ?></td>
                                    <td><?= e($row['deliverer']) ?></td>
                                    <td><?= e($row['receiver']) ?></td>
                                    <td><?= e(formatLongDate($row['delivery_date'])) ?></td>
                                    <td><?= getDaysInStore($row['delivery_date']) ?></td>
                                    <td class="actions-cell">
                                        <?php if (canManageDeliveries()): ?>
                                            <a href="delivery_form.php?id=<?= (int) $row['id'] ?>" class="btn btn-secondary btn-sm">Edit</a>
                                        <?php endif; ?>
                                        <?php if (canDeleteRecords()): ?>
                                            <form method="post" onsubmit="return confirm('Delete this delivery?');">
                                                <input type="hidden" name="delete_id" value="<?= (int) $row['id'] ?>">
                                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php renderPagination($pagination, ['q' => $search]); ?>
        </section>
        <?php
    },
    [
        'actions' => canManageDeliveries() ? '<a href="delivery_form.php" class="btn btn-primary">Add Delivery</a>' : '',
    ]
);
