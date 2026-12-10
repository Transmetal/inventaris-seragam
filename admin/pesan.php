<?php
include '../config/koneksi.php';
include '../config/helper.php';

// Proteksi agar variabel tidak undefined jika session belum siap
$my_id   = $_SESSION['id_user'] ?? 0;
$my_role = $_SESSION['role'] ?? 'admin';
$target_role = ($my_role == 'admin') ? 'manager' : 'admin';

// 1. PROSES KIRIM PESAN
if (isset($_POST['kirim_pesan'])) {
    $msg = mysqli_real_escape_string($conn, $_POST['isi_pesan']);
    if (!empty($msg) && $my_id != 0) {
        mysqli_query($conn, "INSERT INTO internal_messages (sender_id, receiver_role, pesan) VALUES ('$my_id', '$target_role', '$msg')");
        header("Location: pesan.php");
        exit;
    }
}

// 2. TANDAI SUDAH BACA SAAT BUKA HALAMAN
mysqli_query($conn, "UPDATE internal_messages SET is_read = 1 WHERE receiver_role = '$my_role'");

// 3. AMBIL SEMUA PESAN
$q_msg = mysqli_query($conn, "
    SELECT m.*, u.nama_lengkap, u.role as sender_role 
    FROM internal_messages m 
    JOIN users u ON m.sender_id = u.id_user 
    ORDER BY m.tgl_kirim ASC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pesan Internal - Nusa Putera</title>
    <link rel="stylesheet" href="../assets/style.css?v=<?php echo time(); ?>">
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <style>
        .chat-container { height: 400px; overflow-y: auto; padding: 20px; background: #f8fafc; border-radius: 15px; border: 1px solid #e2e8f0; margin-bottom: 20px; display: flex; flex-direction: column; gap: 15px; }
        .bubble { max-width: 75%; padding: 12px 18px; border-radius: 18px; font-size: 13px; position: relative; line-height: 1.5; font-family: sans-serif; }
        .bubble.me { align-self: flex-end; background: #4f46e5; color: white; border-bottom-right-radius: 2px; }
        .bubble.them { align-self: flex-start; background: white; color: #1e293b; border-bottom-left-radius: 2px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); border: 1px solid #e2e8f0; }
        .chat-meta { font-size: 9px; margin-top: 5px; opacity: 0.7; display: block; text-align: right; }
        .sender-name { font-size: 10px; font-weight: 800; margin-bottom: 4px; display: block; text-transform: uppercase; color: #6366f1; }
        .bubble.me .sender-name { color: #c7d2fe; }
    </style>
</head>
<body>

    <?php include 'components/sidebar.php'; ?>

    <div class="main-content">
        <div class="header-area">
            <div>
                <h2>💬 Pesan Internal</h2>
                <p>Saluran komunikasi antara <b>Kedai</b> dan <b>Manager</b>.</p>
            </div>
        </div>

        <div class="card" style="max-width: 700px; margin: 0 auto;">
            <!-- BOX CHAT -->
            <div class="chat-container" id="chatBox">
                <?php if(mysqli_num_rows($q_msg) == 0): ?>
                    <div style="text-align:center; color:#94a3b8; margin-top:150px;">
                        <i class="ph ph-chat-circle-dots" style="font-size:48px; opacity:0.2;"></i>
                        <p>Belum ada percakapan internal.</p>
                    </div>
                <?php endif; ?>

                <?php while($m = mysqli_fetch_assoc($q_msg)): 
                    $is_me = ($m['sender_id'] == $my_id);
                    $class = $is_me ? 'me' : 'them';
                ?>
                    <div class="bubble <?php echo $class; ?>">
                        <span class="sender-name"><?php echo $is_me ? 'Anda' : $m['nama_lengkap']; ?></span>
                        
                        <?php echo nl2br(htmlspecialchars($m['pesan'])); ?>
                        
                        <span class="chat-meta">
                            <?php echo date('H:i', strtotime($m['tgl_kirim'])); ?> 
                            <?php if($is_me) echo ($m['is_read'] ? ' • Dibaca' : ' • Terkirim'); ?>
                        </span>
                    </div>
                <?php endwhile; ?>
            </div>

            <!-- INPUT CHAT -->
            <?php if($my_id != 0): ?>
            <form method="POST" style="display:flex; gap:10px;">
                <textarea name="isi_pesan" placeholder="Tulis pesan koordinasi..." style="margin:0; height:50px; flex:1; resize:none; border-radius:15px; padding:12px;" required></textarea>
                <button type="submit" name="kirim_pesan" class="btn btn-primary" style="height:50px; width:60px; padding:0; border-radius:15px; justify-content:center;">
                    <i class="ph-fill ph-paper-plane-tilt" style="font-size:22px;"></i>
                </button>
            </form>
            <?php else: ?>
                <p style="color:red; font-size:12px; text-align:center;">Error: ID User tidak ditemukan. Silakan relogin.</p>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Otomatis scroll ke bawah agar pesan terbaru kelihatan
        const chatBox = document.getElementById('chatBox');
        chatBox.scrollTop = chatBox.scrollHeight;
    </script>
</body>
</html>