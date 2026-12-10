 
<?php

/**
 * VYRON - Ortak kimlik doğrulama sistemi
 *
 * Geçerli Bearer token üzerinden kullanıcıyı bulur.
 * Kullanıcı bulunamazsa null döndürür.
 */

function getAuthenticatedUser(PDO $pdo): ?array
{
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
        return null;
    }

    $token = trim($matches[1]);

    // Tokenın SHA-256 özetini oluştur.
    $tokenHash = hash("sha256", $token);

    // Kullanıcı ve oturum bilgilerini kontrol et.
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
           AND users.deleted_at IS NULL
         LIMIT 1"
    );

    $query->execute([
        "token_hash" => $tokenHash
    ]);

    $user = $query->fetch();

    if (!$user) {
        return null;
    }

    $user["id"] = (int) $user["id"];

    return $user;
}
