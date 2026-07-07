<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

requireLogin();

renderPage(
    'Main Menu',
    'THE SENDA AUTOMATED INVENTORY SYSTEM',
    function () {
        ?>
        <section class="home-menu">
            <a href="delivery.php" class="home-btn">Delivery Module</a>
            <a href="management.php" class="home-btn">Management Module</a>
            <a href="stock.php" class="home-btn">Stock Management</a>
            <?php if (canViewReports()): ?>
                <a href="reports.php" class="home-btn home-btn-accent">Reports</a>
            <?php endif; ?>
            <?php if (canAccessAdmin()): ?>
                <a href="admin.php" class="home-btn home-btn-accent">Administration</a>
            <?php endif; ?>
        </section>
        <?php
    },
    ['hide_heading' => true]
);
