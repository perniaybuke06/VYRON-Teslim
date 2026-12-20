<?php
declare(strict_types=1);

require_once __DIR__ . "/../../config/database.php";
require_once __DIR__ . "/../../includes/document_storage.php";

$method = $_SERVER["REQUEST_METHOD"];

if ($method === "GET") {
    $user = documentAuthorize($pdo, "documents.view");

    $stmt = $pdo->prepare(
        "SELECT id, parent_id, name, created_at
         FROM document_folders
         WHERE owner_id = ?
         ORDER BY name"
    );

    $stmt->execute([(int)$user["id"]]);

    sendResponse(200, [
        "success" => true,
        "folders" => $stmt->fetchAll(PDO::FETCH_ASSOC)
    ]);
}

if ($method !== "POST") {
    sendResponse(405, ["success" => false]);
}

$user = documentAuthorize($pdo, "folders.manage");
$userId = (int)$user["id"];

$data = json_decode(file_get_contents("php://input"), true);

if (!is_array($data)) {
    sendResponse(400, ["success" => false]);
}

$action = $data["action"] ?? "";
$id = filter_var($data["id"] ?? 0, FILTER_VALIDATE_INT);
$parent = filter_var($data["parent_id"] ?? 0, FILTER_VALIDATE_INT);
$name = is_string($data["name"] ?? null)
    ? trim($data["name"]) : "";

function folderCheck(PDO $pdo, int $id, int $owner): void
{
    $stmt = $pdo->prepare(
        "SELECT id FROM document_folders
         WHERE id = ? AND owner_id = ?"
    );

    $stmt->execute([$id, $owner]);

    if (!$stmt->fetch()) {
        sendResponse(404, [
            "success" => false,
            "message" => "Klasor bulunamadi."
        ]);
    }
}

if (in_array($action, ["create", "rename"], true)) {
    if ($name === "" || strlen($name) > 150 ||
        preg_match('/[<>:"\/\\\\|?*\x00-\x1F]/', $name) ||
        $name === "." || $name === "..") {
        sendResponse(400, [
            "success" => false,
            "message" => "Gecersiz klasor adi."
        ]);
    }
}

try {
    if ($action === "create") {
        if ($parent === false || $parent < 0) {
            sendResponse(400, ["success" => false]);
        }

        if ($parent > 0) {
            folderCheck($pdo, $parent, $userId);
        }

        $stmt = $pdo->prepare(
            "INSERT INTO document_folders
             (owner_id, parent_id, name)
             VALUES (?, ?, ?)"
        );

        $stmt->execute([
            $userId, $parent ?: null, $name
        ]);

        $id = (int)$pdo->lastInsertId();

    } elseif ($action === "rename") {
        if (!$id || $id < 1) {
            sendResponse(400, ["success" => false]);
        }

        folderCheck($pdo, $id, $userId);

        $stmt = $pdo->prepare(
            "UPDATE document_folders SET name = ?
             WHERE id = ? AND owner_id = ?"
        );

        $stmt->execute([$name, $id, $userId]);

    } elseif ($action === "delete") {
        if (!$id || $id < 1) {
            sendResponse(400, ["success" => false]);
        }

        folderCheck($pdo, $id, $userId);

        $stmt = $pdo->prepare(
            "DELETE FROM document_folders
             WHERE id = ? AND owner_id = ?"
        );

        $stmt->execute([$id, $userId]);

    } else {
        sendResponse(400, [
            "success" => false,
            "message" => "Gecersiz islem."
        ]);
    }

} catch (PDOException $e) {
    if ((string)$e->getCode() === "23000") {
        sendResponse(409, [
            "success" => false,
            "message" => "Klasor bos degil veya iliskili kayit degisti."
        ]);
    }

    sendResponse(500, [
        "success" => false,
        "message" => "Klasor islemi basarisiz."
    ]);
}

sendResponse(200, [
    "success" => true,
    "id" => $id,
    "message" => "Klasor islemi tamamlandi."
]);
