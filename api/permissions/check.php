<?php

require_once __DIR__ . "/../../includes/permission_helpers.php";

roleMethod("GET");

try {
    $user = getAuthenticatedUser($pdo);

    if (!$user) {
        roleError(401, "Gecersiz oturum.");
    }

    $key = $_GET["permission"] ?? "";

    if (
        !is_string($key) ||
        strlen($key) > 100 ||
        !preg_match('/^[a-z][a-z0-9_]*(\.[a-z][a-z0-9_]*)+$/D', $key)
    ) {
        roleError(422, "Gecersiz yetki anahtari.");
    }

    $allowed = hasPermission(
        $pdo,
        (int) $user["id"],
        $key
    );

    roleSuccess([
        "user_id" => (int) $user["id"],
        "username" => $user["username"],
        "permission" => $key,
        "allowed" => $allowed
    ]);

} catch (Throwable $e) {
    roleFailure($pdo, $e);
}