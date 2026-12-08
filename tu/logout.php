<?php
session_start();
unset($_SESSION['tu_user_id'], $_SESSION['tu_nama'], $_SESSION['tu_role']);
header('Location: login.php');
exit;
