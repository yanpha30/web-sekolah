<?php
$host    = 'localhost';
$db      = 'db_belajar_bindo';
$user    = 'root';
$pass    = '';
$charset = 'utf8mb4';

define('KODE_REGISTRASI_GURU', 'GURUSMA2026');

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);

    // Auto-migrate & cleanup aman untuk database yang sudah ada
    $pdo->exec("DROP TABLE IF EXISTS absensi_siswa");
    $pdo->exec("DROP TABLE IF EXISTS data_siswa");
    $pdo->exec("DROP TABLE IF EXISTS glosarium");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS pengaturan_sekolah (
          id TINYINT PRIMARY KEY DEFAULT 1,
          nama_sekolah VARCHAR(150) NOT NULL DEFAULT 'SMA Negeri 1 Unggulan',
          tahun_ajaran VARCHAR(30) NOT NULL DEFAULT '2026/2027'
        ) ENGINE=InnoDB
    ");
    $pdo->exec("INSERT IGNORE INTO pengaturan_sekolah (id, nama_sekolah, tahun_ajaran) VALUES (1, 'SMA Negeri 1 Unggulan', '2026/2027')");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS rombel (
          id INT AUTO_INCREMENT PRIMARY KEY,
          kelas_id TINYINT NOT NULL,
          nama_rombel VARCHAR(30) NOT NULL UNIQUE,
          CONSTRAINT fk_rombel_kelas FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE CASCADE
        ) ENGINE=InnoDB
    ");
    if ((int)$pdo->query("SELECT COUNT(*) FROM rombel")->fetchColumn() === 0) {
        $pdo->exec("
            INSERT IGNORE INTO rombel (kelas_id, nama_rombel) VALUES
            (1, 'X-A'), (1, 'X-B'), (1, 'X-C'),
            (2, 'XI-A'), (2, 'XI-B'), (2, 'XI-C'),
            (3, 'XII-A'), (3, 'XII-B'), (3, 'XII-C')
        ");
    }

    $colsBab = $pdo->query("SHOW COLUMNS FROM bab_materi")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('gambar_materi', $colsBab, true)) {
        $pdo->exec("ALTER TABLE bab_materi ADD COLUMN gambar_materi VARCHAR(255) NULL AFTER url_media");
    }
    if (!in_array('file_dokumen', $colsBab, true)) {
        $pdo->exec("ALTER TABLE bab_materi ADD COLUMN file_dokumen VARCHAR(255) NULL AFTER gambar_materi");
    }
    if (!in_array('tipe_dokumen', $colsBab, true)) {
        $pdo->exec("ALTER TABLE bab_materi ADD COLUMN tipe_dokumen VARCHAR(20) NULL AFTER file_dokumen");
    }
    $pdo->exec("ALTER TABLE bab_materi MODIFY COLUMN ringkasan_konsep LONGTEXT NULL");

    $colsUser = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('mata_pelajaran', $colsUser, true)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN mata_pelajaran VARCHAR(100) NOT NULL DEFAULT 'Bahasa Indonesia' AFTER nama_lengkap");
    }
    if (!in_array('nip', $colsUser, true)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN nip VARCHAR(50) NULL AFTER mata_pelajaran");
    }
    if (!in_array('kode_guru', $colsUser, true)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN kode_guru VARCHAR(20) NULL UNIQUE AFTER nip");
    }
    $pdo->exec("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'tu', 'guru') NOT NULL DEFAULT 'guru'");
    $pdo->exec("UPDATE users SET role = 'guru' WHERE role = 'admin' AND username != 'tu'");

    $guruTanpaKode = $pdo->query("SELECT id FROM users WHERE role = 'guru' AND (kode_guru IS NULL OR kode_guru = '')")->fetchAll();
    foreach ($guruTanpaKode as $gtk) {
        $gid = (int)$gtk['id'];
        $kodeDefault = ($gid === 1) ? 'GR-BINDO1' : ('GR-' . str_pad((string)$gid, 3, '0', STR_PAD_LEFT));
        $updKode = $pdo->prepare("UPDATE IGNORE users SET kode_guru = ? WHERE id = ?");
        $updKode->execute([$kodeDefault, $gid]);
    }

    if ((int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'tu'")->fetchColumn() === 0) {
        $pdo->exec("INSERT IGNORE INTO users (username, password_hash, nama_lengkap, mata_pelajaran, nip, kode_guru, role) VALUES ('tu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Staf Tata Usaha Sekolah', '-', '-', NULL, 'tu')");
    }

    // Bersihkan bab materi yatim (created_by NULL) bila guru pemiliknya sudah dihapus dari Portal TU
    $pdo->exec("DELETE FROM bab_materi WHERE created_by IS NULL");

    $sekolah = $pdo->query("SELECT * FROM pengaturan_sekolah WHERE id = 1")->fetch();
} catch (PDOException $e) {
    exit('Koneksi database gagal: ' . $e->getMessage());
}