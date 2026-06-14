<?php
require_once 'config/database.php';
require_once 'config/session.php';
checkLogin();

$id_user = $_SESSION['id_user'];
$success = '';
$error = '';

// Ambil data user untuk ditampilkan di header
$user_query = "SELECT * FROM users WHERE id_user = $id_user";
$user_result = mysqli_query($conn, $user_query);
$user = mysqli_fetch_assoc($user_result); // PERBAIKAN: $user_result bukan $user_query

// Proses ubah password
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $password_lama = $_POST['password_lama'] ?? '';
    $password_baru = $_POST['password_baru'] ?? '';
    $konfirmasi_password = $_POST['konfirmasi_password'] ?? '';
    
    // Validasi
    if (empty($password_lama) || empty($password_baru) || empty($konfirmasi_password)) {
        $error = "Semua field wajib diisi!";
    } elseif ($password_baru != $konfirmasi_password) {
        $error = "Password baru dan konfirmasi tidak cocok!";
    } elseif (strlen($password_baru) < 6) {
        $error = "Password baru minimal 6 karakter!";
    } else {
        // Cek password lama
        $cek_query = "SELECT password FROM users WHERE id_user = $id_user";
        $cek_result = mysqli_query($conn, $cek_query);
        $user_data = mysqli_fetch_assoc($cek_result);
        
        // Verifikasi password lama
        $password_valid = false;
        
        // Coba cek dengan password_verify (hashed)
        if (password_verify($password_lama, $user_data['password'])) {
            $password_valid = true;
        }
        // Coba cek dengan plain text (untuk backward compatibility)
        elseif ($user_data['password'] == $password_lama) {
            $password_valid = true;
        }
        
        if (!$password_valid) {
            $error = "Password lama salah!";
        } else {
            // Hash password baru
            $password_hash = password_hash($password_baru, PASSWORD_DEFAULT);
            
            // Update password
            $update_query = "UPDATE users SET password = '$password_hash' WHERE id_user = $id_user";
            $update_result = mysqli_query($conn, $update_query);
            
            if ($update_result) {
                $success = "Password berhasil diubah!";
            } else {
                $error = "Gagal mengubah password: " . mysqli_error($conn);
            }
        }
    }
}

// Tentukan URL foto untuk header
$foto_url = '';
if (!empty($user['foto_profil']) && $user['foto_profil'] != 'default.png') {
    $file_path = 'uploads/' . $user['foto_profil'];
    if (file_exists($file_path)) {
        $foto_url = $file_path . '?' . time();
    }
}
$has_foto = !empty($foto_url);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <title>Ubah Password - Smart Planning System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ============================================
           LAYOUT RESPONSIVE (SAMA PERSIS)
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
           HEADER (SAMA PERSIS DENGAN DETAIL_PROFIL)
        ============================================ */
        .password-header {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            padding: 50px 20px 30px;
            text-align: center;
            color: white;
            position: relative;
            border-radius: 0 0 24px 24px;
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
        
        .header-spacer {
            width: 36px;
        }
        
        .header-icon {
            width: 80px;
            height: 80px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            margin: 0 auto 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            border: 4px solid rgba(255,255,255,0.3);
        }
        
        .header-title {
            font-size: 22px;
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .header-subtitle {
            font-size: 14px;
            opacity: 0.9;
        }
        
        /* ============================================
           FORM CONTAINER (SAMA PERSIS)
        ============================================ */
        .form-container {
            margin: -20px 15px 15px;
            background: white;
            border-radius: 20px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            position: relative;
            z-index: 10;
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
        
        .input-icon-wrapper {
            position: relative;
        }
        
        .form-group input {
            width: 100%;
            padding: 12px 40px 12px 14px;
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
        
        .input-icon {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: 14px;
        }
        
        .toggle-password {
            position: absolute;
            right: 40px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            cursor: pointer;
            font-size: 14px;
            padding: 5px;
        }
        
        .password-strength {
            height: 4px;
            background: var(--border);
            border-radius: 2px;
            margin-top: 6px;
            overflow: hidden;
        }
        
        .password-strength-fill {
            height: 100%;
            border-radius: 2px;
            transition: all 0.3s;
            width: 0;
        }
        
        .strength-weak { background: #ef4444; width: 33%; }
        .strength-medium { background: #f59e0b; width: 66%; }
        .strength-strong { background: #10b981; width: 100%; }
        
        .password-hint {
            font-size: 11px;
            color: var(--text-muted);
            margin-top: 4px;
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
            margin-top: 10px;
        }
        
        .btn-save:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }
        
        .security-tips {
            background: #fef3c7;
            border-radius: 12px;
            padding: 15px;
            margin-top: 20px;
        }
        
        .security-tips h4 {
            font-size: 13px;
            color: #92400e;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        
        .security-tips ul {
            font-size: 12px;
            color: #a16207;
            padding-left: 16px;
            margin: 0;
        }
        
        .security-tips li {
            margin-bottom: 4px;
        }
    </style>
</head>
<body>
    <div class="mobile-wrapper">
        <div class="app-container">
            <!-- Header -->
            <div class="password-header">
                <div class="header-top">
                    <button class="back-btn" onclick="location.href='profil.php'">
                        <i class="fas fa-arrow-left"></i>
                    </button>
                    <div class="header-spacer"></div>
                </div>
                
                <div class="header-icon">
                    <i class="fas fa-lock"></i>
                </div>
                
                <h2 class="header-title">Ubah Password</h2>
                <p class="header-subtitle">Pastikan password baru Anda kuat</p>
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
                    
                    <form method="POST" action="" id="password-form">
                        
                        <!-- Password Lama -->
                        <div class="form-group">
                            <label>Password Lama *</label>
                            <div class="input-icon-wrapper">
                                <input type="password" name="password_lama" id="password_lama" required placeholder="Masukkan password lama">
                                <i class="fas fa-eye-slash toggle-password" onclick="togglePassword('password_lama', this)"></i>
                                <i class="fas fa-lock input-icon"></i>
                            </div>
                        </div>
                        
                        <!-- Password Baru -->
                        <div class="form-group">
                            <label>Password Baru *</label>
                            <div class="input-icon-wrapper">
                                <input type="password" name="password_baru" id="password_baru" required placeholder="Minimal 6 karakter" onkeyup="checkStrength(this.value)">
                                <i class="fas fa-eye-slash toggle-password" onclick="togglePassword('password_baru', this)"></i>
                                <i class="fas fa-key input-icon"></i>
                            </div>
                            <div class="password-strength">
                                <div class="password-strength-fill" id="strength-bar"></div>
                            </div>
                            <p class="password-hint" id="strength-text">Kekuatan password: -</p>
                        </div>
                        
                        <!-- Konfirmasi Password -->
                        <div class="form-group">
                            <label>Konfirmasi Password Baru *</label>
                            <div class="input-icon-wrapper">
                                <input type="password" name="konfirmasi_password" id="konfirmasi_password" required placeholder="Ulangi password baru">
                                <i class="fas fa-eye-slash toggle-password" onclick="togglePassword('konfirmasi_password', this)"></i>
                                <i class="fas fa-check-circle input-icon"></i>
                            </div>
                            <p class="password-hint" id="match-text"></p>
                        </div>
                        
                        <!-- Security Tips -->
                        <div class="security-tips">
                            <h4><i class="fas fa-shield-alt"></i> Tips Keamanan</h4>
                            <ul>
                                <li>Gunakan minimal 6 karakter</li>
                                <li>Kombinasikan huruf dan angka</li>
                                <li>Hindari password yang mudah ditebak</li>
                                <li>Jangan bagikan password ke siapapun</li>
                            </ul>
                        </div>
                        
                        <button type="submit" class="btn-save" id="btnSave">
                            <i class="fas fa-save"></i> Simpan Password Baru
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
        // Toggle password visibility
        function togglePassword(inputId, icon) {
            const input = document.getElementById(inputId);
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            }
        }
        
        // Check password strength
        function checkStrength(password) {
            const bar = document.getElementById('strength-bar');
            const text = document.getElementById('strength-text');
            
            let strength = 0;
            if (password.length >= 6) strength++;
            if (password.length >= 10) strength++;
            if (/[a-z]/.test(password) && /[A-Z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[^a-zA-Z0-9]/.test(password)) strength++;
            
            bar.className = 'password-strength-fill';
            
            if (password.length === 0) {
                text.textContent = 'Kekuatan password: -';
                bar.style.width = '0';
            } else if (strength <= 2) {
                text.textContent = 'Kekuatan: Lemah';
                bar.classList.add('strength-weak');
            } else if (strength <= 4) {
                text.textContent = 'Kekuatan: Sedang';
                bar.classList.add('strength-medium');
            } else {
                text.textContent = 'Kekuatan: Kuat';
                bar.classList.add('strength-strong');
            }
        }
        
        // Check password match
        document.getElementById('konfirmasi_password').addEventListener('input', function() {
            const baru = document.getElementById('password_baru').value;
            const konfirmasi = this.value;
            const matchText = document.getElementById('match-text');
            
            if (konfirmasi.length === 0) {
                matchText.textContent = '';
            } else if (baru === konfirmasi) {
                matchText.textContent = '✓ Password cocok';
                matchText.style.color = '#10b981';
            } else {
                matchText.textContent = '✗ Password tidak cocok';
                matchText.style.color = '#ef4444';
            }
        });
        
        // Form submit loading
        document.getElementById('password-form').addEventListener('submit', function() {
            document.getElementById('btnSave').innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';
            document.getElementById('btnSave').disabled = true;
        });
    </script>
</body>
</html>