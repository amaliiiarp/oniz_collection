<?php
if (session_status() === PHP_SESSION_NONE) session_start();

function require_admin() {
    if (empty($_SESSION['user']) || ($_SESSION['user']['role'] !== 'Admin' && $_SESSION['user']['role'] !== 'Manager')) {
        header('Location: /auth/login.php');
        exit;
    }
}

function require_user() {
    if (empty($_SESSION['user']) || $_SESSION['user']['role'] !== 'User') {
        header('Location: /auth/login.php');
        exit;
    }
}
?>
