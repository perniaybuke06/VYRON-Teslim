 <?php

require_once __DIR__ . "/../../includes/permission_helpers.php";

roleMethod("GET");

try {
    permissionAuthorize($pdo);

    $query = $pdo->query(
        "SELECT p.id, p.module_id,
                p.permission_key,
                p.NAME AS name,
                p.description,
                (
                    SELECT COUNT(*)
                    FROM role_permissions rp
                    WHERE rp.permission_id = p.id
                ) AS role_count
         FROM permissions p
         ORDER BY p.permission_key ASC"
    );

    $permissions = $query->fetchAll(PDO::FETCH_ASSOC);

    foreach ($permissions as &$permission) {
        $permission["is_protected"] =
            permissionIsProtected($permission["permission_key"]);
    }

    unset($permission);

    roleSuccess([
        "total" => count($permissions),
        "permissions" => $permissions
    ]);

} catch (Throwable $e) {
    roleFailure($pdo, $e);
}