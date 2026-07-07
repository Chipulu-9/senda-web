<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

requireLogin();
requireRole('admin', 'stores_staff');

$db = db();
$errors = [];
$issuedRecords = getIssuedRecords($db);
$recordId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $recordId = (int) ($_POST['record_id'] ?? 0);
    $dateIn = trim($_POST['date_issued_in'] ?? '');
    $timeIn = trim($_POST['time_issued_in'] ?? '');

    $stmt = $db->prepare(
        "SELECT m.*, d.laptop_no, d.brand
         FROM management_records m
         JOIN deliveries d ON d.id = m.delivery_id
         WHERE m.id = :id AND m.status = 'ISSUED'"
    );
    $stmt->execute(['id' => $recordId]);
    $record = $stmt->fetch();

    if (!$record) {
        $errors[] = 'Issued record not found or already returned.';
    } elseif ($dateIn === '') {
        $errors[] = 'Return date is required.';
    } else {
        $timeError = validateWorkTime($timeIn);
        if ($timeError !== null) {
            $errors[] = 'Issued in time: ' . $timeError;
        } else {
            $stmt = $db->prepare(
                "UPDATE management_records
                 SET date_issued_in = :date_issued_in, time_issued_in = :time_issued_in, status = 'RETURNED'
                 WHERE id = :id"
            );
            $stmt->execute([
                'date_issued_in' => $dateIn,
                'time_issued_in' => $timeIn,
                'id' => $recordId,
            ]);
            logAudit($db, 'RETURN', 'management_record', $recordId, 'Returned laptop #' . $record['laptop_no']);
            setFlash('success', 'Laptop returned successfully.');
            redirect('management.php');
        }
    }
}

renderPage(
    'Return Laptop',
    'Record the return of an issued laptop.',
    function () use ($issuedRecords, $errors, $recordId) {
        if ($errors !== []) {
            echo '<div class="alert alert-error"><ul>';
            foreach ($errors as $error) {
                echo '<li>' . e($error) . '</li>';
            }
            echo '</ul></div>';
        }
        ?>
        <section class="card form-card">
            <form method="post" class="form-grid">
                <div class="form-group full-width">
                    <label for="record_id">Issued Laptop</label>
                    <select id="record_id" name="record_id" required>
                        <option value="">Select issued laptop</option>
                        <?php foreach ($issuedRecords as $row): ?>
                            <option value="<?= (int) $row['id'] ?>" <?= $recordId === (int) $row['id'] ? 'selected' : '' ?>>
                                #<?= (int) $row['laptop_no'] ?> — <?= e($row['brand']) ?> to <?= e($row['member_of_staff']) ?> (out <?= e($row['date_issued_out']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="date_issued_in">Date Issued In</label>
                    <input type="date" id="date_issued_in" name="date_issued_in" required value="<?= e(date('Y-m-d')) ?>">
                </div>
                <div class="form-group">
                    <label for="time_issued_in">Time Issued In</label>
                    <input type="time" id="time_issued_in" name="time_issued_in" step="1" required value="16:00:00">
                </div>
                <div class="form-actions full-width">
                    <button type="submit" class="btn btn-primary">Process Return</button>
                    <a href="management.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </section>
        <?php
    }
);
