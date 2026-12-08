<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['tu_user_id']) || ($_SESSION['tu_role'] ?? '') !== 'tu') {
    header('Location: login.php');
    exit;
}
