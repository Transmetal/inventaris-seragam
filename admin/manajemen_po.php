<?php
include '../config/koneksi.php';
include '../config/helper.php';

// Proteksi: Hanya Admin & Manager yang bisa akses
if ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'manager') {
    echo "<script>alert('Akses Ditolak!'); window.location='index.php';</script>";
    exit;
}

// PROSES TAMBAH BATCH PO (Hanya Admin)
if (isset($_POST['buat_batch']) && $_SESSION['role'] == 'admin') {
    $nama_batch = mysqli_real_escape_string($conn, $_POST['nama_batch']);
    $jenjang = $_POST['jenjang'];
    $keterangan = mysqli_real_escape_string($conn, $_POST['keterangan']);
    
    // Logika Upload File Kontrak
    $file_kontrak = "";
    if (!empty($_FILES['kontrak']['name'])) {
        $file_name = time() . "_" . $_FILES['kontrak']['name'];
        $tmp_name  = $_FILES['kontrak']['tmp_name'];
        $path      = "../uploads/kontrak/";
        
        // Buat folder jika belum ada
        if (!is_dir($path)) {
            mkdir($path, 0777, true);
        }
        
        if (move_uploaded_file($tmp_name, $path . $file_name)) {
            $file_kontrak = $file_name;
        }
    }

    $q = "INSERT INTO production_batches (nama_batch, jenjang, file_kontrak, status, keterangan) 
          VALUES ('$nama_batch', '$jenjang', '$file_kontrak', 'proses', '$keterangan')";
    
    if (mysqli_query($conn, $q)) {
        echo "<script>alert('Batch PO Berhasil Dibuat!'); window.location='manajemen_po.php';</script>";
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>PO Produksi - Koperasi</title>
    <link rel="stylesheet" href="../assets/style.css">
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
</head>
<body>
    <?php include 'components/sidebar.php'; ?>
    <!-- MAIN CONTENT -->
    <div class="main-content">
        <div class="header-area">
            <div>
                <h2>Manajemen PO Produksi</h2>
                <p>Pantau gelombang produksi seragam dengan vendor/penjahit.</p>
            </div>
        </div>

        <!-- FORM BUAT BATCH (Hanya Admin) -->
        <?php if($_SESSION['role'] == 'admin'): ?>
        <div class="card">
            <h4 style="margin-top:0; color:var(--primary);"><i class="ph-bold ph-plus-circle"></i> Buat Gelombang Produksi Baru</h4>
            <form method="POST" enctype="multipart/form-data" style="display:grid; grid-template-columns: 2fr 1fr 1fr 1fr; gap:15px; align-items:end;">
                <div>
                    <label style="font-size:11px; font-weight:700;">NAMA BATCH / PO</label>
                    <input type="text" name="nama_batch" placeholder="Cth: Produksi Gelombang 1 TK" required style="margin:0;">
                </div>
                <div>
                    <label style="font-size:11px; font-weight:700;">JENJANG</label>
                    <select name="jenjang" required style="margin:0;">
                        <option value="TK">TK</option>
                        <option value="SD">SD</option>
                        <option value="SMP">SMP</option>
                        <option value="SMA">SMA</option>
                        <option value="SMK">SMK</option>
                    </select>
                </div>
                <div>
                    <label style="font-size:11px; font-weight:700;">FILE KONTRAK (PDF/IMG)</label>
                    <input type="file" name="kontrak" style="margin:0; padding:10px; background:white;">
                </div>
                <button type="submit" name="buat_batch" class="btn btn-primary" style="height:48px; justify-content:center;">
                    <i class="ph-bold ph-paper-plane-tilt"></i> Buat PO
                </button>
                <div style="grid-column: span 4; margin-top:10px;">
                    <label style="font-size:11px; font-weight:700;">KETERANGAN TAMBAHAN</label>
                    <textarea name="keterangan" rows="1" placeholder="Cth: Estimasi selesai 2 minggu" style="margin:0;"></textarea>
                </div>
            </form>
        </div>
        <?php endif; ?>

        <!-- TABEL DAFTAR BATCH -->
        <div class="card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
                <h3 style="margin:0;">📋 Daftar Antrean Produksi</h3>
            </div>
            
            <table style="width:100%;">
                <thead>
                    <tr>
                        <th>Info Batch</th>
                        <th style="text-align:center;">Jenjang</th>
                        <th style="text-align:center;">Dokumen</th>
                        <th style="text-align:center;">Status</th>
                        <th style="text-align:center;">Jumlah Siswa</th>
                        <th style="text-align:center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $q = mysqli_query($conn, "SELECT * FROM production_batches ORDER BY id_produksi DESC");
                    if (mysqli_num_rows($q) == 0) {
                        echo "<tr><td colspan='6' style='text-align:center; padding:30px; color:var(--text-muted);'>Belum ada data PO produksi.</td></tr>";
                    }
                    while($row = mysqli_fetch_assoc($q)):
                        $id_p = $row['id_produksi'];
                        
                        // Hitung Siswa yang sudah masuk batch ini
                        $cek_jml = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as tot FROM orders WHERE id_produksi='$id_p'"));
                        $jml = $cek_jml['tot'];

                        // Badge Status
                        $st = $row['status'];
                        $badge_col = ($st == 'proses') ? 'bg-blue' : 'bg-green';
                    ?>
                    <tr>
                        <td>
                            <strong><?php echo $row['nama_batch']; ?></strong><br>
                            <small style="color:var(--text-muted);"><?php echo date('d M Y', strtotime($row['tgl_buat'])); ?></small>
                        </td>
                        <td style="text-align:center;">
                            <span class="badge" style="background:#f1f5f9; color:var(--text-main);"><?php echo $row['jenjang']; ?></span>
                        </td>
                        <td style="text-align:center;">
                            <?php if($row['file_kontrak']): ?>
                                <a href="../uploads/kontrak/<?php echo $row['file_kontrak']; ?>" target="_blank" class="btn btn-outline" style="padding:6px 12px; font-size:11px;">
                                    <i class="ph ph-file-text"></i> Kontrak
                                </a>
                            <?php else: echo "-"; endif; ?>
                        </td>
                        <td style="text-align:center;">
                            <span class="badge <?php echo $badge_col; ?>"><?php echo strtoupper($st); ?></span>
                        </td>
                        <td style="text-align:center;">
                            <b><?php echo $jml; ?></b> Siswa
                        </td>
                        <td style="text-align:center;">
                            <a href="detail_po.php?id=<?php echo $id_p; ?>" class="btn btn-primary" style="padding:8px 15px; font-size:12px;">
                                <i class="ph ph-magnifying-glass"></i> Kelola Siswa
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

    </div>
</body>
</html>