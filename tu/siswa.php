<?php
require_once __DIR__ . '/../config/tu_auth_check.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nis    = trim($_POST['nis'] ?? '');
    $nama   = trim($_POST['nama_siswa'] ?? '');
    $kId    = (int)$_POST['kelas_id'];
    $rombel = strtoupper(trim($_POST['rombel'] ?? ''));

    if ($nis !== '' && $nama !== '' && $rombel !== '') {
        $ins = $pdo->prepare("INSERT INTO data_siswa (nis, nama_siswa, kelas_id, rombel) VALUES (?, ?, ?, ?)");
        $ins->execute([$nis, $nama, $kId, $rombel]);
        header('Location: siswa.php?ok=1');
        exit;
    }
}

if (isset($_GET['hapus'])) {
    $del = $pdo->prepare("DELETE FROM data_siswa WHERE id = ?");
    $del->execute([(int)$_GET['hapus']]);
    header('Location: siswa.php');
    exit;
}

$kelasList = $pdo->query("SELECT * FROM kelas ORDER BY id ASC")->fetchAll();
$siswaList = $pdo->query("SELECT s.*, k.tingkat FROM data_siswa s JOIN kelas k ON k.id = s.kelas_id ORDER BY s.rombel ASC, s.nama_siswa ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Data Induk Siswa — Portal Tata Usaha (TU)</title>
  <script src="https://cdn.tailwindcss.com/3.4.17"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen">
  <header class="bg-white border-b border-slate-200">
    <div class="max-w-6xl mx-auto px-4 h-16 flex items-center justify-between">
      <span class="font-bold text-emerald-700">Portal Tata Usaha (TU) • Ruang Bahasa</span>
      <div class="flex items-center gap-4 text-sm">
        <a href="dashboard.php" class="text-slate-600 hover:text-emerald-700">Data Akun Guru</a>
        <a href="siswa.php" class="font-semibold text-emerald-700">Data Siswa</a>
        <a href="absensi.php" class="text-slate-600 hover:text-emerald-700">Rekap Absensi Sekolah</a>
        <a href="logout.php" class="text-rose-600 font-medium">Keluar</a>
      </div>
    </div>
  </header>

  <main class="max-w-6xl mx-auto px-4 py-8 grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <form method="POST" class="lg:col-span-4 p-5 rounded-2xl bg-white border border-slate-200 shadow-sm space-y-3">
      <h2 class="font-bold text-base">Tambah Data Siswa (Untuk Absensi)</h2>
      <div>
        <label class="block text-xs font-semibold mb-1">NIS / NISN</label>
        <input type="text" name="nis" required placeholder="Contoh: 24015" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">
      </div>
      <div>
        <label class="block text-xs font-semibold mb-1">Nama Lengkap Siswa</label>
        <input type="text" name="nama_siswa" required placeholder="Contoh: Muhammad Rizky" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">
      </div>
      <div class="grid grid-cols-2 gap-2">
        <div>
          <label class="block text-xs font-semibold mb-1">Tingkat</label>
          <select name="kelas_id" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">
            <?php foreach ($kelasList as $k): ?>
              <option value="<?= (int)$k['id'] ?>">Kelas <?= htmlspecialchars($k['tingkat']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="block text-xs font-semibold mb-1">Nama Rombel</label>
          <input type="text" name="rombel" required placeholder="Contoh: X-A" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm uppercase">
        </div>
      </div>
      <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-sm">Simpan Siswa</button>
    </form>

    <div class="lg:col-span-8 p-6 rounded-2xl bg-white border border-slate-200 shadow-sm">
      <h2 class="font-bold text-base mb-4">Daftar Siswa Terdaftar (<?= count($siswaList) ?>)</h2>
      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead>
            <tr class="text-xs uppercase text-slate-400 border-b border-slate-200">
              <th class="py-2 px-3">NIS</th>
              <th class="py-2 px-3">Nama Siswa</th>
              <th class="py-2 px-3">Rombel</th>
              <th class="py-2 px-3">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($siswaList as $s): ?>
              <tr class="border-b border-slate-100">
                <td class="py-2.5 px-3 text-xs text-slate-500"><?= htmlspecialchars($s['nis']) ?></td>
                <td class="py-2.5 px-3 font-medium"><?= htmlspecialchars($s['nama_siswa']) ?></td>
                <td class="py-2.5 px-3 text-xs font-semibold"><?= htmlspecialchars($s['rombel']) ?></td>
                <td class="py-2.5 px-3 text-xs">
                  <a href="siswa.php?hapus=<?= (int)$s['id'] ?>" class="text-rose-600 font-semibold hover:underline">Hapus</a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>
</body>
</html>
