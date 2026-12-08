<?php
require_once __DIR__ . '/../config/tu_auth_check.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ubah_kode_guru'])) {
    $gid      = (int)$_POST['guru_id'];
    $kodeBaru = strtoupper(preg_replace('/[^a-zA-Z0-9_-]/', '', trim($_POST['kode_guru'] ?? '')));
    if ($kodeBaru !== '') {
        $pdo->prepare("UPDATE IGNORE users SET kode_guru = ? WHERE id = ? AND role = 'guru'")->execute([$kodeBaru, $gid]);
        header('Location: dashboard.php?msg=kode_updated');
        exit;
    }
}
if (isset($_GET['reset_pw'])) {
    $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ? AND role = 'guru'")->execute([password_hash('GuruSMA2026', PASSWORD_DEFAULT), (int)$_GET['reset_pw']]);
    header('Location: dashboard.php?msg=reset');
    exit;
}
if (isset($_GET['hapus_guru'])) {
    $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'guru'")->execute([(int)$_GET['hapus_guru']]);
    header('Location: dashboard.php?msg=deleted');
    exit;
}

$mapelFilter = trim($_GET['mapel'] ?? '');
$mapelList   = $pdo->query("SELECT DISTINCT mata_pelajaran FROM users WHERE role = 'guru' ORDER BY mata_pelajaran ASC")->fetchAll(PDO::FETCH_COLUMN);

$sql = "SELECT u.*, (SELECT COUNT(*) FROM bab_materi b WHERE b.created_by = u.id) AS jml_bab, (SELECT COUNT(*) FROM bank_soal s JOIN bab_materi b ON b.id = s.bab_id WHERE b.created_by = u.id) AS jml_soal FROM users u WHERE u.role = 'guru'";
$params = [];
if ($mapelFilter !== '') { $sql .= " AND u.mata_pelajaran = ?"; $params[] = $mapelFilter; }
$sql .= " ORDER BY u.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$daftarGuru = $stmt->fetchAll();

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="daftar_akun_guru.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['No', 'Nama Guru', 'Mata Pelajaran', 'NIP', 'Username', 'Kode Guru', 'Jumlah Bab', 'Jumlah Soal']);
    foreach ($daftarGuru as $i => $g) fputcsv($out, [$i + 1, $g['nama_lengkap'], $g['mata_pelajaran'], $g['nip'] ?: '-', $g['username'], $g['kode_guru'], $g['jml_bab'], $g['jml_soal']]);
    fclose($out);
    exit;
}

$tuPage = 'guru';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <?php include __DIR__ . '/../includes/head.php'; ?>
  <title>Data Akun Guru — Portal TU</title>
</head>
<body class="text-slate-800">
  <?php include __DIR__ . '/../includes/tu_layout_start.php'; ?>

  <div class="space-y-6">
    <div class="rounded-3xl bg-gradient-to-r from-emerald-600 to-teal-700 text-white p-6 shadow-lg flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <h1 class="text-xl sm:text-2xl font-extrabold">Daftar Akun Guru Terdaftar</h1>
        <p class="text-emerald-100 text-xs sm:text-sm mt-1">Total <?= count($daftarGuru) ?> akun guru aktif di <?= htmlspecialchars($sekolah['nama_sekolah']) ?>.</p>
      </div>
      <div class="bg-white/15 border border-white/25 px-4 py-2.5 rounded-2xl text-xs">
        Kode Registrasi Sekolah: <strong class="text-sm tracking-wider"><?= htmlspecialchars(KODE_REGISTRASI_GURU) ?></strong>
      </div>
    </div>

    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'reset'): ?>
      <div class="p-3.5 rounded-2xl bg-emerald-50 text-emerald-800 text-xs font-semibold border border-emerald-200">Kata sandi guru berhasil direset menjadi: <strong>GuruSMA2026</strong></div>
    <?php elseif (isset($_GET['msg']) && $_GET['msg'] === 'kode_updated'): ?>
      <div class="p-3.5 rounded-2xl bg-emerald-50 text-emerald-800 text-xs font-semibold border border-emerald-200">Kode Guru berhasil diperbarui!</div>
    <?php endif; ?>

    <div class="flex flex-wrap items-center justify-between gap-3">
      <form method="GET" class="flex items-center gap-2">
        <select name="mapel" class="px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs font-bold">
          <option value="">Semua Mata Pelajaran</option>
          <?php foreach ($mapelList as $mp): ?><option value="<?= htmlspecialchars($mp) ?>" <?= $mp === $mapelFilter ? 'selected' : '' ?>><?= htmlspecialchars($mp) ?></option><?php endforeach; ?>
        </select>
        <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold">Filter</button>
      </form>
      <a href="dashboard.php?export=csv&mapel=<?= urlencode($mapelFilter) ?>" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold shadow-sm">Unduh Daftar Guru (CSV)</a>
    </div>

    <!-- Kartu HP -->
    <div class="md:hidden space-y-3">
      <?php foreach ($daftarGuru as $g): ?>
        <div class="p-4 rounded-2xl bg-white border border-slate-200 shadow-xs space-y-3">
          <div class="flex justify-between items-start gap-2">
            <div>
              <span class="px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700 text-[10px] font-bold"><?= htmlspecialchars($g['mata_pelajaran']) ?></span>
              <div class="font-bold text-sm text-slate-900 mt-1"><?= htmlspecialchars($g['nama_lengkap']) ?></div>
              <div class="text-xs text-slate-500">User: <?= htmlspecialchars($g['username']) ?> • NIP: <?= htmlspecialchars($g['nip'] ?: '-') ?></div>
            </div>
            <span class="text-xs font-semibold text-slate-500"><?= (int)$g['jml_bab'] ?> Bab</span>
          </div>
          <form method="POST" class="flex gap-2">
            <input type="hidden" name="ubah_kode_guru" value="1"><input type="hidden" name="guru_id" value="<?= (int)$g['id'] ?>">
            <input type="text" name="kode_guru" value="<?= htmlspecialchars($g['kode_guru']) ?>" class="flex-1 px-3 py-2 rounded-xl border border-indigo-200 bg-indigo-50/40 text-indigo-700 font-extrabold text-xs uppercase">
            <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold">Simpan</button>
          </form>
          <div class="flex gap-2 pt-2 border-t border-slate-100 text-xs">
            <a href="dashboard.php?reset_pw=<?= (int)$g['id'] ?>" data-confirm-title="Reset Kata Sandi?" data-confirm="Kata sandi guru ini akan direset menjadi GuruSMA2026." class="flex-1 text-center py-2 rounded-xl bg-amber-50 text-amber-700 font-bold">Reset Sandi</a>
            <a href="dashboard.php?hapus_guru=<?= (int)$g['id'] ?>" data-confirm-title="Hapus Akun Guru?" data-confirm="Akun guru beserta seluruh materi & soalnya akan dihapus permanen." class="flex-1 text-center py-2 rounded-xl bg-rose-50 text-rose-700 font-bold">Hapus</a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- Tabel Desktop -->
    <div class="hidden md:block bg-white border border-slate-200 rounded-3xl p-6 shadow-xs overflow-x-auto">
      <table class="w-full text-left text-sm">
        <thead>
          <tr class="text-xs uppercase text-slate-400 border-b border-slate-200">
            <th class="py-2.5 px-3">Nama Guru &amp; Mapel</th>
            <th class="py-2.5 px-3">NIP / Username</th>
            <th class="py-2.5 px-3">Kode Guru</th>
            <th class="py-2.5 px-3">Konten</th>
            <th class="py-2.5 px-3">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($daftarGuru as $g): ?>
            <tr class="border-b border-slate-100">
              <td class="py-3.5 px-3">
                <div class="font-bold text-slate-900"><?= htmlspecialchars($g['nama_lengkap']) ?></div>
                <span class="inline-block mt-0.5 px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700 text-[11px] font-bold"><?= htmlspecialchars($g['mata_pelajaran']) ?></span>
              </td>
              <td class="py-3.5 px-3 text-xs text-slate-500"><div>NIP: <?= htmlspecialchars($g['nip'] ?: '-') ?></div><div class="text-slate-700 font-semibold">User: <?= htmlspecialchars($g['username']) ?></div></td>
              <td class="py-3.5 px-3">
                <form method="POST" class="flex items-center gap-1.5">
                  <input type="hidden" name="ubah_kode_guru" value="1"><input type="hidden" name="guru_id" value="<?= (int)$g['id'] ?>">
                  <input type="text" name="kode_guru" value="<?= htmlspecialchars($g['kode_guru']) ?>" class="w-28 px-2.5 py-1.5 rounded-xl border border-indigo-200 bg-indigo-50/50 text-indigo-700 font-extrabold text-xs uppercase">
                  <button type="submit" class="px-2.5 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-bold">Simpan</button>
                </form>
              </td>
              <td class="py-3.5 px-3 text-xs font-semibold"><?= (int)$g['jml_bab'] ?> Bab • <?= (int)$g['jml_soal'] ?> Soal</td>
              <td class="py-3.5 px-3 text-xs space-x-2">
                <a href="dashboard.php?reset_pw=<?= (int)$g['id'] ?>" data-confirm-title="Reset Kata Sandi?" data-confirm="Kata sandi guru ini akan direset menjadi GuruSMA2026." class="text-amber-600 font-bold hover:underline">Reset Sandi</a>
                <a href="dashboard.php?hapus_guru=<?= (int)$g['id'] ?>" data-confirm-title="Hapus Akun Guru?" data-confirm="Akun guru beserta seluruh materi & soalnya akan dihapus permanen." class="text-rose-600 font-bold hover:underline">Hapus</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

    </div>
  </main>
</div>
<?php include __DIR__ . '/../includes/confirm_modal.php'; ?>
</body>
</html>
