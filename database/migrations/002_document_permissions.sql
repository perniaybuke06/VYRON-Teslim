INSERT IGNORE INTO modules
(module_key, name, description, is_active, sort_order)
VALUES
('documents', 'Belge Yonetimi', 'Dosya ve klasor yonetimi', 1, 70);

SET @module_id = (
    SELECT id FROM modules
    WHERE module_key = 'documents'
);

INSERT IGNORE INTO permissions
(module_id, permission_key, name, description)
VALUES
(@module_id, 'documents.view', 'Belge Goruntuleme', 'Belgeleri listeleme'),
(@module_id, 'documents.upload', 'Belge Yukleme', 'Yeni dosya yukleme'),
(@module_id, 'documents.download', 'Belge Indirme', 'Dosya indirme'),
(@module_id, 'documents.update', 'Belge Duzenleme', 'Belge bilgilerini duzenleme'),
(@module_id, 'documents.delete', 'Belge Silme', 'Belge silme'),
(@module_id, 'folders.manage', 'Klasor Yonetimi', 'Klasor olusturma ve duzenleme'),
(@module_id, 'documents.manage_all', 'Tum Belgeleri Yonetme', 'Diger kullanicilarin belgelerini yonetme');
