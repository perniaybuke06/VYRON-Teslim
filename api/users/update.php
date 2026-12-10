 
<?php

/**
 * VYRON - Kullanıcı Güncelleme API
 * Endpoint: PUT /api/users/update.php
 */

require_once __DIR__ . "/../../includes/response.php";

if ($_SERVER["REQUEST_METHOD"] !== "PUT") {
    header("Allow: PUT");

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

    if (!hasPermission($pdo, $user["id"], "users.update")) {
        sendResponse(403, [
            "success" => false,
            "message" => "Kullanıcı güncelleme yetkiniz yok."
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

    foreach (["username", "email",
              "first_name", "last_name"] as $field) {

        if (!isset($data[$field]) ||
            !is_string($data[$field])) {

            sendResponse(422, [
                "success" => false,
                "message" => "Eksik veya geçersiz alan: " . $field
            ]);
        }
    }

    $username = trim($data["username"]);
    $email = trim($data["email"]);
    $firstName = trim($data["first_name"]);
    $lastName = trim($data["last_name"]);

    $status = $data["status"] ?? null;

    if (!in_array($status, [0, 1, "0", "1"], true)) {
        sendResponse(422, [
            "success" => false,
            "message" => "Hesap durumu 0 veya 1 olmalıdır."
        ]);
    }

    $status = (int) $status;

    if (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username)) {
        sendResponse(422, [
            "success" => false,
            "message" => "Geçersiz kullanıcı adı."
        ]);
    }

    if (strlen($email) > 190 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL)) {

        sendResponse(422, [
            "success" => false,
            "message" => "Geçersiz e-posta adresi."
        ]);
    }

    if (mb_strlen($firstName) > 100 ||
        mb_strlen($lastName) > 100) {

        sendResponse(422, [
            "success" => false,
            "message" => "Ad ve soyad en fazla 100 karakter olabilir."
        ]);
    }

    // Kullanıcı kendi hesabını pasifleştiremez.
    if ($id === (int) $user["id"] && $status === 0) {
        sendResponse(422, [
            "success" => false,
            "message" => "Kendi hesabınızı pasifleştiremezsiniz."
        ]);
    }

    $pdo->beginTransaction();
    protectUser(
    $pdo,
    (int) $user["id"],
    (int) $id
);

    $check = $pdo->prepare(
        "SELECT id, email
         FROM users
         WHERE id = :id
           AND deleted_at IS NULL
         FOR UPDATE"
    );

    $check->execute(["id" => $id]);

    $existingUser = $check->fetch(PDO::FETCH_ASSOC);

    if (!$existingUser) {
        $pdo->rollBack();

        sendResponse(404, [
            "success" => false,
            "message" => "Kullanıcı bulunamadı."
        ]);
    }

    $duplicate = $pdo->prepare(
        "SELECT id
         FROM users
         WHERE (username = :username OR email = :email)
           AND id != :id
         LIMIT 1"
    );

    $duplicate->execute([
        "username" => $username,
        "email" => $email,
        "id" => $id
    ]);

    if ($duplicate->fetch()) {
        $pdo->rollBack();

        sendResponse(409, [
            "success" => false,
            "message" => "Kullanıcı adı veya e-posta zaten kullanılıyor."
        ]);
    }

    $emailChanged = $existingUser["email"] !== $email;

    $query = $pdo->prepare(
        "UPDATE users SET
            username = :username,
            email = :email,
            first_name = :first_name,
            last_name = :last_name,
            status = :status,
            email_verified_at = CASE
                WHEN :email_changed = 1 THEN NULL
                ELSE email_verified_at
            END,
            updated_at = NOW()
         WHERE id = :id
           AND deleted_at IS NULL"
    );

    $query->execute([
        "username" => $username,
        "email" => $email,
        "first_name" => $firstName !== "" ? $firstName : null,
        "last_name" => $lastName !== "" ? $lastName : null,
        "status" => $status,
        "email_changed" => $emailChanged ? 1 : 0,
        "id" => $id
    ]);

    // Pasifleştirilen kullanıcının oturumlarını kapat.
    if ($status === 0) {

        $sessions = $pdo->prepare(
            "UPDATE user_sessions
             SET revoked_at = NOW()
             WHERE user_id = :id
               AND revoked_at IS NULL"
        );

        $sessions->execute(["id" => $id]);
    }

    $pdo->commit();

    sendResponse(200, [
        "success" => true,
        "message" => "Kullanıcı başarıyla güncellendi.",
        "user_id" => $id
    ]);

} catch (Throwable $e) {

    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    if ($e instanceof PDOException &&
        (int) ($e->errorInfo[1] ?? 0) === 1062) {

        sendResponse(409, [
            "success" => false,
            "message" => "Kullanıcı adı veya e-posta zaten kayıtlı."
        ]);
    }

    error_log("VYRON Users Update: " . $e->getMessage());

    sendResponse(500, [
        "success" => false,
        "message" => "Sunucu hatası oluştu."
    ]);
}
