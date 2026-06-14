<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkLogin();

header('Content-Type: application/json');

if (isset($_GET['id'])) {
    $id_aktivitas = intval($_GET['id']);
    $id_user = $_SESSION['id_user'];
    
    // Cek kepemilikan aktivitas
    $check = mysqli_query($conn, "SELECT status FROM aktivitas WHERE id_aktivitas = $id_aktivitas AND id_user = $id_user");
    
    if (mysqli_num_rows($check) > 0) {
        $data = mysqli_fetch_assoc($check);
        $new_status = $data['status'] == 'selesai' ? 'belum_selesai' : 'selesai';
        
        // PERBAIKAN: Hapus updated_at dari query jika kolom belum ada
        // Atau pastikan kolom sudah ada dengan ALTER TABLE di atas
        $update = mysqli_query($conn, "UPDATE aktivitas SET status = '$new_status' WHERE id_aktivitas = $id_aktivitas");
        
        if ($update) {
            echo json_encode(['success' => true, 'status' => $new_status]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal update status: ' . mysqli_error($conn)]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Aktivitas tidak ditemukan']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'ID tidak valid']);
}
?>