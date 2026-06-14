<?php
require_once 'config/database.php';
require_once 'config/session.php';
checkLogin();

$id_user = $_SESSION['id_user'];

// Ambil parameter bulan dan tahun dari URL atau gunakan default (bulan & tahun sekarang)
$bulan = isset($_GET['bulan']) ? intval($_GET['bulan']) : date('m');
$tahun = isset($_GET['tahun']) ? intval($_GET['tahun']) : date('Y');
$tanggal_pilih = isset($_GET['tanggal']) ? intval($_GET['tanggal']) : date('d');

// Validasi bulan dan tahun
if ($bulan < 1 || $bulan > 12) $bulan = date('m');
if ($tahun < 2020 || $tahun > 2030) $tahun = date('Y');

// Pastikan tanggal valid untuk bulan tersebut
$jumlah_hari = cal_days_in_month(CAL_GREGORIAN, $bulan, $tahun);
if ($tanggal_pilih < 1 || $tanggal_pilih > $jumlah_hari) {
    $tanggal_pilih = min(date('d'), $jumlah_hari);
}

// Nama bulan dalam bahasa Indonesia
$nama_bulan = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

// Format tanggal yang dipilih dengan leading zero
$tanggal_full = sprintf("%04d-%02d-%02d", $tahun, $bulan, $tanggal_pilih);

// Ambil aktivitas untuk bulan ini
$aktivitas_query = "SELECT a.*, k.nama_kategori, k.warna_kode, DAY(a.tanggal_mulai) as hari 
                   FROM aktivitas a 
                   LEFT JOIN kategori_aktivitas k ON a.id_kategori = k.id_kategori 
                   WHERE a.id_user = $id_user 
                   AND MONTH(a.tanggal_mulai) = $bulan 
                   AND YEAR(a.tanggal_mulai) = $tahun
                   ORDER BY a.tanggal_mulai ASC, a.waktu_mulai ASC";
$aktivitas_result = mysqli_query($conn, $aktivitas_query);

// Organisasi aktivitas per tanggal (gunakan integer sebagai key)
$aktivitas_per_tanggal = [];
while ($akt = mysqli_fetch_assoc($aktivitas_result)) {
    $hari_int = intval($akt['hari']);
    $aktivitas_per_tanggal[$hari_int][] = $akt;
}

// Ambil aktivitas untuk tanggal yang DIPILIH
$aktivitas_hari_query = "SELECT a.*, k.nama_kategori, k.warna_kode 
                        FROM aktivitas a 
                        LEFT JOIN kategori_aktivitas k ON a.id_kategori = k.id_kategori 
                        WHERE a.id_user = $id_user 
                        AND a.tanggal_mulai = '$tanggal_full'
                        ORDER BY a.waktu_mulai ASC";
$aktivitas_hari_result = mysqli_query($conn, $aktivitas_hari_query);

// Hari pertama bulan ini (1 = Senin, 7 = Minggu)
$hari_pertama = date('N', strtotime("$tahun-$bulan-01"));

// Navigasi bulan
$prev_bulan = $bulan - 1;
$prev_tahun = $tahun;
if ($prev_bulan < 1) {
    $prev_bulan = 12;
    $prev_tahun--;
}

$next_bulan = $bulan + 1;
$next_tahun = $tahun;
if ($next_bulan > 12) {
    $next_bulan = 1;
    $next_tahun++;
}

// Navigasi tahun
$prev_tahun_only = $tahun - 1;
$next_tahun_only = $tahun + 1;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Kalender - Smart Planning System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ============================================
           TAMBAHAN LAYOUT RESPONSIVE ONLY
           Tidak mengubah warna/desain asli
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
        
        /* Header sticky */
        .header {
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        /* Scrollable content */
        .scrollable-content {
            overflow-y: auto;
            overflow-x: hidden;
            -webkit-overflow-scrolling: touch;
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
        
        @media (max-width: 480px) {
            .bottom-nav {
                left: 0;
                transform: none;
            }
        }
        
        /* ============================================
           KALENDER RESPONSIVE
           Memastikan angka tidak keluar jalur
        ============================================ */
        
        .calendar-wrapper {
            background: white;
            margin: 15px;
            border-radius: 20px;
            padding: 15px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }
        
        .calendar-nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            gap: 8px;
        }
        
        .month-year-selector {
            display: flex;
            gap: 8px;
            align-items: center;
            flex-wrap: wrap;
            justify-content: center;
        }
        
        .month-year-selector select {
            padding: 6px 10px;
            border: 2px solid var(--border);
            border-radius: 8px;
            font-size: 13px;
            background: white;
            cursor: pointer;
        }
        
        .nav-btn {
            width: 32px;
            height: 32px;
            border: none;
            background: var(--bg-light);
            border-radius: 8px;
            cursor: pointer;
            color: var(--text-dark);
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
            flex-shrink: 0;
        }
        
        .nav-btn:hover {
            background: var(--primary);
            color: white;
        }
        
        /* Grid kalender yang responsif */
        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 4px;
            text-align: center;
        }
        
        .day-header {
            font-size: 11px;
            font-weight: 600;
            color: var(--text-muted);
            padding: 8px 2px;
            text-transform: uppercase;
        }
        
        /* Cell kalender yang responsif */
        .calendar-day {
            min-height: 40px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            font-size: 13px;
            cursor: pointer;
            position: relative;
            transition: all 0.3s;
            border: 2px solid transparent;
            padding: 4px;
        }
        
        .calendar-day:hover {
            background: var(--bg-light);
        }
        
        .calendar-day.active {
            background: var(--primary);
            color: white;
            font-weight: 600;
        }
        
        .calendar-day.selected {
            border-color: var(--primary);
            background: rgba(99, 102, 241, 0.1);
        }
        
        .calendar-day.today {
            position: relative;
        }
        
        .calendar-day.today::before {
            content: '';
            position: absolute;
            top: 3px;
            right: 3px;
            width: 5px;
            height: 5px;
            background: var(--danger);
            border-radius: 50%;
        }
        
        .day-number {
            font-weight: 500;
            line-height: 1.2;
        }
        
        .task-indicator {
            display: flex;
            gap: 2px;
            margin-top: 2px;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .task-dot {
            width: 3px;
            height: 3px;
            border-radius: 50%;
            background: var(--primary);
        }
        
        .calendar-day.active .task-dot {
            background: white;
        }
        
        /* Info tanggal yang dipilih */
        .selected-date-info {
            background: white;
            margin: 0 15px 100px;
            padding: 15px;
            border-radius: 16px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }
        
        .date-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--border);
        }
        
        .date-title {
            font-size: 16px;
            font-weight: 600;
            color: var(--text-dark);
        }
        
        .date-subtitle {
            font-size: 12px;
            color: var(--text-muted);
            margin-top: 2px;
        }
        
        .quick-date-options {
            display: flex;
            gap: 8px;
            margin-bottom: 12px;
            flex-wrap: wrap;
        }
        
        .quick-date-btn {
            padding: 6px 12px;
            border: 1px solid var(--border);
            background: white;
            border-radius: 20px;
            font-size: 12px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .quick-date-btn:hover, .quick-date-btn.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        
        .year-nav {
            display: flex;
            align-items: center;
            gap: 4px;
        }
        
        /* Task card di kalender */
        .task-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        
        .task-card {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px;
            background: white;
            border-radius: 12px;
            border: 1px solid var(--border);
        }
        
        .task-checkbox {
            width: 22px;
            height: 22px;
            border: 2px solid #ddd;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            flex-shrink: 0;
            font-size: 11px;
        }
        
        .task-checkbox.checked {
            background: var(--primary);
            border-color: var(--primary);
            color: white;
        }
        
        .task-info {
            flex: 1;
            min-width: 0;
        }
        
        .task-title {
            font-weight: 600;
            color: var(--text-dark);
            font-size: 14px;
            margin-bottom: 4px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .task-title.completed {
            text-decoration: line-through;
            color: var(--text-muted);
        }
        
        .task-meta {
            display: flex;
            gap: 10px;
            font-size: 12px;
            color: var(--text-muted);
            flex-wrap: wrap;
        }
        
        .empty-state {
            text-align: center;
            padding: 30px 20px;
            color: var(--text-muted);
        }
        
        .empty-state i {
            font-size: 40px;
            opacity: 0.3;
            margin-bottom: 10px;
        }
        
        .empty-state h3 {
            font-size: 16px;
            color: var(--text-dark);
            margin-bottom: 5px;
        }
    </style>
</head>
<body>
    <div class="mobile-wrapper">
        <div class="app-container">
<!-- Header -->
<div class="header">
    <div class="header-top" style="display: flex; align-items: center; justify-content: center; position: relative;">
        <button class="menu-btn" onclick="history.back()" style="position: absolute; left: 0;">
            <i class="fas fa-arrow-left"></i>
        </button>
        <h2 style="color: white; margin: 0;">Kalender</h2>
    </div>
</div>

            <!-- Scrollable Content -->
            <div class="scrollable-content">
                <!-- Calendar -->
                <div class="calendar-wrapper">
                    <div class="calendar-nav">
                        <button class="nav-btn" onclick="changeMonth(<?php echo $prev_bulan; ?>, <?php echo $prev_tahun; ?>)">
                            <i class="fas fa-chevron-left"></i>
                        </button>
                        
                        <div class="month-year-selector">
                            <select onchange="changeMonth(this.value, <?php echo $tahun; ?>)">
                                <?php foreach ($nama_bulan as $key => $value): ?>
                                    <option value="<?php echo $key; ?>" <?php echo $key == $bulan ? 'selected' : ''; ?>>
                                        <?php echo $value; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            
                            <div class="year-nav">
                                <button class="nav-btn" style="width: 28px; height: 28px;" onclick="changeYear(<?php echo $prev_tahun_only; ?>)">
                                    <i class="fas fa-chevron-left" style="font-size: 10px;"></i>
                                </button>
                                <select onchange="changeYear(this.value)" style="padding: 6px 8px; font-size: 13px;">
                                    <?php for ($y = 2020; $y <= 2030; $y++): ?>
                                        <option value="<?php echo $y; ?>" <?php echo $y == $tahun ? 'selected' : ''; ?>>
                                            <?php echo $y; ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                                <button class="nav-btn" style="width: 28px; height: 28px;" onclick="changeYear(<?php echo $next_tahun_only; ?>)">
                                    <i class="fas fa-chevron-right" style="font-size: 10px;"></i>
                                </button>
                            </div>
                        </div>
                        
                        <button class="nav-btn" onclick="changeMonth(<?php echo $next_bulan; ?>, <?php echo $next_tahun; ?>)">
                            <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>
                    
                    <div class="calendar-grid">
                        <div class="day-header">Sen</div>
                        <div class="day-header">Sel</div>
                        <div class="day-header">Rab</div>
                        <div class="day-header">Kam</div>
                        <div class="day-header">Jum</div>
                        <div class="day-header">Sab</div>
                        <div class="day-header">Min</div>
                        
                        <?php
                        // Hari kosong sebelum tanggal 1
                        for ($i = 1; $i < $hari_pertama; $i++) {
                            echo '<div></div>';
                        }
                        
                        // Tanggal-tanggal
                        for ($tgl = 1; $tgl <= $jumlah_hari; $tgl++) {
                            $has_task = isset($aktivitas_per_tanggal[$tgl]);
                            $is_today = ($tgl == date('d') && $bulan == date('m') && $tahun == date('Y'));
                            $is_selected = ($tgl == $tanggal_pilih);
                            
                            $classes = [];
                            if ($is_today) $classes[] = 'today';
                            if ($is_selected) $classes[] = 'active selected';
                            
                            $class_str = implode(' ', $classes);
                            
                            echo "<div class='calendar-day $class_str' onclick='selectDate($tgl)'>";
                            echo "<span class='day-number'>$tgl</span>";
                            
                            if ($has_task) {
                                echo "<div class='task-indicator'>";
                                $count = min(count($aktivitas_per_tanggal[$tgl]), 3);
                                for ($d = 0; $d < $count; $d++) {
                                    echo "<span class='task-dot'></span>";
                                }
                                echo "</div>";
                            }
                            
                            echo "</div>";
                        }
                        ?>
                    </div>
                </div>

                <!-- Selected Date Tasks -->
                <div class="selected-date-info">
                    <div class="date-header">
                        <div>
                            <div class="date-title">
                                <?php 
                                $bulan_key = intval($bulan);
                                echo $tanggal_pilih . ' ' . ($nama_bulan[$bulan_key] ?? 'Unknown') . ' ' . $tahun; 
                                ?>
                            </div>
                            <div class="date-subtitle">
                                <?php echo mysqli_num_rows($aktivitas_hari_result); ?> aktivitas
                            </div>
                        </div>
                        <!-- TOMBOL TAMBAH DIHAPUS KARENA TIDAK BERFUNGSI -->
                    </div>
                    
                    <div class="quick-date-options">
                        <button class="quick-date-btn" onclick="goToToday()">Hari Ini</button>
                        <button class="quick-date-btn" onclick="goToTomorrow()">Besok</button>
                        <button class="quick-date-btn" onclick="goToNextWeek()">Minggu Depan</button>
                    </div>
                    
                    <div class="task-list">
                        <?php if (mysqli_num_rows($aktivitas_hari_result) > 0): ?>
                            <?php while ($akt = mysqli_fetch_assoc($aktivitas_hari_result)): 
                                $category_class = 'category-' . strtolower(str_replace(' ', '-', $akt['nama_kategori']));
                                $priority_class = 'priority-' . $akt['prioritas'];
                            ?>
                                <div class="task-card <?php echo $priority_class; ?>">
                                    <div class="task-checkbox <?php echo $akt['status'] == 'selesai' ? 'checked' : ''; ?>" 
                                         onclick="event.stopPropagation(); toggleTask(<?php echo $akt['id_aktivitas']; ?>)">
                                        <?php if ($akt['status'] == 'selesai'): ?>
                                            <i class="fas fa-check"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div class="task-info">
                                        <div class="task-title <?php echo $akt['status'] == 'selesai' ? 'completed' : ''; ?>">
                                            <?php echo htmlspecialchars($akt['judul']); ?>
                                        </div>
                                        <div class="task-meta">
                                            <?php if ($akt['waktu_mulai']): ?>
                                                <span><i class="far fa-clock"></i> <?php echo substr($akt['waktu_mulai'], 0, 5); ?></span>
                                            <?php endif; ?>
                                            <span class="task-category <?php echo $category_class; ?>">
                                                <?php echo $akt['nama_kategori']; ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="fas fa-calendar-day"></i>
                                <h3>Tidak ada aktivitas</h3>
                                <p>Tambahkan tugas untuk tanggal ini</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Bottom Navigation -->
            <nav class="bottom-nav">
                <a href="index.php" class="nav-item">
                    <i class="fas fa-list-ul"></i>
                    <span>Tugas</span>
                </a>
                <a href="kalender.php" class="nav-item active">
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

    <script>
        function changeMonth(bulan, tahun) {
            window.location.href = `kalender.php?bulan=${bulan}&tahun=${tahun}&tanggal=<?php echo $tanggal_pilih; ?>`;
        }
        
        function changeYear(tahun) {
            window.location.href = `kalender.php?bulan=<?php echo $bulan; ?>&tahun=${tahun}&tanggal=<?php echo $tanggal_pilih; ?>`;
        }
        
        function selectDate(tanggal) {
            window.location.href = `kalender.php?bulan=<?php echo $bulan; ?>&tahun=<?php echo $tahun; ?>&tanggal=${tanggal}`;
        }
        
        function goToToday() {
            const today = new Date();
            window.location.href = `kalender.php?bulan=${today.getMonth() + 1}&tahun=${today.getFullYear()}&tanggal=${today.getDate()}`;
        }
        
        function goToTomorrow() {
            const tomorrow = new Date();
            tomorrow.setDate(tomorrow.getDate() + 1);
            window.location.href = `kalender.php?bulan=${tomorrow.getMonth() + 1}&tahun=${tomorrow.getFullYear()}&tanggal=${tomorrow.getDate()}`;
        }
        
        function goToNextWeek() {
            const nextWeek = new Date();
            nextWeek.setDate(nextWeek.getDate() + 7);
            window.location.href = `kalender.php?bulan=${nextWeek.getMonth() + 1}&tahun=${nextWeek.getFullYear()}&tanggal=${nextWeek.getDate()}`;
        }
        
        function toggleTask(id) {
            fetch(`proses/toggle_status.php?id=${id}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    }
                });
        }
    </script>
</body>
</html>