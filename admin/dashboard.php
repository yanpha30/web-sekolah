<?php
require_once __DIR__ . '/../config/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$guruId = (int)$_SESSION['user_id'];
$pesanError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profil'])) {
    $namaBaru  = trim($_POST['nama_lengkap'] ?? '');
    $mapelBaru = trim($_POST['mata_pelajaran'] ?? '');
    $nipBaru   = trim($_POST['nip'] ?? '');
    $kodeBaru  = strtoupper(preg_replace('/[^a-zA-Z0-9_-]/', '', trim($_POST['kode_guru'] ?? '')));

    if ($namaBaru === '' || $mapelBaru === '' || $kodeBaru === '') {
        $pesanError = 'Nama, mata pelajaran, dan Kode Guru wajib diisi.';
    } else {
        $cek = $pdo->prepare("SELECT id FROM users WHERE UPPER(kode_guru) = ? AND id != ? LIMIT 1");
        $cek->execute([$kodeBaru, $guruId]);
        if ($cek->fetch()) {
            $pesanError = 'Kode Guru sudah dipakai guru lain.';
        } else {
            $upd = $pdo->prepare("UPDATE users SET nama_lengkap = ?, mata_pelajaran = ?, nip = ?, kode_guru = ? WHERE id = ?");
            $upd->execute([$namaBaru, $mapelBaru, $nipBaru ?: null, $kodeBaru, $guruId]);
            $_SESSION['nama_lengkap']   = $namaBaru;
            $_SESSION['mata_pelajaran'] = $mapelBaru;
            $_SESSION['kode_guru']      = $kodeBaru;
            header('Location: dashboard.php?profil_ok=1');
            exit;
        }
    }
}

$stmtMe = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
$stmtMe->execute([$guruId]);
$profilSaya = $stmtMe->fetch();

$totalBabSaya   = (int)$pdo->query("SELECT COUNT(*) FROM bab_materi WHERE created_by = $guruId")->fetchColumn();
$totalSoalSaya  = (int)$pdo->query("SELECT COUNT(*) FROM bank_soal s JOIN bab_materi b ON b.id = s.bab_id WHERE b.created_by = $guruId")->fetchColumn();
$totalHasilSaya = (int)$pdo->query("SELECT COUNT(*) FROM hasil_kuis h JOIN bab_materi b ON b.id = h.bab_id WHERE b.created_by = $guruId")->fetchColumn();
$pageKey = 'dash';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <?php include __DIR__ . '/../includes/head.php'; ?>
  <title>Dashboard Guru — <?= htmlspecialchars($sekolah['nama_sekolah']) ?></title>
</head>
<body class="text-slate-800">
  <?php include __DIR__ . '/../includes/guru_layout_start.php'; ?>

  <div class="rounded-3xl bg-gradient-to-br from-indigo-600 via-indigo-700 to-violet-700 text-white p-6 sm:p-8 mb-7 shadow-xl shadow-indigo-200/60 flex flex-col sm:flex-row sm:items-center justify-between gap-5">
    <div>
      <span class="inline-block text-xs uppercase bg-white/20 px-3 py-1 rounded-full font-bold"><?= htmlspecialchars($profilSaya['mata_pelajaran']) ?></span>
      <h1 class="text-2xl sm:text-3xl font-extrabold mt-2"><?= htmlspecialchars($profilSaya['nama_lengkap']) ?></h1>
      <p class="text-indigo-100 text-xs sm:text-sm mt-1">Bagikan Kode Guru di samping kepada siswa di kelas Anda.</p>
    </div>
    <div class="bg-white text-slate-900 px-6 py-4 rounded-2xl text-center shadow-md self-start sm:self-center">
      <div class="text-[11px] font-bold uppercase text-slate-400">Kode Guru Anda</div>
      <div class="text-2xl font-extrabold text-indigo-600 tracking-widest mt-0.5"><?= htmlspecialchars($profilSaya['kode_guru']) ?></div>
    </div>
  </div>

  <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-7">
    <div class="p-5 rounded-2xl bg-white border border-slate-200 shadow-xs">
      <div class="text-xs text-slate-400 font-bold uppercase">Bab Materi Saya</div>
      <div class="text-3xl font-extrabold text-indigo-600 mt-1"><?= $totalBabSaya ?></div>
    </div>
    <div class="p-5 rounded-2xl bg-white border border-slate-200 shadow-xs">
      <div class="text-xs text-slate-400 font-bold uppercase">Bank Soal Saya</div>
      <div class="text-3xl font-extrabold text-emerald-600 mt-1"><?= $totalSoalSaya ?></div>
    </div>
    <div class="p-5 rounded-2xl bg-white border border-slate-200 shadow-xs">
      <div class="text-xs text-slate-400 font-bold uppercase">Nilai Kuis Masuk</div>
      <div class="text-3xl font-extrabold text-amber-600 mt-1"><?= $totalHasilSaya ?></div>
    </div>
  </div>

  <div class="max-w-xl bg-white border border-slate-200 rounded-3xl p-6 shadow-xs">
    <h2 class="font-extrabold text-base mb-1">Pengaturan Profil &amp; Kode Guru</h2>
    <p class="text-xs text-slate-500 mb-4">Identitas ini otomatis tampil di Portal Siswa saat siswa memasukkan kode Anda.</p>
    <?php if ($pesanError): ?><div class="mb-3 p-3 rounded-xl bg-rose-50 text-rose-700 text-xs font-semibold border border-rose-200"><?= htmlspecialchars($pesanError) ?></div><?php endif; ?>
    <?php if (isset($_GET['profil_ok'])): ?><div class="mb-3 p-3 rounded-xl bg-emerald-50 text-emerald-700 text-xs font-semibold border border-emerald-200">Profil berhasil diperbarui!</div><?php endif; ?>

    <form method="POST" class="space-y-3.5">
      <input type="hidden" name="update_profil" value="1">
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-bold mb-1">Nama Lengkap &amp; Gelar</label>
          <input type="text" name="nama_lengkap" required value="<?= htmlspecialchars($profilSaya['nama_lengkap'] ?? '') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
        </div>
        <div>
          <label class="block text-xs font-bold mb-1">Mata Pelajaran</label>
          <input type="text" name="mata_pelajaran" required value="<?= htmlspecialchars($profilSaya['mata_pelajaran'] ?? '') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
        </div>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-bold mb-1">NIP / NUPTK</label>
          <input type="text" name="nip" value="<?= htmlspecialchars($profilSaya['nip'] ?? '') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
        </div>
        <div>
          <label class="block text-xs font-bold mb-1">Kode Guru</label>
          <input type="text" name="kode_guru" required value="<?= htmlspecialchars($profilSaya['kode_guru'] ?? '') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-indigo-300 bg-indigo-50/40 font-extrabold uppercase text-sm">
        </div>
      </div>
      <button type="submit" class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-sm">Simpan Profil</button>
    </form>
  </div>

    </div>
  </main>
</div>
<?php include __DIR__ . '/../includes/confirm_modal.php'; ?>
</body>
</html>
