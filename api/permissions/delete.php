<?php

require_once __DIR__ . "/../../includes/permission_helpers.php";

roleMethod("DELETE");

try {
    permissionAuthorize($pdo, true);

    $data = roleBody();

    $id = roleId($data["id"] ?? null);

    $pdo->beginTransaction();

    $query = $pdo->prepare(
        "SELECT permission_key
         FROM permissions
         WHERE id = :id
         FOR UPDATE"
    );

    $query->execute(["id" => $id]);

    $key = $query->fetchColumn();

    if ($key === false) {
        $pdo->rollBack();
        roleError(404, "Yetki bulunamadi.");
    }

    if (permissionIsProtected($key)) {
        $pdo->rollBack();
        roleError(403, "Sistem yetkileri silinemez.");
    }

    $query = $pdo->prepare(
        "SELECT role_id
         FROM role_permissions
         WHERE permission_id = :id
         LIMIT 1
         FOR UPDATE"
    );

    $query->execute(["id" => $id]);

    if ($query->fetchColumn() !== false) {
        $pdo->rollBack();
        roleError(409, "Yetki bir role atanmis durumda.");
    }

    $query = $pdo->prepare(
        "DELETE FROM permissions WHERE id = :id"
    );

    $query->execute(["id" => $id]);

    $pdo->commit();

    roleSuccess([
        "message" => "Yetki basariyla silindi.",
        "permission_id" => $id
    ]);

} catch (Throwable $e) {
    roleFailure($pdo, $e);
}