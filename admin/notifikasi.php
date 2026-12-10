<?php
include '../config/koneksi.php';
include '../config/helper.php';

$role = $_SESSION['role'];

// Tandai semua sudah dibaca jika halaman ini dibuka
mysqli_query($conn, "UPDATE internal_messages SET is_read = 1 WHERE receiver_role = '$role'");

$q_msg = mysqli_query($conn, "SELECT * FROM internal_messages WHERE receiver_role = '$role' ORDER BY tgl_kirim DESC LIMIT 50");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Notifikasi Sistem</title>
    <link rel="stylesheet" href="../assets/style.css?v=<?php echo time(); ?>">
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <style>
        .msg-card { background: #fff; padding: 20px; border-radius: 12px; border: 1px solid #e2e8f0; margin-bottom: 15px; border-left: 4px solid var(--primary); display: flex; gap: 15px; align-items: flex-start; }
        .msg-icon { background: #eff6ff; color: var(--primary); padding: 15px; border-radius: 50%; font-size: 24px; }
    </style>
</head>
<body>
    <?php include 'components/sidebar.php'; ?>
    <div class="main-content">
        <div class="header-area" style="margin-bottom: 30px;">
            <h2>🔔 Pusat Notifikasi</h2>
            <p>Pemberitahuan aktivitas sistem, perubahan harga, dan setoran.</p>
        </div>

        <?php 
        if(mysqli_num_rows($q_msg) == 0) echo "<div class='card' style='text-align:center; padding:50px; color:#94a3b8;'>Belum ada notifikasi sistem.</div>";
        while($msg = mysqli_fetch_assoc($q_msg)): 
        ?>
        <div class="msg-card">
            <div class="msg-icon"><i class="ph-fill ph-info"></i></div>
            <div>
                <strong style="display:block; margin-bottom:5px; font-size:15px;">Sistem Update</strong>
                <div style="color: #475569; font-size: 14px; line-height: 1.5;"><?php echo $msg['pesan']; ?></div>
                <small style="color: #94a3b8; margin-top: 10px; display: block;"><i class="ph ph-clock"></i> <?php echo date('d M Y, H:i', strtotime($msg['tgl_kirim'])); ?></small>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
</body>
</html>