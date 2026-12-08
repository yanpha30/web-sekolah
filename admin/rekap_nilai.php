<?php
require_once __DIR__ . '/../config/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$guruId       = (int)$_SESSION['user_id'];
$rombelFilter = trim($_GET['rombel'] ?? '');
$babFilter    = (int)($_GET['bab'] ?? 0);

// Daftar rombel & bab untuk dropdown filter
$rombelList = $pdo->query("SELECT nama_rombel FROM rombel ORDER BY kelas_id ASC, nama_rombel ASC")->fetchAll(PDO::FETCH_COLUMN);
$stmtBab = $pdo->prepare("SELECT b.id, b.judul_bab, k.tingkat FROM bab_materi b JOIN kelas k ON k.id = b.kelas_id WHERE b.created_by = ? ORDER BY k.id ASC, b.urutan ASC");
$stmtBab->execute([$guruId]);
$babList = $stmtBab->fetchAll();

// Query nilai terfilter per rombel dan per bab
$sql = "
    SELECT h.*, b.judul_bab, k.tingkat
    FROM hasil_kuis h
    JOIN bab_materi b ON b.id = h.bab_id
    JOIN kelas k ON k.id = b.kelas_id
    WHERE b.created_by = ?
";
$params = [$guruId];
if ($rombelFilter !== '') {
    $sql .= " AND h.rombel = ? ";
    $params[] = $rombelFilter;
}
if ($babFilter > 0) {
    $sql .= " AND h.bab_id = ? ";
    $params[] = $babFilter;
}
$sql .= " ORDER BY h.rombel ASC, h.dikerjakan_at DESC ";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// Hitung statistik ringkas dari data terfilter
$totalPeserta  = count($rows);
$rataSkor      = $totalPeserta > 0 ? round(array_sum(array_column($rows, 'skor')) / $totalPeserta, 1) : 0;
$skorTertinggi = $totalPeserta > 0 ? max(array_column($rows, 'skor')) : 0;

// Helper: Generate file Excel (.xlsx) asli menggunakan ZipArchive bawaan PHP
function downloadNativeXlsx($filename, $titleLine, $headers, $dataRows) {
    $xmlEsc = function($v) {
        return htmlspecialchars((string)$v, ENT_XML1 | ENT_COMPAT, 'UTF-8');
    };
    $colLetter = function($idx) {
        $letters = '';
        while ($idx >= 0) {
            $letters = chr(($idx % 26) + 65) . $letters;
            $idx = intdiv($idx, 26) - 1;
        }
        return $letters;
    };

    $sheetRowsXml = '';
    // Baris 1: Judul Laporan
    $sheetRowsXml .= '<row r="1" ht="24" customHeight="1"><c r="A1" t="inlineStr" s="1"><is><t>' . $xmlEsc($titleLine) . '</t></is></c></row>';

    // Baris 3: Header Tabel
    $sheetRowsXml .= '<row r="3" ht="22" customHeight="1">';
    foreach ($headers as $cIdx => $h) {
        $ref = $colLetter($cIdx) . '3';
        $sheetRowsXml .= '<c r="' . $ref . '" t="inlineStr" s="2"><is><t>' . $xmlEsc($h) . '</t></is></c>';
    }
    $sheetRowsXml .= '</row>';

    // Baris 4+: Data Nilai Siswa
    $rNum = 4;
    foreach ($dataRows as $dRow) {
        $sheetRowsXml .= '<row r="' . $rNum . '">';
        foreach ($dRow as $cIdx => $val) {
            $ref = $colLetter($cIdx) . $rNum;
            if (is_int($val) || is_float($val)) {
                $sheetRowsXml .= '<c r="' . $ref . '" s="4"><v>' . $val . '</v></c>';
            } else {
                $sheetRowsXml .= '<c r="' . $ref . '" t="inlineStr" s="3"><is><t>' . $xmlEsc($val) . '</t></is></c>';
            }
        }
        $sheetRowsXml .= '</row>';
        $rNum++;
    }

    $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<cols>'
        . '<col min="1" max="1" width="6" customWidth="1"/>'
        . '<col min="2" max="2" width="26" customWidth="1"/>'
        . '<col min="3" max="3" width="14" customWidth="1"/>'
        . '<col min="4" max="4" width="32" customWidth="1"/>'
        . '<col min="5" max="5" width="10" customWidth="1"/>'
        . '<col min="6" max="6" width="12" customWidth="1"/>'
        . '<col min="7" max="7" width="12" customWidth="1"/>'
        . '<col min="8" max="8" width="20" customWidth="1"/>'
        . '</cols>'
        . '<sheetData>' . $sheetRowsXml . '</sheetData>'
        . '</worksheet>';

    $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<fonts count="3">'
        . '<font><sz val="11"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="13"/><color rgb="FF1E1B4B"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
        . '</fonts>'
        . '<fills count="3">'
        . '<fill><patternFill patternType="none"/></fill>'
        . '<fill><patternFill patternType="gray125"/></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FF4F46E5"/><bgColor indexed="64"/></patternFill></fill>'
        . '</fills>'
        . '<borders count="2">'
        . '<border><left/><right/><top/><bottom/><diagonal/></border>'
        . '<border><left style="thin"><color rgb="FFCBD5E1"/></left><right style="thin"><color rgb="FFCBD5E1"/></right><top style="thin"><color rgb="FFCBD5E1"/></top><bottom style="thin"><color rgb="FFCBD5E1"/></bottom><diagonal/></border>'
        . '</borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="5">'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
        . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0"/>'
        . '<xf numFmtId="0" fontId="2" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
        . '</cellXfs>'
        . '</styleSheet>';

    $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
        . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
        . '</Types>';

    $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        . '</Relationships>';

    $wb = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets><sheet name="Rekap Nilai" sheetId="1" r:id="rId1"/></sheets>'
        . '</workbook>';

    $wbRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
        . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
        . '</Relationships>';

    $tmpFile = tempnam(sys_get_temp_dir(), 'xlsx_');
    $zip = new ZipArchive();
    $zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $zip->addFromString('[Content_Types].xml', $contentTypes);
    $zip->addFromString('_rels/.rels', $rels);
    $zip->addFromString('xl/workbook.xml', $wb);
    $zip->addFromString('xl/_rels/workbook.xml.rels', $wbRels);
    $zip->addFromString('xl/styles.xml', $stylesXml);
    $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
    $zip->close();

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . filesize($tmpFile));
    readfile($tmpFile);
    unlink($tmpFile);
    exit;
}

if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    $slugRombel = $rombelFilter !== '' ? preg_replace('/[^a-zA-Z0-9_-]/', '', $rombelFilter) : 'Semua_Kelas';
    $titleLine  = 'Rekap Nilai Kuis — ' . ($_SESSION['nama_lengkap'] ?? 'Guru') . ' (' . ($rombelFilter !== '' ? 'Kelas ' . $rombelFilter : 'Semua Kelas') . ')';
    $headers    = ['No', 'Nama Siswa', 'Kelas', 'Bab Materi', 'Benar', 'Total Soal', 'Skor', 'Waktu'];
    $exportRows = [];
    foreach ($rows as $i => $r) {
        $exportRows[] = [
            $i + 1,
            $r['nama_siswa'],
            $r['rombel'],
            $r['judul_bab'],
            (int)$r['jumlah_benar'],
            (int)$r['total_soal'],
            (float)$r['skor'],
            $r['dikerjakan_at']
        ];
    }
    downloadNativeXlsx('Rekap_Nilai_' . $slugRombel . '.xlsx', $titleLine, $headers, $exportRows);
}

$pageKey = 'nilai';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <?php include __DIR__ . '/../includes/head.php'; ?>
  <title>Rekap Nilai per Kelas — Portal Guru</title>
</head>
<body class="text-slate-800">
  <?php include __DIR__ . '/../includes/guru_layout_start.php'; ?>

  <div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h1 class="text-xl font-extrabold text-slate-900">Rekap Nilai Kuis per Kelas Paralel</h1>
        <p class="text-xs text-slate-500">Pilih kelas paralel (misal: X-A, X-B, XI-A) untuk memilah dan mengunduh nilai ke Microsoft Excel (.xlsx).</p>
      </div>
      <a href="rekap_nilai.php?export=excel&rombel=<?= urlencode($rombelFilter) ?>&bab=<?= $babFilter ?>" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition">
        <span>Unduh Excel (.xlsx) <?= $rombelFilter ? '(Kelas ' . htmlspecialchars($rombelFilter) . ')' : '(Semua Kelas)' ?></span>
      </a>
    </div>

    <!-- Filter Bar Rombel & Bab -->
    <form method="GET" class="p-4 rounded-2xl bg-white border border-slate-200 shadow-xs flex flex-wrap items-center gap-3">
      <div class="flex-1 min-w-[160px]">
        <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Filter Kelas Paralel (Rombel)</label>
        <select name="rombel" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-bold">
          <option value="">Semua Kelas Paralel</option>
          <?php foreach ($rombelList as $rmb): ?>
            <option value="<?= htmlspecialchars($rmb) ?>" <?= $rmb === $rombelFilter ? 'selected' : '' ?>>Kelas <?= htmlspecialchars($rmb) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="flex-1 min-w-[200px]">
        <label class="block text-[11px] font-bold text-slate-400 uppercase mb-1">Filter Bab Materi</label>
        <select name="bab" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold">
          <option value="0">Semua Bab Materi</option>
          <?php foreach ($babList as $b): ?>
            <option value="<?= (int)$b['id'] ?>" <?= (int)$b['id'] === $babFilter ? 'selected' : '' ?>>Kelas <?= htmlspecialchars($b['tingkat']) ?> — <?= htmlspecialchars($b['judul_bab']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="self-end flex gap-2">
        <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-xs font-bold">Tampilkan</button>
        <?php if ($rombelFilter !== '' || $babFilter > 0): ?>
          <a href="rekap_nilai.php" class="px-3.5 py-2 rounded-xl bg-slate-100 text-slate-600 text-xs font-bold">Reset</a>
        <?php endif; ?>
      </div>
    </form>

    <!-- Kartu Statistik Kelas Terpilih -->
    <div class="grid grid-cols-3 gap-3 sm:gap-4">
      <div class="p-4 rounded-2xl bg-white border border-slate-200">
        <div class="text-[11px] font-bold uppercase text-slate-400">Peserta</div>
        <div class="text-2xl font-extrabold text-slate-900 mt-0.5"><?= $totalPeserta ?></div>
      </div>
      <div class="p-4 rounded-2xl bg-white border border-slate-200">
        <div class="text-[11px] font-bold uppercase text-slate-400">Rata-rata</div>
        <div class="text-2xl font-extrabold text-indigo-600 mt-0.5"><?= $rataSkor ?></div>
      </div>
      <div class="p-4 rounded-2xl bg-white border border-slate-200">
        <div class="text-[11px] font-bold uppercase text-slate-400">Tertinggi</div>
        <div class="text-2xl font-extrabold text-emerald-600 mt-0.5"><?= $skorTertinggi ?></div>
      </div>
    </div>

    <div class="bg-white border border-slate-200 rounded-3xl p-5 sm:p-6 shadow-xs">
      <!-- Kartu HP -->
      <div class="md:hidden space-y-3">
        <?php foreach ($rows as $r): ?>
          <div class="p-4 rounded-2xl border border-slate-200 bg-slate-50/70 flex justify-between items-center gap-3">
            <div class="min-w-0">
              <span class="inline-block px-2 py-0.5 rounded-md bg-indigo-100 text-indigo-700 text-[10px] font-extrabold mb-1">Kelas <?= htmlspecialchars($r['rombel']) ?></span>
              <div class="font-bold text-sm text-slate-900 truncate"><?= htmlspecialchars($r['nama_siswa']) ?></div>
              <div class="text-xs text-slate-500 truncate"><?= htmlspecialchars($r['judul_bab']) ?></div>
            </div>
            <div class="px-3.5 py-2 rounded-xl bg-indigo-600 text-white font-extrabold text-sm shrink-0"><?= htmlspecialchars($r['skor']) ?></div>
          </div>
        <?php endforeach; ?>
        <?php if (empty($rows)): ?><p class="py-6 text-center text-xs text-slate-500">Belum ada data nilai untuk filter ini.</p><?php endif; ?>
      </div>

      <!-- Tabel Desktop -->
      <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead>
            <tr class="text-xs uppercase text-slate-400 border-b border-slate-200">
              <th class="py-2.5 px-3">Kelas Paralel</th>
              <th class="py-2.5 px-3">Nama Siswa</th>
              <th class="py-2.5 px-3">Bab Materi</th>
              <th class="py-2.5 px-3">Skor</th>
              <th class="py-2.5 px-3">Waktu</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
              <tr class="border-b border-slate-100">
                <td class="py-3 px-3"><span class="px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 text-xs font-extrabold"><?= htmlspecialchars($r['rombel']) ?></span></td>
                <td class="py-3 px-3 font-semibold text-slate-900"><?= htmlspecialchars($r['nama_siswa']) ?></td>
                <td class="py-3 px-3 text-xs text-slate-600"><?= htmlspecialchars($r['judul_bab']) ?></td>
                <td class="py-3 px-3 font-extrabold text-indigo-600"><?= htmlspecialchars($r['skor']) ?></td>
                <td class="py-3 px-3 text-xs text-slate-400"><?= htmlspecialchars($r['dikerjakan_at']) ?></td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($rows)): ?><tr><td colspan="5" class="py-8 text-center text-xs text-slate-500">Belum ada data nilai untuk filter ini.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

    </div>
  </main>
</div>
<?php include __DIR__ . '/../includes/confirm_modal.php'; ?>
</body>
</html>