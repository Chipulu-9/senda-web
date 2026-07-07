<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

requireLogin();

$db = db();
$stockRows = getStockByBrand($db);

renderPage(
    'Stock Management',
    'Live stock summary computed from deliveries and issuances.',
    function () use ($stockRows) {
        ?>
        <section class="card">
            <div class="card-header">
                <h2>Stock Levels by Brand</h2>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Total PC in Stock</th>
                            <th>Issued Out</th>
                            <th>Available</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($stockRows as $row): ?>
                            <tr class="<?= $row['available'] === 0 ? 'row-zero' : '' ?>">
                                <td><?= e($row['type']) ?></td>
                                <td><?= (int) $row['total_in_stock'] ?></td>
                                <td><?= (int) $row['issued_out'] ?></td>
                                <td class="available-cell"><?= (int) $row['available'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
        <?php
    }
);
