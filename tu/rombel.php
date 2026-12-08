<?php
require_once __DIR__ . '/../config/tu_auth_check.php';
require_once __DIR__ . '/../config/database.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kId  = (int)$_POST['kelas_id'];
    $nama = strtoupper(trim($_POST['nama_rombel'] ?? ''));
    if ($nama === '') {
        $error = 'Nama kelas paralel wajib diisi.';
    } else {
        try {
            $pdo->prepare("INSERT INTO rombel (kelas_id, nama_rombel) VALUES (?, ?)")->execute([$kId, $nama]);
            header('Location: rombel.php?ok=1');
            exit;
        } catch (PDOException $e) {
            $error = 'Nama rombel "' . htmlspecialchars($nama) . '" sudah terdaftar.';
        }
    }
}

if (isset($_GET['hapus'])) {
    $pdo->prepare("DELETE FROM rombel WHERE id = ?")->execute([(int)$_GET['hapus']]);
    header('Location: rombel.php');
    exit;
}

$kelasList  = $pdo->query("SELECT * FROM kelas ORDER BY id ASC")->fetchAll();
$rombelList = $pdo->query("SELECT r.*, k.tingkat FROM rombel r JOIN kelas k ON k.id = r.kelas_id ORDER BY k.id ASC, r.nama_rombel ASC")->fetchAll();

// Kelompokkan rombel berdasarkan tingkat (X, XI, XII)
$groupedRombel = ['X' => [], 'XI' => [], 'XII' => []];
foreach ($rombelList as $r) {
    $groupedRombel[$r['tingkat']][] = $r;
}

$tuPage = 'rombel';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <?php include __DIR__ . '/../includes/head.php'; ?>
  <title>Kelola Rombel — Portal TU</title>
</head>
<body class="text-slate-800">
  <?php include __DIR__ . '/../includes/tu_layout_start.php'; ?>

  <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <!-- Form Tambah Rombel -->
    <form method="POST" class="lg:col-span-5 p-6 rounded-3xl bg-white border border-slate-200 shadow-xs space-y-4">
      <div>
        <h1 class="font-extrabold text-lg text-slate-900">Tambah Kelas Paralel (Rombel)</h1>
        <p class="text-xs text-slate-500 mt-0.5">Daftar ini akan otomatis muncul sebagai pilihan kelas siswa saat mengerjakan kuis &amp; filter nilai guru.</p>
      </div>
      <?php if ($error): ?>
        <div class="p-3 rounded-xl bg-rose-50 text-rose-700 text-xs font-semibold border border-rose-200"><?= $error ?></div>
      <?php endif; ?>
      <?php if (isset($_GET['ok'])): ?>
        <div class="p-3 rounded-xl bg-emerald-50 text-emerald-700 text-xs font-semibold border border-emerald-200">Rombel baru berhasil disimpan!</div>
      <?php endif; ?>

      <div>
        <label class="block text-xs font-bold mb-1">Tingkat</label>
        <select name="kelas_id" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
          <?php foreach ($kelasList as $k): ?>
            <option value="<?= (int)$k['id'] ?>">Kelas <?= htmlspecialchars($k['tingkat']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="block text-xs font-bold mb-1">Nama Kelas Paralel (Rombel)</label>
        <input type="text" name="nama_rombel" required placeholder="Contoh: X-D, XI-IPA-1, XII-IPS-2" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm uppercase font-bold">
      </div>
      <button type="submit" class="w-full py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm shadow-sm transition">Simpan Rombel</button>
    </form>

    <!-- Daftar Rombel Tersimpan (Tersimpan Rapi, Klik untuk Membuka) -->
    <div class="lg:col-span-7 p-6 rounded-3xl bg-white border border-slate-200 shadow-xs space-y-4">
      <div class="flex items-center justify-between gap-2">
        <div>
          <h2 class="font-extrabold text-base text-slate-900">Daftar Rombel Tersimpan (<?= count($rombelList) ?>)</h2>
          <p class="text-xs text-slate-500">Klik masing-masing tingkat di bawah ini untuk membuka atau menghapus daftar kelas.</p>
        </div>
      </div>

      <div class="space-y-3">
        <?php
        $badgeMap = [
            'X'   => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'XI'  => 'bg-sky-50 text-sky-700 border-sky-200',
            'XII' => 'bg-violet-50 text-violet-700 border-violet-200'
        ];
        foreach (['X', 'XI', 'XII'] as $tingkat):
            $items = $groupedRombel[$tingkat];
        ?>
          <details class="group rounded-2xl border border-slate-200 bg-slate-50/60 overflow-hidden">
            <summary class="cursor-pointer list-none px-4 py-3.5 flex items-center justify-between gap-3 hover:bg-slate-100/70 transition">
              <div class="flex items-center gap-3">
                <span class="px-2.5 py-1 rounded-xl border text-xs font-extrabold <?= $badgeMap[$tingkat] ?>">Kelas <?= $tingkat ?></span>
                <span class="text-sm font-bold text-slate-800"><?= count($items) ?> Rombel Tersimpan</span>
              </div>
              <span class="inline-flex items-center gap-1 text-xs font-bold text-emerald-700">
                <span class="group-open:hidden">Buka Daftar</span>
                <span class="hidden group-open:inline">Tutup</span>
                <svg class="w-4 h-4 transition-transform group-open:rotate-180" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
              </span>
            </summary>

            <div class="p-4 pt-2 border-t border-slate-200/80 bg-white">
              <?php if (empty($items)): ?>
                <p class="text-xs text-slate-400 italic py-2">Belum ada rombel untuk Kelas <?= $tingkat ?>.</p>
              <?php else: ?>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                  <?php foreach ($items as $r): ?>
                    <div class="px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 flex items-center justify-between gap-2">
                      <span class="font-extrabold text-sm text-slate-900"><?= htmlspecialchars($r['nama_rombel']) ?></span>
                      <a href="rombel.php?hapus=<?= (int)$r['id'] ?>" data-confirm-title="Hapus Rombel?" data-confirm="Rombel <?= htmlspecialchars($r['nama_rombel']) ?> akan dihapus dari daftar pilihan kuis siswa." class="text-xs text-rose-600 font-bold hover:underline">Hapus</a>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>
          </details>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

    </div>
  </main>
</div>
<?php include __DIR__ . '/../includes/confirm_modal.php'; ?>
</body>
</html>