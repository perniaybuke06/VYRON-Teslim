 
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

// Sadece POST isteğine izin ver.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    response(405, [
        "success" => false,
        "message" => "Sadece POST isteği kabul edilir."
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

// Gelen bilgileri al.
$username = trim($data["username"] ?? "");
$email = trim($data["email"] ?? "");
$password = $data["password"] ?? "";

// Alanları kontrol et.
if ($username === "" || $email === "" || $password === "") {
    response(400, [
        "success" => false,
        "message" => "Kullanıcı adı, e-posta ve şifre zorunludur."
    ]);
}

if (strlen($username) < 3 || strlen($username) > 50) {
    response(400, [
        "success" => false,
        "message" => "Kullanıcı adı 3-50 karakter arasında olmalıdır."
    ]);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    response(400, [
        "success" => false,
        "message" => "Geçerli bir e-posta adresi girin."
    ]);
}

if (strlen($password) < 8) {
    response(400, [
        "success" => false,
        "message" => "Şifre en az 8 karakter olmalıdır."
    ]);
}

try {

    // Kullanıcı adı veya e-posta kayıtlı mı?
    $check = $pdo->prepare(
        "SELECT id FROM users
         WHERE username = :username OR email = :email
         LIMIT 1"
    );

    $check->execute([
        "username" => $username,
        "email" => $email
    ]);

    if ($check->fetch()) {
        response(409, [
            "success" => false,
            "message" => "Bu kullanıcı adı veya e-posta zaten kayıtlı."
        ]);
    }

    // Şifreyi güvenli şekilde hash'le.
    $passwordHash = password_hash(
        $password,
        PASSWORD_DEFAULT
    );

    // Kullanıcıyı veritabanına ekle.
    $insert = $pdo->prepare(
        "INSERT INTO users
        (username, email, password_hash)
        VALUES
        (:username, :email, :password_hash)"
    );

    $insert->execute([
        "username" => $username,
        "email" => $email,
        "password_hash" => $passwordHash
    ]);

    response(201, [
        "success" => true,
        "message" => "Kullanıcı başarıyla oluşturuldu.",
        "user_id" => (int) $pdo->lastInsertId()
    ]);

} catch (PDOException $e) {

    error_log($e->getMessage());

    response(500, [
        "success" => false,
        "message" => "Kullanıcı oluşturulurken bir hata oluştu."
    ]);
}
