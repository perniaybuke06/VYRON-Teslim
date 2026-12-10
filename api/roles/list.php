<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/role_helpers.php';

roleMethod('GET');

try {
    roleAuthorize($pdo);

    $sql = "
        SELECT
            r.id,
            r.role_key,
            r.NAME AS name,
            r.description,
            r.is_system,
            r.created_at,

            (
                SELECT COUNT(*)
                FROM user_roles ur
                INNER JOIN users u ON u.id = ur.user_id
                WHERE ur.role_id = r.id
                AND u.deleted_at IS NULL
            ) AS user_count,

            (
                SELECT COUNT(*)
                FROM role_permissions rp
                WHERE rp.role_id = r.id
            ) AS permission_count

        FROM roles r
        ORDER BY r.is_system DESC, r.id ASC
    ";

    $roles = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

    roleSuccess([
        'message' => 'Roller başarıyla listelendi.',
        'total' => count($roles),
        'roles' => $roles
    ]);

} catch (Throwable $e) {
    roleFailure($pdo, $e);
}