<?php
require_once __DIR__ . '/../config/tu_auth_check.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama_sekolah'] ?? '');
    $ta   = trim($_POST['tahun_ajaran'] ?? '');
    if ($nama !== '' && $ta !== '') {
        $pdo->prepare("UPDATE pengaturan_sekolah SET nama_sekolah = ?, tahun_ajaran = ? WHERE id = 1")->execute([$nama, $ta]);
        header('Location: pengaturan.php?ok=1');
        exit;
    }
}
$tuPage = 'setting';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <?php include __DIR__ . '/../includes/head.php'; ?>
  <title>Identitas Sekolah — Portal TU</title>
</head>
<body class="text-slate-800">
  <?php include __DIR__ . '/../includes/tu_layout_start.php'; ?>

  <div class="max-w-lg bg-white border border-slate-200 rounded-3xl p-6 shadow-xs space-y-4">
    <div>
      <h1 class="font-extrabold text-lg text-slate-900">Identitas Sekolah</h1>
      <p class="text-xs text-slate-500">Nama sekolah dan tahun ajaran ini otomatis tampil di Portal Siswa, Portal Guru, dan Portal TU.</p>
    </div>
    <?php if (isset($_GET['ok'])): ?><div class="p-3 rounded-xl bg-emerald-50 text-emerald-700 text-xs font-semibold border border-emerald-200">Identitas sekolah berhasil diperbarui!</div><?php endif; ?>

    <form method="POST" class="space-y-3.5">
      <div>
        <label class="block text-xs font-bold mb-1">Nama Sekolah</label>
        <input type="text" name="nama_sekolah" required value="<?= htmlspecialchars($sekolah['nama_sekolah']) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
      </div>
      <div>
        <label class="block text-xs font-bold mb-1">Tahun Ajaran Aktif</label>
        <input type="text" name="tahun_ajaran" required value="<?= htmlspecialchars($sekolah['tahun_ajaran']) ?>" placeholder="Contoh: 2026/2027" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
      </div>
      <button type="submit" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm">Simpan Identitas</button>
    </form>
  </div>

    </div>
  </main>
</div>
<?php include __DIR__ . '/../includes/confirm_modal.php'; ?>
</body>
</html>
