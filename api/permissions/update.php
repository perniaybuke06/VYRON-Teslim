<?php

require_once __DIR__ . "/../../includes/permission_helpers.php";

roleMethod("PUT");

try {
    permissionAuthorize($pdo, true);

    $data = roleBody();

    $id = roleId($data["id"] ?? null);

    $permission = permissionFind($pdo, $id);

    if (permissionIsProtected($permission["permission_key"])) {
        roleError(403, "Sistem yetkileri degistirilemez.");
    }

    $name = trim((string) ($data["name"] ?? ""));
    $description = trim((string) ($data["description"] ?? ""));

    $moduleId = permissionModule(
        $pdo,
        $data["module_id"] ?? null
    );

    if ($name === "" || mb_strlen($name) > 120) {
        roleError(422, "Gecersiz yetki adi.");
    }

    if (mb_strlen($description) > 255) {
        roleError(422, "Aciklama cok uzun.");
    }

    $query = $pdo->prepare(
        "UPDATE permissions
         SET NAME = :name,
             description = :description,
             module_id = :module_id
         WHERE id = :id"
    );

    $query->execute([
        "name" => $name,
        "description" => $description !== "" ? $description : null,
        "module_id" => $moduleId,
        "id" => $id
    ]);

    roleSuccess([
        "message" => "Yetki basariyla guncellendi.",
        "permission" => permissionFind($pdo, $id)
    ]);

} catch (Throwable $e) {
    roleFailure($pdo, $e);
}