<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

requireLogin();
requireRole('admin', 'stores_staff');

$db = db();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$errors = [];
$record = [
    'laptop_no' => '',
    'brand' => '',
    'serial_no' => '',
    'model' => '',
    'deliverer' => '',
    'receiver' => '',
    'delivery_date' => date('Y-m-d'),
    'delivery_time' => '',
];

if ($id) {
    $stmt = $db->prepare('SELECT * FROM deliveries WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $existing = $stmt->fetch();
    if (!$existing) {
        setFlash('error', 'Delivery record not found.');
        redirect('delivery.php');
    }
    $record = $existing;
}

$deliverers = $db->query('SELECT name FROM deliverers ORDER BY name')->fetchAll(PDO::FETCH_COLUMN);
$receivers = $db->query('SELECT name FROM receivers ORDER BY name')->fetchAll(PDO::FETCH_COLUMN);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $record = [
        'laptop_no' => (int) ($_POST['laptop_no'] ?? 0),
        'brand' => trim($_POST['brand'] ?? ''),
        'serial_no' => trim($_POST['serial_no'] ?? ''),
        'model' => trim($_POST['model'] ?? ''),
        'deliverer' => trim($_POST['deliverer'] ?? ''),
        'receiver' => trim($_POST['receiver'] ?? ''),
        'delivery_date' => trim($_POST['delivery_date'] ?? ''),
        'delivery_time' => trim($_POST['delivery_time'] ?? ''),
    ];

    if ($record['laptop_no'] <= 0) {
        $errors[] = 'Laptop number is required.';
    }

    if ($record['brand'] === '') {
        $errors[] = 'Brand is required.';
    }

    $serialError = validateSerialNo($record['serial_no']);
    if ($serialError !== null) {
        $errors[] = $serialError;
    }

    if ($record['model'] === '' || $record['deliverer'] === '' || $record['receiver'] === '') {
        $errors[] = 'Model, deliverer, and receiver are required.';
    }

    if ($record['delivery_date'] === '') {
        $errors[] = 'Delivery date is required.';
    }

    if ($record['delivery_time'] !== '') {
        $timeError = validateWorkTime($record['delivery_time']);
        if ($timeError !== null) {
            $errors[] = $timeError;
        }
    }

    if ($errors === []) {
        $deliveryTime = $record['delivery_time'] !== '' ? $record['delivery_time'] : null;

        if ($id) {
            $stmt = $db->prepare(
                'UPDATE deliveries SET laptop_no = :laptop_no, brand = :brand, serial_no = :serial_no,
                 model = :model, deliverer = :deliverer, receiver = :receiver, delivery_date = :delivery_date,
                 delivery_time = :delivery_time WHERE id = :id'
            );
            $stmt->execute([
                'laptop_no' => $record['laptop_no'],
                'brand' => $record['brand'],
                'serial_no' => $record['serial_no'],
                'model' => $record['model'],
                'deliverer' => $record['deliverer'],
                'receiver' => $record['receiver'],
                'delivery_date' => $record['delivery_date'],
                'delivery_time' => $deliveryTime,
                'id' => $id,
            ]);
            logAudit($db, 'UPDATE', 'delivery', (int) $id, 'Updated delivery #' . $record['laptop_no']);
            setFlash('success', 'Delivery updated successfully.');
        } else {
            $stmt = $db->prepare(
                'INSERT INTO deliveries (laptop_no, brand, serial_no, model, deliverer, receiver, delivery_date, delivery_time)
                 VALUES (:laptop_no, :brand, :serial_no, :model, :deliverer, :receiver, :delivery_date, :delivery_time)'
            );
            $stmt->execute([
                'laptop_no' => $record['laptop_no'],
                'brand' => $record['brand'],
                'serial_no' => $record['serial_no'],
                'model' => $record['model'],
                'deliverer' => $record['deliverer'],
                'receiver' => $record['receiver'],
                'delivery_date' => $record['delivery_date'],
                'delivery_time' => $deliveryTime,
            ]);
            logAudit($db, 'CREATE', 'delivery', (int) $db->lastInsertId(), 'Added delivery #' . $record['laptop_no']);
            setFlash('success', 'Delivery added successfully.');
        }

        redirect('delivery.php');
    }
}

renderPage(
    $id ? 'Edit Delivery' : 'Add Delivery',
    'Register incoming laptops into the delivery module.',
    function () use ($record, $deliverers, $receivers, $errors, $id) {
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
                <div class="form-group">
                    <label for="laptop_no">Laptop #</label>
                    <input type="number" id="laptop_no" name="laptop_no" min="1" required value="<?= e((string) $record['laptop_no']) ?>">
                </div>
                <div class="form-group">
                    <label for="brand">Brand Name</label>
                    <select id="brand" name="brand" required>
                        <option value="">Select brand</option>
                        <?php foreach (STOCK_BRANDS as $brand): ?>
                            <option value="<?= e($brand) ?>" <?= $record['brand'] === $brand ? 'selected' : '' ?>><?= e($brand) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="serial_no">Serial No (10 digits)</label>
                    <input type="text" id="serial_no" name="serial_no" maxlength="10" pattern="\d{10}" required value="<?= e($record['serial_no']) ?>">
                </div>
                <div class="form-group">
                    <label for="model">Model</label>
                    <input type="text" id="model" name="model" required value="<?= e($record['model']) ?>">
                </div>
                <div class="form-group">
                    <label for="deliverer">Deliverer</label>
                    <select id="deliverer" name="deliverer" required>
                        <option value="">Select deliverer</option>
                        <?php foreach ($deliverers as $name): ?>
                            <option value="<?= e($name) ?>" <?= $record['deliverer'] === $name ? 'selected' : '' ?>><?= e($name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="receiver">Reciever</label>
                    <select id="receiver" name="receiver" required>
                        <option value="">Select receiver</option>
                        <?php foreach ($receivers as $name): ?>
                            <option value="<?= e($name) ?>" <?= $record['receiver'] === $name ? 'selected' : '' ?>><?= e($name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="delivery_date">Delivery Date</label>
                    <input type="date" id="delivery_date" name="delivery_date" required value="<?= e($record['delivery_date']) ?>">
                </div>
                <div class="form-group">
                    <label for="delivery_time">Delivery Time (optional)</label>
                    <input type="time" id="delivery_time" name="delivery_time" step="1" value="<?= e(substr((string) $record['delivery_time'], 0, 8)) ?>">
                </div>
                <div class="form-actions full-width">
                    <button type="submit" class="btn btn-primary"><?= $id ? 'Update' : 'Save' ?> Delivery</button>
                    <a href="delivery.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </section>
        <?php
    }
);
