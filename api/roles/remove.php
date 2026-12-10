<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/role_helpers.php';

roleMethod('DELETE');

try {
    $currentUser = roleAuthorize($pdo, true);

    $data = roleBody();

    $userId = roleId($data['user_id'] ?? null);
    $roleId = roleId($data['role_id'] ?? null);

    if ($userId === (int) $currentUser['id']) {
        roleError(
            403,
            'Kendi hesabınızdan rol kaldıramazsınız.'
        );
    }

    $pdo->beginTransaction();

    $role = roleFind($pdo, $roleId, true);

    $stmt = $pdo->prepare(
        'SELECT 1
         FROM user_roles
         WHERE user_id = ?
         AND role_id = ?
         FOR UPDATE'
    );

    $stmt->execute([
        $userId,
        $roleId
    ]);

    if (!$stmt->fetchColumn()) {
        $pdo->rollBack();
        roleError(404, 'Rol ataması bulunamadı.');
    }

    if ($role['role_key'] === 'super_admin') {

        $stmt = $pdo->prepare(
            'SELECT u.id
             FROM users u
             INNER JOIN user_roles ur
                ON ur.user_id = u.id
             WHERE ur.role_id = ?
             AND u.id <> ?
             AND u.status = 1
             AND u.deleted_at IS NULL
             FOR UPDATE'
        );

        $stmt->execute([
            $roleId,
            $userId
        ]);

        if (!$stmt->fetchColumn()) {
            $pdo->rollBack();

            roleError(
                409,
                'Son aktif Super Administrator kaldırılamaz.'
            );
        }
    }

    $stmt = $pdo->prepare(
        'DELETE FROM user_roles
         WHERE user_id = ?
         AND role_id = ?'
    );

    $stmt->execute([
        $userId,
        $roleId
    ]);

    $pdo->commit();

    roleSuccess([
        'message' => 'Rol kullanıcıdan başarıyla kaldırıldı.',
        'user_id' => $userId,
        'role_id' => $roleId
    ]);

} catch (Throwable $e) {
    roleFailure($pdo, $e);
}