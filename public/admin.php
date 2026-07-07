<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

requireRole('admin');

$db = db();
$tab = $_GET['tab'] ?? 'settings';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save_settings') {
        saveSettings($db, [
            'penalty_hours' => $_POST['penalty_hours'] ?? '8',
            'penalty_fee' => $_POST['penalty_fee'] ?? '100',
            'apple_penalty_fee' => $_POST['apple_penalty_fee'] ?? '200',
            'lecture_alert_threshold' => $_POST['lecture_alert_threshold'] ?? '2',
            'stores_alert_threshold' => $_POST['stores_alert_threshold'] ?? '4',
            'manager_alert_threshold' => $_POST['manager_alert_threshold'] ?? '6',
        ]);
        logAudit($db, 'UPDATE', 'settings', null, 'System settings updated');
        setFlash('success', 'Settings saved successfully.');
        redirect('admin.php?tab=settings');
    }

    if ($action === 'create_user') {
        $username = trim($_POST['username'] ?? '');
        $fullName = trim($_POST['full_name'] ?? '');
        $role = $_POST['role'] ?? 'stores_staff';
        $password = $_POST['password'] ?? '';

        if ($username === '' || $fullName === '' || $password === '') {
            $errors[] = 'All user fields are required.';
        } elseif (!in_array($role, ['admin', 'manager', 'stores_staff'], true)) {
            $errors[] = 'Invalid role selected.';
        } else {
            try {
                $stmt = $db->prepare(
                    'INSERT INTO users (username, password_hash, full_name, role)
                     VALUES (:username, :password_hash, :full_name, :role)'
                );
                $stmt->execute([
                    'username' => $username,
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                    'full_name' => $fullName,
                    'role' => $role,
                ]);
                logAudit($db, 'CREATE', 'user', (int) $db->lastInsertId(), 'Created user ' . $username);
                setFlash('success', 'User created successfully.');
                redirect('admin.php?tab=users');
            } catch (PDOException) {
                $errors[] = 'Username already exists.';
            }
        }
        $tab = 'users';
    }

    if ($action === 'toggle_user') {
        $userId = (int) ($_POST['user_id'] ?? 0);
        $stmt = $db->prepare('UPDATE users SET is_active = IF(is_active = 1, 0, 1) WHERE id = :id');
        $stmt->execute(['id' => $userId]);
        logAudit($db, 'UPDATE', 'user', $userId, 'Toggled user active status');
        setFlash('success', 'User status updated.');
        redirect('admin.php?tab=users');
    }
}

$settings = getSettings($db);
$users = $db->query('SELECT id, username, full_name, role, is_active, created_at FROM users ORDER BY created_at DESC')->fetchAll();
$auditLogs = $db->query(
    'SELECT * FROM audit_log ORDER BY created_at DESC LIMIT 100'
)->fetchAll();

renderPage(
    'Administration',
    'Manage users, system rules, and audit history.',
    function () use ($tab, $settings, $users, $auditLogs, $errors) {
        renderFlash();
        if ($errors !== []) {
            echo '<div class="alert alert-error"><ul>';
            foreach ($errors as $error) {
                echo '<li>' . e($error) . '</li>';
            }
            echo '</ul></div>';
        }
        ?>
        <div class="tab-nav">
            <a href="admin.php?tab=settings" class="tab-link <?= $tab === 'settings' ? 'active' : '' ?>">Settings</a>
            <a href="admin.php?tab=users" class="tab-link <?= $tab === 'users' ? 'active' : '' ?>">Users</a>
            <a href="admin.php?tab=audit" class="tab-link <?= $tab === 'audit' ? 'active' : '' ?>">Audit Log</a>
        </div>

        <?php if ($tab === 'settings'): ?>
            <section class="card form-card">
                <div class="card-header"><h2>System Rules</h2></div>
                <form method="post" class="form-grid">
                    <input type="hidden" name="action" value="save_settings">
                    <div class="form-group">
                        <label for="penalty_hours">Penalty threshold (hours)</label>
                        <input type="number" id="penalty_hours" name="penalty_hours" min="1" required value="<?= e($settings['penalty_hours'] ?? '8') ?>">
                    </div>
                    <div class="form-group">
                        <label for="penalty_fee">Standard penalty fee (K)</label>
                        <input type="number" id="penalty_fee" name="penalty_fee" min="0" required value="<?= e($settings['penalty_fee'] ?? '100') ?>">
                    </div>
                    <div class="form-group">
                        <label for="apple_penalty_fee">Apple penalty fee (K)</label>
                        <input type="number" id="apple_penalty_fee" name="apple_penalty_fee" min="0" required value="<?= e($settings['apple_penalty_fee'] ?? '200') ?>">
                    </div>
                    <div class="form-group">
                        <label for="lecture_alert_threshold">Lecture alert threshold</label>
                        <input type="number" id="lecture_alert_threshold" name="lecture_alert_threshold" min="1" required value="<?= e($settings['lecture_alert_threshold'] ?? '2') ?>">
                    </div>
                    <div class="form-group">
                        <label for="stores_alert_threshold">Stores alert threshold</label>
                        <input type="number" id="stores_alert_threshold" name="stores_alert_threshold" min="1" required value="<?= e($settings['stores_alert_threshold'] ?? '4') ?>">
                    </div>
                    <div class="form-group">
                        <label for="manager_alert_threshold">Manager alert threshold</label>
                        <input type="number" id="manager_alert_threshold" name="manager_alert_threshold" min="1" required value="<?= e($settings['manager_alert_threshold'] ?? '6') ?>">
                    </div>
                    <div class="form-actions full-width">
                        <button type="submit" class="btn btn-primary">Save Settings</button>
                    </div>
                </form>
            </section>
        <?php elseif ($tab === 'users'): ?>
            <section class="card form-card">
                <div class="card-header"><h2>Create User</h2></div>
                <form method="post" class="form-grid">
                    <input type="hidden" name="action" value="create_user">
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" required>
                    </div>
                    <div class="form-group">
                        <label for="full_name">Full Name</label>
                        <input type="text" id="full_name" name="full_name" required>
                    </div>
                    <div class="form-group">
                        <label for="role">Role</label>
                        <select id="role" name="role" required>
                            <option value="stores_staff">Stores Staff</option>
                            <option value="manager">Manager</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" required>
                    </div>
                    <div class="form-actions full-width">
                        <button type="submit" class="btn btn-primary">Create User</button>
                    </div>
                </form>
            </section>

            <section class="card">
                <div class="card-header"><h2>Users</h2></div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Username</th>
                                <th>Full Name</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?= e($user['username']) ?></td>
                                    <td><?= e($user['full_name']) ?></td>
                                    <td><?= e(ucwords(str_replace('_', ' ', $user['role']))) ?></td>
                                    <td><span class="badge <?= $user['is_active'] ? 'badge-success' : 'badge-danger' ?>"><?= $user['is_active'] ? 'ACTIVE' : 'INACTIVE' ?></span></td>
                                    <td>
                                        <?php if ((int) $user['id'] !== (int) currentUser()['id']): ?>
                                            <form method="post">
                                                <input type="hidden" name="action" value="toggle_user">
                                                <input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                                                <button type="submit" class="btn btn-secondary btn-sm"><?= $user['is_active'] ? 'Deactivate' : 'Activate' ?></button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php else: ?>
            <section class="card">
                <div class="card-header"><h2>Audit Log</h2></div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>When</th>
                                <th>User</th>
                                <th>Action</th>
                                <th>Entity</th>
                                <th>Details</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($auditLogs as $log): ?>
                                <tr>
                                    <td><?= e($log['created_at']) ?></td>
                                    <td><?= e($log['username']) ?></td>
                                    <td><?= e($log['action']) ?></td>
                                    <td><?= e($log['entity_type']) ?><?= $log['entity_id'] ? ' #' . (int) $log['entity_id'] : '' ?></td>
                                    <td><?= e($log['details'] ?? '') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endif; ?>
        <?php
    }
);
