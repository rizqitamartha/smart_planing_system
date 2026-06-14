<?php
require_once 'config/database.php';
require_once 'config/session.php';
checkLogin();

$id_user = $_SESSION['id_user'];
$success = '';
$error = '';

// Ambil data user
$user_query = "SELECT * FROM users WHERE id_user = $id_user";
$user_result = mysqli_query($conn, $user_query);

if (!$user_result) {
    die("Query error: " . mysqli_error($conn));
}

$user = mysqli_fetch_assoc($user_result);

if (!$user) {
    die("User tidak ditemukan!");
}

// Proses update profil
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Ambil data dari form
    $nama = isset($_POST['nama']) ? mysqli_real_escape_string($conn, trim($_POST['nama'])) : '';
    $username = isset($_POST['username']) ? mysqli_real_escape_string($conn, trim($_POST['username'])) : '';
    $email = isset($_POST['email']) ? mysqli_real_escape_string($conn, trim($_POST['email'])) : '';
    
    // Validasi data tidak kosong
    if (empty($nama) || empty($username) || empty($email)) {
        $error = "Nama, username, dan email wajib diisi!";
    } else {
        // Cek username sudah dipakai orang lain
        $check_username = "SELECT id_user FROM users WHERE username = '$username' AND id_user != $id_user";
        $result_check = mysqli_query($conn, $check_username);
        
        if (mysqli_num_rows($result_check) > 0) {
            $error = "Username sudah digunakan oleh user lain!";
        } else {
            
            // Proses upload foto
            $foto_profil = $user['foto_profil'] ?? 'default.png';
            $upload_error = '';
            
            // ============================================
            // CEK FOLDER UPLOADS
            // ============================================
            $upload_dir = 'uploads/';
            
            // Buat folder jika belum ada
            if (!is_dir($upload_dir)) {
                if (!mkdir($upload_dir, 0777, true)) {
                    $upload_error = "Gagal membuat folder uploads!";
                } else {
                    chmod($upload_dir, 0777);
                }
            }
            
            // ============================================
            // PROSES FILE UPLOAD
            // ============================================
            if (isset($_FILES['foto']) && $_FILES['foto']['error'] != 4) {
                
                if ($_FILES['foto']['error'] != 0) {
                    $upload_error = "Error upload code: " . $_FILES['foto']['error'];
                } else {
                    $allowed = ['image/jpeg', 'image/png', 'image/gif'];
                    $max_size = 2 * 1024 * 1024; // 2MB
                    
                    // Cek tipe file
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    $mime_type = finfo_file($finfo, $_FILES['foto']['tmp_name']);
                    finfo_close($finfo);
                    
                    // Fallback: cek dengan getimagesize
                    $image_info = getimagesize($_FILES['foto']['tmp_name']);
                    
                    if (!in_array($mime_type, $allowed)) {
                        $upload_error = "Format file harus JPG, PNG, atau GIF!";
                    } elseif ($_FILES['foto']['size'] > $max_size) {
                        $upload_error = "Ukuran file maksimal 2MB!";
                    } elseif (!$image_info) {
                        $upload_error = "File bukan gambar yang valid!";
                    } else {
                        
                        // Buat nama file unik
                        $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
                        $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
                        if (!in_array($ext, $allowed_ext)) {
                            $ext = 'jpg';
                        }
                        
                        $filename = 'user_' . $id_user . '_' . time() . '.' . $ext;
                        $upload_path = $upload_dir . $filename;
                        
                        // Hapus foto lama jika ada
                        if (!empty($user['foto_profil']) && $user['foto_profil'] != 'default.png') {
                            $old_file = $upload_dir . $user['foto_profil'];
                            if (file_exists($old_file)) {
                                unlink($old_file);
                            }
                        }
                        
                        // Upload file
                        if (move_uploaded_file($_FILES['foto']['tmp_name'], $upload_path)) {
                            $foto_profil = $filename;
                        } else {
                            $upload_error = "Gagal memindahkan file!";
                        }
                    }
                }
            }
            
            if (!empty($upload_error)) {
                $error = $upload_error;
            } else {
                // ============================================
                // UPDATE DATABASE - TANPA PHONE & UPDATED_AT
                // ============================================
                $update_query = "UPDATE users SET 
                                nama = '$nama',
                                username = '$username',
                                email = '$email',
                                foto_profil = '$foto_profil'
                                WHERE id_user = $id_user";
                
                $update_result = mysqli_query($conn, $update_query);
                
                if ($update_result) {
                    $_SESSION['nama'] = $nama;
                    $_SESSION['foto_profil'] = $foto_profil;
                    $success = "Profil berhasil diperbarui!";
                    
                    // Refresh data
                    $user_result = mysqli_query($conn, $user_query);
                    $user = mysqli_fetch_assoc($user_result);
                } else {
                    $error = "Gagal update database: " . mysqli_error($conn);
                }
            }
        }
    }
}

// Tentukan URL foto
$foto_url = '';
if (!empty($user['foto_profil']) && $user['foto_profil'] != 'default.png') {
    $file_path = 'uploads/' . $user['foto_profil'];
    if (file_exists($file_path)) {
        $foto_url = $file_path;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Detail Profil - Smart Planning System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ============================================
           LAYOUT RESPONSIVE
        ============================================ */
        .mobile-wrapper {
            max-width: 480px;
            margin: 0 auto;
            position: relative;
            min-height: 100vh;
            background: inherit;
        }
        
        .app-container {
            min-height: 100vh;
            padding-bottom: 80px;
        }
        
        .scrollable-content {
            overflow-y: auto;
            overflow-x: hidden;
            -webkit-overflow-scrolling: touch;
        }
        
        .bottom-nav {
            position: fixed;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 100%;
            max-width: 480px;
            z-index: 100;
        }
        
        @media (max-width: 480px) {
            .bottom-nav {
                left: 0;
                transform: none;
            }
        }
        
        /* ============================================
           PROFILE STYLES
        ============================================ */
        .profile-detail-header {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            padding: 50px 20px 30px;
            text-align: center;
            color: white;
            border-radius: 0 0 24px 24px;
            position: relative;
        }
        
        .header-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .back-btn {
            background: rgba(255,255,255,0.2);
            border: none;
            color: white;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .profile-avatar-large {
            width: 100px;
            height: 100px;
            background: white;
            border-radius: 50%;
            margin: 0 auto 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 50px;
            color: var(--primary);
            position: relative;
            border: 4px solid rgba(255,255,255,0.3);
            overflow: hidden;
            cursor: pointer;
        }
        
        .profile-avatar-large img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .edit-avatar-btn {
            position: absolute;
            bottom: 0;
            right: 0;
            width: 32px;
            height: 32px;
            background: var(--primary);
            border: 3px solid white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            color: white;
            cursor: pointer;
        }
        
        #file-input {
            display: none;
        }
        
        .profile-name-header {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .profile-email-header {
            font-size: 14px;
            opacity: 0.9;
        }
        
        .form-container {
            margin: -20px 15px 15px;
            background: white;
            border-radius: 20px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            position: relative;
            z-index: 10;
        }
        
        .form-group {
            margin-bottom: 16px;
        }
        
        .form-group label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            margin-bottom: 6px;
        }
        
        .form-group input {
            width: 100%;
            padding: 12px 14px;
            border: 2px solid var(--border);
            border-radius: 10px;
            font-size: 14px;
            background: var(--bg-light);
        }
        
        .form-group input:focus {
            outline: none;
            border-color: var(--primary);
            background: white;
        }
        
        .input-icon-wrapper {
            position: relative;
        }
        
        .input-icon {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: 14px;
        }
        
        .btn-save {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .btn-save:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }
        
        .alert {
            padding: 12px 14px;
            border-radius: 10px;
            margin-bottom: 16px;
            font-size: 13px;
        }
        
        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }
        
        .photo-info {
            text-align: center;
            font-size: 12px;
            color: var(--text-muted);
            margin-top: 10px;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <div class="mobile-wrapper">
        <div class="app-container">
            <!-- Header -->
            <div class="profile-detail-header">
                <div class="header-top">
                    <button class="back-btn" onclick="location.href='profil.php'">
                        <i class="fas fa-arrow-left"></i>
                    </button>
                    <div style="width: 36px;"></div>
                </div>
                
                <div class="profile-avatar-large" onclick="document.getElementById('file-input').click()">
                    <?php if (!empty($foto_url)): ?>
                        <img src="<?php echo $foto_url . '?' . time(); ?>" alt="Foto Profil" id="avatar-preview">
                    <?php else: ?>
                        <i class="fas fa-user" id="avatar-icon"></i>
                        <img id="avatar-preview" style="display: none;">
                    <?php endif; ?>
                    <div class="edit-avatar-btn">
                        <i class="fas fa-camera"></i>
                    </div>
                </div>
                
                <h2 class="profile-name-header"><?php echo htmlspecialchars($user['nama']); ?></h2>
                <p class="profile-email-header"><?php echo htmlspecialchars($user['email']); ?></p>
            </div>

            <!-- Scrollable Content -->
            <div class="scrollable-content">
                <div class="form-container">
                    
                    <?php if (!empty($success)): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($error)): ?>
                        <div class="alert alert-error">
                            <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="" enctype="multipart/form-data" id="profile-form">
                        <input type="file" name="foto" id="file-input" accept="image/jpeg,image/png,image/gif" onchange="previewAndSubmit(this)">
                        
                        <div class="form-group">
                            <label>Username *</label>
                            <div class="input-icon-wrapper">
                                <input type="text" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>
                                <i class="fas fa-user input-icon"></i>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Nama Lengkap *</label>
                            <div class="input-icon-wrapper">
                                <input type="text" name="nama" value="<?php echo htmlspecialchars($user['nama']); ?>" required>
                                <i class="fas fa-id-card input-icon"></i>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Email Address *</label>
                            <div class="input-icon-wrapper">
                                <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                <i class="fas fa-envelope input-icon"></i>
                            </div>
                        </div>
                        
                        <p class="photo-info">
                            <i class="fas fa-info-circle"></i> Klik foto untuk ganti gambar (Max 2MB, JPG/PNG/GIF)
                        </p>
                        
                        <button type="submit" class="btn-save" id="btnSave">
                            <i class="fas fa-save"></i> Simpan Perubahan
                        </button>
                    </form>
                </div>
            </div>

            <!-- Bottom Navigation -->
            <nav class="bottom-nav">
                <a href="index.php" class="nav-item">
                    <i class="fas fa-list-ul"></i>
                    <span>Tugas</span>
                </a>
                <a href="kalender.php" class="nav-item">
                    <i class="fas fa-calendar-alt"></i>
                    <span>Kalender</span>
                </a>
                <a href="laporan.php" class="nav-item">
                    <i class="fas fa-chart-bar"></i>
                    <span>Laporan</span>
                </a>
                <a href="profil.php" class="nav-item active">
                    <i class="fas fa-user"></i>
                    <span>Profil</span>
                </a>
            </nav>
        </div>
    </div>

    <script>
        function previewAndSubmit(input) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    var preview = document.getElementById('avatar-preview');
                    var icon = document.getElementById('avatar-icon');
                    if (preview) {
                        preview.src = e.target.result;
                        preview.style.display = 'block';
                    }
                    if (icon) icon.style.display = 'none';
                    
                    // Auto submit
                    setTimeout(() => {
                        document.getElementById('profile-form').submit();
                    }, 300);
                }
                reader.readAsDataURL(input.files[0]);
                
                document.getElementById('btnSave').innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengupload...';
                document.getElementById('btnSave').disabled = true;
            }
        }
    </script>
</body>
</html>