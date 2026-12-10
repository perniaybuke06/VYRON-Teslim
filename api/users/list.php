  
<?php

/**
 * VYRON - Kullanıcı Listeleme API
 * Endpoint: GET /api/users/list.php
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

// Sadece GET isteğine izin ver.
if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    header("Allow: GET");

    sendResponse(405, [
        "success" => false,
        "message" => "Geçersiz istek yöntemi."
    ]);
}

try {

    // Gerekli dosyaları yükle.
    require_once __DIR__ . "/../../config/database.php";
    require_once __DIR__ . "/../../includes/auth.php";
    require_once __DIR__ . "/../../includes/permissions.php";

    // Kullanıcının kimliğini doğrula.
    $user = getAuthenticatedUser($pdo);

    if (!$user) {
        sendResponse(401, [
            "success" => false,
            "message" => "Geçersiz veya süresi dolmuş oturum."
        ]);
    }

    // Listeleme yetkisini kontrol et.
    if (!hasPermission($pdo, $user["id"], "users.view")) {
        sendResponse(403, [
            "success" => false,
            "message" => "Kullanıcıları görüntüleme yetkiniz yok."
        ]);
    }

    // Silinmemiş kullanıcıları getir.
    $query = $pdo->prepare(
        "SELECT
            id,
            username,
            email,
            first_name,
            last_name,
            status,
            email_verified_at,
            last_login_at,
            created_at,
            updated_at
         FROM users
         WHERE deleted_at IS NULL
         ORDER BY id DESC"
    );

    $query->execute();

    $users = $query->fetchAll(PDO::FETCH_ASSOC);

    // Kullanıcı bilgilerini JSON olarak döndür.
    sendResponse(200, [
        "success" => true,
        "message" => "Kullanıcılar başarıyla listelendi.",
        "total" => count($users),
        "users" => $users
    ]);

} catch (Throwable $e) {

    // Teknik hatayı sunucu kayıtlarına yaz.
    error_log("VYRON Users List: " . $e->getMessage());

    sendResponse(500, [
        "success" => false,
        "message" => "Sunucu hatası oluştu."
    ]);
}

