<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

if (isLoggedIn()) {
    redirect('index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Enter both username and password.';
    } elseif (loginUser(db(), $username, $password)) {
        setFlash('success', 'Welcome back, ' . currentUser()['full_name'] . '.');
        redirect('home.php');
    } else {
        $error = 'Invalid username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Senda Inventory</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-page">
    <div class="auth-card">
        <div class="auth-brand">
            <div class="brand-icon">S</div>
            <div>
                <strong>Senda</strong>
                <span>Automated Inventory System</span>
            </div>
        </div>
        <h1>Sign in</h1>
        <p class="auth-subtitle">Access the automated inventory system</p>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" class="auth-form">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required autofocus>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Login</button>
        </form>

        <div class="auth-demo">
            <p>Demo accounts:</p>
            <ul>
                <li><strong>admin</strong> / admin123</li>
                <li><strong>manager</strong> / manager123</li>
                <li><strong>stores</strong> / stores123</li>
            </ul>
        </div>
    </div>
</body>
</html>
