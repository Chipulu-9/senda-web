<?php

declare(strict_types=1);

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function isLoggedIn(): bool
{
    return currentUser() !== null;
}

function hasRole(string ...$roles): bool
{
    $user = currentUser();
    if ($user === null) {
        return false;
    }

    return in_array($user['role'], $roles, true);
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        setFlash('error', 'Please log in to continue.');
        redirect('login.php');
    }
}

function requireRole(string ...$roles): void
{
    requireLogin();

    if (!hasRole(...$roles)) {
        setFlash('error', 'You do not have permission to access that page.');
        redirect('index.php');
    }
}

function loginUser(PDO $db, string $username, string $password): bool
{
    $stmt = $db->prepare(
        'SELECT id, username, password_hash, full_name, role
         FROM users WHERE username = :username AND is_active = 1 LIMIT 1'
    );
    $stmt->execute(['username' => trim($username)]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        return false;
    }

    unset($user['password_hash']);
    $_SESSION['user'] = $user;

    logAudit($db, 'LOGIN', 'user', (int) $user['id'], 'User logged in');

    return true;
}

function logoutUser(PDO $db): void
{
    $user = currentUser();
    if ($user !== null) {
        logAudit($db, 'LOGOUT', 'user', (int) $user['id'], 'User logged out');
    }

    unset($_SESSION['user']);
}

function logAudit(PDO $db, string $action, string $entityType, ?int $entityId, string $details = ''): void
{
    $user = currentUser();

    $stmt = $db->prepare(
        'INSERT INTO audit_log (user_id, username, action, entity_type, entity_id, details)
         VALUES (:user_id, :username, :action, :entity_type, :entity_id, :details)'
    );
    $stmt->execute([
        'user_id' => $user['id'] ?? null,
        'username' => $user['username'] ?? 'system',
        'action' => $action,
        'entity_type' => $entityType,
        'entity_id' => $entityId,
        'details' => $details,
    ]);
}

function canManageDeliveries(): bool
{
    return hasRole('admin', 'stores_staff');
}

function canIssueLaptops(): bool
{
    return hasRole('admin', 'stores_staff');
}

function canViewReports(): bool
{
    return hasRole('admin', 'manager');
}

function canAccessAdmin(): bool
{
    return hasRole('admin');
}

function canDeleteRecords(): bool
{
    return hasRole('admin');
}
