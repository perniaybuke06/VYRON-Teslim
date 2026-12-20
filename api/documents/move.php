<?php
declare(strict_types=1);

require_once __DIR__ . "/../../config/database.php";
require_once __DIR__ . "/../../includes/document_storage.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    sendResponse(405, ["success" => false]);
}

$user = documentAuthorize($pdo, "documents.update");
$userId = (int)$user["id"];

$data = json_decode(file_get_contents("php://input"), true);

if (!is_array($data)) {
    sendResponse(400, ["success" => false]);
}

$id = filter_var($data["id"] ?? 0, FILTER_VALIDATE_INT);
$folderId = filter_var(
    $data["folder_id"] ?? 0, FILTER_VALIDATE_INT
);

if (!$id || $id < 1 || $folderId === false || $folderId < 0) {
    sendResponse(400, ["success" => false]);
}

$document = documentFind($pdo, $id, $userId);
$ownerId = (int)$document["owner_id"];

if ($folderId > 0) {
    $stmt = $pdo->prepare(
        "SELECT id FROM document_folders
         WHERE id = ? AND owner_id = ?"
    );

    $stmt->execute([$folderId, $ownerId]);

    if (!$stmt->fetch()) {
        sendResponse(404, [
            "success" => false,
            "message" => "Hedef klasor bulunamadi."
        ]);
    }
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        "UPDATE documents SET folder_id = ?
         WHERE id = ? AND owner_id = ?
         AND deleted_at IS NULL"
    );

    $stmt->execute([
        $folderId ?: null, $id, $ownerId
    ]);

    documentLog($pdo, $userId, "document.move", $id);

    $pdo->commit();

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    sendResponse(500, [
        "success" => false,
        "message" => "Belge tasinamadi."
    ]);
}

sendResponse(200, [
    "success" => true,
    "message" => "Belge tasindi."
]);
