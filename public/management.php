<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

requireLogin();

$db = db();
$stockMap = getStockMap($db);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id']) && canDeleteRecords()) {
    $deleteId = (int) $_POST['delete_id'];
    $stmt = $db->prepare('DELETE FROM management_records WHERE id = :id');
    $stmt->execute(['id' => $deleteId]);
    logAudit($db, 'DELETE', 'management_record', $deleteId, 'Deleted management record');
    setFlash('success', 'Management record deleted.');
    redirect('management.php');
}

$search = getSearchTerm();
$page = getQueryInt('page', 1);
$perPage = getQueryInt('per_page', 10);

$countSql = 'SELECT COUNT(*) FROM management_records m JOIN deliveries d ON d.id = m.delivery_id';
$listSql = 'SELECT m.*, d.laptop_no, d.brand, d.serial_no, d.model FROM management_records m JOIN deliveries d ON d.id = m.delivery_id';
$params = [];

if ($search !== '') {
    $where = ' WHERE d.brand LIKE :q OR d.model LIKE :q OR d.serial_no LIKE :q OR m.member_of_staff LIKE :q OR m.stores_personnel LIKE :q OR CAST(d.laptop_no AS CHAR) LIKE :q OR m.status LIKE :q';
    $countSql .= $where;
    $listSql .= $where;
    $params['q'] = '%' . $search . '%';
}

$countStmt = $db->prepare($countSql);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$pagination = paginate($total, $page, $perPage);

$listSql .= ' ORDER BY m.status ASC, d.laptop_no LIMIT :limit OFFSET :offset';
$stmt = $db->prepare($listSql);
foreach ($params as $key => $value) {
    $stmt->bindValue(':' . $key, $value);
}
$stmt->bindValue(':limit', $pagination['per_page'], PDO::PARAM_INT);
$stmt->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
$stmt->execute();
$records = array_map(
    fn(array $row) => enrichManagementRecord($row, $db, $stockMap),
    $stmt->fetchAll()
);

$actions = '';
if (canIssueLaptops()) {
    $actions .= '<a href="issue_form.php" class="btn btn-primary">Issue Laptop</a>';
    $actions .= '<a href="return_form.php" class="btn btn-accent">Return Laptop</a>';
}

renderPage(
    'Management',
    'Track issuance lifecycle, returns, and penalties.',
    function () use ($records, $pagination, $search) {
        renderFlash();
        ?>
        <section class="card">
            <div class="card-header">
                <h2>Management Records</h2>
            </div>
            <div class="table-wrap">
                <table class="table-grouped">
                    <thead>
                        <tr>
                            <th rowspan="2">Laptop</th>
                            <th rowspan="2">Brand</th>
                            <th rowspan="2">Serial No</th>
                            <th rowspan="2">Model</th>
                            <th rowspan="2">Stores Personnel</th>
                            <th rowspan="2">Member of Staff</th>
                            <th rowspan="2">Date Out</th>
                            <th rowspan="2">Date In</th>
                            <th colspan="2">Restricted Time</th>
                            <th rowspan="2">Lifecycle</th>
                            <th rowspan="2">Stock</th>
                            <th rowspan="2">Laptop Out</th>
                            <th rowspan="2">Max (8h)</th>
                            <th rowspan="2">Penalty Fee</th>
                            <th rowspan="2">Actions</th>
                        </tr>
                        <tr>
                            <th>Issued Out</th>
                            <th>Issued In</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($records === []): ?>
                            <tr><td colspan="16">No management records found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($records as $row): ?>
                                <tr class="<?= !empty($row['is_overdue']) ? 'row-overdue' : '' ?>">
                                    <td><?= (int) $row['laptop_no'] ?></td>
                                    <td><?= e($row['brand']) ?></td>
                                    <td><?= e($row['serial_no']) ?></td>
                                    <td><?= e($row['model']) ?></td>
                                    <td><?= e($row['stores_personnel']) ?></td>
                                    <td><?= e($row['member_of_staff']) ?></td>
                                    <td><?= e(formatLongDate($row['date_issued_out'])) ?></td>
                                    <td><?= $row['date_issued_in'] ? e(formatLongDate($row['date_issued_in'])) : '—' ?></td>
                                    <td><?= e(formatTimeDisplay($row['time_issued_out'])) ?></td>
                                    <td><?= $row['time_issued_in'] ? e(formatTimeDisplay($row['time_issued_in'])) : '—' ?></td>
                                    <td><span class="badge <?= badgeClass($row['status']) ?>"><?= e($row['status']) ?></span></td>
                                    <td><span class="badge <?= badgeClass($row['stock_status']) ?>"><?= e($row['stock_status']) ?></span></td>
                                    <td><?= e($row['laptop_out_display']) ?></td>
                                    <td><span class="badge <?= badgeClass($row['penalty_status']) ?>"><?= e($row['penalty_status']) ?></span></td>
                                    <td><?= e($row['penalty_fee']) ?></td>
                                    <td class="actions-cell">
                                        <?php if ($row['status'] === 'ISSUED' && canIssueLaptops()): ?>
                                            <a href="return_form.php?id=<?= (int) $row['id'] ?>" class="btn btn-accent btn-sm">Return</a>
                                        <?php endif; ?>
                                        <?php if (canDeleteRecords()): ?>
                                            <form method="post" onsubmit="return confirm('Delete this record?');">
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
    ['actions' => $actions]
);
