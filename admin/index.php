<?php
include '../config/koneksi.php';
include '../config/helper.php';

// Ambil Role dari Session & Validasi Filter Jenjang
$role = $_SESSION['role'] ?? 'admin';
$allowed_jenjang = ['ALL', 'TK', 'SD', 'SMP', 'SMA', 'SMK'];
if (!in_array($jenjang_aktif, $allowed_jenjang)) {
    $jenjang_aktif = 'ALL';
}

$where_clause = ($jenjang_aktif != 'ALL') ? " WHERE p.jenjang = '$jenjang_aktif'" : "";
$where_dist   = ($jenjang_aktif != 'ALL') ? " AND jenjang_siswa = '$jenjang_aktif'" : "";

// --- 1. STATISTIK STOK GUDANG & DEFISIT PINTAR ---
$q_stok = mysqli_query($conn, "
    SELECT 
        COALESCE(SUM(v.stok), 0) as total_stok, 
        COALESCE(SUM(v.target_tahunan), 0) as total_target 
    FROM variants v 
    JOIN products p ON v.id_produk = p.id_produk 
    $where_clause
");
$d_stok = mysqli_fetch_assoc($q_stok);
$total_stok   = (int)($d_stok['total_stok'] ?? 0);
$total_target = (int)($d_stok['total_target'] ?? 0);

// Hitung defisit nyata dari pesanan aktif (booking > stok fisik)
$q_def = mysqli_query($conn, "
    SELECT COALESCE(SUM(GREATEST(0, COALESCE(b.booked, 0) - v.stok)), 0) as order_defisit
    FROM variants v
    JOIN products p ON v.id_produk = p.id_produk
    LEFT JOIN (
        SELECT od.id_variant, SUM(od.qty) as booked
        FROM order_details od
        JOIN orders o ON od.id_order = o.id_order
        WHERE od.is_received = 0 AND o.status_order IN ('po', 'ready')
        GROUP BY od.id_variant
    ) b ON v.id_variant = b.id_variant
    $where_clause
");
$order_defisit  = (int)(mysqli_fetch_assoc($q_def)['order_defisit'] ?? 0);
$target_defisit = max(0, $total_target - $total_stok);
$defisit        = max($order_defisit, $target_defisit);

// --- 2. STATISTIK DISTRIBUSI PESANAN (PO, READY, DIAMBIL, BATAL) ---
$q_ord = mysqli_query($conn, "
    SELECT 
        COALESCE(SUM(CASE WHEN status_order = 'po' THEN 1 ELSE 0 END), 0) as cnt_po,
        COALESCE(SUM(CASE WHEN status_order = 'ready' THEN 1 ELSE 0 END), 0) as cnt_ready,
        COALESCE(SUM(CASE WHEN status_order = 'diambil' THEN 1 ELSE 0 END), 0) as cnt_diambil,
        COALESCE(SUM(CASE WHEN status_order = 'batal' THEN 1 ELSE 0 END), 0) as cnt_batal,
        COALESCE(SUM(CASE WHEN total_biaya > 0 AND status_order != 'batal' THEN total_biaya ELSE 0 END), 0) as omzet_retail
    FROM orders 
    WHERE 1=1 $where_dist
");
$d_ord = mysqli_fetch_assoc($q_ord);
$cnt_po         = (int)$d_ord['cnt_po'];
$cnt_ready      = (int)$d_ord['cnt_ready'];
$jml_diserahkan = (int)$d_ord['cnt_diambil'];
$cnt_batal      = (int)$d_ord['cnt_batal'];
$jml_pending    = $cnt_po + $cnt_ready;
$omzet_retail   = (int)$d_ord['omzet_retail'];

// --- 3. NOTIFIKASI SISTEM & OPERASIONAL ---
$po_where = ($jenjang_aktif != 'ALL') ? " AND (jenjang = '$jenjang_aktif' OR jenjang = 'ALL' OR jenjang = 'UMUM')" : "";
$q_po_aktif = mysqli_query($conn, "SELECT COUNT(*) as total FROM po_vendor WHERE status IN ('draft', 'parsial') $po_where");
$po_vendor_aktif = (int)(mysqli_fetch_assoc($q_po_aktif)['total'] ?? 0);

$q_setoran = mysqli_query($conn, "SELECT COUNT(*) as total FROM setoran_keuangan WHERE status = 'pending'");
$setoran_pending = (int)(mysqli_fetch_assoc($q_setoran)['total'] ?? 0);

$q_unread = mysqli_query($conn, "SELECT COUNT(*) as total FROM internal_messages WHERE receiver_role = '$role' AND is_read = 0");
$unread_msg = (int)(mysqli_fetch_assoc($q_unread)['total'] ?? 0);

// Daftar Pesanan yang Masih PO atau Ready (Butuh Tindak Lanjut)
$q_list_antrean = mysqli_query($conn, "
    SELECT id_order, nama_siswa, jenjang_siswa, kelas_calon, status_order, tgl_ukur 
    FROM orders 
    WHERE status_order IN ('ready', 'po') $where_dist 
    ORDER BY FIELD(status_order, 'ready', 'po'), tgl_ukur ASC 
    LIMIT 6
");

// Daftar Log Aktivitas / Notifikasi Terbaru
$q_recent_logs = mysqli_query($conn, "
    SELECT pesan, tgl_kirim, is_read 
    FROM internal_messages 
    ORDER BY tgl_kirim DESC 
    LIMIT 5
");

// --- 4. DATA GRAFIK (CHART.JS) ---
$chart_labels = [];
$chart_stok   = [];
$chart_book   = [];

if ($jenjang_aktif == 'ALL') {
    $chart_title = "Perbandingan Stok Fisik vs Booking per Unit";
    $units = ['TK', 'SD', 'SMP', 'SMA', 'SMK', 'UMUM'];
    $map_stok = array_fill_keys($units, 0);
    $map_book = array_fill_keys($units, 0);

    $q_cs = mysqli_query($conn, "SELECT p.jenjang, COALESCE(SUM(v.stok), 0) as jml FROM variants v JOIN products p ON v.id_produk = p.id_produk GROUP BY p.jenjang");
    while ($r = mysqli_fetch_assoc($q_cs)) {
        if (isset($map_stok[$r['jenjang']])) $map_stok[$r['jenjang']] = (int)$r['jml'];
    }

    $q_cb = mysqli_query($conn, "
        SELECT p.jenjang, COALESCE(SUM(od.qty), 0) as jml
        FROM order_details od
        JOIN orders o ON od.id_order = o.id_order
        JOIN variants v ON od.id_variant = v.id_variant
        JOIN products p ON v.id_produk = p.id_produk
        WHERE od.is_received = 0 AND o.status_order IN ('po', 'ready')
        GROUP BY p.jenjang
    ");
    while ($r = mysqli_fetch_assoc($q_cb)) {
        if (isset($map_book[$r['jenjang']])) $map_book[$r['jenjang']] = (int)$r['jml'];
    }

    foreach ($units as $u) {
        $chart_labels[] = $u;
        $chart_stok[]   = $map_stok[$u];
        $chart_book[]   = $map_book[$u];
    }
} else {
    $chart_title = "Stok Fisik vs Booking Produk ($jenjang_aktif)";
    $q_cp = mysqli_query($conn, "
        SELECT p.nama_produk, COALESCE(SUM(v.stok), 0) as jml_stok, COALESCE(SUM(b.booked), 0) as jml_book
        FROM products p
        LEFT JOIN variants v ON p.id_produk = v.id_produk
        LEFT JOIN (
            SELECT od.id_variant, SUM(od.qty) as booked
            FROM order_details od
            JOIN orders o ON od.id_order = o.id_order
            WHERE od.is_received = 0 AND o.status_order IN ('po', 'ready')
            GROUP BY od.id_variant
        ) b ON v.id_variant = b.id_variant
        WHERE p.jenjang = '$jenjang_aktif' AND p.is_active = 1
        GROUP BY p.id_produk, p.nama_produk
        ORDER BY p.nama_produk ASC
        LIMIT 8
    ");
    while ($r = mysqli_fetch_assoc($q_cp)) {
        $short_name = str_ireplace([" $jenjang_aktif", "Seragam "], "", $r['nama_produk']);
        $chart_labels[] = $short_name;
        $chart_stok[]   = (int)$r['jml_stok'];
        $chart_book[]   = (int)$r['jml_book'];
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Inventaris Seragam</title>
    <link rel="stylesheet" href="../assets/style.css?v=<?php echo time(); ?>">
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* Alert Strip Profesional */
        .alert-strip {
            display: flex; flex-wrap: wrap; gap: 12px; margin-bottom: 24px;
        }
        .alert-pill {
            display: flex; align-items: center; gap: 10px;
            padding: 10px 16px; border-radius: 12px; font-size: 13px; font-weight: 600;
            text-decoration: none; transition: 0.2s; border: 1px solid transparent;
        }
        .alert-pill:hover { transform: translateY(-2px); }
        .pill-danger  { background: #fef2f2; color: #b91c1c; border-color: #fecaca; }
        .pill-success { background: #f0fdf4; color: #15803d; border-color: #bbf7d0; }
        .pill-warning { background: #fffbeb; color: #b45309; border-color: #fde68a; }
        .pill-info    { background: #eff6ff; color: #1d4ed8; border-color: #bfdbfe; }

        /* Stat Sub-note */
        .stat-sub { font-size: 11px; color: #64748b; margin-top: 6px; font-weight: 600; }

        /* Charts Grid */
        .charts-grid {
            display: grid; grid-template-columns: 1.7fr 1fr; gap: 24px; margin-top: 24px; margin-bottom: 28px;
        }
        .panel-card {
            background: #fff; border-radius: 16px; padding: 22px 24px;
            border: 1px solid #e2e8f0; box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03);
        }
        .panel-head {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid #f1f5f9;
        }
        .panel-title {
            margin: 0; font-size: 15px; font-weight: 700; color: #1e293b;
            display: flex; align-items: center; gap: 8px;
        }
        .chart-box { position: relative; height: 250px; width: 100%; }

        /* Monitoring / Notifications Grid */
        .monitor-grid {
            display: grid; grid-template-columns: 1.15fr 1fr; gap: 24px; margin-bottom: 30px;
        }
        .list-item {
            display: flex; justify-content: space-between; align-items: center;
            padding: 12px 14px; border-radius: 12px; background: #f8fafc;
            border: 1px solid #f1f5f9; margin-bottom: 10px; transition: 0.2s;
        }
        .list-item:last-child { margin-bottom: 0; }
        .list-item:hover { background: #f1f5f9; border-color: #cbd5e1; }
        .item-main { font-size: 13px; font-weight: 700; color: #1e293b; }
        .item-meta { font-size: 11px; color: #64748b; margin-top: 2px; }
        
        .mini-badge {
            padding: 4px 10px; border-radius: 999px; font-size: 10px; font-weight: 800; text-transform: uppercase;
        }
        .mb-po    { background: #fee2e2; color: #b91c1c; }
        .mb-ready { background: #dcfce7; color: #15803d; }

        .activity-row {
            display: flex; gap: 12px; align-items: flex-start;
            padding: 10px 0; border-bottom: 1px dashed #e2e8f0;
        }
        .activity-row:last-child { border-bottom: none; padding-bottom: 0; }
        .dot-unread { width: 8px; height: 8px; border-radius: 50%; background: #ef4444; margin-top: 6px; flex-shrink: 0; }
        .dot-read   { width: 8px; height: 8px; border-radius: 50%; background: #cbd5e1; margin-top: 6px; flex-shrink: 0; }

        /* Fix Quick Menu Grid agar selalu simetris (tanpa kartu nyempil) */
        .quick-menu-clean {
            display: grid;
            grid-template-columns: repeat(<?php echo ($role == 'admin') ? 3 : 4; ?>, 1fr);
            gap: 18px;
        }

        @media (max-width: 1024px) {
            .charts-grid, .monitor-grid { grid-template-columns: 1fr; }
            .quick-menu-clean { grid-template-columns: repeat(2, 1fr); }
        }
    </style>
</head>
<body>

    <?php include 'components/sidebar.php'; ?>

    <div class="main-content">
        
        <!-- HEADER AREA -->
        <div class="header-area">
            <div>
                <h2 style="margin:0; font-size: 26px; letter-spacing: -1px;">Dashboard Kedai</h2>
                <p style="margin:5px 0 0; color:var(--text-muted); font-size:14px;">
                    Logistik & Inventaris Unit: <span style="color:var(--primary); font-weight:700;"><?php echo $jenjang_aktif; ?></span>
                    <?php if($omzet_retail > 0): ?>
                        &nbsp;|&nbsp; Pemasukan Tunai Retail: <b style="color:#16a34a;">Rp <?php echo number_format($omzet_retail, 0, ',', '.'); ?></b>
                    <?php endif; ?>
                </p>
            </div>
            
            <div class="jenjang-selector">
                <?php 
                foreach($allowed_jenjang as $j) {
                    $active = ($jenjang_aktif == $j) ? 'active' : '';
                    echo "<a href='../config/helper.php?set_jenjang=$j' class='jenjang-btn $active'>$j</a>";
                }
                ?>
            </div>
        </div>

        <!-- ALERT STRIP: NOTIFIKASI PRIORITAS REAL-TIME -->
        <?php if ($cnt_po > 0 || $cnt_ready > 0 || $po_vendor_aktif > 0 || $setoran_pending > 0 || $unread_msg > 0): ?>
        <div class="alert-strip">
            <?php if ($cnt_po > 0): ?>
                <a href="riwayat_transaksi.php?jenjang=<?php echo $jenjang_aktif; ?>" class="alert-pill pill-danger">
                    <i class="ph-fill ph-warning-circle" style="font-size:18px;"></i>
                    <span><b><?php echo $cnt_po; ?> Pesanan</b> masih berstatus PO (menunggu stok)</span>
                </a>
            <?php endif; ?>

            <?php if ($cnt_ready > 0): ?>
                <a href="<?php echo ($role == 'admin') ? 'validasi_ambil.php' : 'riwayat_transaksi.php'; ?>" class="alert-pill pill-success">
                    <i class="ph-fill ph-package" style="font-size:18px;"></i>
                    <span><b><?php echo $cnt_ready; ?> Pesanan READY</b> siap diserahkan ke siswa</span>
                </a>
            <?php endif; ?>

            <?php if ($po_vendor_aktif > 0 && $role == 'admin'): ?>
                <a href="po_vendor.php" class="alert-pill pill-warning">
                    <i class="ph-fill ph-truck" style="font-size:18px;"></i>
                    <span><b><?php echo $po_vendor_aktif; ?> PO Vendor</b> sedang berjalan (Draft/Parsial)</span>
                </a>
            <?php endif; ?>

            <?php if ($setoran_pending > 0): ?>
                <a href="setoran_keuangan.php" class="alert-pill pill-info">
                    <i class="ph-fill ph-hand-coins" style="font-size:18px;"></i>
                    <span><b><?php echo $setoran_pending; ?> Setoran Kas</b> menunggu validasi</span>
                </a>
            <?php endif; ?>

            <?php if ($unread_msg > 0): ?>
                <a href="log_aktivitas.php" class="alert-pill pill-info">
                    <i class="ph-fill ph-bell-ringing" style="font-size:18px;"></i>
                    <span><b><?php echo $unread_msg; ?> Aktivitas Baru</b> belum dibaca</span>
                </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- STATS GRID -->
        <div class="stats-grid">
            <div class="stat-card card-blue">
                <div class="stat-header">
                    <div class="stat-icon"><i class="ph-fill ph-package"></i></div>
                    <span class="badge bg-blue">GUDANG</span>
                </div>
                <div class="stat-value"><?php echo number_format($total_stok); ?></div>
                <div class="stat-label">Total Unit Tersedia</div>
                <div class="stat-sub">Fisik seragam di rak</div>
            </div>

            <div class="stat-card card-red">
                <div class="stat-header">
                    <div class="stat-icon"><i class="ph-fill ph-warning-octagon"></i></div>
                    <span class="badge bg-red">DEFISIT</span>
                </div>
                <div class="stat-value"><?php echo number_format($defisit); ?></div>
                <div class="stat-label">Kekurangan Stok</div>
                <div class="stat-sub">Perlu pengadaan PO vendor</div>
            </div>

            <div class="stat-card card-orange">
                <div class="stat-header">
                    <div class="stat-icon"><i class="ph-fill ph-clock-counter-clockwise"></i></div>
                    <span class="badge bg-yellow">PENDING</span>
                </div>
                <div class="stat-value"><?php echo $jml_pending; ?></div>
                <div class="stat-label">Antrean Belum Diserahkan</div>
                <div class="stat-sub"><?php echo $cnt_po; ?> PO &bull; <?php echo $cnt_ready; ?> Ready</div>
            </div>

            <div class="stat-card card-green">
                <div class="stat-header">
                    <div class="stat-icon" style="background:#dcfce7; color:#15803d;"><i class="ph-fill ph-check-circle"></i></div>
                    <span class="badge bg-green">SUCCESS</span>
                </div>
                <div class="stat-value"><?php echo $jml_diserahkan; ?></div>
                <div class="stat-label">Barang Sudah Diserahkan</div>
                <div class="stat-sub">Transaksi tuntas diambil</div>
            </div>
        </div>

        <!-- GRAFIK PROFESIONAL (CHART.JS) -->
        <div class="charts-grid">
            <div class="panel-card">
                <div class="panel-head">
                    <h4 class="panel-title"><i class="ph-fill ph-chart-bar" style="color:var(--primary);"></i> <?php echo $chart_title; ?></h4>
                    <a href="laporan_matriks.php" style="font-size:12px; color:var(--primary); text-decoration:none; font-weight:600;">Lihat Matriks &rarr;</a>
                </div>
                <div class="chart-box">
                    <canvas id="stockBarChart"></canvas>
                </div>
            </div>

            <div class="panel-card">
                <div class="panel-head">
                    <h4 class="panel-title"><i class="ph-fill ph-chart-donut" style="color:#10b981;"></i> Proporsi Status Pesanan</h4>
                    <span style="font-size:11px; color:#64748b; font-weight:600;">Unit: <?php echo $jenjang_aktif; ?></span>
                </div>
                <div class="chart-box">
                    <canvas id="orderStatusChart"></canvas>
                </div>
            </div>
        </div>

        <!-- PANEL MONITORING: PESANAN PO/READY & LOG AKTIVITAS TERBARU -->
        <div class="monitor-grid">
            <!-- Panel Kiri: Pesanan Masih PO & Ready -->
            <div class="panel-card">
                <div class="panel-head">
                    <h4 class="panel-title"><i class="ph-fill ph-bell-simple-ringing" style="color:#f59e0b;"></i> Antrean Pesanan (PO & Ready)</h4>
                    <a href="riwayat_transaksi.php" style="font-size:12px; color:var(--primary); text-decoration:none; font-weight:600;">Semua Log &rarr;</a>
                </div>
                <?php if (mysqli_num_rows($q_list_antrean) == 0): ?>
                    <div style="text-align:center; padding:35px 10px; color:#94a3b8; font-size:13px;">
                        <i class="ph ph-check-circle" style="font-size:32px; display:block; margin-bottom:6px; opacity:0.4;"></i>
                        Tidak ada antrean pesanan PO ataupun Ready saat ini.
                    </div>
                <?php else: ?>
                    <?php while ($ant = mysqli_fetch_assoc($q_list_antrean)): ?>
                        <div class="list-item">
                            <div>
                                <div class="item-main">#ORD-<?php echo $ant['id_order']; ?> &bull; <?php echo htmlspecialchars(strtoupper($ant['nama_siswa'])); ?></div>
                                <div class="item-meta"><?php echo htmlspecialchars($ant['jenjang_siswa']); ?> (<?php echo htmlspecialchars($ant['kelas_calon']); ?>) &bull; Diukur <?php echo date('d M Y', strtotime($ant['tgl_ukur'])); ?></div>
                            </div>
                            <div style="display:flex; align-items:center; gap:8px;">
                                <span class="mini-badge <?php echo ($ant['status_order'] == 'ready') ? 'mb-ready' : 'mb-po'; ?>">
                                    <?php echo strtoupper($ant['status_order']); ?>
                                </span>
                                <?php if ($role == 'admin' && $ant['status_order'] == 'ready'): ?>
                                    <a href="validasi_ambil.php?scan_kode=<?php echo $ant['id_order']; ?>" title="Serahkan Barang" style="color:#15803d; font-size:18px;"><i class="ph-bold ph-arrow-square-out"></i></a>
                                <?php elseif ($role == 'admin' && $ant['status_order'] == 'po'): ?>
                                    <a href="po_vendor.php" title="Cek PO Vendor" style="color:#b91c1c; font-size:18px;"><i class="ph-bold ph-truck"></i></a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php endif; ?>
            </div>

            <!-- Panel Kanan: Notifikasi Perubahan Stok, Harga & Aktivitas Admin -->
            <div class="panel-card">
                <div class="panel-head">
                    <h4 class="panel-title"><i class="ph-fill ph-activity" style="color:var(--primary);"></i> Notifikasi & Aktivitas Terbaru</h4>
                    <a href="log_aktivitas.php" style="font-size:12px; color:var(--primary); text-decoration:none; font-weight:600;">Selengkapnya &rarr;</a>
                </div>
                <?php if (mysqli_num_rows($q_recent_logs) == 0): ?>
                    <div style="text-align:center; padding:35px 10px; color:#94a3b8; font-size:13px;">
                        <i class="ph ph-bell-slash" style="font-size:32px; display:block; margin-bottom:6px; opacity:0.4;"></i>
                        Belum ada notifikasi aktivitas sistem terbaru.
                    </div>
                <?php else: ?>
                    <?php while ($lg = mysqli_fetch_assoc($q_recent_logs)): ?>
                        <div class="activity-row">
                            <span class="<?php echo ($lg['is_read'] == 0) ? 'dot-unread' : 'dot-read'; ?>"></span>
                            <div>
                                <div style="font-size:13px; color:#1e293b; line-height:1.4;"><?php echo htmlspecialchars($lg['pesan']); ?></div>
                                <div style="font-size:11px; color:#94a3b8; margin-top:3px;"><?php echo date('d M Y, H:i', strtotime($lg['tgl_kirim'])); ?> WIB</div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- QUICK ACTION SECTION -->
        <div class="section-title">
            <i class="ph-fill ph-lightning"></i> Alat Kerja Operasional
        </div>
        
        <div class="quick-menu-clean">
            <?php if($role == 'admin'): ?>
                <a href="input_ukur.php" class="quick-card">
                    <div class="quick-icon"><i class="ph-fill ph-measuring-tape"></i></div>
                    <div class="quick-title">Pengukuran</div>
                    <p class="quick-desc">Input data ukuran siswa</p>
                </a>
                <a href="validasi_ambil.php" class="quick-card">
                    <div class="quick-icon"><i class="ph-fill ph-qr-code"></i></div>
                    <div class="quick-title">Penyerahan</div>
                    <p class="quick-desc">Validasi serah terima fisik</p>
                </a>
                <a href="tukar_barang.php" class="quick-card">
                    <div class="quick-icon"><i class="ph-fill ph-arrows-left-right"></i></div>
                    <div class="quick-title">Tukar Ukuran</div>
                    <p class="quick-desc">Proses ganti size/retur</p>
                </a>
                <a href="po_vendor.php" class="quick-card">
                    <div class="quick-icon"><i class="ph-fill ph-truck"></i></div>
                    <div class="quick-title">PO Vendor</div>
                    <p class="quick-desc">Pantau kedatangan stok</p>
                </a>
            <?php endif; ?>

            <?php if($role == 'manager'): ?>
                <a href="laporan_keuangan.php" class="quick-card">
                    <div class="quick-icon" style="background:#dcfce7; color:#16a34a;"><i class="ph-fill ph-chart-line-up"></i></div>
                    <div class="quick-title">Rekap Penjualan</div>
                    <p class="quick-desc">Pantau pemasukan tunai</p>
                </a>
                <a href="laporan_audit.php" class="quick-card">
                    <div class="quick-icon" style="background:#fff7ed; color:#ea580c;"><i class="ph-fill ph-clipboard-text"></i></div>
                    <div class="quick-title">Audit Mutasi</div>
                    <p class="quick-desc">Cek stok masuk & keluar</p>
                </a>
            <?php endif; ?>

            <a href="laporan_matriks.php" class="quick-card">
                <div class="quick-icon"><i class="ph-fill ph-grid-nine"></i></div>
                <div class="quick-title">Matriks Stok</div>
                <p class="quick-desc">Detail stok model Excel</p>
            </a>

            <a href="log_aktivitas.php" class="quick-card">
                <div class="quick-icon" style="background:#fef2f2; color:#e11d48;"><i class="ph-fill ph-bell-ringing"></i></div>
                <div class="quick-title">Log Aktivitas</div>
                <p class="quick-desc">Pantau notifikasi & perubahan</p>
            </a>
        </div>

    </div>

    <script>
    if (typeof Chart !== 'undefined') {
        // 1. Bar Chart: Stok Fisik vs Booking
        const ctxBar = document.getElementById('stockBarChart').getContext('2d');
        new Chart(ctxBar, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($chart_labels); ?>,
                datasets: [
                    {
                        label: 'Stok Fisik (Gudang)',
                        data: <?php echo json_encode($chart_stok); ?>,
                        backgroundColor: 'rgba(79, 70, 229, 0.85)',
                        borderRadius: 6,
                        barPercentage: 0.6
                    },
                    {
                        label: 'Kebutuhan Siswa (Booking)',
                        data: <?php echo json_encode($chart_book); ?>,
                        backgroundColor: 'rgba(245, 158, 11, 0.85)',
                        borderRadius: 6,
                        barPercentage: 0.6
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } }
                },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' } },
                    x: { grid: { display: false } }
                }
            }
        });

        // 2. Doughnut Chart: Proporsi Status Pesanan
        const poCnt      = <?php echo $cnt_po; ?>;
        const readyCnt   = <?php echo $cnt_ready; ?>;
        const diambilCnt = <?php echo $jml_diserahkan; ?>;
        const batalCnt   = <?php echo $cnt_batal; ?>;
        const totalAll   = poCnt + readyCnt + diambilCnt + batalCnt;

        const ctxPie = document.getElementById('orderStatusChart').getContext('2d');
        new Chart(ctxPie, {
            type: 'doughnut',
            data: {
                labels: totalAll > 0 ? ['PO (Menunggu)', 'Ready (Siap Ambil)', 'Diambil (Selesai)', 'Batal'] : ['Belum Ada Pesanan'],
                datasets: [{
                    data: totalAll > 0 ? [poCnt, readyCnt, diambilCnt, batalCnt] : [1],
                    backgroundColor: totalAll > 0 ? ['#ef4444', '#10b981', '#3b82f6', '#94a3b8'] : ['#e2e8f0'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '65%',
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } },
                    tooltip: { enabled: totalAll > 0 }
                }
            }
        });
    }
    </script>

</body>
</html>