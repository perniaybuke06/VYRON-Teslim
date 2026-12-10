<?php

declare(strict_types=1);

require_once __DIR__ . "/response.php";

function isSuperAdmin(PDO $pdo, int $userId): bool
{
    $query = $pdo->prepare(
        "SELECT 1
         FROM user_roles ur
         INNER JOIN roles r ON r.id = ur.role_id
         INNER JOIN users u ON u.id = ur.user_id
         WHERE ur.user_id = :id
           AND r.role_key = 'super_admin'
           AND r.is_system = 1
           AND u.status = 1
           AND u.deleted_at IS NULL
         LIMIT 1"
    );

    $query->execute(["id" => $userId]);

    return (bool) $query->fetchColumn();
}

function protectUser(
    PDO $pdo,
    int $actorId,
    int $targetId
): void {
    if (
        isSuperAdmin($pdo, $targetId) &&
        $actorId !== $targetId
    ) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        sendResponse(403, [
            "success" => false,
            "message" => "Super Administrator hesabi korunmaktadir."
        ]);
    }
}

function requireSuperAdmin(PDO $pdo, int $userId): void
{
    if (!isSuperAdmin($pdo, $userId)) {
        sendResponse(403, [
            "success" => false,
            "message" => "Bu islem Super Administrator yetkisi gerektirir."
        ]);
    }
}