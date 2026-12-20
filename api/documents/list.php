<?php

declare(strict_types=1);

require_once __DIR__ . "/../../config/database.php";
require_once __DIR__ . "/../../includes/document_storage.php";

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    sendResponse(405, ["success" => false]);
}

$user = documentAuthorize($pdo, "documents.view");
$userId = (int)$user["id"];
$search = trim((string)($_GET["q"] ?? ""));

$sql = "SELECT id, folder_id, owner_id,
        original_name, mime_type, file_size, created_at
        FROM documents
        WHERE deleted_at IS NULL";

$params = [];

if (!hasPermission($pdo, $userId, "documents.manage_all")) {
    $sql .= " AND owner_id = ?";
    $params[] = $userId;
}

if (isset($_GET["folder_id"])) {
    $folderId = filter_var($_GET["folder_id"], FILTER_VALIDATE_INT);
    if ($folderId === false || $folderId < 0) {
        sendResponse(400, ["success" => false]);
    }
    if ($folderId === 0) {
        $sql .= " AND folder_id IS NULL";
    } else {
        $sql .= " AND folder_id = ?";
        $params[] = $folderId;
    }
}

if ($search !== "") {
    $sql .= " AND original_name LIKE ?";
    $params[] = "%" . $search . "%";
}

$sql .= " ORDER BY created_at DESC, id DESC LIMIT 200";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

sendResponse(200, [
    "success" => true,
    "documents" => $stmt->fetchAll(PDO::FETCH_ASSOC)
]);
