<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

requireLogin();
logoutUser(db());
setFlash('success', 'You have been logged out.');
redirect('login.php');
