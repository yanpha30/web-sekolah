<?php
session_start();
require_once __DIR__ . '/../config/database.php';

if (!empty($_SESSION['tu_user_id']) && ($_SESSION['tu_role'] ?? '') === 'tu') {
    header('Location: dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND role = 'tu' LIMIT 1");
    $stmt->execute([trim($_POST['username'] ?? '')]);
    $tu = $stmt->fetch();
    if ($tu && password_verify($_POST['password'] ?? '', $tu['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['tu_user_id'] = (int)$tu['id'];
        $_SESSION['tu_nama']    = $tu['nama_lengkap'];
        $_SESSION['tu_role']    = 'tu';
        header('Location: dashboard.php');
        exit;
    } else {
        $error = 'Username atau kata sandi Tata Usaha (TU) salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <?php include __DIR__ . '/../includes/head.php'; ?>
  <title>Login Portal TU — <?= htmlspecialchars($sekolah['nama_sekolah']) ?></title>
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center p-4">
  <div class="w-full max-w-sm bg-white rounded-3xl shadow-xl p-7 border border-slate-200">
    <span class="inline-block px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-extrabold">PORTAL TATA USAHA (TU)</span>
    <h1 class="text-2xl font-extrabold text-slate-900 mt-3 mb-1">Login Administrasi TU</h1>
    <p class="text-xs text-slate-500 mb-6"><?= htmlspecialchars($sekolah['nama_sekolah']) ?></p>

    <?php if ($error): ?><div class="mb-4 p-3 rounded-2xl bg-rose-50 text-rose-700 text-xs font-semibold border border-rose-200"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <form method="POST" class="space-y-3.5">
      <div><label class="block text-xs font-bold mb-1">Username TU</label><input type="text" name="username" required placeholder="Default: tu" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm"></div>
      <div><label class="block text-xs font-bold mb-1">Kata Sandi</label><input type="password" name="password" required placeholder="Default: password" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm"></div>
      <button type="submit" class="w-full py-3 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 text-white font-bold text-sm shadow-md">Masuk Portal TU</button>
    </form>

    <div class="mt-5 pt-4 border-t border-slate-100 flex justify-center gap-3 text-xs text-slate-400">
      <a href="../index.php" class="hover:text-indigo-600">← Portal Siswa</a><span>•</span><a href="../admin/login.php" class="hover:text-indigo-600">Portal Guru</a>
    </div>
  </div>
</body>
</html>
