 
<?php

/**
 * VYRON - Kullanıcı Ekleme API
 * Endpoint: POST /api/users/create.php
 */

header("Content-Type: application/json; charset=UTF-8");

function sendResponse(int $status, array $data): void
{
    http_response_code($status);

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

// İstek yöntemi kontrolü
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Allow: POST");

    sendResponse(405, [
        "success" => false,
        "message" => "Geçersiz istek yöntemi."
    ]);
}

try {

    // Gerekli dosyalar
    require_once __DIR__ . "/../../config/database.php";
    require_once __DIR__ . "/../../includes/auth.php";
    require_once __DIR__ . "/../../includes/permissions.php";

    // Kimlik doğrulama
    $user = getAuthenticatedUser($pdo);

    if (!$user) {
        sendResponse(401, [
            "success" => false,
            "message" => "Geçersiz veya süresi dolmuş oturum."
        ]);
    }

    // Kullanıcı ekleme yetkisi
    if (!hasPermission($pdo, $user["id"], "users.create")) {
        sendResponse(403, [
            "success" => false,
            "message" => "Kullanıcı ekleme yetkiniz yok."
        ]);
    }

    // JSON verilerini al
    $data = json_decode(
        file_get_contents("php://input"),
        true
    );

    if (!is_array($data)) {
        sendResponse(400, [
            "success" => false,
            "message" => "Geçersiz JSON verisi."
        ]);
    }

    // Veri türlerini kontrol et
    foreach (["username", "email", "password",
              "first_name", "last_name"] as $field) {

        if (isset($data[$field]) && !is_string($data[$field])) {
            sendResponse(422, [
                "success" => false,
                "message" => "Geçersiz alan: " . $field
            ]);
        }
    }

    // Kullanıcı bilgileri
    $username = trim($data["username"] ?? "");
    $email = trim($data["email"] ?? "");
    $password = $data["password"] ?? "";
    $firstName = trim($data["first_name"] ?? "");
    $lastName = trim($data["last_name"] ?? "");

    // Kullanıcı adı kontrolü
    if (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username)) {
        sendResponse(422, [
            "success" => false,
            "message" => "Kullanıcı adı 3-50 karakter olmalı; harf, rakam ve alt çizgi içermelidir."
        ]);
    }

    // E-posta kontrolü
    if (strlen($email) > 190 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL)) {

        sendResponse(422, [
            "success" => false,
            "message" => "Geçerli bir e-posta adresi giriniz."
        ]);
    }

    // Ad ve soyad kontrolü
    if (mb_strlen($firstName) > 100 ||
        mb_strlen($lastName) > 100) {

        sendResponse(422, [
            "success" => false,
            "message" => "Ad ve soyad en fazla 100 karakter olabilir."
        ]);
    }

    // Güçlü şifre kontrolü
    if (
        strlen($password) < 8 ||
        strlen($password) > 72 ||
        !preg_match('/[A-Z]/', $password) ||
        !preg_match('/[a-z]/', $password) ||
        !preg_match('/[0-9]/', $password) ||
        !preg_match('/[^a-zA-Z0-9]/', $password) ||
        strpos($password, "\0") !== false
    ) {
        sendResponse(422, [
            "success" => false,
            "message" => "Şifre 8-72 bayt olmalı; büyük harf, küçük harf, rakam ve özel karakter içermelidir."
        ]);
    }

    // Kullanıcı adı ve e-posta tekrar kontrolü
    $check = $pdo->prepare(
        "SELECT id
         FROM users
         WHERE username = :username
            OR email = :email
         LIMIT 1"
    );

    $check->execute([
        "username" => $username,
        "email" => $email
    ]);

    if ($check->fetch()) {
        sendResponse(409, [
            "success" => false,
            "message" => "Kullanıcı adı veya e-posta zaten kayıtlı."
        ]);
    }

    // Şifreyi güvenli şekilde hashle
    $passwordHash = password_hash(
        $password,
        PASSWORD_DEFAULT
    );

    // Kullanıcıyı veritabanına ekle
    $query = $pdo->prepare(
        "INSERT INTO users (
            username,
            email,
            password_hash,
            first_name,
            last_name,
            status
        ) VALUES (
            :username,
            :email,
            :password_hash,
            :first_name,
            :last_name,
            1
        )"
    );

    $query->execute([
        "username" => $username,
        "email" => $email,
        "password_hash" => $passwordHash,
        "first_name" => $firstName !== "" ? $firstName : null,
        "last_name" => $lastName !== "" ? $lastName : null
    ]);

    $newUserId = $pdo->lastInsertId();

    // Başarılı sonuç
    sendResponse(201, [
        "success" => true,
        "message" => "Kullanıcı başarıyla oluşturuldu.",
        "user" => [
            "id" => $newUserId,
            "username" => $username,
            "email" => $email,
            "first_name" => $firstName,
            "last_name" => $lastName,
            "status" => 1
        ]
    ]);

} catch (PDOException $e) {

    if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
        sendResponse(409, [
            "success" => false,
            "message" => "Kullanıcı adı veya e-posta zaten kayıtlı."
        ]);
    }

    error_log("VYRON Users Create: " . $e->getMessage());

    sendResponse(500, [
        "success" => false,
        "message" => "Sunucu hatası oluştu."
    ]);

} catch (Throwable $e) {

    error_log("VYRON Users Create: " . $e->getMessage());

    sendResponse(500, [
        "success" => false,
        "message" => "Sunucu hatası oluştu."
    ]);
}
