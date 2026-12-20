<?php

declare(strict_types=1);

require_once __DIR__ . "/auth.php";
require_once __DIR__ . "/permissions.php";
require_once __DIR__ . "/response.php";

function documentAuthorize(PDO $pdo, string $permission): array
{
    $user = getAuthenticatedUser($pdo);

    if (!$user) {
        sendResponse(401, [
            "success" => false,
            "message" => "Oturum gecersiz."
        ]);
    }

    if (!hasPermission($pdo, (int)$user["id"], $permission)) {
        sendResponse(403, [
            "success" => false,
            "message" => "Yetkiniz bulunmuyor."
        ]);
    }

    return $user;
}

function documentLog(
    PDO $pdo,
    int $userId,
    string $action,
    int $entityId
): void {


    $stmt = $pdo->prepare(
        "INSERT INTO activity_logs
        (user_id, action, entity_type, entity_id, ip_address)
        VALUES (?, ?, 'document', ?, ?)"
    );

    $stmt->execute([
        $userId,
        $action,
        $entityId,
        $_SERVER["REMOTE_ADDR"] ?? null
    ]);
}
