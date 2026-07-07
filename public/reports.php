<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

requireLogin();
requireRole('admin', 'manager');

$db = db();
$type = $_GET['type'] ?? 'management';
$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    if ($type === 'deliveries') {
        $stmt = $db->prepare('SELECT * FROM deliveries WHERE delivery_date BETWEEN :from AND :to ORDER BY laptop_no');
        $stmt->execute(['from' => $from, 'to' => $to]);
        $rows = [];
        foreach ($stmt->fetchAll() as $row) {
            $rows[] = [$row['laptop_no'], $row['brand'], $row['serial_no'], $row['model'], $row['deliverer'], $row['receiver'], $row['delivery_date']];
        }
        exportCsv('deliveries-report.csv', ['Laptop', 'Brand', 'Serial', 'Model', 'Deliverer', 'Receiver', 'Date'], $rows);
    }

    if ($type === 'penalties') {
        $stockMap = getStockMap($db);
        $stmt = $db->prepare(
            "SELECT m.*, d.laptop_no, d.brand, d.model, d.serial_no
             FROM management_records m
             JOIN deliveries d ON d.id = m.delivery_id
             WHERE m.status = 'RETURNED' AND m.date_issued_in BETWEEN :from AND :to
             ORDER BY m.date_issued_in DESC"
        );
        $stmt->execute(['from' => $from, 'to' => $to]);
        $rows = [];
        foreach ($stmt->fetchAll() as $row) {
            $enriched = enrichManagementRecord($row, $db, $stockMap);
            $rows[] = [
                $row['laptop_no'],
                $row['brand'],
                $row['member_of_staff'],
                $row['date_issued_out'],
                $row['date_issued_in'],
                $enriched['laptop_out_display'],
                $enriched['penalty_status'],
                $enriched['penalty_fee'],
            ];
        }
        exportCsv('penalties-report.csv', ['Laptop', 'Brand', 'Staff', 'Date Out', 'Date In', 'Duration', 'Penalty', 'Fee'], $rows);
    }

    if ($type === 'audit' && canAccessAdmin()) {
        $stmt = $db->prepare('SELECT * FROM audit_log WHERE DATE(created_at) BETWEEN :from AND :to ORDER BY created_at DESC');
        $stmt->execute(['from' => $from, 'to' => $to]);
        $rows = [];
        foreach ($stmt->fetchAll() as $row) {
            $rows[] = [$row['created_at'], $row['username'], $row['action'], $row['entity_type'], $row['entity_id'], $row['details']];
        }
        exportCsv('audit-report.csv', ['When', 'User', 'Action', 'Entity', 'Entity ID', 'Details'], $rows);
    }
}

renderPage(
    'Reports',
    'Export inventory, penalty, and audit reports.',
    function () use ($type, $from, $to) {
        renderFlash();
        ?>
        <section class="card form-card">
            <form method="get" class="form-grid">
                <div class="form-group">
                    <label for="type">Report Type</label>
                    <select id="type" name="type">
                        <option value="management" <?= $type === 'management' ? 'selected' : '' ?>>Management Summary</option>
                        <option value="deliveries" <?= $type === 'deliveries' ? 'selected' : '' ?>>Deliveries</option>
                        <option value="penalties" <?= $type === 'penalties' ? 'selected' : '' ?>>Penalties</option>
                        <?php if (canAccessAdmin()): ?>
                            <option value="audit" <?= $type === 'audit' ? 'selected' : '' ?>>Audit Log</option>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="from">From</label>
                    <input type="date" id="from" name="from" value="<?= e($from) ?>">
                </div>
                <div class="form-group">
                    <label for="to">To</label>
                    <input type="date" id="to" name="to" value="<?= e($to) ?>">
                </div>
                <div class="form-actions full-width">
                    <button type="submit" class="btn btn-secondary">Preview Filters</button>
                    <a href="?type=<?= e($type) ?>&from=<?= e($from) ?>&to=<?= e($to) ?>&export=csv" class="btn btn-primary">Export CSV</a>
                </div>
            </form>
        </section>

        <section class="card">
            <div class="card-header"><h2>Report Preview</h2></div>
            <div class="report-summary">
                <p>Report: <strong><?= e(ucfirst($type)) ?></strong></p>
                <p>Date range: <strong><?= e($from) ?></strong> to <strong><?= e($to) ?></strong></p>
                <p>Use Export CSV to download the filtered report for audits and compliance.</p>
            </div>
        </section>
        <?php
    }
);
