<?php
session_start();
require_once __DIR__ . '/config/database.php';

$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $stmt = $pdo->prepare("SELECT g.*, k.tingkat FROM glosarium g LEFT JOIN kelas k ON k.id = g.kelas_id WHERE g.istilah LIKE ? OR g.definisi LIKE ? ORDER BY g.istilah ASC");
    $like = "%$q%";
    $stmt->execute([$like, $like]);
} else {
    $stmt = $pdo->query("SELECT g.*, k.tingkat FROM glosarium g LEFT JOIN kelas k ON k.id = g.kelas_id ORDER BY g.istilah ASC");
}
$items = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Glosarium — Ruang Bahasa</title>
  <script src="https://cdn.tailwindcss.com/3.4.17"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen">
  <header class="bg-white border-b border-slate-200">
    <div class="max-w-5xl mx-auto px-4 h-16 flex items-center justify-between">
      <a href="index.php" class="font-bold text-indigo-700 text-lg">Ruang Bahasa</a>
      <nav class="flex items-center gap-4 text-sm font-medium">
        <a href="index.php" class="text-slate-600 hover:text-indigo-600">Beranda</a>
        <?php if (!empty($_SESSION['siswa_guru_id'])): ?>
          <a href="materi.php?kelas=X" class="text-slate-600 hover:text-indigo-600">Materi &amp; Kuis</a>
        <?php endif; ?>
        <a href="glosarium.php" class="text-indigo-600 font-semibold">Glosarium</a>
      </nav>
    </div>
  </header>

  <main class="max-w-4xl mx-auto px-4 py-8">
    <h1 class="text-2xl font-bold mb-1">Glosarium Kebahasaan &amp; Sastra</h1>
    <p class="text-sm text-slate-500 mb-5">Istilah penting Bahasa Indonesia SMA dan EYD Edisi V.</p>

    <form method="GET" class="flex gap-2 mb-6">
      <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Cari istilah..." class="flex-1 px-4 py-2 rounded-xl border border-slate-300 bg-white text-sm">
      <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold">Cari</button>
    </form>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <?php foreach ($items as $g): ?>
        <div class="p-4 rounded-2xl bg-white border border-slate-200">
          <div class="flex justify-between items-center mb-1">
            <h2 class="font-bold text-sm"><?= htmlspecialchars($g['istilah']) ?></h2>
            <span class="text-[11px] px-2 py-0.5 rounded bg-slate-100 text-slate-600"><?= $g['tingkat'] ? 'Kelas ' . htmlspecialchars($g['tingkat']) : 'Umum' ?></span>
          </div>
          <p class="text-sm text-slate-600 mb-2"><?= htmlspecialchars($g['definisi']) ?></p>
          <?php if (!empty($g['contoh_penggunaan'])): ?>
            <div class="text-xs text-indigo-700 bg-indigo-50 px-2.5 py-1.5 rounded-lg">Contoh: <?= htmlspecialchars($g['contoh_penggunaan']) ?></div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </main>
</body>
</html>
