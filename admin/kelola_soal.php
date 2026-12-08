<?php
require_once __DIR__ . '/../config/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$guruId = (int)$_SESSION['user_id'];
$importMsg = '';
$importErr = '';

// Unduh template contoh format soal (.txt atau .csv)
if (isset($_GET['template'])) {
    if ($_GET['template'] === 'txt') {
        header('Content-Type: text/plain; charset=utf-8');
        header('Content-Disposition: attachment; filename="template_soal_kuis.txt"');
        echo "1. Kalimat yang menjelaskan pengertian umum suatu objek dengan kata adalah atau merupakan disebut...\n";
        echo "A. Kalimat imperatif\n";
        echo "B. Kalimat definisi\n";
        echo "C. Kalimat interogatif\n";
        echo "D. Kalimat persuasi\n";
        echo "Kunci: B\n";
        echo "\n";
        echo "2. Penulisan tempat dan tanggal surat resmi yang tepat sesuai EYD V adalah...\n";
        echo "A. Langsa, 28 November 2026.\n";
        echo "B. Langsa: 28 November 2026\n";
        echo "C. Langsa, 28 November 2026\n";
        echo "D. Langsa 28 Nopember 2026\n";
        echo "Kunci: C\n";
        exit;
    } elseif ($_GET['template'] === 'csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="template_soal_kuis.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Pertanyaan', 'Opsi A', 'Opsi B', 'Opsi C', 'Opsi D', 'Kunci']);
        fputcsv($out, ['Kalimat definisi ditandai oleh kata...', 'Jangan', 'Adalah', 'Mengapa', 'Ayo', 'B']);
        fputcsv($out, ['Penulisan singkatan PT yang benar sesuai EYD V adalah...', 'P.T.', 'PT.', 'PT', 'Pt.', 'C']);
        fclose($out);
        exit;
    }
}

// Helper: Ekstrak baris teks dari file .docx (tanpa library tambahan)
function extractLinesFromDocx($filePath) {
    $lines = [];
    if (!class_exists('ZipArchive')) return $lines;
    $zip = new ZipArchive();
    if ($zip->open($filePath) === true) {
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        if ($xml !== false) {
            $dom = new DOMDocument();
            @$dom->loadXML($xml);
            foreach ($dom->getElementsByTagName('p') as $p) {
                $text = '';
                foreach ($p->getElementsByTagName('t') as $t) {
                    $text .= $t->nodeValue;
                }
                $text = trim(preg_replace('/\s+/', ' ', $text));
                if ($text !== '') $lines[] = $text;
            }
        }
    }
    return $lines;
}

// Helper: Parse array baris teks (.docx / .txt) menjadi daftar soal terstruktur
function parseQuestionsFromLines($lines) {
    $questions = [];
    $cur = null;

    $flush = function() use (&$cur, &$questions) {
        if ($cur && $cur['pertanyaan'] !== '' && $cur['opsi_a'] !== '' && $cur['opsi_b'] !== '' && in_array($cur['kunci'], ['A', 'B', 'C', 'D'], true)) {
            $cur['pembahasan'] = '';
            $questions[] = $cur;
        }
        $cur = null;
    };

    foreach ($lines as $rawLine) {
        $line = trim($rawLine);
        if ($line === '') continue;

        if (preg_match('/^A[\.\)]\s*(.+)$/i', $line, $m)) {
            if ($cur) $cur['opsi_a'] = trim($m[1]);
        } elseif (preg_match('/^B[\.\)]\s*(.+)$/i', $line, $m)) {
            if ($cur) $cur['opsi_b'] = trim($m[1]);
        } elseif (preg_match('/^C[\.\)]\s*(.+)$/i', $line, $m)) {
            if ($cur) $cur['opsi_c'] = trim($m[1]);
        } elseif (preg_match('/^D[\.\)]\s*(.+)$/i', $line, $m)) {
            if ($cur) $cur['opsi_d'] = trim($m[1]);
        } elseif (preg_match('/^(?:Kunci|Jawaban|Kunci\s+Jawaban)\s*[:=\-]\s*([A-D])/i', $line, $m)) {
            if ($cur) $cur['kunci'] = strtoupper($m[1]);
        } elseif (preg_match('/^(?:Pembahasan|Penjelasan)\s*[:=\-]\s*(.+)$/i', $line, $m)) {
            if ($cur) $cur['pembahasan'] = trim($m[1]);
        } elseif (preg_match('/^\d+[\.\)]\s*(.+)$/', $line, $m)) {
            $flush();
            $cur = [
                'pertanyaan' => trim($m[1]),
                'opsi_a' => '', 'opsi_b' => '', 'opsi_c' => '', 'opsi_d' => '',
                'kunci' => '', 'pembahasan' => ''
            ];
        } else {
            // Jika baris lanjutan pertanyaan atau pertanyaan tanpa nomor
            if ($cur === null) {
                $cur = [
                    'pertanyaan' => $line,
                    'opsi_a' => '', 'opsi_b' => '', 'opsi_c' => '', 'opsi_d' => '',
                    'kunci' => '', 'pembahasan' => ''
                ];
            } elseif ($cur['opsi_a'] === '') {
                $cur['pertanyaan'] .= ' ' . $line;
            } elseif ($cur['pembahasan'] !== '') {
                $cur['pembahasan'] .= ' ' . $line;
            }
        }
    }
    $flush();
    return $questions;
}

// 1. Proses Import File Soal Otomatis (.docx / .txt / .csv)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['import_soal'])) {
    $babId = (int)($_POST['bab_id'] ?? 0);
    $cekBab = $pdo->prepare("SELECT id FROM bab_materi WHERE id = ? AND created_by = ? LIMIT 1");
    $cekBab->execute([$babId, $guruId]);

    if (!$cekBab->fetch()) {
        $importErr = 'Pilih bab materi milik Anda terlebih dahulu.';
    } elseif (empty($_FILES['file_soal']['name']) || $_FILES['file_soal']['error'] !== UPLOAD_ERR_OK) {
        $importErr = 'Gagal mengunggah file soal.';
    } else {
        $tmp  = $_FILES['file_soal']['tmp_name'];
        $ext  = strtolower(pathinfo($_FILES['file_soal']['name'], PATHINFO_EXTENSION));
        $parsed = [];

        if ($ext === 'docx') {
            $lines  = extractLinesFromDocx($tmp);
            $parsed = parseQuestionsFromLines($lines);
        } elseif ($ext === 'txt') {
            $content = file_get_contents($tmp);
            $lines   = preg_split('/\r\n|\r|\n/', $content);
            $parsed  = parseQuestionsFromLines($lines);
        } elseif ($ext === 'csv') {
            $rawFirst = fgets(fopen($tmp, 'r'));
            $delim = (substr_count((string)$rawFirst, ';') > substr_count((string)$rawFirst, ',')) ? ';' : ',';
            if (($fh = fopen($tmp, 'r')) !== false) {
                $rowNum = 0;
                while (($row = fgetcsv($fh, 0, $delim)) !== false) {
                    $rowNum++;
                    if ($rowNum === 1 && stripos((string)($row[0] ?? ''), 'pertanyaan') !== false) continue;
                    if (count($row) < 6) continue;
                    $kunci = strtoupper(trim((string)($row[5] ?? '')));
                    if (!in_array($kunci, ['A', 'B', 'C', 'D'], true)) continue;
                    $parsed[] = [
                        'pertanyaan' => trim((string)$row[0]),
                        'opsi_a'     => trim((string)$row[1]),
                        'opsi_b'     => trim((string)$row[2]),
                        'opsi_c'     => trim((string)$row[3]),
                        'opsi_d'     => trim((string)$row[4]),
                        'kunci'      => $kunci,
                        'pembahasan' => ''
                    ];
                }
                fclose($fh);
            }
        } else {
            $importErr = 'Format file harus Word (.docx), Teks (.txt), atau Excel (.csv).';
        }

        if ($importErr === '') {
            if (empty($parsed)) {
                $importErr = 'Tidak ada soal yang terbaca. Pastikan format file memuat nomor soal, opsi A–D, dan baris "Kunci: A/B/C/D" (unduh contoh template di bawah).';
            } else {
                $ins = $pdo->prepare("INSERT INTO bank_soal (bab_id, pertanyaan, opsi_a, opsi_b, opsi_c, opsi_d, kunci_jawaban, pembahasan) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $countOk = 0;
                foreach ($parsed as $q) {
                    $ins->execute([$babId, $q['pertanyaan'], $q['opsi_a'], $q['opsi_b'], $q['opsi_c'], $q['opsi_d'], $q['kunci'], $q['pembahasan']]);
                    $countOk++;
                }
                header('Location: kelola_soal.php?imported=' . $countOk);
                exit;
            }
        }
    }
}

// 2. Proses Tambah Soal Manual (1 per 1)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_manual'])) {
    $babId = (int)$_POST['bab_id'];
    $cekBab = $pdo->prepare("SELECT id FROM bab_materi WHERE id = ? AND created_by = ? LIMIT 1");
    $cekBab->execute([$babId, $guruId]);
    if ($cekBab->fetch()) {
        $pdo->prepare("INSERT INTO bank_soal (bab_id, pertanyaan, opsi_a, opsi_b, opsi_c, opsi_d, kunci_jawaban, pembahasan) VALUES (?, ?, ?, ?, ?, ?, ?, ?)")
            ->execute([$babId, trim($_POST['pertanyaan']), trim($_POST['opsi_a']), trim($_POST['opsi_b']), trim($_POST['opsi_c']), trim($_POST['opsi_d']), $_POST['kunci_jawaban'], '']);
    }
    header('Location: kelola_soal.php?ok=1');
    exit;
}

if (isset($_GET['hapus'])) {
    $pdo->prepare("DELETE s FROM bank_soal s JOIN bab_materi b ON b.id = s.bab_id WHERE s.id = ? AND b.created_by = ?")->execute([(int)$_GET['hapus'], $guruId]);
    header('Location: kelola_soal.php');
    exit;
}

$stmtBab = $pdo->prepare("SELECT b.id, b.judul_bab, k.tingkat FROM bab_materi b JOIN kelas k ON k.id = b.kelas_id WHERE b.created_by = ? ORDER BY k.id ASC, b.urutan ASC");
$stmtBab->execute([$guruId]);
$babList = $stmtBab->fetchAll();

$stmtSoal = $pdo->prepare("SELECT s.*, b.judul_bab, k.tingkat FROM bank_soal s JOIN bab_materi b ON b.id = s.bab_id JOIN kelas k ON k.id = b.kelas_id WHERE b.created_by = ? ORDER BY s.id DESC");
$stmtSoal->execute([$guruId]);
$soalList = $stmtSoal->fetchAll();
$pageKey = 'soal';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <?php include __DIR__ . '/../includes/head.php'; ?>
  <title>Bank Soal Saya — Portal Guru</title>
</head>
<body class="text-slate-800">
  <?php include __DIR__ . '/../includes/guru_layout_start.php'; ?>

  <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
    <div class="xl:col-span-5 space-y-5">
      <?php $defaultTab = ($importErr !== '' || isset($_GET['imported'])) ? 'import' : 'manual'; ?>
      <div class="p-6 rounded-3xl bg-white border border-slate-200 shadow-xs space-y-5">
        <div>
          <h1 class="font-extrabold text-lg text-slate-900">Buat Soal Kuis</h1>
          <p class="text-xs text-slate-500 mt-0.5">Pilih cara input: ketik satu per satu di web atau unggah file soal otomatis.</p>
        </div>

        <!-- Tab Switcher: Input Manual vs Unggah File -->
        <div class="grid grid-cols-2 gap-1.5 p-1 rounded-2xl bg-slate-100">
          <button type="button" id="tabBtnManual" class="py-2.5 px-3 rounded-xl text-xs font-bold transition">Input Satu per Satu</button>
          <button type="button" id="tabBtnImport" class="py-2.5 px-3 rounded-xl text-xs font-bold transition">Unggah File Soal</button>
        </div>

        <?php if (isset($_GET['ok'])): ?>
          <div class="p-3 rounded-xl bg-emerald-50 text-emerald-700 text-xs font-semibold border border-emerald-200">
            Soal berhasil ditambahkan ke bank soal!
          </div>
        <?php endif; ?>
        <?php if ($importErr): ?>
          <div class="p-3 rounded-xl bg-rose-50 text-rose-700 text-xs font-semibold border border-rose-200"><?= htmlspecialchars($importErr) ?></div>
        <?php endif; ?>
        <?php if (isset($_GET['imported'])): ?>
          <div class="p-3 rounded-xl bg-emerald-50 text-emerald-700 text-xs font-semibold border border-emerald-200">
            Berhasil! <strong><?= (int)$_GET['imported'] ?> soal</strong> otomatis dibuat menjadi kuis dari file Anda.
          </div>
        <?php endif; ?>

        <!-- PANEL 1: INPUT MANUAL SATU PER SATU -->
        <form id="panelManual" method="POST" class="space-y-3.5">
          <input type="hidden" name="tambah_manual" value="1">
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Pilih Bab Materi <span class="text-rose-500">*</span></label>
            <select name="bab_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
              <?php foreach ($babList as $b): ?>
                <option value="<?= (int)$b['id'] ?>">Kelas <?= htmlspecialchars($b['tingkat']) ?> — <?= htmlspecialchars($b['judul_bab']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Pertanyaan Soal <span class="text-rose-500">*</span></label>
            <textarea name="pertanyaan" rows="3" required placeholder="Tulis pertanyaan soal di sini..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm"></textarea>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            <div>
              <label class="block text-[11px] font-bold text-slate-500 mb-1">Opsi A</label>
              <input type="text" name="opsi_a" required placeholder="Jawaban A" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-500 mb-1">Opsi B</label>
              <input type="text" name="opsi_b" required placeholder="Jawaban B" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-500 mb-1">Opsi C</label>
              <input type="text" name="opsi_c" required placeholder="Jawaban C" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-500 mb-1">Opsi D</label>
              <input type="text" name="opsi_d" required placeholder="Jawaban D" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
            </div>
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Kunci Jawaban Benar <span class="text-rose-500">*</span></label>
            <select name="kunci_jawaban" class="w-full px-3.5 py-2.5 rounded-xl border border-indigo-300 bg-indigo-50/40 font-bold text-sm">
              <option value="A">Kunci: A</option>
              <option value="B">Kunci: B</option>
              <option value="C">Kunci: C</option>
              <option value="D">Kunci: D</option>
            </select>
          </div>
          <button type="submit" class="w-full py-3 rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-700 hover:to-violet-700 text-white font-bold text-sm shadow-md transition">
            Simpan Soal ke Kuis
          </button>
        </form>

        <!-- PANEL 2: UNGGAH FILE SOAL OTOMATIS -->
        <form id="panelImport" method="POST" enctype="multipart/form-data" class="hidden space-y-4">
          <input type="hidden" name="import_soal" value="1">
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Masukkan ke Bab Materi <span class="text-rose-500">*</span></label>
            <select name="bab_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
              <?php foreach ($babList as $b): ?>
                <option value="<?= (int)$b['id'] ?>">Kelas <?= htmlspecialchars($b['tingkat']) ?> — <?= htmlspecialchars($b['judul_bab']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="p-4 rounded-2xl bg-indigo-50/70 border border-indigo-200 space-y-2.5">
            <label class="block text-xs font-bold text-indigo-900">Pilih File Soal (Word .docx, Teks .txt, atau CSV)</label>
            <input type="file" name="file_soal" accept=".docx,.txt,.csv" required class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:bg-indigo-600 file:text-white file:font-bold hover:file:bg-indigo-700">
            <div class="pt-2 border-t border-indigo-200/70 flex flex-wrap items-center gap-2 text-[11px]">
              <span class="text-slate-600 font-semibold">Unduh Contoh Format:</span>
              <a href="kelola_soal.php?template=txt" class="px-2.5 py-1 rounded-lg bg-white text-indigo-700 font-bold border border-indigo-200 hover:bg-indigo-50">Format Word/TXT</a>
              <a href="kelola_soal.php?template=csv" class="px-2.5 py-1 rounded-lg bg-white text-emerald-700 font-bold border border-emerald-200 hover:bg-emerald-50">Format Excel CSV</a>
            </div>
          </div>

          <button type="submit" class="w-full py-3 rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-700 hover:to-violet-700 text-white font-bold text-sm shadow-md transition">
            Unggah &amp; Buat Kuis Otomatis →
          </button>
        </form>
      </div>
    </div>

    <script>
      (function(){
        var btnM = document.getElementById('tabBtnManual');
        var btnI = document.getElementById('tabBtnImport');
        var panM = document.getElementById('panelManual');
        var panI = document.getElementById('panelImport');
        function setTab(mode) {
          var isM = (mode === 'manual');
          panM.classList.toggle('hidden', !isM);
          panI.classList.toggle('hidden', isM);
          btnM.className = isM ? 'py-2.5 px-3 rounded-xl text-xs font-bold bg-white text-indigo-700 shadow-xs transition' : 'py-2.5 px-3 rounded-xl text-xs font-bold text-slate-500 hover:text-slate-800 transition';
          btnI.className = !isM ? 'py-2.5 px-3 rounded-xl text-xs font-bold bg-white text-indigo-700 shadow-xs transition' : 'py-2.5 px-3 rounded-xl text-xs font-bold text-slate-500 hover:text-slate-800 transition';
        }
        btnM.addEventListener('click', function(){ setTab('manual'); });
        btnI.addEventListener('click', function(){ setTab('import'); });
        setTab('<?= $defaultTab ?>');
      })();
    </script>

    <!-- DAFTAR BANK SOAL -->
    <div class="xl:col-span-7 p-6 rounded-3xl bg-white border border-slate-200 shadow-xs">
      <h2 class="font-extrabold text-base mb-4">Daftar Bank Soal Saya (<?= count($soalList) ?>)</h2>
      <div class="space-y-3">
        <?php if (empty($soalList)): ?>
          <p class="text-xs text-slate-500 py-8 text-center">Belum ada soal. Unggah file .docx/.txt/.csv di sebelah kiri untuk membuat kuis otomatis.</p>
        <?php endif; ?>
        <?php foreach ($soalList as $s): ?>
          <div class="p-4 rounded-2xl border border-slate-200 flex justify-between items-start gap-3">
            <div>
              <div class="text-xs font-bold text-indigo-600">Kelas <?= htmlspecialchars($s['tingkat']) ?> • <?= htmlspecialchars($s['judul_bab']) ?> • Kunci: <?= htmlspecialchars($s['kunci_jawaban']) ?></div>
              <div class="text-sm font-semibold text-slate-900 mt-1"><?= htmlspecialchars($s['pertanyaan']) ?></div>
              <div class="text-[11px] text-slate-500 mt-1">A. <?= htmlspecialchars($s['opsi_a']) ?> | B. <?= htmlspecialchars($s['opsi_b']) ?> | C. <?= htmlspecialchars($s['opsi_c']) ?> | D. <?= htmlspecialchars($s['opsi_d']) ?></div>
            </div>
            <a href="kelola_soal.php?hapus=<?= (int)$s['id'] ?>" data-confirm-title="Hapus Soal?" data-confirm="Soal ini akan dihapus permanen dari bank soal Anda." class="px-3 py-1.5 rounded-lg bg-rose-50 text-rose-700 text-xs font-bold shrink-0">Hapus</a>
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