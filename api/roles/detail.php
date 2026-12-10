<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/role_helpers.php';

roleMethod('GET');

try {
    roleAuthorize($pdo);

    $id = roleId($_GET['id'] ?? null);

    $role = roleFind($pdo, $id);

    $stmt = $pdo->prepare(
        'SELECT
            p.id,
            p.module_id,
            p.permission_key,
            p.NAME AS name,
            p.description
         FROM permissions p
         INNER JOIN role_permissions rp
            ON rp.permission_id = p.id
         WHERE rp.role_id = ?
         ORDER BY p.permission_key'
    );

    $stmt->execute([$id]);

    $permissions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare(
        'SELECT
            u.id,
            u.username,
            u.first_name,
            u.last_name,
            u.status,
            ur.assigned_at
         FROM users u
         INNER JOIN user_roles ur
            ON ur.user_id = u.id
         WHERE ur.role_id = ?
         AND u.deleted_at IS NULL
         ORDER BY u.username'
    );

    $stmt->execute([$id]);

    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    roleSuccess([
        'message' => 'Rol detayları getirildi.',
        'role' => $role,
        'permission_count' => count($permissions),
        'user_count' => count($users),
        'permissions' => $permissions,
        'users' => $users
    ]);

} catch (Throwable $e) {
    roleFailure($pdo, $e);
}