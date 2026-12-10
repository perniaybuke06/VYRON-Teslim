<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/role_helpers.php';

roleMethod('POST');

try {
    roleAuthorize($pdo, true);

    $data = roleBody();

    $userId = roleId($data['user_id'] ?? null);
    $roleId = roleId($data['role_id'] ?? null);

    $pdo->beginTransaction();

    $role = roleFind($pdo, $roleId, true);

    $stmt = $pdo->prepare(
        'SELECT id, username, status
         FROM users
         WHERE id = ?
         AND deleted_at IS NULL
         FOR UPDATE'
    );

    $stmt->execute([$userId]);

    $targetUser = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$targetUser) {
        $pdo->rollBack();
        roleError(404, 'Kullanıcı bulunamadı.');
    }

    if ((int) $targetUser['status'] !== 1) {
        $pdo->rollBack();
        roleError(409, 'Pasif kullanıcıya rol atanamaz.');
    }

    $stmt = $pdo->prepare(
        'SELECT 1
         FROM user_roles
         WHERE user_id = ?
         AND role_id = ?'
    );

    $stmt->execute([
        $userId,
        $roleId
    ]);

    if ($stmt->fetchColumn()) {
        $pdo->rollBack();
        roleError(409, 'Bu rol kullanıcıya zaten atanmış.');
    }

    $stmt = $pdo->prepare(
        'INSERT INTO user_roles
         (user_id, role_id)
         VALUES (?, ?)'
    );

    $stmt->execute([
        $userId,
        $roleId
    ]);

    $pdo->commit();

    roleSuccess([
        'message' => 'Rol başarıyla atandı.',
        'user_id' => $userId,
        'username' => $targetUser['username'],
        'role_id' => $roleId,
        'role_key' => $role['role_key']
    ], 201);

} catch (Throwable $e) {
    roleFailure($pdo, $e);
}