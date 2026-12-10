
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

// Authorization başlığını al.
$headers = function_exists("getallheaders")
    ? getallheaders()
    : [];

$authorization = $headers["Authorization"]
    ?? $headers["authorization"]
    ?? $_SERVER["HTTP_AUTHORIZATION"]
    ?? "";

if (!preg_match('/^Bearer\s+(.+)$/i', trim($authorization), $matches)) {
    response(401, [
        "success" => false,
        "message" => "Oturum tokenı bulunamadı."
    ]);
}

$token = trim($matches[1]);

// Tokenın SHA-256 özetini oluştur.
$tokenHash = hash("sha256", $token);

try {

    // Geçerli oturumu ve kullanıcıyı bul.
    $query = $pdo->prepare(
        "SELECT
            users.id,
            users.username,
            users.email,
            users.status
         FROM user_sessions
         INNER JOIN users
            ON users.id = user_sessions.user_id
         WHERE user_sessions.token_hash = :token_hash
           AND user_sessions.expires_at > NOW()
           AND user_sessions.revoked_at IS NULL
           AND users.status = 1
         LIMIT 1"
    );

    $query->execute([
        "token_hash" => $tokenHash
    ]);

    $user = $query->fetch();

    if (!$user) {
        response(401, [
            "success" => false,
            "message" => "Oturum geçersiz veya süresi dolmuş."
        ]);
    }

    response(200, [
        "success" => true,
        "message" => "Oturum doğrulandı.",
        "user" => [
            "id" => (int)$user["id"],
            "username" => $user["username"],
            "email" => $user["email"]
        ]
    ]);

} catch (PDOException $e) {

    error_log($e->getMessage());

    response(500, [
        "success" => false,
        "message" => "Oturum kontrolü sırasında hata oluştu."
    ]);
}
