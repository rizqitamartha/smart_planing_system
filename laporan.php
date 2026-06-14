<?php
require_once 'config/database.php';
require_once 'config/session.php';
checkLogin();

$id_user = $_SESSION['id_user'];
$periode = isset($_GET['periode']) ? $_GET['periode'] : 'mingguan';
$tahun = isset($_GET['tahun']) ? intval($_GET['tahun']) : date('Y');
$bulan = isset($_GET['bulan']) ? intval($_GET['bulan']) : date('m');

// Hitung tanggal berdasarkan periode
switch($periode) {
    case 'harian':
        $start_date = date('Y-m-d');
        $end_date = date('Y-m-d');
        $label_periode = 'Hari Ini (' . date('d M Y') . ')';
        break;
    case 'mingguan':
        $start_date = date('Y-m-d', strtotime('-6 days'));
        $end_date = date('Y-m-d');
        $label_periode = '7 Hari Terakhir';
        break;
    case 'bulanan':
        $start_date = date('Y-m-01');
        $end_date = date('Y-m-t');
        $label_periode = date('F Y');
        break;
    case 'tahunan':
        $start_date = date('Y-01-01');
        $end_date = date('Y-12-31');
        $label_periode = 'Tahun ' . date('Y');
        break;
    default:
        $start_date = date('Y-m-d', strtotime('-6 days'));
        $end_date = date('Y-m-d');
        $label_periode = '7 Hari Terakhir';
}

// Statistik aktivitas
$total_query = "SELECT COUNT(*) as total FROM aktivitas 
                WHERE id_user = $id_user 
                AND tanggal_mulai BETWEEN '$start_date' AND '$end_date'";
$total_result = mysqli_query($conn, $total_query);
$total_aktivitas = mysqli_fetch_assoc($total_result)['total'];

$selesai_query = "SELECT COUNT(*) as total FROM aktivitas 
                  WHERE id_user = $id_user 
                  AND status = 'selesai'
                  AND tanggal_mulai BETWEEN '$start_date' AND '$end_date'";
$selesai_result = mysqli_query($conn, $selesai_query);
$total_selesai = mysqli_fetch_assoc($selesai_result)['total'];

$tertunda = $total_aktivitas - $total_selesai;

// Persentase penyelesaian
$persentase = $total_aktivitas > 0 ? round(($total_selesai / $total_aktivitas) * 100) : 0;

// Data per kategori
$kategori_query = "SELECT k.nama_kategori, k.warna_kode, 
                   COUNT(CASE WHEN a.status = 'selesai' THEN 1 END) as selesai,
                   COUNT(CASE WHEN a.status = 'belum_selesai' THEN 1 END) as belum,
                   COUNT(a.id_aktivitas) as total
                   FROM kategori_aktivitas k
                   LEFT JOIN aktivitas a ON k.id_kategori = a.id_kategori 
                   AND a.id_user = $id_user
                   AND a.tanggal_mulai BETWEEN '$start_date' AND '$end_date'
                   WHERE k.nama_kategori != 'Semua'
                   GROUP BY k.id_kategori
                   HAVING total > 0";
$kategori_result = mysqli_query($conn, $kategori_query);

// Data aktivitas harian untuk grafik
$daily_data = [];
$days_count = $periode == 'mingguan' ? 7 : ($periode == 'bulanan' ? cal_days_in_month(CAL_GREGORIAN, $bulan, $tahun) : 12);

if ($periode == 'mingguan') {
    for ($i = 6; $i >= 0; $i--) {
        $tgl = date('Y-m-d', strtotime("-$i days"));
        $day_query = "SELECT 
                      COUNT(CASE WHEN status = 'selesai' THEN 1 END) as selesai,
                      COUNT(CASE WHEN status = 'belum_selesai' THEN 1 END) as belum,
                      COUNT(*) as total
                      FROM aktivitas 
                      WHERE id_user = $id_user 
                      AND tanggal_mulai = '$tgl'";
        $day_result = mysqli_query($conn, $day_query);
        $day_data = mysqli_fetch_assoc($day_result);
        $daily_data[] = [
            'tanggal' => date('D', strtotime($tgl)),
            'tgl_full' => date('d/m', strtotime($tgl)),
            'selesai' => intval($day_data['selesai']),
            'belum' => intval($day_data['belum']),
            'total' => intval($day_data['total'])
        ];
    }
} elseif ($periode == 'bulanan') {
    // Per minggu dalam bulan
    for ($minggu = 1; $minggu <= 4; $minggu++) {
        $start_minggu = date('Y-m-d', strtotime("$tahun-$bulan-" . (($minggu-1)*7+1)));
        $end_minggu = date('Y-m-d', strtotime("$tahun-$bulan-" . ($minggu*7)));
        $minggu_query = "SELECT 
                        COUNT(CASE WHEN status = 'selesai' THEN 1 END) as selesai,
                        COUNT(*) as total
                        FROM aktivitas 
                        WHERE id_user = $id_user 
                        AND tanggal_mulai BETWEEN '$start_minggu' AND '$end_minggu'";
        $minggu_result = mysqli_query($conn, $minggu_query);
        $minggu_data = mysqli_fetch_assoc($minggu_result);
        $daily_data[] = [
            'tanggal' => "M$minggu",
            'tgl_full' => "",
            'selesai' => intval($minggu_data['selesai']),
            'belum' => 0,
            'total' => intval($minggu_data['total'])
        ];
    }
}

// Detail aktivitas dengan pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$detail_query = "SELECT a.*, k.nama_kategori, k.warna_kode 
                 FROM aktivitas a 
                 LEFT JOIN kategori_aktivitas k ON a.id_kategori = k.id_kategori 
                 WHERE a.id_user = $id_user 
                 AND a.tanggal_mulai BETWEEN '$start_date' AND '$end_date'
                 ORDER BY a.tanggal_mulai DESC, a.waktu_mulai DESC
                 LIMIT $limit OFFSET $offset";
$detail_result = mysqli_query($conn, $detail_query);

// Total untuk pagination
$total_rows_query = "SELECT COUNT(*) as total FROM aktivitas 
                     WHERE id_user = $id_user 
                     AND tanggal_mulai BETWEEN '$start_date' AND '$end_date'";
$total_rows_result = mysqli_query($conn, $total_rows_query);
$total_rows = mysqli_fetch_assoc($total_rows_result)['total'];
$total_pages = ceil($total_rows / $limit);

// Rata-rata per hari
$avg_query = "SELECT AVG(daily_count) as rata_rata FROM (
                SELECT COUNT(*) as daily_count 
                FROM aktivitas 
                WHERE id_user = $id_user 
                AND tanggal_mulai BETWEEN '$start_date' AND '$end_date'
                GROUP BY tanggal_mulai
              ) as daily_stats";
$avg_result = mysqli_query($conn, $avg_query);
$rata_rata = round(mysqli_fetch_assoc($avg_result)['rata_rata'] ?? 0, 1);

// Streak (hari berturut-turut menyelesaikan tugas)
$streak_query = "SELECT tanggal_mulai, status FROM aktivitas 
                 WHERE id_user = $id_user AND status = 'selesai'
                 ORDER BY tanggal_mulai DESC";
$streak_result = mysqli_query($conn, $streak_query);
$streak = 0;
$prev_date = null;
while ($row = mysqli_fetch_assoc($streak_result)) {
    if ($prev_date === null || strtotime($prev_date) - strtotime($row['tanggal_mulai']) == 86400) {
        $streak++;
        $prev_date = $row['tanggal_mulai'];
    } else {
        break;
    }
}

// Handle download
if (isset($_GET['download'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=laporan_' . $periode . '_' . date('Ymd') . '.csv');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, array('Laporan Produktivitas - Smart Planning System'));
    fputcsv($output, array('Periode:', $label_periode));
    fputcsv($output, array(''));
    fputcsv($output, array('Ringkasan'));
    fputcsv($output, array('Total Aktivitas:', $total_aktivitas));
    fputcsv($output, array('Selesai:', $total_selesai));
    fputcsv($output, array('Tertunda:', $tertunda));
    fputcsv($output, array('Persentase:', $persentase . '%'));
    fputcsv($output, array(''));
    fputcsv($output, array('Detail Aktivitas'));
    fputcsv($output, array('Tanggal', 'Judul', 'Kategori', 'Status', 'Prioritas'));
    
    $all_query = "SELECT a.*, k.nama_kategori 
                  FROM aktivitas a 
                  LEFT JOIN kategori_aktivitas k ON a.id_kategori = k.id_kategori 
                  WHERE a.id_user = $id_user 
                  AND a.tanggal_mulai BETWEEN '$start_date' AND '$end_date'
                  ORDER BY a.tanggal_mulai DESC";
    $all_result = mysqli_query($conn, $all_query);
    while ($row = mysqli_fetch_assoc($all_result)) {
        fputcsv($output, array(
            $row['tanggal_mulai'],
            $row['judul'],
            $row['nama_kategori'],
            $row['status'],
            $row['prioritas']
        ));
    }
    fclose($output);
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Laporan Produktivitas - Smart Planning System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ============================================
           TAMBAHAN LAYOUT RESPONSIVE ONLY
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
           REPORT STYLES - Mempertahankan desain asli
        ============================================ */
        .report-header {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            padding: 20px 15px;
            color: white;
            border-radius: 0 0 24px 24px;
        }
        
        .report-title {
            font-size: 22px;
            margin-bottom: 15px;
            font-weight: 600;
        }
        
        .period-selector {
            display: flex;
            gap: 8px;
            margin-bottom: 15px;
            flex-wrap: wrap;
        }
        
        .period-btn {
            padding: 6px 14px;
            border: none;
            border-radius: 20px;
            font-size: 12px;
            cursor: pointer;
            background: rgba(255,255,255,0.2);
            color: white;
            transition: all 0.3s;
            white-space: nowrap;
        }
        
        .period-btn.active {
            background: white;
            color: var(--primary);
        }
        
        .summary-cards {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
            margin-top: 15px;
        }
        
        .summary-card {
            background: rgba(255,255,255,0.15);
            backdrop-filter: blur(10px);
            padding: 12px;
            border-radius: 14px;
            text-align: center;
        }
        
        .summary-value {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 2px;
        }
        
        .summary-label {
            font-size: 11px;
            opacity: 0.9;
        }
        
        .summary-trend {
            font-size: 10px;
            margin-top: 2px;
            opacity: 0.8;
        }
        
        /* Progress Section */
        .progress-section {
            background: white;
            margin: 15px;
            padding: 15px;
            border-radius: 16px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }
        
        .progress-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
        }
        
        .progress-title {
            font-size: 15px;
            font-weight: 600;
            color: var(--text-dark);
        }
        
        .progress-percentage {
            font-size: 22px;
            font-weight: 700;
            color: var(--success);
        }
        
        .progress-bar {
            width: 100%;
            height: 10px;
            background: var(--bg-light);
            border-radius: 5px;
            overflow: hidden;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--success), #34d399);
            border-radius: 5px;
            transition: width 0.5s ease;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
            margin-top: 12px;
        }
        
        .stat-box {
            background: var(--bg-light);
            padding: 10px;
            border-radius: 10px;
            text-align: center;
        }
        
        .stat-box-value {
            font-size: 18px;
            font-weight: 700;
            color: var(--primary);
        }
        
        .stat-box-label {
            font-size: 11px;
            color: var(--text-muted);
            margin-top: 2px;
        }
        
        /* ============================================
           CHART SECTION - RESPONSIVE FIX
        ============================================ */
        .chart-section {
            background: white;
            margin: 0 15px 15px;
            padding: 15px;
            border-radius: 16px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }
        
        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .chart-title {
            font-size: 15px;
            font-weight: 600;
            color: var(--text-dark);
        }
        
        .chart-legend {
            display: flex;
            gap: 12px;
            font-size: 11px;
        }
        
        .legend-item {
            display: flex;
            align-items: center;
            gap: 4px;
        }
        
        .legend-color {
            width: 10px;
            height: 10px;
            border-radius: 2px;
        }
        
        /* CHART CONTAINER RESPONSIVE */
        .chart-container {
            width: 100%;
            overflow-x: auto;
            overflow-y: hidden;
            -webkit-overflow-scrolling: touch;
            padding-bottom: 5px;
        }
        
        .chart-container::-webkit-scrollbar {
            height: 4px;
        }
        
        .chart-container::-webkit-scrollbar-track {
            background: var(--bg-light);
            border-radius: 2px;
        }
        
        .chart-container::-webkit-scrollbar-thumb {
            background: var(--primary);
            border-radius: 2px;
        }
        
        .chart-bars {
            display: flex;
            align-items: flex-end;
            justify-content: flex-start;
            min-width: 100%;
            height: 160px;
            gap: 8px;
            padding-bottom: 35px;
            border-bottom: 2px solid var(--border);
            position: relative;
        }
        
        .chart-bar-group {
            flex: 0 0 auto;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 6px;
            width: 45px;
        }
        
        .chart-bar-wrapper {
            display: flex;
            align-items: flex-end;
            justify-content: center;
            gap: 3px;
            height: 130px;
            width: 100%;
        }
        
        .chart-bar {
            width: 18px;
            min-height: 4px;
            border-radius: 3px 3px 0 0;
            transition: all 0.3s ease;
            position: relative;
        }
        
        .chart-bar.selesai {
            background: linear-gradient(to top, var(--success), #34d399);
        }
        
        .chart-bar.belum {
            background: linear-gradient(to top, var(--warning), #fbbf24);
        }
        
        .chart-bar-value {
            position: absolute;
            top: -16px;
            left: 50%;
            transform: translateX(-50%);
            font-size: 9px;
            font-weight: 600;
            color: var(--text-dark);
            white-space: nowrap;
        }
        
        .chart-label {
            font-size: 10px;
            color: var(--text-muted);
            text-align: center;
            line-height: 1.2;
        }
        
        /* Category Stats */
        .category-stats {
            background: white;
            margin: 0 15px 15px;
            padding: 15px;
            border-radius: 16px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }
        
        .category-item {
            display: flex;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid var(--border);
        }
        
        .category-item:last-child {
            border-bottom: none;
        }
        
        .category-icon {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 10px;
            font-size: 16px;
            color: white;
            flex-shrink: 0;
        }
        
        .category-info {
            flex: 1;
            min-width: 0;
        }
        
        .category-name {
            font-size: 13px;
            font-weight: 500;
            color: var(--text-dark);
            margin-bottom: 3px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .category-progress {
            width: 100%;
            height: 5px;
            background: var(--bg-light);
            border-radius: 3px;
            overflow: hidden;
        }
        
        .category-progress-fill {
            height: 100%;
            border-radius: 3px;
            transition: width 0.5s ease;
        }
        
        .category-stats-count {
            text-align: right;
            flex-shrink: 0;
        }
        
        .category-total {
            font-size: 16px;
            font-weight: 700;
            color: var(--text-dark);
        }
        
        .category-ratio {
            font-size: 11px;
            color: var(--text-muted);
        }
        
        /* Recent Completed */
        .recent-completed {
            background: white;
            margin: 0 15px 100px;
            padding: 15px;
            border-radius: 16px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
        }
        
        .download-btn {
            padding: 6px 12px;
            background: rgba(255,255,255,0.2);
            color: white;
            border: none;
            border-radius: 20px;
            font-size: 12px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 4px;
            text-decoration: none;
        }
        
        /* Task Card */
        .task-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        
        .task-card {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px;
            background: white;
            border-radius: 12px;
            border: 1px solid var(--border);
        }
        
        .task-checkbox {
            width: 20px;
            height: 20px;
            border: 2px solid #ddd;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 10px;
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
            font-size: 13px;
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
            gap: 8px;
            font-size: 11px;
            color: var(--text-muted);
            flex-wrap: wrap;
        }
        
        .task-category {
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 10px;
        }
        
        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 6px;
            margin-top: 15px;
        }
        
        .page-btn {
            width: 32px;
            height: 32px;
            border: 1px solid var(--border);
            background: white;
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
            transition: all 0.3s;
        }
        
        .page-btn.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        
        /* Empty State */
        .empty-report {
            text-align: center;
            padding: 50px 20px;
            color: var(--text-muted);
        }
        
        .empty-report i {
            font-size: 60px;
            margin-bottom: 15px;
            opacity: 0.3;
            color: var(--primary);
        }
        
        .empty-report h3 {
            font-size: 16px;
            margin-bottom: 8px;
            color: var(--text-dark);
        }
        
        .btn-primary {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 10px 20px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 13px;
            cursor: pointer;
            text-decoration: none;
            margin-top: 15px;
        }
        
        /* Priority classes */
        .priority-tinggi { border-left: 3px solid #e74c3c; }
        .priority-sedang { border-left: 3px solid #f39c12; }
        .priority-rendah { border-left: 3px solid #27ae60; }
    </style>
</head>
<body>
    <div class="mobile-wrapper">
        <div class="app-container">
            <!-- Report Header -->
            <div class="report-header">
                <div class="header" style="background: transparent; padding: 0; margin-bottom: 15px;">
                    <div class="header-top" style="justify-content: space-between;">
                        <button class="menu-btn" onclick="history.back()" style="color: white;">
                            <i class="fas fa-arrow-left"></i>
                        </button>
                        <h2 style="color: white; font-size: 18px;">Laporan</h2>
                        <?php if ($total_aktivitas > 0): ?>
                        <a href="?periode=<?php echo $periode; ?>&download=1" class="download-btn">
                            <i class="fas fa-download"></i> CSV
                        </a>
                        <?php else: ?>
                        <div style="width: 40px;"></div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <h1 class="report-title">Produktivitas Anda</h1>
                
                <div class="period-selector">
                    <button class="period-btn <?php echo $periode == 'harian' ? 'active' : ''; ?>" 
                            onclick="changePeriod('harian')">Hari Ini</button>
                    <button class="period-btn <?php echo $periode == 'mingguan' ? 'active' : ''; ?>" 
                            onclick="changePeriod('mingguan')">Mingguan</button>
                    <button class="period-btn <?php echo $periode == 'bulanan' ? 'active' : ''; ?>" 
                            onclick="changePeriod('bulanan')">Bulanan</button>
                    <button class="period-btn <?php echo $periode == 'tahunan' ? 'active' : ''; ?>" 
                            onclick="changePeriod('tahunan')">Tahunan</button>
                </div>
                
                <div class="summary-cards">
                    <div class="summary-card">
                        <div class="summary-value"><?php echo $total_aktivitas; ?></div>
                        <div class="summary-label">Total Tugas</div>
                        <div class="summary-trend"><i class="fas fa-tasks"></i> Target</div>
                    </div>
                    <div class="summary-card">
                        <div class="summary-value" style="color: #34d399;"><?php echo $total_selesai; ?></div>
                        <div class="summary-label">Selesai</div>
                        <div class="summary-trend"><?php echo $persentase; ?>% selesai</div>
                    </div>
                    <div class="summary-card">
                        <div class="summary-value" style="color: #fbbf24;"><?php echo $tertunda; ?></div>
                        <div class="summary-label">Tertunda</div>
                        <div class="summary-trend">Perlu dikerjakan</div>
                    </div>
                    <div class="summary-card">
                        <div class="summary-value" style="color: #60a5fa;"><?php echo $streak; ?></div>
                        <div class="summary-label">Streak</div>
                        <div class="summary-trend">Hari berturut</div>
                    </div>
                </div>
            </div>
            
            <!-- Scrollable Content -->
            <div class="scrollable-content">
                <?php if ($total_aktivitas > 0): ?>
                
                <!-- Progress Section -->
                <div class="progress-section">
                    <div class="progress-header">
                        <span class="progress-title">Tingkat Penyelesaian</span>
                        <span class="progress-percentage"><?php echo $persentase; ?>%</span>
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?php echo $persentase; ?>%"></div>
                    </div>
                    
                    <div class="stats-grid">
                        <div class="stat-box">
                            <div class="stat-box-value"><?php echo $rata_rata; ?></div>
                            <div class="stat-box-label">Rata-rata/hari</div>
                        </div>
                        <div class="stat-box">
                            <div class="stat-box-value"><?php echo $total_selesai > 0 ? round($total_selesai / max($streak, 1), 1) : 0; ?></div>
                            <div class="stat-box-label">Efisiensi</div>
                        </div>
                    </div>
                </div>
                
                <!-- Chart Section - RESPONSIVE -->
                <?php if (!empty($daily_data)): ?>
                <div class="chart-section">
                    <div class="chart-header">
                        <span class="chart-title">Aktivitas <?php echo $periode == 'mingguan' ? 'Harian' : 'Mingguan'; ?></span>
                        <div class="chart-legend">
                            <div class="legend-item">
                                <div class="legend-color" style="background: var(--success);"></div>
                                <span>Selesai</span>
                            </div>
                            <div class="legend-item">
                                <div class="legend-color" style="background: var(--warning);"></div>
                                <span>Belum</span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- CHART DENGAN SCROLL HORIZONTAL JIKA PERLU -->
                    <div class="chart-container">
                        <div class="chart-bars" style="min-width: <?php echo count($daily_data) * 53; ?>px;">
                            <?php 
                            $max_value = max(array_map(function($d) { return $d['total']; }, $daily_data));
                            $max_value = $max_value > 0 ? $max_value : 1;
                            foreach ($daily_data as $day): 
                                $height_selesai = ($day['selesai'] / $max_value) * 120;
                                $height_belum = ($day['belum'] / $max_value) * 120;
                            ?>
                                <div class="chart-bar-group">
                                    <div class="chart-bar-wrapper">
                                        <?php if ($day['selesai'] > 0): ?>
                                        <div class="chart-bar selesai" style="height: <?php echo max($height_selesai, 4); ?>px;">
                                            <span class="chart-bar-value"><?php echo $day['selesai']; ?></span>
                                        </div>
                                        <?php endif; ?>
                                        <?php if ($day['belum'] > 0): ?>
                                        <div class="chart-bar belum" style="height: <?php echo max($height_belum, 4); ?>px;">
                                            <span class="chart-bar-value"><?php echo $day['belum']; ?></span>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                    <span class="chart-label"><?php echo $day['tanggal']; ?></span>
                                    <?php if ($day['tgl_full']): ?>
                                        <span class="chart-label" style="font-size: 9px;"><?php echo $day['tgl_full']; ?></span>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Category Stats -->
                <div class="category-stats">
                    <div class="chart-header">
                        <span class="chart-title">Berdasarkan Kategori</span>
                    </div>
                    <?php 
                    $total_kategori = 0;
                    mysqli_data_seek($kategori_result, 0);
                    while ($kat = mysqli_fetch_assoc($kategori_result)) {
                        $total_kategori += $kat['total'];
                    }
                    mysqli_data_seek($kategori_result, 0);
                    
                    if (mysqli_num_rows($kategori_result) > 0):
                        while ($kat = mysqli_fetch_assoc($kategori_result)): 
                            $persen_kat = $total_kategori > 0 ? ($kat['total'] / $total_kategori) * 100 : 0;
                            $icon = 'fa-tag';
                            switch(strtolower($kat['nama_kategori'])) {
                                case 'kerja': $icon = 'fa-briefcase'; break;
                                case 'pribadi': $icon = 'fa-user'; break;
                                case 'olahraga': $icon = 'fa-running'; break;
                                case 'hari ulang tahun': $icon = 'fa-birthday-cake'; break;
                            }
                    ?>
                        <div class="category-item">
                            <div class="category-icon" style="background: <?php echo $kat['warna_kode']; ?>">
                                <i class="fas <?php echo $icon; ?>"></i>
                            </div>
                            <div class="category-info">
                                <div class="category-name"><?php echo htmlspecialchars($kat['nama_kategori']); ?></div>
                                <div class="category-progress">
                                    <div class="category-progress-fill" style="width: <?php echo $persen_kat; ?>%; background: <?php echo $kat['warna_kode']; ?>"></div>
                                </div>
                            </div>
                            <div class="category-stats-count">
                                <div class="category-total"><?php echo $kat['total']; ?></div>
                                <div class="category-ratio"><?php echo $kat['selesai']; ?>/<?php echo $kat['total']; ?> selesai</div>
                            </div>
                        </div>
                    <?php 
                        endwhile;
                    else:
                    ?>
                        <div class="empty-report" style="padding: 20px;">
                            <p>Belum ada data kategori</p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Recent Completed -->
                <div class="recent-completed">
                    <div class="section-header">
                        <span class="chart-title">Daftar Aktivitas (<?php echo $total_rows; ?> total)</span>
                    </div>
                    
                    <div class="task-list">
                        <?php if (mysqli_num_rows($detail_result) > 0): ?>
                            <?php while ($akt = mysqli_fetch_assoc($detail_result)): 
                                $category_class = 'category-' . strtolower(str_replace(' ', '-', $akt['nama_kategori']));
                                $priority_class = 'priority-' . $akt['prioritas'];
                            ?>
                                <div class="task-card <?php echo $priority_class; ?>">
                                    <div class="task-checkbox <?php echo $akt['status'] == 'selesai' ? 'checked' : ''; ?>">
                                        <?php if ($akt['status'] == 'selesai'): ?>
                                            <i class="fas fa-check"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div class="task-info">
                                        <div class="task-title <?php echo $akt['status'] == 'selesai' ? 'completed' : ''; ?>">
                                            <?php echo htmlspecialchars($akt['judul']); ?>
                                        </div>
                                        <div class="task-meta">
                                            <span><i class="far fa-calendar"></i> <?php echo date('d M', strtotime($akt['tanggal_mulai'])); ?></span>
                                            <?php if ($akt['waktu_mulai']): ?>
                                                <span><i class="far fa-clock"></i> <?php echo substr($akt['waktu_mulai'], 0, 5); ?></span>
                                            <?php endif; ?>
                                            <span class="task-category <?php echo $category_class; ?>" style="background: <?php echo $akt['warna_kode']; ?>20; color: <?php echo $akt['warna_kode']; ?>">
                                                <?php echo $akt['nama_kategori']; ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                            
                            <!-- Pagination -->
                            <?php if ($total_pages > 1): ?>
                            <div class="pagination">
                                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                    <button class="page-btn <?php echo $i == $page ? 'active' : ''; ?>" 
                                            onclick="changePage(<?php echo $i; ?>)">
                                        <?php echo $i; ?>
                                    </button>
                                <?php endfor; ?>
                            </div>
                            <?php endif; ?>
                            
                        <?php else: ?>
                            <div class="empty-report" style="padding: 20px;">
                                <p>Tidak ada aktivitas di halaman ini</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <?php else: ?>
                
                <!-- Empty State -->
                <div class="empty-report">
                    <i class="fas fa-chart-line"></i>
                    <h3>Belum Ada Data</h3>
                    <p>Mulai tambahkan dan selesaikan tugas untuk melihat laporan produktivitas Anda</p>
                    <a href="index.php" class="btn-primary">
                        <i class="fas fa-plus"></i> Tambah Tugas Pertama
                    </a>
                </div>
                
                <?php endif; ?>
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
                <a href="laporan.php" class="nav-item active">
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
        function changePeriod(period) {
            window.location.href = 'laporan.php?periode=' + period;
        }
        
        function changePage(page) {
            const url = new URL(window.location.href);
            url.searchParams.set('page', page);
            window.location.href = url.toString();
        }
    </script>
</body>
</html>