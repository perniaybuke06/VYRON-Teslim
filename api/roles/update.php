<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/role_helpers.php';

roleMethod('PUT');

try {
    roleAuthorize($pdo, true);

    $data = roleBody();

    $id = roleId($data['id'] ?? null);
    $name = roleText($data, 'name', 100);
    $description = roleText($data, 'description', 255, false);

    $pdo->beginTransaction();

    $role = roleFind($pdo, $id, true);

    if ((int) $role['is_system'] === 1) {
        $pdo->rollBack();
        roleError(403, 'Sistem rolleri değiştirilemez.');
    }

    $stmt = $pdo->prepare(
        'UPDATE roles
         SET NAME = ?, description = ?
         WHERE id = ?'
    );

    $stmt->execute([
        $name,
        $description,
        $id
    ]);

    $pdo->commit();

    roleSuccess([
        'message' => 'Rol başarıyla güncellendi.',
        'role' => roleFind($pdo, $id)
    ]);

} catch (Throwable $e) {
    roleFailure($pdo, $e);
}