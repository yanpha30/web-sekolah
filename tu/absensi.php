<?php
require_once __DIR__ . '/../config/tu_auth_check.php';
require_once __DIR__ . '/../config/database.php';

$rombelFilter = trim($_GET['rombel'] ?? '');
$guruFilter   = (int)($_GET['guru'] ?? 0);

$sql = "
    SELECT a.*, s.nis, s.nama_siswa, s.rombel, u.nama_lengkap AS nama_guru
    FROM absensi_siswa a
    JOIN data_siswa s ON s.id = a.siswa_id
    JOIN users u ON u.id = a.guru_id
    WHERE 1=1
";
$params = [];
if ($rombelFilter !== '') {
    $sql .= " AND s.rombel = ? ";
    $params[] = $rombelFilter;
}
if ($guruFilter > 0) {
    $sql .= " AND a.guru_id = ? ";
    $params[] = $guruFilter;
}
$sql .= " ORDER BY a.tanggal DESC, s.rombel ASC, s.nama_siswa ASC ";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="rekap_absensi_sekolah_tu.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['No', 'Tanggal', 'NIS', 'Nama Siswa', 'Rombel', 'Guru Pengampu', 'Topik Pertemuan', 'Status', 'Keterangan']);
    foreach ($rows as $i => $r) {
        fputcsv($out, [$i + 1, $r['tanggal'], $r['nis'], $r['nama_siswa'], $r['rombel'], $r['nama_guru'], $r['topik_pertemuan'], $r['status'], $r['keterangan'] ?: '-']);
    }
    fclose($out);
    exit;
}

$rombelList = $pdo->query("SELECT DISTINCT rombel FROM data_siswa ORDER BY rombel ASC")->fetchAll(PDO::FETCH_COLUMN);
$guruList   = $pdo->query("SELECT id, nama_lengkap FROM users WHERE role = 'guru' ORDER BY nama_lengkap ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Rekap Absensi Sekolah — Portal Tata Usaha (TU)</title>
  <script src="https://cdn.tailwindcss.com/3.4.17"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen">
  <header class="bg-white border-b border-slate-200">
    <div class="max-w-6xl mx-auto px-4 h-16 flex items-center justify-between">
      <span class="font-bold text-emerald-700">Portal Tata Usaha (TU) • Ruang Bahasa</span>
      <div class="flex items-center gap-4 text-sm">
        <a href="dashboard.php" class="text-slate-600 hover:text-emerald-700">Data Akun Guru</a>
        <a href="siswa.php" class="text-slate-600 hover:text-emerald-700">Data Siswa</a>
        <a href="absensi.php" class="font-semibold text-emerald-700">Rekap Absensi Sekolah</a>
        <a href="logout.php" class="text-rose-600 font-medium">Keluar</a>
      </div>
    </div>
  </header>

  <main class="max-w-6xl mx-auto px-4 py-8">
    <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-5">
      <div class="flex flex-wrap justify-between items-center gap-3">
        <div>
          <h1 class="font-bold text-lg">Rekapitulasi Absensi Siswa Seluruh Guru</h1>
          <p class="text-xs text-slate-500">Pantau kehadiran siswa yang diinput oleh masing-masing Guru Bahasa Indonesia.</p>
        </div>
        <a href="absensi.php?export=csv&rombel=<?= urlencode($rombelFilter) ?>&guru=<?= $guruFilter ?>" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-semibold">Unduh CSV Sekolah</a>
      </div>

      <form method="GET" class="flex flex-wrap gap-3 p-4 rounded-xl bg-slate-50 border border-slate-200">
        <select name="rombel" class="px-3 py-1.5 rounded-xl border border-slate-300 bg-white text-xs">
          <option value="">Semua Rombel</option>
          <?php foreach ($rombelList as $rmb): ?>
            <option value="<?= htmlspecialchars($rmb) ?>" <?= $rmb === $rombelFilter ? 'selected' : '' ?>>Rombel <?= htmlspecialchars($rmb) ?></option>
          <?php endforeach; ?>
        </select>
        <select name="guru" class="px-3 py-1.5 rounded-xl border border-slate-300 bg-white text-xs">
          <option value="0">Semua Guru Pengampu</option>
          <?php foreach ($guruList as $g): ?>
            <option value="<?= (int)$g['id'] ?>" <?= $guruFilter === (int)$g['id'] ? 'selected' : '' ?>><?= htmlspecialchars($g['nama_lengkap']) ?></option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="px-4 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-semibold">Terapkan Filter</button>
      </form>

      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead>
            <tr class="text-xs uppercase text-slate-400 border-b border-slate-200">
              <th class="py-2 px-3">Tanggal</th>
              <th class="py-2 px-3">Rombel</th>
              <th class="py-2 px-3">NIS &amp; Nama Siswa</th>
              <th class="py-2 px-3">Guru Pengampu</th>
              <th class="py-2 px-3">Topik</th>
              <th class="py-2 px-3">Status</th>
              <th class="py-2 px-3">Keterangan</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
              <tr class="border-b border-slate-100">
                <td class="py-2.5 px-3 text-xs"><?= htmlspecialchars($r['tanggal']) ?></td>
                <td class="py-2.5 px-3 text-xs font-semibold"><?= htmlspecialchars($r['rombel']) ?></td>
                <td class="py-2.5 px-3 font-medium"><?= htmlspecialchars($r['nis']) ?> — <?= htmlspecialchars($r['nama_siswa']) ?></td>
                <td class="py-2.5 px-3 text-xs text-indigo-700 font-medium"><?= htmlspecialchars($r['nama_guru']) ?></td>
                <td class="py-2.5 px-3 text-xs text-slate-600"><?= htmlspecialchars($r['topik_pertemuan']) ?></td>
                <td class="py-2.5 px-3 text-xs font-bold"><?= htmlspecialchars($r['status']) ?></td>
                <td class="py-2.5 px-3 text-xs text-slate-500"><?= htmlspecialchars($r['keterangan'] ?: '-') ?></td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($rows)): ?>
              <tr><td colspan="7" class="py-6 text-center text-xs text-slate-500">Belum ada data absensi siswa.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>
</body>
</html>
