<?php
require_once 'config/database.php';
require_once 'config/session.php';
checkLogin();

$id_user = $_SESSION['id_user'];
$kategori_filter = isset($_GET['kategori']) ? $_GET['kategori'] : 'Semua';

// Ambil data user
$user_query = "SELECT * FROM users WHERE id_user = $id_user";
$user_result = mysqli_query($conn, $user_query);
$user = mysqli_fetch_assoc($user_result);

// Ambil kategori
$kategori_query = "SELECT * FROM kategori_aktivitas";
$kategori_result = mysqli_query($conn, $kategori_query);

$where_clause = "";
if ($kategori_filter != 'Semua') {
    $where_clause = "AND k.nama_kategori = '$kategori_filter' AND a.tanggal_mulai = CURDATE()";
}

$aktivitas_query = "SELECT a.*, k.nama_kategori, k.warna_kode 
                   FROM aktivitas a 
                   LEFT JOIN kategori_aktivitas k ON a.id_kategori = k.id_kategori 
                   WHERE a.id_user = $id_user 
                   AND a.status = 'belum_selesai'
                   $where_clause
                   ORDER BY a.tanggal_mulai ASC, a.waktu_mulai ASC";
$aktivitas_result = mysqli_query($conn, $aktivitas_query);

// Aktivitas selesai hari ini
$selesai_query = "SELECT a.*, k.nama_kategori, k.warna_kode 
                 FROM aktivitas a 
                 LEFT JOIN kategori_aktivitas k ON a.id_kategori = k.id_kategori 
                 WHERE a.id_user = $id_user 
                 AND a.status = 'selesai' 
                 AND (
                     DATE(a.updated_at) = CURDATE() 
                     OR DATE(a.created_at) = CURDATE()
                 )
                 ORDER BY a.updated_at DESC";
$selesai_result = mysqli_query($conn, $selesai_query);

// Hitung statistik
$total_hari_ini = mysqli_num_rows($aktivitas_result) + mysqli_num_rows($selesai_result);
$selesai_hari_ini = mysqli_num_rows($selesai_result);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Dashboard - Smart Planning System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        
        /* Wrapper untuk membatasi lebar mobile */
        .mobile-wrapper {
            max-width: 480px;
            margin: 0 auto;
            position: relative;
            min-height: 100vh;
            background: inherit;
        }
        
        /* Pastikan app-container bisa scroll dengan baik */
        .app-container {
            min-height: 100vh;
            padding-bottom: 80px; /* Ruang untuk bottom nav */
        }
        
        /* Scrollable content area */
        .scrollable-content {
            overflow-y: auto;
            overflow-x: hidden;
            -webkit-overflow-scrolling: touch;
        }
        
        /* Header tetap di atas */
        .header {
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        /* Category filter sticky */
        .category-filter {
            position: sticky;
            top: 70px; /* Sesuaikan dengan tinggi header */
            z-index: 99;
            overflow-x: auto;
            white-space: nowrap;
            -webkit-overflow-scrolling: touch;
        }
        
        .category-filter::-webkit-scrollbar {
            display: none;
        }
        
        /* Bottom nav fixed */
        .bottom-nav {
            position: fixed;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 100%;
            max-width: 480px;
            z-index: 100;
        }
        
        /* FAB posisi fixed relatif wrapper */
        .fab {
            position: fixed;
            bottom: 90px;
            right: calc(50% - 220px);
            z-index: 99;
        }
        
        @media (max-width: 480px) {
            .fab {
                right: 20px;
            }
            .bottom-nav {
                left: 0;
                transform: none;
            }
        }
        
        /* Modal responsive */
        .modal-overlay {
            align-items: flex-end;
        }
        
        .modal-content {
            max-height: 90vh;
            overflow-y: auto;
            border-radius: 20px 20px 0 0;
            max-width: 480px;
            margin: 0 auto;
        }
        
        /* Tambahan untuk tampilkan tanggal saat filter Semua */
        .task-date-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 12px;
            color: #666;
            background: rgba(0,0,0,0.05);
            padding: 2px 8px;
            border-radius: 8px;
            margin-right: 8px;
        }
    </style>
</head>
<body>
    <div class="mobile-wrapper">
        <div class="app-container">
            <!-- Header -->
            <div class="header">
                <div class="header-top">
                    
                </div>
                <div class="greeting">
                    <h2>Halo, <?php echo htmlspecialchars($user['nama']); ?>! 👋</h2>
                    <p><?php echo date('l, d F Y'); ?></p>
                </div>
            </div>

            <!-- Category Filter -->
            <div class="category-filter">
                <?php 
                mysqli_data_seek($kategori_result, 0);
                while ($kat = mysqli_fetch_assoc($kategori_result)): 
                    $active = ($kategori_filter == $kat['nama_kategori']) ? 'active' : '';
                ?>
                    <button class="category-btn <?php echo $active; ?>" 
                            onclick="filterKategori('<?php echo htmlspecialchars($kat['nama_kategori']); ?>')">
                        <?php echo htmlspecialchars($kat['nama_kategori']); ?>
                    </button>
                <?php endwhile; ?>
            </div>

            <!-- Scrollable Content -->
            <div class="scrollable-content">
                <!-- Task Sections -->
                <div class="task-section">
                    <h3 class="section-title">
                        <i class="fas fa-calendar-day"></i>
                        <?php echo ($kategori_filter == 'Semua') ? 'Semua Tugas' : 'Hari Ini'; ?>
                    </h3>
                    <div class="task-list">
                        <?php if (mysqli_num_rows($aktivitas_result) > 0): ?>
                            <?php while ($akt = mysqli_fetch_assoc($aktivitas_result)): 
                                $priority_class = 'priority-' . $akt['prioritas'];
                                $category_class = 'category-' . strtolower(str_replace(' ', '-', $akt['nama_kategori']));
                                // Tampilkan tanggal jika filter Semua dan bukan hari ini
                                $show_date = ($kategori_filter == 'Semua' && $akt['tanggal_mulai'] != date('Y-m-d'));
                            ?>
                                <div class="task-card <?php echo $priority_class; ?>" 
                                     onclick="openTaskDetail(<?php echo $akt['id_aktivitas']; ?>)">
                                    <div class="task-checkbox" onclick="event.stopPropagation(); toggleTask(<?php echo $akt['id_aktivitas']; ?>)">
                                        <i class="fas fa-check" style="display:none;"></i>
                                    </div>
                                    <div class="task-info">
                                        <div class="task-title"><?php echo htmlspecialchars($akt['judul']); ?></div>
                                        <div class="task-meta">
                                            <?php if ($show_date): ?>
                                                <span class="task-date-badge">
                                                    <i class="far fa-calendar"></i> <?php echo date('d M', strtotime($akt['tanggal_mulai'])); ?>
                                                </span>
                                            <?php endif; ?>
                                            <span><i class="far fa-clock"></i> <?php echo $akt['waktu_mulai'] ?: '--:--'; ?></span>
                                            <span class="task-category <?php echo $category_class; ?>">
                                                <?php echo htmlspecialchars($akt['nama_kategori']); ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="fas fa-clipboard-check"></i>
                                <h3>Tidak ada tugas</h3>
                                <p><?php echo ($kategori_filter == 'Semua') ? 'Belum ada tugas yang ditambahkan' : 'Tambahkan tugas baru untuk hari ini'; ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Selesai Hari Ini -->
                <?php if (mysqli_num_rows($selesai_result) > 0): ?>
                <div class="task-section">
                    <h3 class="section-title">
                        <i class="fas fa-check-circle"></i>
                        Selesai Hari Ini
                    </h3>
                    <div class="task-list">
                        <?php while ($selesai = mysqli_fetch_assoc($selesai_result)): ?>
                            <div class="task-card" style="opacity: 0.7;">
                                <div class="task-checkbox checked">
                                    <i class="fas fa-check"></i>
                                </div>
                                <div class="task-info">
                                    <div class="task-title completed"><?php echo htmlspecialchars($selesai['judul']); ?></div>
                                    <div class="task-meta">
                                        <span><i class="fas fa-check"></i> Selesai</span>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- FAB -->
            <button class="fab" onclick="openAddModal()">
                <i class="fas fa-plus"></i>
            </button>

            <!-- Bottom Navigation -->
            <nav class="bottom-nav">
                <a href="index.php" class="nav-item active">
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
                <a href="profil.php" class="nav-item">
                    <i class="fas fa-user"></i>
                    <span>Profil</span>
                </a>
            </nav>
        </div>
    </div>

    <!-- Modal Tambah Tugas -->
    <div class="modal-overlay" id="addModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Tambah Tugas Baru</h3>
                <button class="close-btn" onclick="closeAddModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form action="proses/tambah_aktivitas.php" method="POST">
                <div class="form-group">
                    <label>Judul Tugas</label>
                    <input type="text" name="judul" placeholder="Masukkan tugas baru anda" required>
                </div>
                <div class="form-group">
                    <label>Deskripsi</label>
                    <textarea name="deskripsi" rows="3" placeholder="Tambahkan deskripsi..."></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Kategori</label>
                        <select name="id_kategori">
                            <?php 
                            mysqli_data_seek($kategori_result, 0);
                            while ($kat = mysqli_fetch_assoc($kategori_result)): 
                                if ($kat['nama_kategori'] != 'Semua'):
                            ?>
                                <option value="<?php echo $kat['id_kategori']; ?>">
                                    <?php echo htmlspecialchars($kat['nama_kategori']); ?>
                                </option>
                            <?php 
                                endif;
                            endwhile; 
                            ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Prioritas</label>
                        <select name="prioritas">
                            <option value="rendah">Rendah</option>
                            <option value="sedang" selected>Sedang</option>
                            <option value="tinggi">Tinggi</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Tanggal Mulai</label>
                        <input type="date" name="tanggal_mulai" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Waktu</label>
                        <input type="time" name="waktu_mulai">
                    </div>
                </div>
                <button type="submit" class="btn-primary">Simpan Tugas</button>
            </form>
        </div>
    </div>

    <script>
        function filterKategori(kategori) {
            window.location.href = 'index.php?kategori=' + encodeURIComponent(kategori);
        }
        
        function openAddModal() {
            document.getElementById('addModal').classList.add('active');
        }
        
        function closeAddModal() {
            document.getElementById('addModal').classList.remove('active');
        }
        
        function toggleTask(id) {
            fetch('proses/toggle_status.php?id=' + id)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    }
                });
        }
        
        function openTaskDetail(id) {
            window.location.href = 'detail_aktivitas.php?id=' + id;
        }
        
        // Close modal when clicking outside
        document.getElementById('addModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeAddModal();
            }
        });
    </script>
</body>
</html>