-- Run with the application database selected in phpMyAdmin.
SET @ddl = IF(EXISTS(SELECT 1 FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'divisions' AND column_name = 'full_name'),
    'SELECT 1', 'ALTER TABLE divisions ADD COLUMN full_name VARCHAR(255) NULL');
PREPARE stmt FROM @ddl;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @ddl = IF(EXISTS(SELECT 1 FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'divisions' AND column_name = 'tupoksi'),
    'SELECT 1', 'ALTER TABLE divisions ADD COLUMN tupoksi TEXT NULL');
PREPARE stmt FROM @ddl;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

UPDATE divisions SET full_name = 'Divisi Pengembangan Sumber Daya Manusia'
WHERE slug = 'psdm' AND (full_name IS NULL OR TRIM(full_name) = '');

UPDATE divisions SET tupoksi = CONCAT_WS(CHAR(10),
    'Mengelola proses perekrutan dan pembinaan anggota baru.',
    'Menyediakan sarana pengembangan diri bagi anggota.',
    'Menyelenggarakan kokurikuler.',
    'Membentuk kader yang berkomitmen dan siap melanjutkan kepengurusan.')
WHERE slug = 'psdm' AND (tupoksi IS NULL OR TRIM(tupoksi) = '');

UPDATE divisions SET full_name = 'Divisi Komunikasi, Media, dan Wirausaha'
WHERE slug = 'komwira' AND (full_name IS NULL OR TRIM(full_name) = '');

UPDATE divisions SET tupoksi = CONCAT_WS(CHAR(10),
    'Menyampaikan informasi organisasi kepada anggota maupun pihak luar.',
    'Mengelola media sosial dan platform komunikasi organisasi.',
    'Membuat konten publikasi (poster, berita, dokumentasi).',
    'Membangun jaringan komunikasi dengan mahasiswa dan organisasi lain.',
    'Mendokumentasikan seluruh kegiatan organisasi.',
    'Merancang program usaha untuk mendukung dana organisasi.',
    'Mengelola kegiatan kewirausahaan secara berkelanjutan.')
WHERE slug = 'komwira' AND (tupoksi IS NULL OR TRIM(tupoksi) = '');

UPDATE divisions SET full_name = 'Divisi Penelitian, Pengembangan, dan Pengabdian Masyarakat'
WHERE slug = 'pppm' AND (full_name IS NULL OR TRIM(full_name) = '');

UPDATE divisions SET tupoksi = CONCAT_WS(CHAR(10),
    'Mengembangkan inovasi berbasis teknologi dan Sistem Informasi.',
    'Melakukan kajian terhadap isu-isu teknologi, pendidikan, dan masyarakat.',
    'Menyelenggarakan seminar, diskusi ilmiah, atau forum akademik.',
    'Merancang dan melaksanakan kegiatan pengabdian kepada masyarakat.',
    'Berkolaborasi dengan instansi, sekolah, atau komunitas dalam program sosial dan edukasi.',
    'Melakukan evaluasi serta dokumentasi hasil penelitian dan pengabdian masyarakat.')
WHERE slug = 'pppm' AND (tupoksi IS NULL OR TRIM(tupoksi) = '');
