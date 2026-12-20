<?php
declare(strict_types=1);
ob_start();
ini_set("display_errors", "0");
ini_set("zlib.output_compression", "0");


require_once __DIR__ . "/../../config/database.php";
require_once __DIR__ . "/../../includes/document_storage.php";

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    sendResponse(405, ["success" => false]);
}

$user = documentAuthorize($pdo, "documents.download");
$userId = (int)$user["id"];
$id = (int)($_GET["id"] ?? 0);

$document = documentFind($pdo, $id, $userId);

if (!preg_match('/^[a-f0-9]{64}$/D', $document["storage_name"])) {
    sendResponse(500, ["success" => false]);
}

$path = documentStoragePath() . "/" . $document["storage_name"];

if (!is_file($path) || !is_readable($path)) {
    sendResponse(404, [
        "success" => false,
        "message" => "Dosya bulunamadi."
    ]);
}

documentLog($pdo, $userId, "document.download", $id);

while (ob_get_level() > 0) {
    ob_end_clean();
}
clearstatcache(true, $path);

header("Content-Type: application/octet-stream");
header("X-Content-Type-Options: nosniff");
header("Cache-Control: no-store");
header("Content-Length: " . filesize($path));
header("Content-Disposition: attachment; filename*=UTF-8''" .
    rawurlencode($document["original_name"]));

readfile($path);
exit;
