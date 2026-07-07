<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

requireLogin();
requireRole('admin', 'stores_staff');

$db = db();
$errors = [];
$deliveries = getAvailableDeliveries($db);
$storesStaff = $db->query('SELECT name FROM stores_staff ORDER BY name')->fetchAll(PDO::FETCH_COLUMN);
$lecturers = $db->query('SELECT name FROM lecturers ORDER BY name')->fetchAll(PDO::FETCH_COLUMN);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $deliveryId = (int) ($_POST['delivery_id'] ?? 0);
    $storesPersonnel = trim($_POST['stores_personnel'] ?? '');
    $memberOfStaff = trim($_POST['member_of_staff'] ?? '');
    $dateOut = trim($_POST['date_issued_out'] ?? '');
    $timeOut = trim($_POST['time_issued_out'] ?? '');

    $stmt = $db->prepare('SELECT * FROM deliveries WHERE id = :id');
    $stmt->execute(['id' => $deliveryId]);
    $delivery = $stmt->fetch();

    if (!$delivery) {
        $errors[] = 'Selected laptop not found.';
    } elseif ($storesPersonnel === '' || $memberOfStaff === '') {
        $errors[] = 'Stores personnel and member of staff are required.';
    } elseif ($dateOut === '') {
        $errors[] = 'Issue date is required.';
    } else {
        $timeError = validateWorkTime($timeOut);
        if ($timeError !== null) {
            $errors[] = 'Issued out time: ' . $timeError;
        } else {
            $check = canIssueLaptop($db, $deliveryId, $delivery['brand']);
            if (!$check['ok']) {
                $errors[] = $check['message'];
            } else {
                $stmt = $db->prepare(
                    "INSERT INTO management_records (delivery_id, stores_personnel, member_of_staff, date_issued_out, time_issued_out, status)
                     VALUES (:delivery_id, :stores_personnel, :member_of_staff, :date_issued_out, :time_issued_out, 'ISSUED')"
                );
                $stmt->execute([
                    'delivery_id' => $deliveryId,
                    'stores_personnel' => $storesPersonnel,
                    'member_of_staff' => $memberOfStaff,
                    'date_issued_out' => $dateOut,
                    'time_issued_out' => $timeOut,
                ]);
                $recordId = (int) $db->lastInsertId();
                logAudit($db, 'ISSUE', 'management_record', $recordId, 'Issued laptop #' . $delivery['laptop_no'] . ' to ' . $memberOfStaff);
                setFlash('success', 'Laptop issued successfully.');
                redirect('management.php');
            }
        }
    }
}

renderPage(
    'Issue Laptop',
    'Issue a laptop from available stock to a staff member.',
    function () use ($deliveries, $storesStaff, $lecturers, $errors) {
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
                    <label for="delivery_id">Available Laptop</label>
                    <select id="delivery_id" name="delivery_id" required>
                        <option value="">Select laptop</option>
                        <?php foreach ($deliveries as $delivery): ?>
                            <option value="<?= (int) $delivery['id'] ?>">
                                #<?= (int) $delivery['laptop_no'] ?> — <?= e($delivery['brand']) ?> <?= e($delivery['model']) ?> (<?= e($delivery['serial_no']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="stores_personnel">Stores Personnel</label>
                    <select id="stores_personnel" name="stores_personnel" required>
                        <option value="">Select stores personnel</option>
                        <?php foreach ($storesStaff as $name): ?>
                            <option value="<?= e($name) ?>"><?= e($name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="member_of_staff">Member of Staff</label>
                    <select id="member_of_staff" name="member_of_staff" required>
                        <option value="">Select member of staff</option>
                        <?php foreach ($lecturers as $name): ?>
                            <option value="<?= e($name) ?>"><?= e($name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="date_issued_out">Date Issued Out</label>
                    <input type="date" id="date_issued_out" name="date_issued_out" required value="<?= e(date('Y-m-d')) ?>">
                </div>
                <div class="form-group">
                    <label for="time_issued_out">Time Issued Out</label>
                    <input type="time" id="time_issued_out" name="time_issued_out" step="1" required value="08:00:00">
                </div>
                <div class="form-actions full-width">
                    <button type="submit" class="btn btn-primary">Issue Laptop</button>
                    <a href="management.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </section>
        <?php
    }
);
