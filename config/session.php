<?php
session_start();

// Cek login
function checkLogin() {
    if (!isset($_SESSION['id_user'])) {
        header("Location: login.php");
        exit();
    }
}

// Cek sudah login (untuk halaman login/register)
function checkLoggedIn() {
    if (isset($_SESSION['id_user'])) {
        header("Location: index.php");
        exit();
    }
}
?>