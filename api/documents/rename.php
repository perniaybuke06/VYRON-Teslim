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
$name = is_string($data["name"] ?? null)
    ? trim($data["name"]) : "";

if (!$id || $id < 1 || $name === "" ||
    strlen($name) > 255 ||
    preg_match('/[<>:"\/\\\\|?*\x00-\x1F]/', $name)) {
    sendResponse(400, [
        "success" => false,
        "message" => "Gecersiz belge adi."
    ]);
}

$document = documentFind($pdo, $id, $userId);

$oldExt = strtolower(pathinfo(
    $document["original_name"], PATHINFO_EXTENSION
));

$newExt = strtolower(pathinfo(
    $name, PATHINFO_EXTENSION
));

if ($oldExt !== $newExt) {
    sendResponse(400, [
        "success" => false,
        "message" => "Dosya uzantisi degistirilemez."
    ]);
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        "UPDATE documents SET original_name = ?
         WHERE id = ? AND deleted_at IS NULL"
    );

    $stmt->execute([$name, $id]);

    documentLog($pdo, $userId, "document.rename", $id);

    $pdo->commit();

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    sendResponse(500, ["success" => false]);
}

sendResponse(200, [
    "success" => true,
    "message" => "Belge adi degistirildi."
]);
