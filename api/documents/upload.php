<?php
declare(strict_types=1);

require_once __DIR__ . "/../../config/database.php";
require_once __DIR__ . "/../../includes/document_storage.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    sendResponse(405, ["success" => false]);
}

$user = documentAuthorize($pdo, "documents.upload");
$userId = (int)$user["id"];
$folderId = filter_var($_POST["folder_id"] ?? 0, FILTER_VALIDATE_INT);
if ($folderId === false || $folderId < 0) {
    sendResponse(400, ["success" => false]);
}
if ($folderId > 0) {
    $check = $pdo->prepare("SELECT id FROM document_folders WHERE id = ? AND owner_id = ?");
    $check->execute([$folderId, $userId]);
    if (!$check->fetch()) {
        sendResponse(404, ["success" => false, "message" => "Klasor bulunamadi."]);
    }
}
$file = $_FILES["file"] ?? null;

if (!$file || $file["error"] !== UPLOAD_ERR_OK ||
    !is_uploaded_file($file["tmp_name"])) {
    sendResponse(400, [
        "success" => false,
        "message" => "Dosya yuklenemedi."
    ]);
}

$size = filesize($file["tmp_name"]);

if (!$size || $size > 10 * 1024 * 1024) {
    sendResponse(413, [
        "success" => false,
        "message" => "Dosya en fazla 10 MB olabilir."
    ]);
}

$name = basename(str_replace("\\", "/", $file["name"]));
$ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));

$allowed = [
    "pdf" => ["application/pdf"],
    "png" => ["image/png"],
    "jpg" => ["image/jpeg"],
    "jpeg" => ["image/jpeg"],
    "docx" => ["application/vnd.openxmlformats-officedocument.wordprocessingml.document"],
    "xlsx" => ["application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"]
];

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($file["tmp_name"]);

if (!isset($allowed[$ext]) ||
    !in_array($mime, $allowed[$ext], true) ||
    strlen($name) > 255 ||
    preg_match('/[\x00-\x1F\x7F]/', $name)) {
    sendResponse(415, [
        "success" => false,
        "message" => "Gecersiz dosya turu veya adi."
    ]);
}

$storageName = bin2hex(random_bytes(32));
$path = documentStoragePath() . "/" . $storageName;

if (!move_uploaded_file($file["tmp_name"], $path)) {
    sendResponse(500, ["success" => false]);
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        "INSERT INTO documents
        (owner_id, folder_id, original_name, storage_name, mime_type, file_size)
        VALUES (?, ?, ?, ?, ?, ?)"
    );

    $stmt->execute([
        $userId, $folderId ?: null, $name, $storageName, $mime, $size
    ]);

    $id = (int)$pdo->lastInsertId();
    documentLog($pdo, $userId, "document.upload", $id);
    $pdo->commit();

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    unlink($path);
    sendResponse(500, [
        "success" => false,
        "message" => "Belge kaydedilemedi."
    ]);
}

sendResponse(201, [
    "success" => true,
    "id" => $id,
    "message" => "Belge yuklendi."
]);
