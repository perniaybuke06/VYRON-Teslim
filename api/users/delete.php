
<?php

/**
 * VYRON - Kullanıcı Silme API
 * Endpoint: DELETE /api/users/delete.php
 */

require_once __DIR__ . "/../../includes/response.php";

if ($_SERVER["REQUEST_METHOD"] !== "DELETE") {
    header("Allow: DELETE");

    sendResponse(405, [
        "success" => false,
        "message" => "Geçersiz istek yöntemi."
    ]);
}

try {

    require_once __DIR__ . "/../../config/database.php";
    require_once __DIR__ . "/../../includes/auth.php";
    require_once __DIR__ . "/../../includes/permissions.php";
    require_once __DIR__ . "/../../includes/security.php";

    $user = getAuthenticatedUser($pdo);

    if (!$user) {
        sendResponse(401, [
            "success" => false,
            "message" => "Geçersiz oturum."
        ]);
    }

    if (!hasPermission($pdo, $user["id"], "users.delete")) {
        sendResponse(403, [
            "success" => false,
            "message" => "Kullanıcı silme yetkiniz yok."
        ]);
    }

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

    $id = filter_var(
        $data["id"] ?? null,
        FILTER_VALIDATE_INT
    );

    if (!$id || $id < 1) {
        sendResponse(422, [
            "success" => false,
            "message" => "Geçersiz kullanıcı numarası."
        ]);
    }

    // Kullanıcı kendi hesabını silemez.
    if ($id === (int) $user["id"]) {
        sendResponse(422, [
            "success" => false,
            "message" => "Kendi hesabınızı silemezsiniz."
        ]);
    }

    $pdo->beginTransaction();
protectUser(
    $pdo,
    (int) $user["id"],
    (int) $id
);
    // Kullanıcıyı silinmiş olarak işaretle.
    $query = $pdo->prepare(
        "UPDATE users SET
            status = 0,
            deleted_at = NOW(),
            updated_at = NOW()
         WHERE id = :id
           AND deleted_at IS NULL"
    );

    $query->execute(["id" => $id]);

    if ($query->rowCount() === 0) {

        $pdo->rollBack();

        sendResponse(404, [
            "success" => false,
            "message" => "Kullanıcı bulunamadı veya zaten silinmiş."
        ]);
    }

    // Kullanıcının bütün aktif oturumlarını kapat.
    $sessions = $pdo->prepare(
        "UPDATE user_sessions
         SET revoked_at = NOW()
         WHERE user_id = :id
           AND revoked_at IS NULL"
    );

    $sessions->execute(["id" => $id]);

    $pdo->commit();

    sendResponse(200, [
        "success" => true,
        "message" => "Kullanıcı başarıyla silindi.",
        "user_id" => $id
    ]);

} catch (Throwable $e) {

    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log("VYRON Users Delete: " . $e->getMessage());

    sendResponse(500, [
        "success" => false,
        "message" => "Sunucu hatası oluştu."
    ]);
}

