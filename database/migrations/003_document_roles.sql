INSERT IGNORE INTO role_permissions
(role_id, permission_id)
SELECT r.id, p.id
FROM roles r
CROSS JOIN permissions p
WHERE r.role_key IN ('super_admin','admin','manager','user')
AND p.permission_key IN (
    'documents.view',
    'documents.upload',
    'documents.download',
    'documents.update',
    'documents.delete',
    'folders.manage'
);

INSERT IGNORE INTO role_permissions
(role_id, permission_id)
SELECT r.id, p.id
FROM roles r
CROSS JOIN permissions p
WHERE r.role_key = 'super_admin'
AND p.permission_key = 'documents.manage_all';
