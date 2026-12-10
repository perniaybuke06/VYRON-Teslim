<?php

require_once __DIR__ . "/../../includes/permission_helpers.php";

roleMethod("GET");

try {
    $user = getAuthenticatedUser($pdo);

    if (!$user) {
        roleError(401, "Gecersiz oturum.");
    }

    $currentId = (int) $user["id"];

    $targetId = roleId(
        $_GET["user_id"] ?? $currentId
    );

    if (
        $targetId !== $currentId &&
        !hasPermission($pdo, $currentId, "roles.view")
    ) {
        roleError(403, "Bu kullaniciyi goruntuleme yetkiniz yok.");
    }

    $query = $pdo->prepare(
        "SELECT id, username, status
         FROM users
         WHERE id = :id
           AND deleted_at IS NULL"
    );

    $query->execute(["id" => $targetId]);

    $target = $query->fetch(PDO::FETCH_ASSOC);

    if (!$target) {
        roleError(404, "Kullanici bulunamadi.");
    }

    $query = $pdo->prepare(
        "SELECT DISTINCT
                p.id,
                p.module_id,
                p.permission_key,
                p.NAME AS name,
                p.description
         FROM permissions p
         INNER JOIN role_permissions rp
             ON rp.permission_id = p.id
         INNER JOIN user_roles ur
             ON ur.role_id = rp.role_id
         WHERE ur.user_id = :id
         ORDER BY p.permission_key"
    );

    $query->execute(["id" => $targetId]);

    $permissions = $query->fetchAll(PDO::FETCH_ASSOC);

    roleSuccess([
        "user" => $target,
        "total" => count($permissions),
        "permissions" => $permissions
    ]);

} catch (Throwable $e) {
    roleFailure($pdo, $e);
}