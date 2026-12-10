<?php
include '../config/koneksi.php';
include '../config/helper.php';

// Proteksi Admin
if ($_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit;
}

// 1. AMBIL SALDO KAS KEDAI SAAT INI
$q_kas = mysqli_query($conn, "SELECT saldo_saat_ini FROM kas_kedai WHERE id_kas = 1");
$d_kas = mysqli_fetch_assoc($q_kas);
$saldo_sekarang = $d_kas['saldo_saat_ini'] ?? 0;

// 2. PROSES INPUT SETORAN
if (isset($_POST['proses_setor'])) {
    $jumlah_setor = $_POST['jumlah_setor'];
    $keterangan   = mysqli_real_escape_string($conn, $_POST['keterangan']);
    
    if ($jumlah_setor > $saldo_sekarang) {
        echo "<script>alert('Gagal! Jumlah setoran melebihi saldo kas.'); window.history.back();</script>";
        exit;
    }

    $file_name = $_FILES['bukti_file']['name'];
    $tmp_name  = $_FILES['bukti_file']['tmp_name'];
    $dir       = "../uploads/setoran/";
    if (!is_dir($dir)) { mkdir($dir, 0777, true); }

    $ext = pathinfo($file_name, PATHINFO_EXTENSION);
    $new_name = "STR_" . time() . "." . $ext;

    if (move_uploaded_file($tmp_name, $dir . $new_name)) {
        mysqli_begin_transaction($conn);
        try {
            mysqli_query($conn, "INSERT INTO setoran_keuangan (jumlah_setoran, file_bukti, status, penerima) 
                                 VALUES ('$jumlah_setor', '$new_name', 'pending', '$keterangan')");
            mysqli_query($conn, "UPDATE kas_kedai SET saldo_saat_ini = saldo_saat_ini - $jumlah_setor WHERE id_kas = 1");
            mysqli_commit($conn);
            echo "<script>alert('Setoran berhasil dilaporkan!'); window.location='setor_keuangan.php';</script>";
        } catch (Exception $e) {
            mysqli_rollback($conn);
            echo "<script>alert('Gagal memproses data.');</script>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Setor Keuangan - Nusa Putera</title>
    <link rel="stylesheet" href="../assets/style.css?v=<?php echo time(); ?>">
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
</head>
<body>

    <?php include 'components/sidebar.php'; ?>

    <div class="main-content">
        <div class="header-area">
            <div>
                <h2>Setor Keuangan</h2>
                <p>Manajemen pemindahan kas kedai ke pihak Manajer/Yayasan.</p>
            </div>
        </div>

        <div style="display:grid; grid-template-columns: 350px 1fr; gap:30px; align-items: start;">
            
            <!-- KOLOM KIRI: STATUS KAS -->
            <div style="display: flex; flex-direction: column; gap: 25px;">
                <!-- KARTU SALDO UTAMA -->
                <div class="card" style="background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%); color: white; border:none; position:relative; overflow:hidden; padding: 40px 30px;">
                    <i class="ph-fill ph-bank" style="position:absolute; right:-20px; bottom:-20px; font-size:150px; opacity:0.15;"></i>
                    <div style="position:relative; z-index: 2;">
                        <small style="opacity:0.8; font-weight:700; text-transform:uppercase; letter-spacing:1px;">Kas di Tangan (Kedai)</small>
                        <h1 style="margin:15px 0; font-size:38px; letter-spacing:-1px;">Rp <?php echo number_format($saldo_sekarang); ?></h1>
                        <div style="display:flex; align-items:center; gap:8px; background: rgba(255,255,255,0.2); padding: 8px 15px; border-radius:12px; width: fit-content;">
                            <i class="ph-bold ph-info"></i>
                            <span style="font-size:11px; font-weight:600;">Siap untuk disetorkan</span>
                        </div>
                    </div>
                </div>

                <!-- KARTU INSTRUKSI -->
                <div class="card" style="padding: 25px;">
                    <h4 style="margin-top:0; font-size:14px;"><i class="ph-bold ph-info"></i> Langkah Setoran:</h4>
                    <ul style="padding-left:18px; font-size:12px; color:var(--text-muted); line-height:1.8;">
                        <li>Hitung uang fisik di laci kasir.</li>
                        <li>Serahkan uang ke Bendahara/Manager.</li>
                        <li>Ambil foto bukti terima atau kwitansi.</li>
                        <li>Isi form di samping untuk update sistem.</li>
                    </ul>
                </div>
            </div>

            <!-- KOLOM KANAN: FORM & LOG -->
            <div style="display: flex; flex-direction: column; gap: 25px;">
                
                <!-- FORM INPUT -->
                <div class="card">
                    <h4 style="margin-top:0; color:var(--primary); margin-bottom:20px;"><i class="ph-bold ph-paper-plane-tilt"></i> Buat Laporan Setoran Baru</h4>
                    <form method="POST" enctype="multipart/form-data">
                        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:20px;">
                            <div>
                                <label style="font-size:11px; font-weight:800; color:var(--text-muted);">NOMINAL SETOR (RP)</label>
                                <input type="number" name="jumlah_setor" max="<?php echo $saldo_sekarang; ?>" placeholder="0" required style="font-size:18px; font-weight:700; color:var(--primary);">
                            </div>
                            <div>
                                <label style="font-size:11px; font-weight:800; color:var(--text-muted);">UNGGAH BUKTI FISIK</label>
                                <input type="file" name="bukti_file" accept="image/*" required style="padding:10px; background:white; border: 1px dashed #cbd5e1;">
                            </div>
                        </div>
                        
                        <label style="font-size:11px; font-weight:800; color:var(--text-muted);">CATATAN / PENERIMA DANA</label>
                        <input type="text" name="keterangan" placeholder="Contoh: Diserahkan ke Pak Manager via Transfer" required>

                        <button type="submit" name="proses_setor" class="btn btn-primary" style="width:100%; justify-content:center; padding:18px; font-size:14px; border-radius:15px;">
                            <i class="ph-bold ph-check-circle"></i> KONFIRMASI & POTONG SALDO KAS
                        </button>
                    </form>
                </div>

                <!-- TABEL LOG TERAKHIR -->
                <div class="card" style="padding: 0; overflow:hidden;">
                    <div style="padding:20px 25px; border-bottom:1px solid #f1f5f9; display:flex; justify-content:space-between; align-items:center;">
                        <h4 style="margin:0;">📋 Riwayat Setoran Terakhir</h4>
                    </div>
                    <table style="width:100%; border-spacing:0;">
                        <thead>
                            <tr style="background:#f8fafc;">
                                <th style="padding-left:25px;">Waktu</th>
                                <th>Nominal</th>
                                <th>Penerima</th>
                                <th style="text-align:center; padding-right:25px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $q_list = mysqli_query($conn, "SELECT * FROM setoran_keuangan ORDER BY tgl_setor DESC LIMIT 5");
                            if(mysqli_num_rows($q_list) == 0) {
                                echo "<tr><td colspan='4' align='center' style='padding:40px; color:#94a3b8;'>Belum ada riwayat setoran.</td></tr>";
                            }
                            while($row = mysqli_fetch_assoc($q_list)):
                            ?>
                            <tr style="border-bottom: 1px solid #f1f5f9;">
                                <td style="padding-left:25px;">
                                    <div style="font-weight:600;"><?php echo date('d M Y', strtotime($row['tgl_setor'])); ?></div>
                                    <small style="color:var(--text-muted);"><?php echo date('H:i', strtotime($row['tgl_setor'])); ?> WIB</small>
                                </td>
                                <td><b style="color: #059669;">Rp <?php echo number_format($row['jumlah_setoran']); ?></b></td>
                                <td><span style="font-size:12px;"><?php echo $row['penerima']; ?></span></td>
                                <td align="center" style="padding-right:25px;">
                                    <a href="../uploads/setoran/<?php echo $row['file_bukti']; ?>" target="_blank" class="btn btn-outline" style="padding:6px 12px; font-size:11px; border-radius:50px;">
                                        <i class="ph ph-image"></i> Bukti
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>

            </div>
        </div>
    </div>

</body>
</html>