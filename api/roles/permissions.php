<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/role_helpers.php';

$method = $_SERVER['REQUEST_METHOD'];

try {

    // ROL YETKİLERİNİ GÖRÜNTÜLEME

    if ($method === 'GET') {

        roleAuthorize($pdo);

        $roleId = roleId($_GET['role_id'] ?? null);

        $role = roleFind($pdo, $roleId);

        $stmt = $pdo->prepare(
            'SELECT
                p.id,
                p.module_id,
                p.permission_key,
                p.NAME AS name,
                p.description,

                CASE
                    WHEN rp.role_id IS NULL THEN 0
                    ELSE 1
                END AS assigned

             FROM permissions p

             LEFT JOIN role_permissions rp
                ON rp.permission_id = p.id
                AND rp.role_id = ?

             ORDER BY p.permission_key'
        );

        $stmt->execute([$roleId]);

        $permissions = $stmt->fetchAll(PDO::FETCH_ASSOC);

        roleSuccess([
            'message' => 'Rol yetkileri getirildi.',
            'role' => $role,
            'total' => count($permissions),
            'permissions' => $permissions
        ]);
    }

    // ROL YETKİLERİNİ GÜNCELLEME

    if ($method === 'PUT') {

        roleAuthorize($pdo, true);

        $data = roleBody();

        $roleId = roleId($data['role_id'] ?? null);

        $permissionIds = $data['permission_ids'] ?? null;

        if (!is_array($permissionIds) ||
            !array_is_list($permissionIds) ||
            count($permissionIds) > 1000) {
            roleError(400, 'Yetki listesi geçersiz.');
        }

        $ids = [];

        foreach ($permissionIds as $permissionId) {
            $ids[] = roleId($permissionId);
        }

        $ids = array_values(array_unique($ids));

        $pdo->beginTransaction();

        $role = roleFind($pdo, $roleId, true);

        if ((int) $role['is_system'] === 1) {
            $pdo->rollBack();

            roleError(
                403,
                'Sistem rollerinin yetkileri değiştirilemez.'
            );
        }

        // Gönderilen yetkilerin gerçekten var olduğunu kontrol et.

        if (count($ids) > 0) {

            $placeholders = implode(
                ',',
                array_fill(0, count($ids), '?')
            );

            $stmt = $pdo->prepare(
                "SELECT COUNT(*)
                 FROM permissions
                 WHERE id IN ($placeholders)"
            );

            $stmt->execute($ids);

            if ((int) $stmt->fetchColumn() !== count($ids)) {
                $pdo->rollBack();
                roleError(400, 'Geçersiz yetki numarası.');
            }
        }

        // Önceki yetki atamalarını kaldır.

        $stmt = $pdo->prepare(
            'DELETE FROM role_permissions
             WHERE role_id = ?'
        );

        $stmt->execute([$roleId]);

        // Yeni yetkileri kaydet.

        $stmt = $pdo->prepare(
            'INSERT INTO role_permissions
             (role_id, permission_id)
             VALUES (?, ?)'
        );

        foreach ($ids as $permissionId) {

            $stmt->execute([
                $roleId,
                $permissionId
            ]);
        }

        $pdo->commit();

        roleSuccess([
            'message' => 'Rol yetkileri başarıyla güncellendi.',
            'role_id' => $roleId,
            'permission_count' => count($ids),
            'permission_ids' => $ids
        ]);
    }

    header('Allow: GET, PUT');

    roleError(405, 'Geçersiz istek yöntemi.');

} catch (Throwable $e) {
    roleFailure($pdo, $e);
}