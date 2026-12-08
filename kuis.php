<?php
session_start();
require_once __DIR__ . '/config/database.php';

if (empty($_SESSION['siswa_guru_id'])) {
    header('Location: index.php');
    exit;
}

$guruId = (int)$_SESSION['siswa_guru_id'];
$babId  = (int)($_GET['bab'] ?? 0);

$stmtBab = $pdo->prepare("
    SELECT b.*, k.tingkat, u.nama_lengkap AS nama_guru, u.mata_pelajaran
    FROM bab_materi b
    JOIN kelas k ON k.id = b.kelas_id
    LEFT JOIN users u ON u.id = b.created_by
    WHERE b.id = ? AND b.created_by = ? LIMIT 1
");
$stmtBab->execute([$babId, $guruId]);
$bab = $stmtBab->fetch();
if (!$bab) {
    header('Location: index.php');
    exit;
}

// Ambil daftar rombel resmi HANYA untuk tingkat kelas bab ini (misal: X-A, X-B, X-C)
$stmtRombel = $pdo->prepare("SELECT nama_rombel FROM rombel WHERE kelas_id = ? ORDER BY nama_rombel ASC");
$stmtRombel->execute([(int)$bab['kelas_id']]);
$rombelOptions = $stmtRombel->fetchAll(PDO::FETCH_COLUMN);

$stmtSoal = $pdo->prepare("SELECT * FROM bank_soal WHERE bab_id = ? ORDER BY id ASC");
$stmtSoal->execute([$babId]);
$soalList = $stmtSoal->fetchAll();

$hasil = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($soalList)) {
    $nama   = trim($_POST['nama_siswa'] ?? '');
    $rombel = trim($_POST['rombel'] ?? '');
    $jawabanUser = $_POST['jawaban'] ?? [];

    $benar = 0;
    $total = count($soalList);
    foreach ($soalList as $s) {
        if (($jawabanUser[(string)$s['id']] ?? '') === $s['kunci_jawaban']) $benar++;
    }
    $skor = $total > 0 ? round(($benar / $total) * 100, 2) : 0;

    if ($nama !== '' && $rombel !== '') {
        $ins = $pdo->prepare("INSERT INTO hasil_kuis (bab_id, nama_siswa, rombel, jumlah_benar, total_soal, skor) VALUES (?, ?, ?, ?, ?, ?)");
        $ins->execute([$babId, $nama, $rombel, $benar, $total, $skor]);
    }

    $hasil = ['nama' => $nama, 'rombel' => $rombel, 'benar' => $benar, 'total' => $total, 'skor' => $skor, 'jawabanUser' => $jawabanUser];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <?php include __DIR__ . '/includes/head.php'; ?>
  <title>Kuis <?= htmlspecialchars($bab['judul_bab']) ?> — <?= htmlspecialchars($sekolah['nama_sekolah']) ?></title>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen">
  <div class="max-w-5xl mx-auto px-4 sm:px-8 py-6 sm:py-8">
    <a href="materi.php?kelas=<?= urlencode($bab['tingkat']) ?>&bab=<?= (int)$bab['id'] ?>" class="text-xs font-bold text-indigo-600 hover:underline">← Kembali ke Materi</a>
    <div class="mt-2 mb-6">
      <span class="inline-block px-2.5 py-0.5 rounded-lg bg-indigo-50 text-indigo-700 text-xs font-bold mb-1"><?= htmlspecialchars($bab['mata_pelajaran']) ?> • Kelas <?= htmlspecialchars($bab['tingkat']) ?></span>
      <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900">Kuis: <?= htmlspecialchars($bab['judul_bab']) ?></h1>
      <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Guru Pengampu: <strong><?= htmlspecialchars($bab['nama_guru']) ?></strong></p>
    </div>

    <?php if ($hasil): ?>
      <div class="p-6 sm:p-7 rounded-3xl bg-gradient-to-br from-indigo-600 to-violet-700 text-white mb-6 shadow-xl shadow-indigo-200">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div>
            <div class="text-xs font-bold uppercase tracking-wider text-indigo-100"><?= htmlspecialchars($hasil['nama']) ?> • Kelas <?= htmlspecialchars($hasil['rombel']) ?></div>
            <div class="text-3xl sm:text-4xl font-extrabold mt-1">Skor: <?= $hasil['skor'] ?> / 100</div>
            <div class="text-xs sm:text-sm text-indigo-100 mt-1">Benar <?= $hasil['benar'] ?> dari <?= $hasil['total'] ?> soal • Otomatis masuk ke rekap nilai Kelas <?= htmlspecialchars($hasil['rombel']) ?>.</div>
          </div>
          <span class="px-4 py-2 rounded-2xl bg-white/20 text-xs font-extrabold uppercase"><?= $hasil['skor'] >= 75 ? 'Tuntas ✓' : 'Perlu Latihan' ?></span>
        </div>
      </div>

      <div class="space-y-4">
        <?php foreach ($soalList as $i => $s): ?>
          <?php $u = $hasil['jawabanUser'][(string)$s['id']] ?? '-'; $ok = ($u === $s['kunci_jawaban']); ?>
          <div class="p-5 rounded-2xl bg-white border <?= $ok ? 'border-emerald-200' : 'border-rose-200' ?> shadow-xs">
            <div class="flex justify-between mb-1.5">
              <span class="text-xs font-extrabold text-indigo-600">Soal <?= $i + 1 ?></span>
              <span class="px-2 py-0.5 rounded-lg text-[11px] font-bold <?= $ok ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' ?>"><?= $ok ? 'Benar' : 'Kurang Tepat' ?></span>
            </div>
            <p class="font-semibold text-sm mb-2"><?= htmlspecialchars($s['pertanyaan']) ?></p>
            <div class="text-xs text-slate-600">Jawabanmu: <strong><?= htmlspecialchars($u) ?></strong> | Kunci: <strong class="text-emerald-700"><?= htmlspecialchars($s['kunci_jawaban']) ?></strong></div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <!-- Progress Bar Kuis -->
      <div class="sticky top-2 z-20 mb-5 p-3.5 rounded-2xl bg-white/95 backdrop-blur border border-slate-200 shadow-sm">
        <div class="flex justify-between text-xs font-bold text-slate-600 mb-1.5">
          <span>Progres Pengerjaan</span>
          <span id="quizProgText">0 / <?= count($soalList) ?> Terjawab</span>
        </div>
        <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden">
          <div id="quizProgBar" class="h-full bg-indigo-600 rounded-full transition-all duration-300" style="width:0%"></div>
        </div>
      </div>

      <form method="POST" class="space-y-5" id="quizForm">
        <div class="p-5 rounded-2xl bg-white border border-slate-200 shadow-xs grid grid-cols-1 sm:grid-cols-2 gap-3.5">
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap Siswa <span class="text-rose-500">*</span></label>
            <input type="text" name="nama_siswa" required placeholder="Contoh: Siti Rahma" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Pilih Kelas Paralel (Rombel) <span class="text-rose-500">*</span></label>
            <select name="rombel" required class="w-full px-3.5 py-2.5 rounded-xl border border-indigo-300 bg-indigo-50/40 font-bold text-slate-900 text-sm">
              <option value="">-- Pilih Kelasmu --</option>
              <?php foreach ($rombelOptions as $rmb): ?>
                <option value="<?= htmlspecialchars($rmb) ?>">Kelas <?= htmlspecialchars($rmb) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <?php foreach ($soalList as $i => $s): ?>
          <div class="p-5 rounded-2xl bg-white border border-slate-200 shadow-xs">
            <div class="text-xs font-extrabold text-indigo-600 mb-1.5">Soal <?= $i + 1 ?> dari <?= count($soalList) ?></div>
            <?php if (!empty($s['teks_kutipan'])): ?>
              <blockquote class="p-3.5 mb-3 rounded-xl bg-slate-50 border-l-4 border-indigo-400 text-xs italic text-slate-600"><?= htmlspecialchars($s['teks_kutipan']) ?></blockquote>
            <?php endif; ?>
            <p class="font-semibold text-sm sm:text-base text-slate-900 mb-3.5"><?= htmlspecialchars($s['pertanyaan']) ?></p>
            <div class="space-y-2.5 text-sm">
              <?php foreach (['A' => 'opsi_a', 'B' => 'opsi_b', 'C' => 'opsi_c', 'D' => 'opsi_d'] as $huruf => $kolom): ?>
                <label class="flex items-start gap-3 p-3.5 rounded-xl border border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/40 cursor-pointer transition">
                  <input type="radio" name="jawaban[<?= (int)$s['id'] ?>]" value="<?= $huruf ?>" required class="quiz-radio mt-0.5 w-4 h-4 accent-indigo-600 shrink-0">
                  <span><strong class="text-indigo-700"><?= $huruf ?>.</strong> <?= htmlspecialchars($s[$kolom]) ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>

        <button type="submit" class="w-full sm:w-auto px-7 py-3.5 rounded-2xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-bold text-sm shadow-md transition">
          Kumpulkan &amp; Lihat Nilai →
        </button>
      </form>
      <script>
        (function(){
          var total = <?= count($soalList) ?>;
          var radios = document.querySelectorAll('.quiz-radio');
          var bar = document.getElementById('quizProgBar');
          var txt = document.getElementById('quizProgText');
          function updateProg(){
            var answered = new Set();
            radios.forEach(function(r){ if (r.checked) answered.add(r.name); });
            var pct = total ? Math.round((answered.size / total) * 100) : 0;
            bar.style.width = pct + '%';
            txt.textContent = answered.size + ' / ' + total + ' Terjawab';
          }
          radios.forEach(function(r){ r.addEventListener('change', updateProg); });
        })();
      </script>
    <?php endif; ?>
  </div>
</body>
</html>