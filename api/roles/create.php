<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/role_helpers.php';

roleMethod('POST');

try {
    roleAuthorize($pdo, true);

    $data = roleBody();

    $roleKey = roleText($data, 'role_key', 50);
    $name = roleText($data, 'name', 100);
    $description = roleText($data, 'description', 255, false);

    if (!preg_match('/^[a-z][a-z0-9_]{2,49}$/D', $roleKey)) {
        roleError(400, 'Rol kodu geçersiz.');
    }

    $stmt = $pdo->prepare(
        'SELECT id FROM roles WHERE role_key = ?'
    );

    $stmt->execute([$roleKey]);

    if ($stmt->fetchColumn()) {
        roleError(409, 'Bu rol kodu zaten kullanılıyor.');
    }

    $stmt = $pdo->prepare(
        'INSERT INTO roles
         (role_key, NAME, description, is_system)
         VALUES (?, ?, ?, 0)'
    );

    $stmt->execute([
        $roleKey,
        $name,
        $description
    ]);

    $id = (int) $pdo->lastInsertId();

    roleSuccess([
        'message' => 'Rol başarıyla oluşturuldu.',
        'role' => roleFind($pdo, $id)
    ], 201);

} catch (Throwable $e) {
    roleFailure($pdo, $e);
}