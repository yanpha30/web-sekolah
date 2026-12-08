<?php
session_start();
require_once __DIR__ . '/../config/database.php';

if (!empty($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'guru') {
    header('Location: dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $namaLengkap = trim($_POST['nama_lengkap'] ?? '');
    $mapel       = trim($_POST['mata_pelajaran'] ?? '');
    $nip         = trim($_POST['nip'] ?? '');
    $username    = trim($_POST['username'] ?? '');
    $kodeGuru    = strtoupper(preg_replace('/[^a-zA-Z0-9_-]/', '', trim($_POST['kode_guru'] ?? '')));
    $password    = $_POST['password'] ?? '';
    $konfirmasi  = $_POST['konfirmasi_password'] ?? '';
    $kodeSekolah = trim($_POST['kode_sekolah'] ?? '');

    if ($kodeGuru === '') {
        $kodeGuru = 'GR-' . strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $username), 0, 4)) . rand(10, 99);
    }

    if ($namaLengkap === '' || $mapel === '' || $username === '' || $password === '' || $kodeSekolah === '') {
        $error = 'Nama lengkap, mata pelajaran, username, kata sandi, dan kode sekolah wajib diisi.';
    } elseif ($kodeSekolah !== KODE_REGISTRASI_GURU) {
        $error = 'Kode Akses Sekolah tidak sesuai. Hubungi Tata Usaha (TU).';
    } elseif (!preg_match('/^[a-zA-Z0-9_]{4,30}$/', $username)) {
        $error = 'Username harus 4–30 karakter tanpa spasi.';
    } elseif (strlen($password) < 8 || !preg_match('/[A-Z]/', $password)) {
        $error = 'Kata sandi harus minimal 8 karakter dan wajib mengandung minimal 1 huruf kapital (A–Z).';
    } elseif ($password !== $konfirmasi) {
        $error = 'Konfirmasi kata sandi tidak cocok.';
    } else {
        $cek = $pdo->prepare('SELECT id FROM users WHERE username = ? OR UPPER(kode_guru) = ? LIMIT 1');
        $cek->execute([$username, $kodeGuru]);
        if ($cek->fetch()) {
            $error = 'Username atau Kode Guru sudah digunakan.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins = $pdo->prepare("INSERT INTO users (username, password_hash, nama_lengkap, mata_pelajaran, nip, kode_guru, role) VALUES (?, ?, ?, ?, ?, ?, 'guru')");
            $ins->execute([$username, $hash, $namaLengkap, $mapel, $nip ?: null, $kodeGuru]);
            header('Location: login.php?registered=1');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <?php include __DIR__ . '/../includes/head.php'; ?>
  <title>Daftar Akun Guru — <?= htmlspecialchars($sekolah['nama_sekolah']) ?></title>
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center p-4">
  <div class="w-full max-w-md bg-white rounded-3xl shadow-xl p-6 sm:p-7 border border-slate-200">
    <span class="inline-block px-3 py-1 rounded-full bg-indigo-50 text-indigo-700 text-[11px] font-extrabold">REGISTRASI GURU SEMUA MAPEL</span>
    <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 mt-2.5 mb-1">Daftar Akun Guru</h1>
    <p class="text-xs text-slate-500 mb-5">Terbuka untuk seluruh guru mata pelajaran <?= htmlspecialchars($sekolah['nama_sekolah']) ?>.</p>

    <?php if ($error): ?>
      <div class="mb-4 p-3.5 rounded-2xl bg-rose-50 text-rose-700 text-xs font-semibold border border-rose-200"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" class="space-y-3.5">
      <div>
        <label class="block text-xs font-bold mb-1">Nama Lengkap &amp; Gelar <span class="text-rose-500">*</span></label>
        <input type="text" name="nama_lengkap" required value="<?= htmlspecialchars($_POST['nama_lengkap'] ?? '') ?>" placeholder="Contoh: Budi Santoso, S.Pd." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
      </div>
      <div>
        <label class="block text-xs font-bold mb-1">Mata Pelajaran <span class="text-rose-500">*</span></label>
        <input type="text" name="mata_pelajaran" list="daftarMapel" required value="<?= htmlspecialchars($_POST['mata_pelajaran'] ?? '') ?>" placeholder="Pilih atau ketik mata pelajaran" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
        <datalist id="daftarMapel">
          <option value="Bahasa Indonesia"><option value="Bahasa Inggris"><option value="Matematika"><option value="Fisika"><option value="Kimia"><option value="Biologi"><option value="Ekonomi"><option value="Sosiologi"><option value="Geografi"><option value="Sejarah"><option value="PPKn"><option value="Informatika"><option value="Pendidikan Agama"><option value="PJOK"><option value="Seni Budaya">
        </datalist>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-bold mb-1">NIP / NUPTK</label>
          <input type="text" name="nip" value="<?= htmlspecialchars($_POST['nip'] ?? '') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
        </div>
        <div>
          <label class="block text-xs font-bold mb-1">Kode Guru Pilihan</label>
          <input type="text" name="kode_guru" value="<?= htmlspecialchars($_POST['kode_guru'] ?? '') ?>" placeholder="Misal: MTK-BUDI" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm uppercase font-bold">
        </div>
      </div>
      <div>
        <label class="block text-xs font-bold mb-1">Username Login <span class="text-rose-500">*</span></label>
        <input type="text" name="username" required value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-bold mb-1">Kata Sandi <span class="text-rose-500">*</span></label>
          <input id="pwInput" type="password" name="password" required minlength="8" pattern="(?=.*[A-Z]).{8,}" placeholder="Min. 8 karakter" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
        </div>
        <div>
          <label class="block text-xs font-bold mb-1">Ulangi Kata Sandi <span class="text-rose-500">*</span></label>
          <input type="password" name="konfirmasi_password" required minlength="8" placeholder="Ketik ulang" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
        </div>
      </div>
      <div class="flex flex-wrap gap-3 text-[11px] font-semibold px-1">
        <span id="ruleLen" class="text-slate-400">○ Minimal 8 karakter</span>
        <span id="ruleCap" class="text-slate-400">○ Wajib huruf kapital (A–Z)</span>
      </div>
      <div class="p-3.5 rounded-2xl bg-indigo-50/70 border border-indigo-200">
        <label class="block text-xs font-extrabold text-indigo-800 mb-1">Kode Akses Sekolah <span class="text-rose-500">*</span></label>
        <input type="text" name="kode_sekolah" required placeholder="Masukkan kode sekolah" class="w-full px-3 py-2 rounded-xl border border-indigo-300 bg-white text-sm">
        <p class="text-[11px] text-slate-500 mt-1">Kode bawaan: <strong>GURUSMA2026</strong></p>
      </div>
      <button type="submit" class="w-full py-3 rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 text-white font-bold text-sm shadow-md">Daftar Akun Guru</button>
    </form>
    <div class="mt-4 pt-3 border-t border-slate-100 text-center text-xs text-slate-600">
      Sudah punya akun? <a href="login.php" class="text-indigo-600 font-bold hover:underline">Login di sini</a>
    </div>
  </div>
  <script>
    (function(){
      var pw = document.getElementById('pwInput'), rLen = document.getElementById('ruleLen'), rCap = document.getElementById('ruleCap');
      pw.addEventListener('input', function(){
        var v = pw.value, okL = v.length >= 8, okC = /[A-Z]/.test(v);
        rLen.textContent = (okL ? '✓ ' : '○ ') + 'Minimal 8 karakter'; rLen.className = okL ? 'text-emerald-600 font-bold' : 'text-slate-400';
        rCap.textContent = (okC ? '✓ ' : '○ ') + 'Wajib huruf kapital (A–Z)'; rCap.className = okC ? 'text-emerald-600 font-bold' : 'text-slate-400';
      });
    })();
  </script>
</body>
</html>
