<?php
session_start();
require_once __DIR__ . '/../config/database.php';

if (!empty($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'guru') {
    header('Location: dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND role = 'guru' LIMIT 1");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id']        = (int)$user['id'];
        $_SESSION['nama_lengkap']   = $user['nama_lengkap'];
        $_SESSION['mata_pelajaran'] = $user['mata_pelajaran'];
        $_SESSION['kode_guru']      = $user['kode_guru'];
        $_SESSION['role']           = 'guru';
        header('Location: dashboard.php');
        exit;
    } else {
        $error = 'Username guru tidak ditemukan atau kata sandi salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <?php include __DIR__ . '/../includes/head.php'; ?>
  <title>Login Guru — <?= htmlspecialchars($sekolah['nama_sekolah']) ?></title>
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center p-4">
  <div class="w-full max-w-sm bg-white rounded-3xl shadow-xl p-7 border border-slate-200">
    <span class="inline-block px-3 py-1 rounded-full bg-indigo-50 text-indigo-700 text-[11px] font-extrabold">PORTAL GURU PRIBADI</span>
    <h1 class="text-2xl font-extrabold text-slate-900 mt-3 mb-1">Login Guru Mapel</h1>
    <p class="text-xs text-slate-500 mb-6"><?= htmlspecialchars($sekolah['nama_sekolah']) ?></p>

    <?php if (isset($_GET['registered'])): ?>
      <div class="mb-4 p-3.5 rounded-2xl bg-emerald-50 text-emerald-700 text-xs font-semibold border border-emerald-200">Pendaftaran berhasil! Silakan login.</div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div class="mb-4 p-3.5 rounded-2xl bg-rose-50 text-rose-700 text-xs font-semibold border border-rose-200"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" class="space-y-3.5">
      <div>
        <label class="block text-xs font-bold mb-1">Username</label>
        <input type="text" name="username" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
      </div>
      <div>
        <label class="block text-xs font-bold mb-1">Kata Sandi</label>
        <input type="password" name="password" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
      </div>
      <button type="submit" class="w-full py-3 rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 text-white font-bold text-sm shadow-md">Masuk Portal Guru</button>
    </form>

    <div class="mt-5 pt-4 border-t border-slate-100 text-center space-y-2 text-xs">
      <div class="text-slate-600">Belum punya akun? <a href="register.php" class="text-indigo-600 font-bold hover:underline">Daftar Akun Guru</a></div>
      <div class="flex justify-center gap-3 text-slate-400">
        <a href="../index.php" class="hover:text-indigo-600">← Portal Siswa</a><span>•</span><a href="../tu/login.php" class="hover:text-emerald-600">Portal TU</a>
      </div>
    </div>
  </div>
</body>
</html>
