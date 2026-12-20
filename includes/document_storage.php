<?php

declare(strict_types=1);

require_once __DIR__ . "/document_helpers.php";

function documentStoragePath(): string
{
    $path = "C:/xampp/private/vyron/documents";

    if (!is_dir($path) || !is_writable($path)) {
        sendResponse(500, [
            "success" => false,
            "message" => "Belge depolama alanina erisilemiyor."
        ]);
    }

    return $path;
}

function documentFind(PDO $pdo, int $id, int $userId): array
{
    $stmt = $pdo->prepare(
        "SELECT * FROM documents
         WHERE id = ? AND deleted_at IS NULL"
    );

    $stmt->execute([$id]);
    $document = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$document || (
        (int)$document["owner_id"] !== $userId &&
        !hasPermission($pdo, $userId, "documents.manage_all")
    )) {
        sendResponse(404, [
            "success" => false,
            "message" => "Belge bulunamadi."
        ]);
    }

    return $document;
}
