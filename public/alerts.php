<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

requireLogin();
requireRole('admin', 'manager');

$db = db();
$lectureAlerts = getLectureAlerts($db);
$storesAlerts = getStoresAlerts($db);

renderPage(
    'Alerts',
    'Monitor high laptop issuance counts for lectures and stores personnel.',
    function () use ($lectureAlerts, $storesAlerts) {
        ?>
        <div class="alert-title">ALERT</div>
        <section class="alert-grid">
            <article class="card">
                <div class="card-header">
                    <h2>Lecture</h2>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Lecture</th>
                                <th>Number of PC Issued Out</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lectureAlerts as $row): ?>
                                <tr class="<?= $row['is_alert'] ? 'row-alert' : '' ?>">
                                    <td><?= e($row['name']) ?></td>
                                    <td class="count-cell"><?= (int) $row['pc_count'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </article>

            <article class="card">
                <div class="card-header">
                    <h2>Stores Personnel</h2>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Stores Personnel</th>
                                <th>Number of PC Issued</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($storesAlerts as $row): ?>
                                <tr class="<?= $row['is_alert'] ? 'row-alert' : '' ?>">
                                    <td><?= e($row['name']) ?></td>
                                    <td class="count-cell"><?= (int) $row['pc_count'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </article>
        </section>
        <?php
    }
);
