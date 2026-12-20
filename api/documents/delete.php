<?php
declare(strict_types=1);

require_once __DIR__ . "/../../config/database.php";
require_once __DIR__ . "/../../includes/document_storage.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    sendResponse(405, ["success" => false]);
}

$user = documentAuthorize($pdo, "documents.delete");
$userId = (int)$user["id"];

$data = json_decode(file_get_contents("php://input"), true);
$id = (int)($data["id"] ?? 0);

$document = documentFind($pdo, $id, $userId);

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        "UPDATE documents SET deleted_at = NOW()
         WHERE id = ? AND deleted_at IS NULL"
    );

    $stmt->execute([$id]);

    if ($stmt->rowCount() !== 1) {
        $pdo->rollBack();
        sendResponse(404, ["success" => false]);
    }

    documentLog($pdo, $userId, "document.delete", $id);
    $pdo->commit();

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    sendResponse(500, ["success" => false]);
}

sendResponse(200, [
    "success" => true,
    "message" => "Belge silindi."
]);
