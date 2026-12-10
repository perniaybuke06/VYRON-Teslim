 <?php

require_once __DIR__ . "/../../includes/permission_helpers.php";

roleMethod("GET");

try {
    permissionAuthorize($pdo);

    $id = roleId($_GET["id"] ?? null);

    $permission = permissionFind($pdo, $id);

    $query = $pdo->prepare(
        "SELECT r.id, r.role_key,
                r.NAME AS name, r.is_system
         FROM roles r
         INNER JOIN role_permissions rp
             ON rp.role_id = r.id
         WHERE rp.permission_id = :id
         ORDER BY r.id"
    );

    $query->execute(["id" => $id]);

    $roles = $query->fetchAll(PDO::FETCH_ASSOC);

    $permission["is_protected"] =
        permissionIsProtected($permission["permission_key"]);

    roleSuccess([
        "permission" => $permission,
        "role_count" => count($roles),
        "roles" => $roles
    ]);

} catch (Throwable $e) {
    roleFailure($pdo, $e);
}