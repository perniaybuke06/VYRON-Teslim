 
<?php

header("Content-Type: application/json; charset=utf-8");

require_once __DIR__ . "/../../config/database.php";
require_once __DIR__ . "/../../includes/auth.php";
require_once __DIR__ . "/../../includes/permissions.php";

function response(int $status, array $data): void
{
    http_response_code($status);

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
    );

    exit;
}

// Sadece POST isteği kabul edilir.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    response(405, [
        "success" => false,
        "message" => "Sadece POST isteği kabul edilir."
    ]);
}

// Kullanıcı oturumunu doğrula.
$user = getAuthenticatedUser($pdo);

if (!$user) {
    response(401, [
        "success" => false,
        "message" => "Oturum geçersiz veya süresi dolmuş."
    ]);
}

// JSON verisini oku.
$data = json_decode(file_get_contents("php://input"), true);

if (!is_array($data)) {
    response(400, [
        "success" => false,
        "message" => "Geçersiz JSON verisi."
    ]);
}

$permissionKey = trim($data["permission_key"] ?? "");

if ($permissionKey === "") {
    response(400, [
        "success" => false,
        "message" => "Yetki anahtarı zorunludur."
    ]);
}

try {

    // Kullanıcının yetkisini kontrol et.
    $allowed = hasPermission(
        $pdo,
        $user["id"],
        $permissionKey
    );

    response(200, [
        "success" => true,
        "user" => $user["username"],
        "permission" => $permissionKey,
        "allowed" => $allowed,
        "message" => $allowed
            ? "Bu işlem için yetkiniz var."
            : "Bu işlem için yetkiniz yok."
    ]);

} catch (PDOException $e) {

    error_log($e->getMessage());

    response(500, [
        "success" => false,
        "message" => "Yetki kontrolü sırasında hata oluştu."
    ]);
}
