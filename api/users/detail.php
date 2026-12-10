
<?php

/**
 * VYRON - Kullanıcı Detay API
 * Endpoint: GET /api/users/detail.php?id=1
 */

require_once __DIR__ . "/../../includes/response.php";

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    header("Allow: GET");

    sendResponse(405, [
        "success" => false,
        "message" => "Geçersiz istek yöntemi."
    ]);
}

try {

    require_once __DIR__ . "/../../config/database.php";
    require_once __DIR__ . "/../../includes/auth.php";
    require_once __DIR__ . "/../../includes/permissions.php";

    $user = getAuthenticatedUser($pdo);

    if (!$user) {
        sendResponse(401, [
            "success" => false,
            "message" => "Geçersiz oturum."
        ]);
    }

    if (!hasPermission($pdo, $user["id"], "users.view")) {
        sendResponse(403, [
            "success" => false,
            "message" => "Kullanıcı görüntüleme yetkiniz yok."
        ]);
    }

    $id = filter_var(
        $_GET["id"] ?? null,
        FILTER_VALIDATE_INT
    );

    if (!$id || $id < 1) {
        sendResponse(422, [
            "success" => false,
            "message" => "Geçersiz kullanıcı numarası."
        ]);
    }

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
         WHERE id = :id
           AND deleted_at IS NULL
         LIMIT 1"
    );

    $query->execute(["id" => $id]);

    $selectedUser = $query->fetch(PDO::FETCH_ASSOC);

    if (!$selectedUser) {
        sendResponse(404, [
            "success" => false,
            "message" => "Kullanıcı bulunamadı."
        ]);
    }

    sendResponse(200, [
        "success" => true,
        "message" => "Kullanıcı bilgileri getirildi.",
        "user" => $selectedUser
    ]);

} catch (Throwable $e) {

    error_log("VYRON Users Detail: " . $e->getMessage());

    sendResponse(500, [
        "success" => false,
        "message" => "Sunucu hatası oluştu."
    ]);
}

