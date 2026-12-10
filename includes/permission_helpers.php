<?php

declare(strict_types=1);

require_once __DIR__ . "/role_helpers.php";
require_once __DIR__ . "/security.php";

function permissionAuthorize(PDO $pdo, bool $write = false): array
{
    $user = roleAuthorize($pdo, $write);

    if ($write) {
        requireSuperAdmin($pdo, (int) $user["id"]);
    }

    return $user;
}

function permissionFind(PDO $pdo, int $id): array
{
    $query = $pdo->prepare(
        "SELECT id, module_id, permission_key,
                NAME AS name, description
         FROM permissions
         WHERE id = :id"
    );

    $query->execute(["id" => $id]);

    $permission = $query->fetch(PDO::FETCH_ASSOC);

    if (!$permission) {
        roleError(404, "Yetki bulunamadi.");
    }

    return $permission;
}

function permissionIsProtected(string $key): bool
{
    $protected = [
        "dashboard.view",
        "logs.view",
        "modules.manage",
        "modules.view",
        "roles.manage",
        "roles.view",
        "settings.update",
        "settings.view",
        "users.create",
        "users.delete",
        "users.update",
        "users.view"
    ];

    return in_array($key, $protected, true);
}

function permissionModule(PDO $pdo, $value): ?int
{
    if ($value === null) {
        return null;
    }

    $id = roleId($value);

    $query = $pdo->prepare(
        "SELECT id FROM modules WHERE id = :id"
    );

    $query->execute(["id" => $id]);

    if (!$query->fetchColumn()) {
        roleError(422, "Modul bulunamadi.");
    }

    return $id;
}