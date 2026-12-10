<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/permissions.php';
require_once __DIR__ . '/response.php';
require_once __DIR__ . '/response.php';

function roleError(int $status, string $message): void
{
    sendResponse($status, [
        'success' => false,
        'message' => $message
    ]);
}

function roleSuccess(array $data = [], int $status = 200): void
{
    sendResponse($status, array_merge([
        'success' => true
    ], $data));
}

function roleMethod(string $method): void
{
    if ($_SERVER['REQUEST_METHOD'] !== $method) {
        header('Allow: ' . $method);
        roleError(405, 'Geçersiz istek yöntemi.');
    }
}

function roleAuthorize(PDO $pdo, bool $write = false): array
{
    $user = getAuthenticatedUser($pdo);

    if (!$user) {
        roleError(401, 'Oturum açmanız gerekiyor.');
    }

    $stmt = $pdo->prepare(
        'SELECT id FROM users
         WHERE id = ? AND status = 1
         AND deleted_at IS NULL'
    );

    $stmt->execute([$user['id']]);

    if (!$stmt->fetchColumn()) {
        roleError(401, 'Hesabınız aktif değil.');
    }

    $permission = $write ? 'roles.manage' : 'roles.view';

    if (!hasPermission($pdo, (int) $user['id'], $permission)) {
        roleError(403, 'Bu işlem için yetkiniz yok.');
    }

    // İlk sürümde rol değişiklikleri yalnızca Super Admin.
    if ($write) {
        $stmt = $pdo->prepare(
            "SELECT 1
             FROM user_roles ur
             INNER JOIN roles r ON r.id = ur.role_id
             WHERE ur.user_id = ?
             AND r.role_key = 'super_admin'
             AND r.is_system = 1"
        );

        $stmt->execute([$user['id']]);

        if (!$stmt->fetchColumn()) {
            roleError(403, 'Super Administrator yetkisi gerekiyor.');
        }
    }

    return $user;
}

function roleBody(): array
{
    try {
        $data = json_decode(
            file_get_contents('php://input'),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
    } catch (JsonException $e) {
        roleError(400, 'Geçersiz JSON verisi.');
    }

    if (!is_array($data)) {
        roleError(400, 'Geçersiz istek verisi.');
    }

    return $data;
}

function roleId($value): int
{
    $id = filter_var(
        $value,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if ($id === false) {
        roleError(400, 'Geçersiz kayıt numarası.');
    }

    return (int) $id;
}

function roleFind(PDO $pdo, int $id, bool $lock = false): array
{
    $sql = 'SELECT id, role_key, NAME AS name,
            description, is_system, created_at
            FROM roles WHERE id = ?';

    if ($lock) {
        $sql .= ' FOR UPDATE';
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id]);

    $role = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$role) {
        roleError(404, 'Rol bulunamadı.');
    }

    return $role;
}

function roleText(
    array $data,
    string $key,
    int $max,
    bool $required = true
): string {
    $value = $data[$key] ?? '';

    if (!is_string($value)) {
        roleError(400, 'Geçersiz alan: ' . $key);
    }

    $value = trim($value);

    if (($required && $value === '') ||
        mb_strlen($value, 'UTF-8') > $max) {
        roleError(400, 'Geçersiz alan: ' . $key);
    }

    return $value;
}

function roleFailure(PDO $pdo, Throwable $e): void
{
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('VYRON Roles: ' . $e->getMessage());

    if ($e instanceof PDOException &&
        (int) ($e->errorInfo[1] ?? 0) === 1062) {
        roleError(409, 'Bu kayıt zaten mevcut.');
    }

    roleError(500, 'Rol işlemi sırasında bir hata oluştu.');
}