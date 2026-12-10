
<?php

/**
 * VYRON - Yetki kontrol sistemi
 */

function hasPermission(PDO $pdo, int $userId, string $permissionKey): bool
{
    $query = $pdo->prepare(
        "SELECT COUNT(*)
         FROM user_roles
         INNER JOIN role_permissions
            ON role_permissions.role_id = user_roles.role_id
         INNER JOIN permissions
            ON permissions.id = role_permissions.permission_id
         WHERE user_roles.user_id = :user_id
           AND permissions.permission_key = :permission_key"
    );

    $query->execute([
        "user_id" => $userId,
        "permission_key" => $permissionKey
    ]);

    return (int) $query->fetchColumn() > 0;
}
