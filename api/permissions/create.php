<?php

require_once __DIR__ . "/../../includes/permission_helpers.php";

roleMethod("POST");

try {
    permissionAuthorize($pdo, true);

    $data = roleBody();

    $key = trim((string) ($data["permission_key"] ?? ""));
    $name = trim((string) ($data["name"] ?? ""));
    $description = trim((string) ($data["description"] ?? ""));

    $moduleId = permissionModule(
        $pdo,
        $data["module_id"] ?? null
    );

    if (
        strlen($key) > 100 ||
        !preg_match('/^[a-z][a-z0-9_]*(\.[a-z][a-z0-9_]*)+$/D', $key)
    ) {
        roleError(422, "Gecersiz yetki anahtari.");
    }

    if ($name === "" || mb_strlen($name) > 120) {
        roleError(422, "Gecersiz yetki adi.");
    }

    if (mb_strlen($description) > 255) {
        roleError(422, "Aciklama cok uzun.");
    }

    $query = $pdo->prepare(
        "SELECT id FROM permissions
         WHERE permission_key = :permission_key"
    );

    $query->execute([
        "permission_key" => $key
    ]);

    if ($query->fetchColumn()) {
        roleError(409, "Bu yetki zaten mevcut.");
    }

    $query = $pdo->prepare(
        "INSERT INTO permissions
         (module_id, permission_key, NAME, description)
         VALUES
         (:module_id, :permission_key, :name, :description)"
    );

    $query->execute([
        "module_id" => $moduleId,
        "permission_key" => $key,
        "name" => $name,
        "description" => $description !== "" ? $description : null
    ]);

    $id = (int) $pdo->lastInsertId();

    roleSuccess([
        "message" => "Yetki basariyla olusturuldu.",
        "permission" => permissionFind($pdo, $id)
    ], 201);

} catch (Throwable $e) {
    roleFailure($pdo, $e);
}