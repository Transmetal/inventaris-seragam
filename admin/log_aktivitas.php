<?php
include '../config/koneksi.php';
include '../config/helper.php';

if ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'manager') {
    header("Location: index.php"); exit;
}

// Tandai semua log sudah dibaca jika manager yang buka
if ($_SESSION['role'] == 'manager') {
    mysqli_query($conn, "UPDATE internal_messages SET is_read = 1 WHERE receiver_role = 'manager'");
}

// Ambil data log aktivitas
$q_log = mysqli_query($conn, "SELECT * FROM internal_messages WHERE receiver_role = 'manager' ORDER BY tgl_kirim DESC LIMIT 100");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Log Aktivitas Admin - Kedai Nusaputera</title>
    <link rel="stylesheet" href="../assets/style.css?v=<?php echo time(); ?>">
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <style>
        .main-content { padding: 30px 40px; background: #f8fafc; }
        .timeline-card {
            background: #fff; padding: 20px 25px; border-radius: 12px;
            border: 1px solid #e2e8f0; border-left: 4px solid var(--primary);
            margin-bottom: 15px; display: flex; align-items: flex-start; gap: 15px;
            transition: 0.2s;
        }
        .timeline-card:hover { transform: translateX(5px); box-shadow: 0 4px 10px rgba(0,0,0,0.05); }
        .time-badge { font-size: 11px; font-weight: 800; color: #64748b; background: #f1f5f9; padding: 4px 10px; border-radius: 6px; white-space: nowrap; }
        .log-text { font-size: 14px; color: #1e293b; line-height: 1.5; margin-top: 5px; }
        .log-icon { font-size: 24px; color: var(--primary); background: #eff6ff; padding: 10px; border-radius: 50%; }
    </style>
</head>
<body>
    <?php include 'components/sidebar.php'; ?>

    <div class="main-content">
        <div class="header-area" style="margin-bottom: 30px;">
            <div>
                <h2 style="margin:0; letter-spacing: -1px;">👀 Log Aktivitas Admin</h2>
                <p style="margin:5px 0 0; color:#64748b; font-size: 13px;">Pemantauan sistem keamanan: Mencatat perilaku admin (Input pesanan, PO, perubahan harga, dll).</p>
            </div>
        </div>

        <div style="max-width: 800px;">
            <?php 
            if(mysqli_num_rows($q_log) == 0) {
                echo "<div class='card' style='text-align:center; padding:50px; color:#94a3b8;'>Belum ada aktivitas yang terekam.</div>";
            }
            while($row = mysqli_fetch_assoc($q_log)): 
            ?>
            <div class="timeline-card">
                <div class="log-icon">
                    <i class="ph-fill ph-info"></i>
                </div>
                <div style="flex: 1;">
                    <div class="time-badge"><?php echo date('d M Y - H:i:s', strtotime($row['tgl_kirim'])); ?> WIB</div>
                    <div class="log-text"><?php echo $row['pesan']; ?></div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
</body>
</html>