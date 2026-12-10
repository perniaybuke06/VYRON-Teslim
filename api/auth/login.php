 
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

// JSON verisini al.
$data = json_decode(file_get_contents("php://input"), true);

if (!is_array($data)) {
    response(400, [
        "success" => false,
        "message" => "Geçersiz JSON verisi."
    ]);
}

$username = trim($data["username"] ?? "");
$password = $data["password"] ?? "";

if ($username === "" || $password === "") {
    response(400, [
        "success" => false,
        "message" => "Kullanıcı adı ve şifre zorunludur."
    ]);
}

try {

    // Kullanıcıyı bul.
    $query = $pdo->prepare(
        "SELECT id, username, email, password_hash, status
         FROM users
         WHERE username = :username
         LIMIT 1"
    );

    $query->execute([
        "username" => $username
    ]);

    $user = $query->fetch();

    // Şifreyi doğrula.
    if (!$user || !password_verify($password, $user["password_hash"])) {
        response(401, [
            "success" => false,
            "message" => "Kullanıcı adı veya şifre hatalı."
        ]);
    }

    // Hesap durumunu kontrol et.
    if ((int)$user["status"] !== 1) {
        response(403, [
            "success" => false,
            "message" => "Bu hesap aktif değil."
        ]);
    }

    // Güvenli oturum tokenı üret.
    $token = bin2hex(random_bytes(32));

    // Tokenın SHA-256 özetini oluştur.
    $tokenHash = hash("sha256", $token);

    // Oturumu veritabanına kaydet.
    $session = $pdo->prepare(
        "INSERT INTO user_sessions
        (user_id, token_hash, ip_address, user_agent, expires_at)
        VALUES
        (:user_id, :token_hash, :ip_address, :user_agent,
         DATE_ADD(NOW(), INTERVAL 30 DAY))"
    );

    $session->execute([
        "user_id" => $user["id"],
        "token_hash" => $tokenHash,
        "ip_address" => $_SERVER["REMOTE_ADDR"] ?? null,
        "user_agent" => substr($_SERVER["HTTP_USER_AGENT"] ?? "", 0, 500)
    ]);

    // Son giriş tarihini güncelle.
    $update = $pdo->prepare(
        "UPDATE users
         SET last_login_at = NOW()
         WHERE id = :id"
    );

    $update->execute([
        "id" => $user["id"]
    ]);

    response(200, [
        "success" => true,
        "message" => "Giriş başarılı.",
        "token" => $token,
        "token_type" => "Bearer",
        "expires_in" => 2592000,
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
        "message" => "Giriş işlemi sırasında bir hata oluştu."
    ]);
}
