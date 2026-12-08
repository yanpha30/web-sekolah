<?php
session_start();
unset($_SESSION['user_id'], $_SESSION['nama_lengkap'], $_SESSION['mata_pelajaran'], $_SESSION['kode_guru'], $_SESSION['role']);
header('Location: login.php');
exit;
