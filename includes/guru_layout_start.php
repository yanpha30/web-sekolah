<?php
$pageKey = $pageKey ?? 'dash';
function gNavCls($k, $cur) {
    return $k === $cur
        ? 'flex items-center gap-3 px-3.5 py-2.5 rounded-xl bg-indigo-600 text-white font-bold shadow-sm shadow-indigo-200'
        : 'flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-semibold transition';
}
?>
<div class="min-h-screen flex flex-col lg:flex-row bg-slate-50">
  <!-- Sidebar Desktop Guru -->
  <aside class="hidden lg:flex lg:w-64 lg:flex-col lg:fixed lg:inset-y-0 bg-white border-r border-slate-200/90 p-5">
    <div class="flex items-center gap-3 pb-5 border-b border-slate-100">
      <span class="w-10 h-10 rounded-2xl bg-gradient-to-br from-indigo-600 to-violet-600 text-white flex items-center justify-center font-extrabold text-sm shadow-sm">GR</span>
      <div class="min-w-0">
        <div class="font-extrabold text-sm text-slate-900 truncate">Portal Guru</div>
        <div class="text-[11px] text-slate-500 truncate"><?= htmlspecialchars($sekolah['nama_sekolah']) ?></div>
      </div>
    </div>

    <nav class="flex-1 py-5 space-y-1.5 text-sm">
      <a href="dashboard.php" class="<?= gNavCls('dash', $pageKey) ?>">Dashboard &amp; Profil</a>
      <a href="kelola_materi.php" class="<?= gNavCls('mat', $pageKey) ?>">Materi &amp; Dokumen</a>
      <a href="kelola_soal.php" class="<?= gNavCls('soal', $pageKey) ?>">Bank Soal Kuis</a>
      <a href="rekap_nilai.php" class="<?= gNavCls('nilai', $pageKey) ?>">Rekap Nilai per Kelas</a>
    </nav>

    <div class="pt-4 border-t border-slate-100 space-y-3">
      <div class="p-3 rounded-2xl bg-indigo-50/70 border border-indigo-100">
        <div class="text-[10px] font-extrabold uppercase text-indigo-500">Kode Guru Anda</div>
        <div class="text-sm font-extrabold text-indigo-700 tracking-wider"><?= htmlspecialchars($_SESSION['kode_guru'] ?? '-') ?></div>
      </div>
      <a href="logout.php" class="block text-center py-2.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold transition">Keluar Akun</a>
    </div>
  </aside>

  <!-- Mobile Topbar Guru -->
  <header class="lg:hidden bg-white/95 backdrop-blur sticky top-0 z-30 border-b border-slate-200">
    <div class="px-4 h-16 flex items-center justify-between gap-2">
      <div class="flex items-center gap-2.5 min-w-0">
        <span class="w-9 h-9 rounded-xl bg-gradient-to-br from-indigo-600 to-violet-600 text-white flex items-center justify-center font-extrabold text-xs shrink-0">GR</span>
        <div class="min-w-0">
          <div class="font-bold text-sm text-slate-900 truncate"><?= htmlspecialchars($_SESSION['nama_lengkap']) ?></div>
          <div class="text-[11px] text-indigo-600 font-semibold truncate"><?= htmlspecialchars($_SESSION['mata_pelajaran'] ?? '') ?> • <?= htmlspecialchars($_SESSION['kode_guru'] ?? '') ?></div>
        </div>
      </div>
      <button id="mobileMenuBtn" type="button" class="p-2.5 rounded-xl border border-slate-200 text-slate-700">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
      </button>
    </div>
    <div id="mobileMenu" class="hidden border-t border-slate-200 bg-white px-4 py-3 space-y-1.5 text-sm shadow-lg">
      <a href="dashboard.php" class="<?= gNavCls('dash', $pageKey) ?>">Dashboard &amp; Profil</a>
      <a href="kelola_materi.php" class="<?= gNavCls('mat', $pageKey) ?>">Materi &amp; Dokumen</a>
      <a href="kelola_soal.php" class="<?= gNavCls('soal', $pageKey) ?>">Bank Soal Kuis</a>
      <a href="rekap_nilai.php" class="<?= gNavCls('nilai', $pageKey) ?>">Rekap Nilai per Kelas</a>
      <a href="logout.php" class="block px-3.5 py-2.5 rounded-xl bg-rose-50 text-rose-700 font-bold">Keluar</a>
    </div>
  </header>

  <main class="flex-1 lg:pl-64">
    <div class="w-full px-4 sm:px-8 lg:px-12 sm:px-6 py-6 sm:py-8">
