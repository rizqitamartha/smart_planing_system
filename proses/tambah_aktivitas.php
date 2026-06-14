<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkLogin();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_user = $_SESSION['id_user'];
    $judul = mysqli_real_escape_string($conn, $_POST['judul']);
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    $id_kategori = intval($_POST['id_kategori']);
    $prioritas = mysqli_real_escape_string($conn, $_POST['prioritas']);
    $tanggal_mulai = mysqli_real_escape_string($conn, $_POST['tanggal_mulai']);
    $waktu_mulai = mysqli_real_escape_string($conn, $_POST['waktu_mulai']);
    
    $query = "INSERT INTO aktivitas (id_user, id_kategori, judul, deskripsi, prioritas, tanggal_mulai, waktu_mulai) 
              VALUES ($id_user, $id_kategori, '$judul', '$deskripsi', '$prioritas', '$tanggal_mulai', '$waktu_mulai')";
    
    if (mysqli_query($conn, $query)) {
        header("Location: ../index.php?success=Tugas berhasil ditambahkan");
    } else {
        header("Location: ../index.php?error=Gagal menambahkan tugas");
    }
    exit();
}
?>