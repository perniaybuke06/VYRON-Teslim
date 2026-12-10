 
<?php

header("Content-Type: application/json; charset=utf-8");

require_once __DIR__ . "/../../config/database.php";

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

// Authorization başlığını al.
$headers = function_exists("getallheaders")
    ? getallheaders()
    : [];

$authorization = $headers["Authorization"]
    ?? $headers["authorization"]
    ?? $_SERVER["HTTP_AUTHORIZATION"]
    ?? "";

// Bearer token kontrolü.
if (!preg_match('/^Bearer\s+(.+)$/i', trim($authorization), $matches)) {
    response(401, [
        "success" => false,
        "message" => "Oturum tokenı bulunamadı."
    ]);
}

$token = trim($matches[1]);
$tokenHash = hash("sha256", $token);

try {

    // Oturumu bul.
    $query = $pdo->prepare(
        "SELECT id
         FROM user_sessions
         WHERE token_hash = :token_hash
           AND revoked_at IS NULL
         LIMIT 1"
    );

    $query->execute([
        "token_hash" => $tokenHash
    ]);

    $session = $query->fetch();

    if (!$session) {
        response(401, [
            "success" => false,
            "message" => "Geçerli bir oturum bulunamadı."
        ]);
    }

    // Oturumu kapat.
    $update = $pdo->prepare(
        "UPDATE user_sessions
         SET revoked_at = NOW()
         WHERE id = :id"
    );

    $update->execute([
        "id" => $session["id"]
    ]);

    response(200, [
        "success" => true,
        "message" => "Çıkış başarıyla yapıldı."
    ]);

} catch (PDOException $e) {

    error_log($e->getMessage());

    response(500, [
        "success" => false,
        "message" => "Çıkış işlemi sırasında hata oluştu."
    ]);
}
