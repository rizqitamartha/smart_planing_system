<?php
require_once 'config/database.php';
require_once 'config/session.php';
checkLogin();

$id_user = $_SESSION['id_user'];


$user_query = "SELECT * FROM users WHERE id_user = $id_user";
$user_result = mysqli_query($conn, $user_query);
$user = mysqli_fetch_assoc($user_result);

// Update session dengan data terbaru
$_SESSION['nama'] = $user['nama'];
$_SESSION['foto_profil'] = $user['foto_profil'] ?? 'default.png';

// Hitung statistik
$total_aktivitas = mysqli_fetch_assoc(mysqli_query($conn, 
    "SELECT COUNT(*) as total FROM aktivitas WHERE id_user = $id_user"))['total'];

$aktivitas_selesai = mysqli_fetch_assoc(mysqli_query($conn, 
    "SELECT COUNT(*) as total FROM aktivitas WHERE id_user = $id_user AND status = 'selesai'"))['total'];

$aktivitas_tertunda = $total_aktivitas - $aktivitas_selesai;


$notifikasi_list_query = "SELECT a.*, k.nama_kategori, k.warna_kode,
                         CASE 
                             WHEN a.tanggal_mulai < CURDATE() THEN 'terlewat'
                             WHEN a.tanggal_mulai = CURDATE() AND a.waktu_mulai <= DATE_ADD(NOW(), INTERVAL 1 HOUR) THEN 'segera'
                             ELSE 'biasa'
                         END as urgency
                         FROM aktivitas a 
                         LEFT JOIN kategori_aktivitas k ON a.id_kategori = k.id_kategori 
                         WHERE a.id_user = $id_user 
                         AND a.status = 'belum_selesai'
                         AND (a.tanggal_mulai <= CURDATE() OR a.tanggal_mulai = CURDATE())
                         ORDER BY 
                            CASE 
                                WHEN a.tanggal_mulai < CURDATE() THEN 1
                                WHEN a.waktu_mulai IS NULL THEN 2
                                ELSE 3
                            END,
                            a.waktu_mulai ASC";
$notifikasi_list_result = mysqli_query($conn, $notifikasi_list_query);
$jumlah_notifikasi = mysqli_num_rows($notifikasi_list_result);

// Simpan notifikasi dalam array
$notifikasi_data = [];
while ($row = mysqli_fetch_assoc($notifikasi_list_result)) {
    $notifikasi_data[] = $row;
}
mysqli_data_seek($notifikasi_list_result, 0);

// ============================================
// DETERMINE PROFILE PHOTO URL
// ============================================
$foto_url = '';
$foto_profil = $user['foto_profil'] ?? 'default.png';

if (!empty($foto_profil) && $foto_profil != 'default.png') {
    $file_path = 'uploads/' . $foto_profil;
    // Tambahkan timestamp untuk force refresh cache
    if (file_exists($file_path)) {
        $foto_url = $file_path . '?' . time();
    }
}

// Jika tidak ada foto, gunakan default
$has_foto = !empty($foto_url);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>Profil - Smart Planning System</title>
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
           NOTIFICATION PANEL
        ============================================ */
        .notif-panel-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 200;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .notif-panel-overlay.active {
            display: block;
            opacity: 1;
        }
        
        .notif-panel {
            position: fixed;
            top: 0;
            right: -100%;
            width: 85%;
            max-width: 360px;
            height: 100vh;
            background: white;
            z-index: 201;
            transition: right 0.3s ease;
            display: flex;
            flex-direction: column;
            box-shadow: -5px 0 20px rgba(0,0,0,0.1);
        }
        
        .notif-panel.active {
            right: 0;
        }
        
        .notif-panel-header {
            padding: 20px;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
        }
        
        .notif-panel-header h3 {
            font-size: 18px;
            font-weight: 600;
        }
        
        .close-panel-btn {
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
        
        .notif-panel-list {
            flex: 1;
            overflow-y: auto;
            padding: 15px;
            background: var(--bg-light);
        }
        
        .notif-item {
            background: white;
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 10px;
            cursor: pointer;
            transition: all 0.3s;
            border-left: 4px solid var(--primary);
            position: relative;
        }
        
        .notif-item:hover {
            transform: translateX(-3px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .notif-item.urgency-terlewat {
            border-left-color: #ef4444;
        }
        
        .notif-item.urgency-segera {
            border-left-color: #f59e0b;
        }
        
        .notif-item.urgency-biasa {
            border-left-color: #10b981;
        }
        
        .notif-item-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 8px;
        }
        
        .notif-item-title {
            font-weight: 600;
            font-size: 14px;
            color: var(--text-dark);
            flex: 1;
            margin-right: 8px;
            line-height: 1.3;
        }
        
        .notif-item-time {
            font-size: 11px;
            color: var(--text-muted);
            white-space: nowrap;
        }
        
        .notif-item-meta {
            display: flex;
            gap: 10px;
            font-size: 12px;
            color: var(--text-muted);
            align-items: center;
        }
        
        .notif-item-category {
            padding: 2px 8px;
            border-radius: 8px;
            font-size: 10px;
            font-weight: 500;
        }
        
        .notif-badge-urgent {
            position: absolute;
            top: 10px;
            right: 10px;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #ef4444;
        }
        
        .notif-empty {
            text-align: center;
            padding: 60px 20px;
            color: var(--text-muted);
        }
        
        .notif-empty i {
            font-size: 60px;
            margin-bottom: 15px;
            opacity: 0.3;
            color: var(--primary);
        }
        
        .notif-empty h4 {
            font-size: 16px;
            color: var(--text-dark);
            margin-bottom: 5px;
        }
        
        .mark-all-read {
            padding: 12px 20px;
            background: white;
            border-top: 1px solid var(--border);
            text-align: center;
        }
        
        .mark-all-read button {
            background: none;
            border: none;
            color: var(--primary);
            font-size: 13px;
            cursor: pointer;
            font-weight: 500;
        }
        
        /* ============================================
           PROFILE STYLES DENGAN FOTO
        ============================================ */
        .profile-header {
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
        
        .notif-btn {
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
            position: relative;
            transition: transform 0.2s;
        }
        
        .notif-btn:hover {
            transform: scale(1.1);
        }
        
        .notif-btn.has-notif {
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { box-shadow: 0 0 0 0 rgba(255,255,255,0.4); }
            50% { box-shadow: 0 0 0 10px rgba(255,255,255,0); }
        }
        
        .notif-badge {
            position: absolute;
            top: -2px;
            right: -2px;
            background: #ef4444;
            color: white;
            font-size: 10px;
            font-weight: 600;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        /* PROFILE AVATAR WITH PHOTO */
        .profile-avatar-container {
            position: relative;
            width: 100px;
            height: 100px;
            margin: 0 auto 15px;
        }
        
        .profile-avatar {
            width: 100px;
            height: 100px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            border: 4px solid rgba(255,255,255,0.3);
            overflow: hidden;
            position: relative;
        }
        
        .profile-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .profile-avatar i {
            font-size: 50px;
            color: white;
        }
        
        .edit-photo-hint {
            position: absolute;
            bottom: -5px;
            right: -5px;
            width: 32px;
            height: 32px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            font-size: 14px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.2);
            cursor: pointer;
            transition: transform 0.2s;
        }
        
        .edit-photo-hint:hover {
            transform: scale(1.1);
        }
        
        .profile-name {
            font-size: 22px;
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .profile-email {
            font-size: 14px;
            opacity: 0.9;
        }
        
        /* Stats */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            margin: -20px 15px 15px;
            position: relative;
            z-index: 10;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 16px;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }
        
        .stat-value {
            font-size: 28px;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 5px;
        }
        
        .stat-value.success {
            color: var(--success);
        }
        
        .stat-value.warning {
            color: var(--warning);
        }
        
        .stat-label {
            font-size: 12px;
            color: var(--text-muted);
        }
        
        /* Settings Menu */
        .settings-menu {
            background: white;
            margin: 0 15px 15px;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }
        
        .menu-item {
            display: flex;
            align-items: center;
            padding: 16px;
            text-decoration: none;
            color: inherit;
            border-bottom: 1px solid var(--border);
            transition: background 0.3s;
        }
        
        .menu-item:last-child {
            border-bottom: none;
        }
        
        .menu-item:hover {
            background: var(--bg-light);
        }
        
        .menu-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 12px;
            font-size: 18px;
            color: white;
            flex-shrink: 0;
        }
        
        .menu-icon.blue {
            background: linear-gradient(135deg, #3b82f6, #2563eb);
        }
        
        .menu-icon.orange {
            background: linear-gradient(135deg, #f59e0b, #d97706);
        }
        
        .menu-icon.green {
            background: linear-gradient(135deg, #10b981, #059669);
        }
        
        .menu-icon.red {
            background: linear-gradient(135deg, #ef4444, #dc2626);
        }
        
        .menu-text {
            flex: 1;
            min-width: 0;
        }
        
        .menu-text h4 {
            font-size: 15px;
            font-weight: 500;
            color: var(--text-dark);
            margin-bottom: 3px;
        }
        
        .menu-text p {
            font-size: 12px;
            color: var(--text-muted);
        }
        
        .menu-arrow {
            color: var(--text-muted);
            font-size: 14px;
        }
        
        .menu-badge {
            background: #ef4444;
            color: white;
            font-size: 11px;
            padding: 2px 8px;
            border-radius: 10px;
            margin-right: 8px;
        }
        
        /* Logout */
        .logout-section {
            padding: 0 15px 100px;
        }
        
        .btn-logout {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
        }
        
        /* Toast Notification */
        .toast-container {
            position: fixed;
            top: 15px;
            left: 15px;
            right: 15px;
            max-width: 450px;
            margin: 0 auto;
            z-index: 9999;
            display: flex;
            flex-direction: column;
            gap: 10px;
            pointer-events: none;
        }
        
        .toast {
            background: white;
            border-radius: 12px;
            padding: 15px;
            display: flex;
            align-items: center;
            gap: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
            animation: slideDown 0.3s ease;
            pointer-events: auto;
            border-left: 4px solid var(--primary);
        }
        
        @keyframes slideDown {
            from { transform: translateY(-100%); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
        .toast.warning {
            border-left-color: #f59e0b;
        }
        
        .toast-icon {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            flex-shrink: 0;
        }
        
        .toast.warning .toast-icon {
            background: #fff3cd;
            color: #856404;
        }
        
        .toast-content {
            flex: 1;
        }
        
        .toast-message {
            font-size: 12px;
            color: var(--text-muted);
        }
    </style>
</head>
<body>
    <!-- Toast Notification Container -->
    <div class="toast-container" id="toastContainer"></div>
    
    <!-- Notification Panel Overlay -->
    <div class="notif-panel-overlay" id="notifPanelOverlay" onclick="closeNotifPanel()"></div>
    
    <!-- Notification Panel -->
    <div class="notif-panel" id="notifPanel">
        <div class="notif-panel-header">
            <h3><i class="fas fa-bell" style="margin-right: 8px;"></i> Notifikasi</h3>
            <button class="close-panel-btn" onclick="closeNotifPanel()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <div class="notif-panel-list" id="notifPanelList">
            <?php if ($jumlah_notifikasi > 0): ?>
                <?php 
                $notif_result = mysqli_query($conn, $notifikasi_list_query);
                while ($notif = mysqli_fetch_assoc($notif_result)): 
                    $urgency_class = 'urgency-' . $notif['urgency'];
                    $time_display = '';
                    
                    if ($notif['tanggal_mulai'] < date('Y-m-d')) {
                        $time_display = 'Terlewat ' . date('d M', strtotime($notif['tanggal_mulai']));
                    } elseif ($notif['waktu_mulai']) {
                        $time_display = substr($notif['waktu_mulai'], 0, 5);
                    } else {
                        $time_display = 'Hari ini';
                    }
                ?>
                    <div class="notif-item <?php echo $urgency_class; ?>" onclick="goToTask(<?php echo $notif['id_aktivitas']; ?>)">
                        <?php if ($notif['urgency'] == 'terlewat'): ?>
                            <div class="notif-badge-urgent"></div>
                        <?php endif; ?>
                        <div class="notif-item-header">
                            <div class="notif-item-title"><?php echo htmlspecialchars($notif['judul']); ?></div>
                            <div class="notif-item-time"><?php echo $time_display; ?></div>
                        </div>
                        <div class="notif-item-meta">
                            <span><i class="fas fa-tag" style="margin-right: 4px;"></i><?php echo $notif['nama_kategori']; ?></span>
                            <span class="notif-item-category" style="background: <?php echo $notif['warna_kode']; ?>20; color: <?php echo $notif['warna_kode']; ?>">
                                <?php echo ucfirst($notif['prioritas']); ?>
                            </span>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="notif-empty">
                    <i class="fas fa-bell-slash"></i>
                    <h4>Tidak Ada Notifikasi</h4>
                    <p>Semua tugas sudah selesai atau belum ada deadline</p>
                </div>
            <?php endif; ?>
        </div>
        
        <?php if ($jumlah_notifikasi > 0): ?>
        <div class="mark-all-read">
            <button onclick="markAllRead()">
                <i class="fas fa-check-double" style="margin-right: 5px;"></i> Tandai Semua Dibaca
            </button>
        </div>
        <?php endif; ?>
    </div>

    <div class="mobile-wrapper">
        <div class="app-container">
            <!-- Profile Header -->
            <div class="profile-header">
                <div class="header-top">
                    <button class="back-btn" onclick="history.back()">
                        <i class="fas fa-arrow-left"></i>
                    </button>
                    <button class="notif-btn <?php echo $jumlah_notifikasi > 0 ? 'has-notif' : ''; ?>" onclick="openNotifPanel()">
                        <i class="fas fa-bell"></i>
                        <?php if ($jumlah_notifikasi > 0): ?>
                        <span class="notif-badge"><?php echo $jumlah_notifikasi; ?></span>
                        <?php endif; ?>
                    </button>
                </div>
                
                <!-- PROFILE AVATAR WITH PHOTO -->
                <div class="profile-avatar-container" onclick="location.href='detail_profil.php'" style="cursor: pointer;">
                    <div class="profile-avatar">
                        <?php if ($has_foto): ?>
                            <img src="<?php echo $foto_url; ?>" alt="Foto Profil" id="profileImg">
                        <?php else: ?>
                            <i class="fas fa-user"></i>
                        <?php endif; ?>
                    </div>
                    <div class="edit-photo-hint" title="Edit Profil">
                        <i class="fas fa-camera"></i>
                    </div>
                </div>
                
                <h2 class="profile-name"><?php echo htmlspecialchars($user['nama']); ?></h2>
                <p class="profile-email"><?php echo htmlspecialchars($user['email']); ?></p>
            </div>

            <!-- Scrollable Content -->
            <div class="scrollable-content">
                <!-- Stats -->
                <div class="stats-container">
                    <div class="stat-card">
                        <div class="stat-value success"><?php echo $aktivitas_selesai; ?></div>
                        <div class="stat-label">Tugas Terlaksana</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value warning"><?php echo $aktivitas_tertunda; ?></div>
                        <div class="stat-label">Tugas Tertunda</div>
                    </div>
                </div>

                <!-- Settings Menu -->
                <div class="settings-menu">
                    <a href="detail_profil.php" class="menu-item">
                        <div class="menu-icon blue">
                            <i class="fas fa-user-circle"></i>
                        </div>
                        <div class="menu-text">
                            <h4>Detail Profil</h4>
                            <p>Edit foto dan informasi profil</p>
                        </div>
                        <i class="fas fa-chevron-right menu-arrow"></i>
                    </a>
                    <a href="ubah_password.php" class="menu-item">
                        <div class="menu-icon orange">
                            <i class="fas fa-lock"></i>
                        </div>
                        <div class="menu-text">
                            <h4>Ubah Password</h4>
                            <p>Ganti kata sandi akun</p>
                        </div>
                        <i class="fas fa-chevron-right menu-arrow"></i>
                    </a>


                <!-- Logout -->
                <div class="logout-section">
                    <a href="logout.php" class="btn-logout">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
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
        // ============================================
        // AUTO REFRESH PHOTO EVERY 5 SECONDS
        // ============================================
        function refreshPhoto() {
            const img = document.getElementById('profileImg');
            if (img) {
                // Add timestamp to force cache refresh
                const currentSrc = img.src.split('?')[0];
                img.src = currentSrc + '?' + new Date().getTime();
            }
        }
        
        // Refresh photo every 5 seconds (optional, for real-time update)
        // setInterval(refreshPhoto, 5000);
        
        // ============================================
        // NOTIFICATION PANEL FUNCTIONS
        // ============================================
        
        function openNotifPanel() {
            document.getElementById('notifPanelOverlay').classList.add('active');
            document.getElementById('notifPanel').classList.add('active');
            document.body.style.overflow = 'hidden';
        }
        
        function closeNotifPanel() {
            document.getElementById('notifPanelOverlay').classList.remove('active');
            document.getElementById('notifPanel').classList.remove('active');
            document.body.style.overflow = '';
        }
        
        function goToTask(taskId) {
            window.location.href = 'detail_aktivitas.php?id=' + taskId;
        }
        
        function markAllRead() {
            showToast('Semua notifikasi ditandai dibaca', 'info');
            setTimeout(() => location.reload(), 1000);
        }
        
        // ============================================
        // TOAST NOTIFICATION
        // ============================================
        
        function showToast(message, type = 'info') {
            const container = document.getElementById('toastContainer');
            
            const toast = document.createElement('div');
            toast.className = `toast ${type}`;
            toast.innerHTML = `
                <div class="toast-icon">
                    <i class="fas ${type === 'warning' ? 'fa-exclamation-triangle' : 'fa-info-circle'}"></i>
                </div>
                <div class="toast-content">
                    <div class="toast-message">${message}</div>
                </div>
            `;
            
            container.appendChild(toast);
            
            setTimeout(() => {
                toast.style.opacity = '0';
                toast.style.transform = 'translateY(-100%)';
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        }
        
        // ============================================
        // INITIAL TOAST ON LOAD
        // ============================================
        
        document.addEventListener('DOMContentLoaded', function() {
            <?php if ($jumlah_notifikasi > 0): ?>
                setTimeout(() => {
                    showToast('Anda memiliki <?php echo $jumlah_notifikasi; ?> notifikasi tugas', 'warning');
                }, 1000);
            <?php endif; ?>
        });
        
        // Close panel on escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeNotifPanel();
            }
        });
    </script>
</body>
</html>