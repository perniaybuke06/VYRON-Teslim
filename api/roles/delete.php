<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/role_helpers.php';

roleMethod('DELETE');

try {
    roleAuthorize($pdo, true);

    $data = roleBody();
    $id = roleId($data['id'] ?? null);

    $pdo->beginTransaction();

    $role = roleFind($pdo, $id, true);

    if ((int) $role['is_system'] === 1) {
        $pdo->rollBack();
        roleError(403, 'Sistem rolleri silinemez.');
    }

    $stmt = $pdo->prepare(
        'SELECT COUNT(*)
         FROM user_roles
         WHERE role_id = ?'
    );

    $stmt->execute([$id]);

    if ((int) $stmt->fetchColumn() > 0) {
        $pdo->rollBack();

        roleError(
            409,
            'Kullanıcılara atanmış roller silinemez.'
        );
    }

    $stmt = $pdo->prepare(
        'DELETE FROM role_permissions
         WHERE role_id = ?'
    );

    $stmt->execute([$id]);

    $stmt = $pdo->prepare(
        'DELETE FROM roles WHERE id = ?'
    );

    $stmt->execute([$id]);

    $pdo->commit();

    roleSuccess([
        'message' => 'Rol başarıyla silindi.',
        'role_id' => $id
    ]);

} catch (Throwable $e) {
    roleFailure($pdo, $e);
}