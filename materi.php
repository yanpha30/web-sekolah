<?php
session_start();
require_once __DIR__ . '/config/database.php';

if (empty($_SESSION['siswa_guru_id'])) {
    header('Location: index.php');
    exit;
}

$guruId = (int)$_SESSION['siswa_guru_id'];
$stmtG  = $pdo->prepare("SELECT id, nama_lengkap, mata_pelajaran, nip, kode_guru FROM users WHERE id = ? AND role = 'guru' LIMIT 1");
$stmtG->execute([$guruId]);
$guruAktif = $stmtG->fetch();
if (!$guruAktif) {
    unset($_SESSION['siswa_guru_id']);
    header('Location: index.php');
    exit;
}

$tingkat = $_GET['kelas'] ?? 'X';
if (!in_array($tingkat, ['X', 'XI', 'XII'], true)) $tingkat = 'X';

$stmtKelas = $pdo->prepare("SELECT * FROM kelas WHERE tingkat = ? LIMIT 1");
$stmtKelas->execute([$tingkat]);
$kelasAktif = $stmtKelas->fetch();

$stmtBab = $pdo->prepare("
    SELECT b.*, (SELECT COUNT(*) FROM bank_soal s WHERE s.bab_id = b.id) AS total_soal
    FROM bab_materi b
    WHERE b.kelas_id = ? AND b.created_by = ? AND b.is_published = 1
    ORDER BY b.urutan ASC, b.id ASC
");
$stmtBab->execute([$kelasAktif['id'], $guruId]);
$daftarBab = $stmtBab->fetchAll();

$babId = isset($_GET['bab']) ? (int)$_GET['bab'] : ($daftarBab[0]['id'] ?? 0);
$babAktif = null;
foreach ($daftarBab as $b) {
    if ((int)$b['id'] === $babId) { $babAktif = $b; break; }
}
if (!$babAktif && !empty($daftarBab)) $babAktif = $daftarBab[0];

function formatEmbedUrl($url) {
    $url = trim((string)$url);
    if ($url === '') return '';
    if (preg_match('~(?:youtube\.com/watch\?v=|youtu\.be/)([a-zA-Z0-9_-]+)~', $url, $m)) return 'https://www.youtube.com/embed/' . $m[1];
    if (preg_match('~drive\.google\.com/file/d/([a-zA-Z0-9_-]+)~', $url, $m)) return 'https://drive.google.com/file/d/' . $m[1] . '/preview';
    if (preg_match('~docs\.google\.com/presentation/d/([a-zA-Z0-9_-]+)~', $url, $m)) return 'https://docs.google.com/presentation/d/' . $m[1] . '/embed?start=false&loop=false&delayms=5000';
    return $url;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <?php include __DIR__ . '/includes/head.php'; ?>
  <title>Materi Kelas <?= htmlspecialchars($tingkat) ?> — <?= htmlspecialchars($guruAktif['mata_pelajaran']) ?></title>
  <script src="https://cdn.jsdelivr.net/npm/jszip@3.10.1/dist/jszip.min.js"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col pb-24 lg:pb-0">
  <header class="bg-white/95 backdrop-blur-md sticky top-0 z-30 border-b border-slate-200/80">
    <div class="w-full px-4 sm:px-8 lg:px-12 h-16 flex items-center justify-between gap-2">
      <a href="index.php" class="flex items-center gap-3 min-w-0">
        <span class="w-10 h-10 rounded-2xl bg-gradient-to-br from-indigo-600 to-violet-600 text-white flex items-center justify-center font-extrabold text-sm shrink-0">RB</span>
        <div class="min-w-0">
          <span class="font-extrabold text-slate-900 text-sm sm:text-base block leading-tight truncate"><?= htmlspecialchars($guruAktif['nama_lengkap']) ?></span>
          <span class="text-[11px] text-indigo-600 font-semibold block truncate"><?= htmlspecialchars($guruAktif['mata_pelajaran']) ?> • <?= htmlspecialchars($guruAktif['kode_guru']) ?></span>
        </div>
      </a>
      <nav class="hidden md:flex items-center gap-2 text-sm font-medium">
        <a href="index.php" class="px-3.5 py-2 rounded-xl text-slate-600 hover:bg-slate-100">Beranda</a>
        <a href="materi.php?kelas=<?= urlencode($tingkat) ?>" class="px-3.5 py-2 rounded-xl bg-indigo-50 text-indigo-700 font-bold">Materi &amp; Kuis</a>
        <a href="index.php?ganti_kode=1" class="ml-2 px-3.5 py-2 rounded-xl bg-rose-50 text-rose-700 hover:bg-rose-100 text-xs font-bold">Ganti Kode</a>
      </nav>
      <button id="mobileMenuBtn" type="button" class="md:hidden p-2.5 rounded-xl border border-slate-200 text-slate-700">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
      </button>
    </div>
    <div id="mobileMenu" class="hidden md:hidden border-t border-slate-200 bg-white px-4 py-3 space-y-1.5 text-sm shadow-lg">
      <a href="index.php" class="block px-3.5 py-2.5 rounded-xl text-slate-700 font-semibold">Beranda</a>
      <a href="materi.php?kelas=<?= urlencode($tingkat) ?>" class="block px-3.5 py-2.5 rounded-xl bg-indigo-50 text-indigo-700 font-bold">Materi &amp; Kuis</a>
      <a href="index.php?ganti_kode=1" class="block px-3.5 py-2.5 rounded-xl bg-rose-50 text-rose-700 font-bold">Ganti Kode Guru</a>
    </div>
  </header>

  <main class="flex-1 w-full px-4 sm:px-8 lg:px-12 py-5 sm:py-7">
    <!-- Breadcrumb -->
    <div class="text-xs text-slate-400 font-medium mb-4 flex items-center gap-1.5">
      <a href="index.php" class="hover:text-indigo-600">Beranda</a>
      <span>›</span>
      <span class="text-slate-600 font-semibold">Kelas <?= htmlspecialchars($tingkat) ?></span>
      <?php if ($babAktif): ?>
        <span>›</span>
        <span class="text-indigo-600 font-bold truncate"><?= htmlspecialchars($babAktif['judul_bab']) ?></span>
      <?php endif; ?>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
      <div class="flex gap-2 w-full sm:w-auto bg-white p-1.5 rounded-2xl border border-slate-200 shadow-xs">
        <?php foreach (['X', 'XI', 'XII'] as $g): ?>
          <a href="materi.php?kelas=<?= $g ?>" class="flex-1 sm:flex-none text-center px-5 py-2 rounded-xl text-xs sm:text-sm font-bold transition <?= $g === $tingkat ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' ?>">Kelas <?= $g ?></a>
        <?php endforeach; ?>
      </div>
    </div>

    <?php if (!empty($daftarBab)): ?>
      <div class="lg:hidden mb-4">
        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-2">Daftar Bab (Geser →)</div>
        <div class="flex gap-2 overflow-x-auto no-scrollbar pb-1">
          <?php foreach ($daftarBab as $b): ?>
            <?php $isAct = ($babAktif && (int)$babAktif['id'] === (int)$b['id']); ?>
            <a href="materi.php?kelas=<?= urlencode($tingkat) ?>&bab=<?= (int)$b['id'] ?>" class="shrink-0 px-4 py-2.5 rounded-2xl border text-xs font-bold transition <?= $isAct ? 'bg-indigo-600 text-white border-indigo-600 shadow-md shadow-indigo-200' : 'bg-white text-slate-700 border-slate-200' ?>">
              Bab <?= (int)$b['urutan'] ?>: <?= htmlspecialchars($b['judul_bab']) ?>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
      <aside class="hidden lg:block lg:col-span-4 space-y-2.5">
        <div class="text-xs font-bold uppercase tracking-wider text-slate-400 px-1">Daftar Bab Kelas <?= htmlspecialchars($tingkat) ?></div>
        <?php if (empty($daftarBab)): ?>
          <div class="p-5 rounded-2xl bg-white border border-slate-200 text-sm text-slate-500">Belum ada materi di Kelas <?= htmlspecialchars($tingkat) ?>.</div>
        <?php endif; ?>
        <?php foreach ($daftarBab as $b): ?>
          <?php $isSel = ($babAktif && (int)$babAktif['id'] === (int)$b['id']); ?>
          <a href="materi.php?kelas=<?= urlencode($tingkat) ?>&bab=<?= (int)$b['id'] ?>" class="block p-4 rounded-2xl border transition <?= $isSel ? 'bg-indigo-50/90 border-indigo-500 shadow-sm' : 'bg-white border-slate-200 hover:border-indigo-300' ?>">
            <div class="flex items-center justify-between text-xs font-bold text-indigo-600">
              <span>Bab <?= (int)$b['urutan'] ?> • <?= (int)$b['total_soal'] ?> Soal</span>
              <?php if (!empty($b['file_dokumen'])): ?>
                <span class="px-1.5 py-0.5 rounded-md bg-amber-100 text-amber-800 text-[10px] uppercase"><?= htmlspecialchars($b['tipe_dokumen'] ?: 'DOK') ?></span>
              <?php endif; ?>
            </div>
            <div class="font-bold text-sm text-slate-900 mt-1"><?= htmlspecialchars($b['judul_bab']) ?></div>
          </a>
        <?php endforeach; ?>
      </aside>

      <section class="lg:col-span-8 bg-white border border-slate-200 rounded-3xl p-5 sm:p-7 shadow-sm space-y-6">
        <?php if ($babAktif): ?>
          <div class="flex flex-wrap justify-between items-start gap-3 border-b border-slate-100 pb-4">
            <div>
              <span class="inline-block px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 text-xs font-bold mb-1.5">
                <?= htmlspecialchars($guruAktif['mata_pelajaran']) ?> • Kelas <?= htmlspecialchars($tingkat) ?> • Bab <?= (int)$babAktif['urutan'] ?>
              </span>
              <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900"><?= htmlspecialchars($babAktif['judul_bab']) ?></h1>
            </div>
            <?php if ((int)$babAktif['total_soal'] > 0): ?>
              <a href="kuis.php?bab=<?= (int)$babAktif['id'] ?>" class="hidden lg:inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-sm transition">
                Kerjakan Kuis (<?= (int)$babAktif['total_soal'] ?>) →
              </a>
            <?php endif; ?>
          </div>

          <?php if (!empty($babAktif['file_dokumen'])): ?>
            <?php $dokUrl = 'uploads/dokumen/' . rawurlencode($babAktif['file_dokumen']); $tipeDok = strtolower((string)$babAktif['tipe_dokumen']); ?>
            <?php if ($tipeDok === 'pdf'): ?>
              <div class="rounded-2xl border border-slate-200 overflow-hidden bg-slate-900">
                <div class="bg-slate-800 text-white px-4 py-3 flex flex-wrap items-center justify-between gap-2 text-xs">
                  <span class="font-bold flex items-center gap-2"><span class="px-2 py-0.5 rounded-md bg-rose-600">PDF</span> Modul Materi</span>
                  <div class="flex gap-2">
                    <a href="<?= htmlspecialchars($dokUrl) ?>" target="_blank" class="px-3 py-1.5 rounded-lg bg-slate-700 hover:bg-slate-600 font-semibold">Layar Penuh ↗</a>
                    <a href="<?= htmlspecialchars($dokUrl) ?>" download class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-500 font-bold">Unduh</a>
                  </div>
                </div>
                <iframe src="<?= htmlspecialchars($dokUrl) ?>#toolbar=1&navpanes=0" class="w-full h-[380px] sm:h-[580px] bg-white" title="Penampil PDF"></iframe>
              </div>
            <?php elseif ($tipeDok === 'pptx' || $tipeDok === 'ppt'): ?>
              <div class="rounded-2xl border border-amber-200 bg-amber-50/60 overflow-hidden">
                <div class="bg-amber-600 text-white px-4 py-3 flex flex-wrap items-center justify-between gap-2 text-xs">
                  <span class="font-bold flex items-center gap-2"><span class="px-2 py-0.5 rounded-md bg-white text-amber-700 uppercase"><?= htmlspecialchars($tipeDok) ?></span> Salindia Presentasi</span>
                  <a href="<?= htmlspecialchars($dokUrl) ?>" download class="px-3 py-1.5 rounded-lg bg-white text-amber-800 font-bold">Unduh (.<?= htmlspecialchars($tipeDok) ?>)</a>
                </div>
                <?php if ($tipeDok === 'pptx'): ?>
                  <div id="pptxViewerBox" data-pptx-url="<?= htmlspecialchars($dokUrl) ?>" class="p-4 sm:p-5 bg-white">
                    <div id="pptxStatus" class="text-xs text-slate-500 py-4 text-center">Memuat pratinjau slide PowerPoint...</div>
                    <div id="pptxSlideContainer" class="hidden">
                      <div class="flex items-center justify-between gap-2 mb-3">
                        <span id="pptxSlideCounter" class="text-xs font-bold text-amber-700 bg-amber-100 px-2.5 py-1 rounded-lg">Slide 1</span>
                        <div class="flex gap-1.5">
                          <button type="button" id="pptxPrevBtn" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-bold">← Prev</button>
                          <button type="button" id="pptxNextBtn" class="px-3 py-1.5 rounded-lg bg-amber-600 text-white text-xs font-bold">Next →</button>
                        </div>
                      </div>
                      <div id="pptxSlideBody" class="min-h-[220px] p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-2.5 text-slate-800"></div>
                    </div>
                  </div>
                <?php endif; ?>
              </div>
            <?php endif; ?>
          <?php endif; ?>

          <?php if (!empty($babAktif['url_media'])): ?>
            <div class="rounded-2xl border border-slate-200 overflow-hidden bg-slate-900">
              <div class="bg-slate-800 text-white px-4 py-2.5 flex justify-between text-xs">
                <span class="font-bold">Media / Video / Salindia</span>
                <a href="<?= htmlspecialchars($babAktif['url_media']) ?>" target="_blank" class="text-indigo-300 font-semibold hover:underline">Buka Tautan ↗</a>
              </div>
              <iframe src="<?= htmlspecialchars(formatEmbedUrl($babAktif['url_media'])) ?>" class="w-full h-[260px] sm:h-[440px] bg-white" allowfullscreen></iframe>
            </div>
          <?php endif; ?>

          <?php if (!empty($babAktif['gambar_materi'])): ?>
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-slate-100">
              <img src="uploads/materi/<?= htmlspecialchars($babAktif['gambar_materi']) ?>" alt="<?= htmlspecialchars($babAktif['judul_bab']) ?>" class="w-full max-h-96 object-contain mx-auto">
            </div>
          <?php endif; ?>

          <?php if (!empty(trim((string)$babAktif['tujuan_pembelajaran']))): ?>
            <div class="p-4 sm:p-5 rounded-2xl bg-indigo-50/80 border border-indigo-100">
              <div class="text-xs font-extrabold uppercase tracking-wider text-indigo-700 mb-1.5">Tujuan Pembelajaran</div>
              <p class="text-sm text-slate-700 leading-relaxed"><?= nl2br(htmlspecialchars($babAktif['tujuan_pembelajaran'])) ?></p>
            </div>
          <?php endif; ?>

          <?php if (!empty(trim((string)$babAktif['ringkasan_konsep']))): ?>
            <div>
              <h2 class="font-extrabold text-base mb-2 text-slate-900">Ringkasan Materi &amp; Konsep</h2>
              <div class="p-4 sm:p-5 rounded-2xl bg-slate-50 border border-slate-200 text-sm leading-relaxed whitespace-pre-line"><?= htmlspecialchars($babAktif['ringkasan_konsep']) ?></div>
            </div>
          <?php endif; ?>

          <?php if (!empty(trim((string)$babAktif['contoh_teks']))): ?>
            <div>
              <h2 class="font-extrabold text-base mb-2 text-slate-900">Contoh / Pembahasan</h2>
              <div class="p-4 sm:p-5 rounded-2xl border-l-4 border-indigo-500 bg-slate-50 text-sm leading-relaxed whitespace-pre-line"><?= htmlspecialchars($babAktif['contoh_teks']) ?></div>
            </div>
          <?php endif; ?>
        <?php else: ?>
          <p class="text-sm text-slate-500 text-center py-8">Belum ada materi untuk Kelas <?= htmlspecialchars($tingkat) ?>.</p>
        <?php endif; ?>
      </section>
    </div>
  </main>

  <?php if ($babAktif && (int)$babAktif['total_soal'] > 0): ?>
    <div class="lg:hidden fixed bottom-0 inset-x-0 z-30 bg-white/95 backdrop-blur-md border-t border-slate-200 px-4 py-3 shadow-lg">
      <a href="kuis.php?bab=<?= (int)$babAktif['id'] ?>" class="block w-full text-center py-3.5 rounded-2xl bg-gradient-to-r from-emerald-600 to-teal-600 text-white font-bold text-sm shadow-md">
        Kerjakan Kuis Bab Ini (<?= (int)$babAktif['total_soal'] ?> Soal) →
      </a>
    </div>
  <?php endif; ?>

  <script>
    (async function() {
      const box = document.getElementById('pptxViewerBox');
      if (!box || typeof JSZip === 'undefined') return;
      const url = box.getAttribute('data-pptx-url');
      const statusEl = document.getElementById('pptxStatus');
      const containerEl = document.getElementById('pptxSlideContainer');
      const bodyEl = document.getElementById('pptxSlideBody');
      const counterEl = document.getElementById('pptxSlideCounter');
      const prevBtn = document.getElementById('pptxPrevBtn');
      const nextBtn = document.getElementById('pptxNextBtn');
      try {
        const res = await fetch(url);
        const zip = await JSZip.loadAsync(await res.arrayBuffer());
        const slideFiles = Object.keys(zip.files)
          .filter(n => /^ppt\/slides\/slide\d+\.xml$/i.test(n))
          .sort((a, b) => parseInt(a.match(/slide(\d+)\.xml/i)[1], 10) - parseInt(b.match(/slide(\d+)\.xml/i)[1], 10));
        if (!slideFiles.length) return;
        const slides = [];
        for (const sf of slideFiles) {
          const xmlDoc = new DOMParser().parseFromString(await zip.file(sf).async('string'), 'application/xml');
          const paras = [];
          for (const p of xmlDoc.getElementsByTagName('a:p')) {
            let line = '';
            for (const t of p.getElementsByTagName('a:t')) line += t.textContent;
            if (line.trim()) paras.push(line.trim());
          }
          slides.push(paras);
        }
        let idx = 0;
        function renderSlide() {
          counterEl.textContent = `Slide ${idx + 1} / ${slides.length}`;
          const lines = slides[idx];
          bodyEl.innerHTML = !lines.length
            ? '<p class="text-sm text-slate-400 italic">(Slide bergambar — unduh PPTX untuk tampilan penuh)</p>'
            : lines.map((l, i) => i === 0 ? `<h3 class="text-base font-bold border-b pb-2">${l.replace(/</g,'&lt;')}</h3>` : `<p class="text-xs sm:text-sm">• ${l.replace(/</g,'&lt;')}</p>`).join('');
          prevBtn.disabled = idx === 0;
          nextBtn.disabled = idx === slides.length - 1;
        }
        prevBtn.addEventListener('click', () => { if (idx > 0) { idx--; renderSlide(); } });
        nextBtn.addEventListener('click', () => { if (idx < slides.length - 1) { idx++; renderSlide(); } });
        statusEl.classList.add('hidden');
        containerEl.classList.remove('hidden');
        renderSlide();
      } catch (e) { statusEl.textContent = 'Klik Unduh untuk membuka presentasi.'; }
    })();
  </script>
  <?php include __DIR__ . '/includes/confirm_modal.php'; ?>
</body>
</html>
