<?php
require_once __DIR__ . '/../config/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$guruId      = (int)$_SESSION['user_id'];
$uploadError = '';
$imgDir      = __DIR__ . '/../uploads/materi/';
$docDir      = __DIR__ . '/../uploads/dokumen/';
if (!is_dir($imgDir)) mkdir($imgDir, 0755, true);
if (!is_dir($docDir)) mkdir($docDir, 0755, true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $namaGambar  = null;
    $namaDokumen = null;
    $tipeDokumen = null;

    if (!empty($_FILES['file_dokumen']['name'])) {
        $fDoc = $_FILES['file_dokumen'];
        $extD = strtolower(pathinfo($fDoc['name'], PATHINFO_EXTENSION));
        if ($fDoc['error'] !== UPLOAD_ERR_OK) $uploadError = 'Gagal mengunggah dokumen.';
        elseif (!in_array($extD, ['pdf', 'ppt', 'pptx'], true)) $uploadError = 'Format dokumen harus PDF, PPT, atau PPTX.';
        elseif ($fDoc['size'] > 20 * 1024 * 1024) $uploadError = 'Ukuran dokumen maksimal 20 MB.';
        else {
            $namaDokumen = uniqid('dok_', true) . '.' . $extD;
            $tipeDokumen = $extD;
            move_uploaded_file($fDoc['tmp_name'], $docDir . $namaDokumen);
        }
    }

    if ($uploadError === '' && !empty($_FILES['gambar_materi']['name'])) {
        $file = $_FILES['gambar_materi'];
        $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if ($file['error'] !== UPLOAD_ERR_OK) $uploadError = 'Gagal mengunggah gambar.';
        elseif (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) $uploadError = 'Format gambar harus JPG, PNG, atau WEBP.';
        elseif ($file['size'] > 5 * 1024 * 1024) $uploadError = 'Ukuran gambar maksimal 5 MB.';
        else {
            $namaGambar = uniqid('materi_', true) . '.' . $ext;
            move_uploaded_file($file['tmp_name'], $imgDir . $namaGambar);
        }
    }

    if ($uploadError === '') {
        $stmt = $pdo->prepare("INSERT INTO bab_materi (kelas_id, created_by, urutan, judul_bab, tujuan_pembelajaran, ringkasan_konsep, contoh_teks, url_media, gambar_materi, file_dokumen, tipe_dokumen) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([(int)$_POST['kelas_id'], $guruId, (int)$_POST['urutan'], trim($_POST['judul_bab']), trim($_POST['tujuan_pembelajaran'] ?? ''), trim($_POST['ringkasan_konsep'] ?? ''), trim($_POST['contoh_teks'] ?? ''), trim($_POST['url_media'] ?? ''), $namaGambar, $namaDokumen, $tipeDokumen]);
        header('Location: kelola_materi.php?ok=1');
        exit;
    }
}

if (isset($_GET['hapus'])) {
    $idHapus = (int)$_GET['hapus'];
    $cek = $pdo->prepare("SELECT gambar_materi, file_dokumen FROM bab_materi WHERE id = ? AND created_by = ?");
    $cek->execute([$idHapus, $guruId]);
    if ($row = $cek->fetch()) {
        if (!empty($row['gambar_materi']) && is_file($imgDir . $row['gambar_materi'])) unlink($imgDir . $row['gambar_materi']);
        if (!empty($row['file_dokumen']) && is_file($docDir . $row['file_dokumen'])) unlink($docDir . $row['file_dokumen']);
        $pdo->prepare("DELETE FROM bab_materi WHERE id = ? AND created_by = ?")->execute([$idHapus, $guruId]);
    }
    header('Location: kelola_materi.php');
    exit;
}

$filterKelas = $_GET['kelas'] ?? '';
$kelasList   = $pdo->query("SELECT * FROM kelas ORDER BY id ASC")->fetchAll();
$sqlBab = "SELECT b.*, k.tingkat FROM bab_materi b JOIN kelas k ON k.id = b.kelas_id WHERE b.created_by = ?";
$params = [$guruId];
if (in_array($filterKelas, ['X', 'XI', 'XII'], true)) {
    $sqlBab .= " AND k.tingkat = ?";
    $params[] = $filterKelas;
}
$sqlBab .= " ORDER BY k.id ASC, b.urutan ASC";
$stmtBab = $pdo->prepare($sqlBab);
$stmtBab->execute($params);
$babList = $stmtBab->fetchAll();
$pageKey = 'mat';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <?php include __DIR__ . '/../includes/head.php'; ?>
  <title>Materi &amp; Dokumen — Portal Guru</title>
</head>
<body class="text-slate-800">
  <?php include __DIR__ . '/../includes/guru_layout_start.php'; ?>

  <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
    <form method="POST" enctype="multipart/form-data" class="xl:col-span-6 p-6 rounded-3xl bg-white border border-slate-200 shadow-xs space-y-4">
      <div>
        <h1 class="font-extrabold text-lg text-slate-900">Tambah Bab Materi</h1>
        <p class="text-xs text-slate-500">Materi cukup diunggah 1x per tingkat (X, XI, atau XII) untuk seluruh kelas paralel.</p>
      </div>
      <?php if ($uploadError): ?><div class="p-3 rounded-xl bg-rose-50 text-rose-700 text-xs font-semibold border border-rose-200"><?= htmlspecialchars($uploadError) ?></div><?php endif; ?>
      <?php if (isset($_GET['ok'])): ?><div class="p-3 rounded-xl bg-emerald-50 text-emerald-700 text-xs font-semibold border border-emerald-200">Bab materi berhasil disimpan!</div><?php endif; ?>

      <div class="grid grid-cols-3 gap-3">
        <div class="col-span-2">
          <label class="block text-xs font-bold mb-1">Tingkat Kelas <span class="text-rose-500">*</span></label>
          <select name="kelas_id" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm">
            <?php foreach ($kelasList as $k): ?><option value="<?= (int)$k['id'] ?>">Kelas <?= htmlspecialchars($k['tingkat']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="block text-xs font-bold mb-1">Urutan Bab</label>
          <input type="number" name="urutan" value="1" min="1" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm">
        </div>
      </div>

      <div>
        <label class="block text-xs font-bold mb-1">Judul Bab Materi <span class="text-rose-500">*</span></label>
        <input type="text" name="judul_bab" required placeholder="Contoh: Bab 1 — Pengantar" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
      </div>

      <div class="p-4 rounded-2xl bg-indigo-50/70 border border-indigo-200 space-y-3">
        <div class="text-xs font-extrabold text-indigo-800 uppercase">Unggah Dokumen / Media</div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">1. File PDF atau PowerPoint (Maks 20 MB)</label>
          <input type="file" name="file_dokumen" accept=".pdf,.ppt,.pptx" class="w-full text-xs file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:bg-indigo-600 file:text-white file:font-bold">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">2. Link Google Slides / Drive / YouTube (Opsional)</label>
          <input type="url" name="url_media" placeholder="https://..." class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">3. Gambar / Infografis Pendukung (Opsional)</label>
          <input type="file" name="gambar_materi" accept="image/png,image/jpeg,image/webp" class="w-full text-xs file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:bg-white file:text-indigo-700 file:font-bold">
        </div>
      </div>

      <details class="group rounded-2xl border border-slate-200 bg-slate-50 p-3.5">
        <summary class="cursor-pointer text-xs font-bold text-slate-700 flex justify-between"><span>Isian Teks Manual (Opsional)</span><span class="text-indigo-600">▼</span></summary>
        <div class="mt-3 space-y-3 pt-3 border-t border-slate-200">
          <textarea name="tujuan_pembelajaran" rows="2" placeholder="Tujuan Pembelajaran..." class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-sm"></textarea>
          <textarea name="ringkasan_konsep" rows="3" placeholder="Ringkasan Materi & Konsep..." class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-sm"></textarea>
          <textarea name="contoh_teks" rows="3" placeholder="Contoh / Pembahasan..." class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-sm"></textarea>
        </div>
      </details>

      <button type="submit" class="w-full py-3 rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 text-white font-bold text-sm shadow-md">Simpan Bab Materi</button>
    </form>

    <div class="xl:col-span-6 p-6 rounded-3xl bg-white border border-slate-200 shadow-xs space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="font-extrabold text-base">Daftar Bab Saya (<?= count($babList) ?>)</h2>
        <div class="flex gap-1 text-xs">
          <?php foreach (['' => 'Semua', 'X' => 'X', 'XI' => 'XI', 'XII' => 'XII'] as $k => $lbl): ?>
            <a href="kelola_materi.php<?= $k ? '?kelas=' . $k : '' ?>" class="px-2.5 py-1 rounded-lg font-bold <?= $filterKelas === $k ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600' ?>"><?= $lbl ?></a>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="space-y-3">
        <?php if (empty($babList)): ?><p class="text-xs text-slate-500 py-6 text-center">Belum ada bab materi.</p><?php endif; ?>
        <?php foreach ($babList as $b): ?>
          <div class="p-4 rounded-2xl border border-slate-200 flex justify-between items-center gap-3">
            <div class="min-w-0">
              <div class="flex items-center gap-1.5">
                <span class="text-xs font-bold text-indigo-600">Kelas <?= htmlspecialchars($b['tingkat']) ?> • Bab <?= (int)$b['urutan'] ?></span>
                <?php if (!empty($b['file_dokumen'])): ?><span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold uppercase"><?= htmlspecialchars($b['tipe_dokumen']) ?></span><?php endif; ?>
              </div>
              <div class="font-bold text-sm text-slate-900 mt-0.5 truncate"><?= htmlspecialchars($b['judul_bab']) ?></div>
            </div>
            <a href="kelola_materi.php?hapus=<?= (int)$b['id'] ?>" data-confirm-title="Hapus Bab Materi?" data-confirm="Bab ini beserta seluruh soal dan nilai kuisnya akan dihapus permanen." class="px-3 py-1.5 rounded-lg bg-rose-50 text-rose-700 text-xs font-bold hover:bg-rose-100 shrink-0">Hapus</a>
          </div>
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
