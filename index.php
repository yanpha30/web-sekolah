<?php
session_start();
require_once __DIR__ . '/config/database.php';

if (isset($_GET['ganti_kode'])) {
    unset($_SESSION['siswa_guru_id'], $_SESSION['siswa_kode_guru'], $_SESSION['siswa_nama_guru']);
    header('Location: index.php');
    exit;
}

$errorKode = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kode_guru'])) {
    $inputKode = strtoupper(trim($_POST['kode_guru'] ?? ''));
    if ($inputKode === '') {
        $errorKode = 'Silakan masukkan Kode Guru terlebih dahulu.';
    } else {
        $stmt = $pdo->prepare("SELECT id, nama_lengkap, mata_pelajaran, nip, kode_guru FROM users WHERE UPPER(kode_guru) = ? AND role = 'guru' LIMIT 1");
        $stmt->execute([$inputKode]);
        $guru = $stmt->fetch();
        if ($guru) {
            $_SESSION['siswa_guru_id']   = (int)$guru['id'];
            $_SESSION['siswa_kode_guru'] = $guru['kode_guru'];
            $_SESSION['siswa_nama_guru'] = $guru['nama_lengkap'];
            header('Location: index.php');
            exit;
        } else {
            $errorKode = 'Kode Guru "' . htmlspecialchars($inputKode) . '" tidak ditemukan. Periksa kembali kode dari guru Anda.';
        }
    }
}

$guruAktif = null;
$kelasList = [];
if (!empty($_SESSION['siswa_guru_id'])) {
    $stmtG = $pdo->prepare("SELECT id, nama_lengkap, mata_pelajaran, nip, kode_guru FROM users WHERE id = ? AND role = 'guru' LIMIT 1");
    $stmtG->execute([(int)$_SESSION['siswa_guru_id']]);
    $guruAktif = $stmtG->fetch();

    if ($guruAktif) {
        $stmtK = $pdo->prepare("
            SELECT k.*, COUNT(b.id) AS jumlah_bab
            FROM kelas k
            LEFT JOIN bab_materi b ON b.kelas_id = k.id AND b.is_published = 1 AND b.created_by = ?
            GROUP BY k.id
            ORDER BY k.id ASC
        ");
        $stmtK->execute([(int)$guruAktif['id']]);
        $kelasList = $stmtK->fetchAll();
    } else {
        unset($_SESSION['siswa_guru_id']);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <?php include __DIR__ . '/includes/head.php'; ?>
  <title><?= htmlspecialchars($sekolah['nama_sekolah']) ?> — Ruang Belajar Digital</title>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col">
  <header class="bg-white/90 backdrop-blur-md sticky top-0 z-30 border-b border-slate-200/80">
    <div class="w-full px-4 sm:px-8 lg:px-12 h-16 flex items-center justify-between gap-2">
      <a href="index.php" class="flex items-center gap-3 min-w-0">
        <span class="w-10 h-10 rounded-2xl bg-gradient-to-br from-indigo-600 to-violet-600 text-white flex items-center justify-center font-extrabold text-sm shadow-sm shrink-0">RB</span>
        <div class="min-w-0">
          <span class="font-extrabold text-slate-900 text-sm sm:text-base block leading-tight truncate"><?= htmlspecialchars($sekolah['nama_sekolah']) ?></span>
          <span class="text-[11px] text-slate-500 font-medium">Ruang Belajar • TA <?= htmlspecialchars($sekolah['tahun_ajaran']) ?></span>
        </div>
      </a>

      <?php if ($guruAktif): ?>
        <nav class="hidden md:flex items-center gap-2 text-sm font-medium">
          <a href="index.php" class="px-3.5 py-2 rounded-xl bg-indigo-50 text-indigo-700 font-bold">Beranda</a>
          <a href="materi.php?kelas=X" class="px-3.5 py-2 rounded-xl text-slate-600 hover:bg-slate-100 transition">Materi &amp; Kuis</a>
          <a href="index.php?ganti_kode=1" class="ml-2 px-3.5 py-2 rounded-xl bg-rose-50 text-rose-700 hover:bg-rose-100 text-xs font-bold transition">Ganti Kode Guru</a>
        </nav>
        <button id="mobileMenuBtn" type="button" class="md:hidden p-2.5 rounded-xl border border-slate-200 text-slate-700">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
      <?php endif; ?>
    </div>
    <?php if ($guruAktif): ?>
      <div id="mobileMenu" class="hidden md:hidden border-t border-slate-200 bg-white px-4 py-3 space-y-1.5 text-sm shadow-lg">
        <a href="index.php" class="block px-3.5 py-2.5 rounded-xl bg-indigo-50 text-indigo-700 font-bold">Beranda</a>
        <a href="materi.php?kelas=X" class="block px-3.5 py-2.5 rounded-xl text-slate-700 hover:bg-slate-100 font-semibold">Materi &amp; Kuis</a>
        <a href="index.php?ganti_kode=1" class="block px-3.5 py-2.5 rounded-xl bg-rose-50 text-rose-700 font-bold">Ganti Kode Guru</a>
      </div>
    <?php endif; ?>
  </header>

  <main class="flex-1 w-full px-4 sm:px-8 lg:px-12 py-7 sm:py-10 flex flex-col justify-center">
    <?php if (!$guruAktif): ?>
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
        <div class="lg:col-span-6 space-y-4 text-center lg:text-left">
          <span class="inline-block px-3.5 py-1 rounded-full bg-indigo-50 text-indigo-700 text-xs font-extrabold tracking-wide">PLATFORM PEMBELAJARAN DIGITAL</span>
          <h1 class="text-3xl sm:text-4xl font-extrabold text-slate-900 leading-tight tracking-tight">
            Akses Materi &amp; Kuis <span class="text-indigo-600"><?= htmlspecialchars($sekolah['nama_sekolah']) ?></span>
          </h1>
          <p class="text-sm text-slate-500 leading-relaxed">
            Satu platform terpadu untuk seluruh mata pelajaran Kelas X, XI, dan XII. Cukup masukkan Kode Guru dari pengampu mata pelajaranmu untuk mulai belajar.
          </p>
          <div class="grid grid-cols-3 gap-3 pt-2 text-left">
            <div class="p-3.5 rounded-2xl bg-white border border-slate-200/80 shadow-xs">
              <div class="text-xs font-extrabold text-indigo-600">01. Kode</div>
              <div class="text-[11px] text-slate-500 mt-0.5">Input kode dari gurumu</div>
            </div>
            <div class="p-3.5 rounded-2xl bg-white border border-slate-200/80 shadow-xs">
              <div class="text-xs font-extrabold text-indigo-600">02. Pelajari</div>
              <div class="text-[11px] text-slate-500 mt-0.5">Baca PDF, PPT &amp; ringkasan</div>
            </div>
            <div class="p-3.5 rounded-2xl bg-white border border-slate-200/80 shadow-xs">
              <div class="text-xs font-extrabold text-indigo-600">03. Evaluasi</div>
              <div class="text-[11px] text-slate-500 mt-0.5">Pilih kelas &amp; ikut kuis</div>
            </div>
          </div>
        </div>

        <div class="lg:col-span-6">
          <div class="max-w-md w-full mx-auto bg-white border border-slate-200 rounded-3xl p-7 sm:p-8 shadow-xl shadow-slate-200/60 text-center">
            <h2 class="text-xl font-extrabold text-slate-900 mb-1">Masukkan Kode Guru</h2>
            <p class="text-xs text-slate-500 mb-5">Ketik kode unik yang diberikan oleh Bapak/Ibu Guru di kelasmu.</p>

            <?php if ($errorKode): ?>
              <div class="mb-4 p-3.5 rounded-2xl bg-rose-50 text-rose-700 text-xs font-semibold border border-rose-200 text-left"><?= $errorKode ?></div>
            <?php endif; ?>

            <form method="POST" class="space-y-3.5">
              <input type="text" name="kode_guru" required autofocus placeholder="Contoh: GR-BINDO1"
                class="w-full px-4 py-3.5 rounded-2xl border-2 border-slate-200 focus:border-indigo-600 focus:ring-4 focus:ring-indigo-100 focus:outline-none text-center font-extrabold text-base tracking-widest uppercase transition">
              <button type="submit" class="w-full py-3.5 rounded-2xl bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-700 hover:to-violet-700 text-white font-bold text-sm shadow-md shadow-indigo-200 transition">
                Buka Ruang Belajar →
              </button>
            </form>
          </div>
        </div>
      </div>
    <?php else: ?>
      <div class="rounded-3xl bg-gradient-to-br from-indigo-600 via-indigo-700 to-violet-700 text-white p-6 sm:p-9 mb-8 shadow-xl shadow-indigo-200/60 flex flex-col sm:flex-row sm:items-center justify-between gap-5">
        <div>
          <div class="flex flex-wrap items-center gap-2 mb-3">
            <span class="px-3 py-1 rounded-full bg-white/20 text-xs font-bold"><?= htmlspecialchars($guruAktif['mata_pelajaran']) ?></span>
            <span class="px-3 py-1 rounded-full bg-slate-900/25 text-xs font-semibold">Kode: <?= htmlspecialchars($guruAktif['kode_guru']) ?></span>
          </div>
          <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight"><?= htmlspecialchars($guruAktif['nama_lengkap']) ?></h1>
          <?php if (!empty($guruAktif['nip']) && $guruAktif['nip'] !== '-'): ?>
            <p class="text-indigo-100 text-xs sm:text-sm mt-1">NIP/NUPTK: <?= htmlspecialchars($guruAktif['nip']) ?></p>
          <?php endif; ?>
        </div>
        <a href="index.php?ganti_kode=1" class="self-start sm:self-center px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/30 text-xs font-bold transition">Ganti Kode Guru</a>
      </div>

      <h2 class="font-extrabold text-lg mb-4 text-slate-900">Pilih Jenjang Kelasmu</h2>
      <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <?php
        $styles = [
            'X'   => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'XI'  => 'bg-sky-50 text-sky-700 border-sky-200',
            'XII' => 'bg-violet-50 text-violet-700 border-violet-200'
        ];
        foreach ($kelasList as $k):
        ?>
          <a href="materi.php?kelas=<?= urlencode($k['tingkat']) ?>" class="group block p-6 rounded-3xl bg-white border border-slate-200 hover:border-indigo-400 shadow-sm hover:shadow-lg transition-all">
            <div class="flex justify-between items-center mb-3">
              <span class="text-xs font-bold px-2.5 py-1 rounded-xl border <?= $styles[$k['tingkat']] ?? '' ?>"><?= htmlspecialchars($k['judul_fase']) ?></span>
              <span class="text-xs font-bold text-indigo-600 bg-indigo-50 px-2.5 py-1 rounded-lg"><?= (int)$k['jumlah_bab'] ?> Bab</span>
            </div>
            <h3 class="text-xl font-extrabold text-slate-900 group-hover:text-indigo-600 transition">Kelas <?= htmlspecialchars($k['tingkat']) ?></h3>
            <p class="text-xs sm:text-sm text-slate-500 mt-1.5 leading-relaxed"><?= htmlspecialchars($k['deskripsi']) ?></p>
            <div class="mt-4 text-xs font-bold text-indigo-600">Buka Materi Kelas <?= htmlspecialchars($k['tingkat']) ?> →</div>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </main>

  <footer class="bg-white border-t border-slate-200/80 py-5 px-4 text-center text-xs text-slate-500">
    <div class="font-semibold text-slate-600"><?= htmlspecialchars($sekolah['nama_sekolah']) ?> • TA <?= htmlspecialchars($sekolah['tahun_ajaran']) ?></div>
    <div class="mt-2 flex justify-center items-center gap-3">
      <a href="admin/login.php" class="text-indigo-600 font-bold hover:underline">Portal Guru</a>
      <span class="text-slate-300">|</span>
      <a href="tu/login.php" class="text-emerald-700 font-bold hover:underline">Portal Tata Usaha (TU)</a>
    </div>
  </footer>
  <?php include __DIR__ . '/includes/confirm_modal.php'; ?>
</body>
</html>
