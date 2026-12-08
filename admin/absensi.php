<?php
require_once __DIR__ . '/../config/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$guruId = (int)$_SESSION['user_id'];
$rombelPilih = trim($_GET['rombel'] ?? '');
$tanggalPilih = $_GET['tanggal'] ?? date('Y-m-d');

// Ambil daftar rombel unik dari tabel data_siswa
$rombelList = $pdo->query("SELECT DISTINCT rombel FROM data_siswa ORDER BY rombel ASC")->fetchAll(PDO::FETCH_COLUMN);
if ($rombelPilih === '' && !empty($rombelList)) {
    $rombelPilih = $rombelList[0];
}

// Simpan absensi satu kelas
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_absensi'])) {
    $tgl   = $_POST['tanggal'] ?? date('Y-m-d');
    $topik = trim($_POST['topik_pertemuan'] ?? 'Pembelajaran Bahasa Indonesia');
    $rmb   = trim($_POST['rombel'] ?? '');
    $statuses = $_POST['status'] ?? [];
    $kets     = $_POST['keterangan'] ?? [];

    foreach ($statuses as $siswaId => $st) {
        $sid = (int)$siswaId;
        $ket = trim($kets[$siswaId] ?? '');
        // Hapus catatan lama di tanggal & guru yang sama untuk siswa ini agar tidak duplikat
        $delOld = $pdo->prepare("DELETE FROM absensi_siswa WHERE guru_id = ? AND siswa_id = ? AND tanggal = ?");
        $delOld->execute([$guruId, $sid, $tgl]);

        $ins = $pdo->prepare("INSERT INTO absensi_siswa (guru_id, siswa_id, tanggal, topik_pertemuan, status, keterangan) VALUES (?, ?, ?, ?, ?, ?)");
        $ins->execute([$guruId, $sid, $tgl, $topik, $st, $ket ?: null]);
    }
    header('Location: absensi.php?rombel=' . urlencode($rmb) . '&tanggal=' . urlencode($tgl) . '&ok=1');
    exit;
}

// Ekspor CSV rekap absensi khusus guru ini
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $stmtCsv = $pdo->prepare("
        SELECT a.tanggal, s.nis, s.nama_siswa, s.rombel, a.topik_pertemuan, a.status, a.keterangan
        FROM absensi_siswa a
        JOIN data_siswa s ON s.id = a.siswa_id
        WHERE a.guru_id = ?
        ORDER BY a.tanggal DESC, s.rombel ASC, s.nama_siswa ASC
    ");
    $stmtCsv->execute([$guruId]);
    $rowsCsv = $stmtCsv->fetchAll();

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="rekap_absensi_saya.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['No', 'Tanggal', 'NIS', 'Nama Siswa', 'Rombel', 'Topik Pertemuan', 'Status', 'Keterangan']);
    foreach ($rowsCsv as $i => $r) {
        fputcsv($out, [$i + 1, $r['tanggal'], $r['nis'], $r['nama_siswa'], $r['rombel'], $r['topik_pertemuan'], $r['status'], $r['keterangan'] ?: '-']);
    }
    fclose($out);
    exit;
}

// Ambil daftar siswa pada rombel terpilih
$stmtSiswa = $pdo->prepare("SELECT * FROM data_siswa WHERE rombel = ? ORDER BY nama_siswa ASC");
$stmtSiswa->execute([$rombelPilih]);
$siswaRombel = $stmtSiswa->fetchAll();

// Ambil riwayat absensi milik guru ini
$stmtRiwayat = $pdo->prepare("
    SELECT a.*, s.nis, s.nama_siswa, s.rombel
    FROM absensi_siswa a
    JOIN data_siswa s ON s.id = a.siswa_id
    WHERE a.guru_id = ?
    ORDER BY a.tanggal DESC, s.rombel ASC, s.nama_siswa ASC
    LIMIT 100
");
$stmtRiwayat->execute([$guruId]);
$riwayatAbsen = $stmtRiwayat->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Absensi Siswa — Portal Guru</title>
  <script src="https://cdn.tailwindcss.com/3.4.17"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen">
  <header class="bg-white border-b border-slate-200">
    <div class="max-w-6xl mx-auto px-4 h-16 flex items-center justify-between">
      <span class="font-bold text-indigo-700">Portal Guru • <?= htmlspecialchars($_SESSION['nama_lengkap']) ?></span>
      <div class="flex flex-wrap items-center gap-4 text-sm">
        <a href="dashboard.php" class="text-slate-600 hover:text-indigo-600">Dashboard</a>
        <a href="kelola_materi.php" class="text-slate-600 hover:text-indigo-600">Materi Saya</a>
        <a href="kelola_soal.php" class="text-slate-600 hover:text-indigo-600">Soal Saya</a>
        <a href="absensi.php" class="font-semibold text-indigo-600">Absensi Siswa</a>
        <a href="rekap_nilai.php" class="text-slate-600 hover:text-indigo-600">Nilai Kuis</a>
        <a href="logout.php" class="text-rose-600 font-medium">Keluar</a>
      </div>
    </div>
  </header>

  <main class="max-w-6xl mx-auto px-4 py-8 space-y-8">
    <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm">
      <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <div>
          <h1 class="font-bold text-lg text-slate-900">Input Absensi Kehadiran Siswa</h1>
          <p class="text-xs text-slate-500">Pilih kelas/rombel, lalu centang status kehadiran siswa (Hadir / Izin / Sakit / Alfa).</p>
        </div>
        <div class="flex gap-1.5">
          <?php foreach ($rombelList as $rmb): ?>
            <a href="absensi.php?rombel=<?= urlencode($rmb) ?>&tanggal=<?= urlencode($tanggalPilih) ?>" class="px-3.5 py-1.5 rounded-xl text-xs font-semibold transition <?= $rmb === $rombelPilih ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">
              Kelas <?= htmlspecialchars($rmb) ?>
            </a>
          <?php endforeach; ?>
        </div>
      </div>

      <?php if (isset($_GET['ok'])): ?>
        <div class="mb-4 p-3 rounded-xl bg-emerald-50 text-emerald-700 text-xs border border-emerald-200">
          Data absensi Kelas <?= htmlspecialchars($rombelPilih) ?> berhasil disimpan!
        </div>
      <?php endif; ?>

      <form method="POST" class="space-y-4">
        <input type="hidden" name="simpan_absensi" value="1">
        <input type="hidden" name="rombel" value="<?= htmlspecialchars($rombelPilih) ?>">

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-4 rounded-xl bg-slate-50 border border-slate-200">
          <div>
            <label class="block text-xs font-semibold mb-1">Tanggal Pertemuan</label>
            <input type="date" name="tanggal" value="<?= htmlspecialchars($tanggalPilih) ?>" required class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-sm">
          </div>
          <div>
            <label class="block text-xs font-semibold mb-1">Topik / Bab Pertemuan</label>
            <input type="text" name="topik_pertemuan" required placeholder="Contoh: Bab 1 — Teks Proposal" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-sm">
          </div>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-sm">
            <thead>
              <tr class="text-xs uppercase text-slate-400 border-b border-slate-200">
                <th class="py-2 px-3">NIS</th>
                <th class="py-2 px-3">Nama Siswa</th>
                <th class="py-2 px-3">Status Kehadiran</th>
                <th class="py-2 px-3">Keterangan (Opsional)</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($siswaRombel as $s): ?>
                <tr class="border-b border-slate-100">
                  <td class="py-2.5 px-3 text-xs text-slate-500"><?= htmlspecialchars($s['nis']) ?></td>
                  <td class="py-2.5 px-3 font-medium"><?= htmlspecialchars($s['nama_siswa']) ?></td>
                  <td class="py-2.5 px-3">
                    <div class="flex flex-wrap gap-3 text-xs">
                      <?php foreach (['Hadir', 'Izin', 'Sakit', 'Alfa'] as $st): ?>
                        <label class="inline-flex items-center gap-1 cursor-pointer">
                          <input type="radio" name="status[<?= (int)$s['id'] ?>]" value="<?= $st ?>" <?= $st === 'Hadir' ? 'checked' : '' ?>>
                          <span class="font-medium"><?= $st ?></span>
                        </label>
                      <?php endforeach; ?>
                    </div>
                  </td>
                  <td class="py-2.5 px-3">
                    <input type="text" name="keterangan[<?= (int)$s['id'] ?>]" placeholder="Catatan..." class="w-full px-2.5 py-1 rounded-lg border border-slate-200 text-xs">
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if (empty($siswaRombel)): ?>
                <tr><td colspan="4" class="py-6 text-center text-xs text-slate-500">Belum ada data siswa di rombel ini. Staf TU dapat menambahkan daftar siswa melalui Portal TU.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <?php if (!empty($siswaRombel)): ?>
          <button type="submit" class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-sm shadow-sm transition">
            Simpan Absensi Kelas <?= htmlspecialchars($rombelPilih) ?>
          </button>
        <?php endif; ?>
      </form>
    </div>

    <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm">
      <div class="flex justify-between items-center mb-4">
        <h2 class="font-bold text-base">Riwayat Absensi Kelas Saya</h2>
        <a href="absensi.php?export=csv" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-semibold">Unduh CSV Absensi Saya</a>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead>
            <tr class="text-xs uppercase text-slate-400 border-b border-slate-200">
              <th class="py-2 px-3">Tanggal</th>
              <th class="py-2 px-3">Rombel</th>
              <th class="py-2 px-3">Nama Siswa</th>
              <th class="py-2 px-3">Topik</th>
              <th class="py-2 px-3">Status</th>
              <th class="py-2 px-3">Keterangan</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($riwayatAbsen as $r): ?>
              <tr class="border-b border-slate-100">
                <td class="py-2 px-3 text-xs"><?= htmlspecialchars($r['tanggal']) ?></td>
                <td class="py-2 px-3 text-xs font-semibold"><?= htmlspecialchars($r['rombel']) ?></td>
                <td class="py-2 px-3 font-medium"><?= htmlspecialchars($r['nama_siswa']) ?></td>
                <td class="py-2 px-3 text-xs text-slate-600"><?= htmlspecialchars($r['topik_pertemuan']) ?></td>
                <td class="py-2 px-3 text-xs font-bold"><?= htmlspecialchars($r['status']) ?></td>
                <td class="py-2 px-3 text-xs text-slate-500"><?= htmlspecialchars($r['keterangan'] ?: '-') ?></td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($riwayatAbsen)): ?>
              <tr><td colspan="6" class="py-6 text-center text-xs text-slate-500">Belum ada riwayat absensi yang Anda simpan.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>
</body>
</html>
