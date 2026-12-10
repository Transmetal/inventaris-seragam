<?php
include '../config/koneksi.php';
include '../config/helper.php';

// Proteksi: Hanya Manager
if ($_SESSION['role'] != 'manager') {
    header("Location: index.php");
    exit;
}

// LOGIC 1: PROSES PEMBAYARAN + UPLOAD
if (isset($_POST['simpan_bayar'])) {
    $id_order   = $_POST['id_order'];
    $nominal    = $_POST['nominal'];
    $keterangan = mysqli_real_escape_string($conn, $_POST['keterangan']);
    
    // Validasi Nominal
    if ($nominal <= 0) {
        echo "<script>alert('Nominal harus lebih dari 0'); window.history.back();</script>";
        exit;
    }

    // Validasi Upload
    $file_bukti = "";
    $upload_sukses = true;
    
    if (!empty($_FILES['bukti_transfer']['name'])) {
        $file_name = $_FILES['bukti_transfer']['name'];
        $file_size = $_FILES['bukti_transfer']['size'];
        $tmp_name  = $_FILES['bukti_transfer']['tmp_name'];
        $ext       = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        // Izin ekstensi
        $allowed = ['jpg', 'jpeg', 'png', 'pdf'];
        
        if (in_array($ext, $allowed)) {
            // Rename file agar unik (BUKTI_IDORDER_TIMESTAMP.ext)
            $new_name = "BUKTI_" . $id_order . "_" . time() . "." . $ext;
            $path     = "../uploads/pembayaran/" . $new_name;
            
            // Buat folder jika belum ada
            if (!is_dir("../uploads/pembayaran/")) {
                mkdir("../uploads/pembayaran/", 0777, true);
            }

            if (move_uploaded_file($tmp_name, $path)) {
                $file_bukti = $new_name;
            } else {
                $upload_sukses = false;
                echo "<script>alert('Gagal mengupload file.');</script>";
            }
        } else {
            $upload_sukses = false;
            echo "<script>alert('Format file harus JPG, PNG, atau PDF!');</script>";
        }
    } else {
        // Jika tidak upload, script tetap jalan (opsional, tergantung kebijakan)
    }

    if ($upload_sukses) {
        mysqli_begin_transaction($conn);
        try {
            // Update Pembayaran & Bukti (Jika ada)
            $sql_update = "UPDATE orders SET sudah_bayar = sudah_bayar + $nominal";
            if (!empty($file_bukti)) {
                $sql_update .= ", bukti_bayar = '$file_bukti'";
            }
            $sql_update .= " WHERE id_order = '$id_order'";
            
            mysqli_query($conn, $sql_update);
            mysqli_commit($conn);
            
            echo "<script>alert('Pembayaran Berhasil Disimpan!'); window.location='input_bayar.php?keyword=ORD-$id_order';</script>";
        } catch (Exception $e) {
            mysqli_rollback($conn);
            echo "<script>alert('Database Error: ".$e->getMessage()."');</script>";
        }
    }
}

// LOGIC 2: PENCARIAN DATA
$data = null;
$riwayat_item = null;
if (isset($_GET['keyword'])) {
    $key = mysqli_real_escape_string($conn, $_GET['keyword']);
    $id_clean = str_replace("ORD-", "", $key);
    
    $q = mysqli_query($conn, "SELECT * FROM orders WHERE id_order = '$id_clean' OR nama_siswa LIKE '%$key%' LIMIT 1");
    $data = mysqli_fetch_assoc($q);

    if ($data) {
        $id_found = $data['id_order'];
        // Ambil harga dari tabel prices
        $tahun_order = date('Y', strtotime($data['tgl_ukur'])) . "/" . (date('Y', strtotime($data['tgl_ukur'])) + 1);
        $riwayat_item = mysqli_query($conn, "
            SELECT p.nama_produk, v.ukuran, od.qty, pr.harga_jual 
            FROM order_details od
            JOIN variants v ON od.id_variant = v.id_variant
            JOIN products p ON v.id_produk = p.id_produk
            LEFT JOIN prices pr ON p.id_produk = pr.id_produk AND pr.tahun_ajaran = '$tahun_order'
            WHERE od.id_order = '$id_found'
        ");
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Input Pembayaran - Manager</title>
    <link rel="stylesheet" href="../assets/style.css?v=<?php echo time(); ?>">
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
</head>
<body>

    <?php include 'components/sidebar.php'; ?>

    <div class="main-content">
        <div class="header-area">
            <div>
                <h2>💵 Input Pembayaran Siswa</h2>
                <p>Otoritas Keuangan: Terima pembayaran & verifikasi bukti transfer.</p>
            </div>
        </div>

        <div style="display:grid; grid-template-columns: 1fr 2fr; gap:30px; align-items:start;">
            
            <!-- FORM PENCARIAN -->
            <div class="card">
                <h4 style="margin-top:0; color:var(--primary);">Cari Tagihan</h4>
                <form method="GET">
                    <label style="font-size:12px; font-weight:700;">NO NOTA / NAMA SISWA</label>
                    <div style="display:flex; gap:10px;">
                        <input type="text" name="keyword" placeholder="Cth: ORD-1" value="<?php echo $_GET['keyword'] ?? ''; ?>" style="margin:0;">
                        <button type="submit" class="btn btn-primary">CARI</button>
                    </div>
                </form>
                <div style="margin-top:20px; padding:15px; background:#f0f9ff; border-radius:10px; border:1px solid #bae6fd;">
                    <small style="color:#0369a1;">
                        <i class="ph-fill ph-info"></i> Masukkan Nomor Nota (ORD-X) agar pencarian lebih akurat.
                    </small>
                </div>
            </div>

            <!-- HASIL PENCARIAN -->
            <div>
                <?php if($data): 
                    $kurang = $data['total_biaya'] - $data['sudah_bayar'];
                    $lunas = ($kurang <= 0);
                ?>
                <div class="card" style="border-top: 5px solid <?php echo $lunas ? '#10b981' : '#f43f5e'; ?>;">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
                        <div>
                            <h3 style="margin:0;"><?php echo $data['nama_siswa']; ?></h3>
                            <span style="color:var(--text-muted); font-size:13px;">Kelas: <?php echo $data['kelas_calon']; ?></span>
                        </div>
                        <span class="badge <?php echo $lunas ? 'bg-green' : 'bg-red'; ?>" style="font-size:14px; padding:8px 15px;">
                            <?php echo $lunas ? 'LUNAS' : 'BELUM LUNAS'; ?>
                        </span>
                    </div>

                    <!-- RINCIAN TAGIHAN -->
                    <div style="display:grid; grid-template-columns: 1fr 1fr 1fr; gap:15px; text-align:center; margin-bottom:20px;">
                        <div style="background:#f8fafc; padding:10px; border-radius:10px;">
                            <small style="font-weight:700; color:#64748b;">TOTAL TAGIHAN</small><br>
                            <span style="font-size:18px; font-weight:700;">Rp <?php echo number_format($data['total_biaya']); ?></span>
                        </div>
                        <div style="background:#f0fdf4; padding:10px; border-radius:10px;">
                            <small style="font-weight:700; color:#166534;">SUDAH DIBAYAR</small><br>
                            <span style="font-size:18px; font-weight:700; color:#166534;">Rp <?php echo number_format($data['sudah_bayar']); ?></span>
                        </div>
                        <div style="background:#fef2f2; padding:10px; border-radius:10px;">
                            <small style="font-weight:700; color:#991b1b;">KEKURANGAN</small><br>
                            <span style="font-size:18px; font-weight:700; color:#991b1b;">Rp <?php echo number_format(max(0, $kurang)); ?></span>
                        </div>
                    </div>
                    
                    <!-- TABEL ITEM -->
                    <table style="width:100%; font-size:13px; margin-bottom:20px;">
                        <thead><tr style="background:#f1f5f9;"><th>Barang</th><th>Ukuran</th><th style="text-align:right;">Harga</th></tr></thead>
                        <tbody>
                            <?php while($item = mysqli_fetch_assoc($riwayat_item)): ?>
                            <tr>
                                <td style="padding:10px; border-bottom:1px solid #f1f5f9;"><?php echo $item['nama_produk']; ?></td>
                                <td style="padding:10px; border-bottom:1px solid #f1f5f9;"><b><?php echo $item['ukuran']; ?></b></td>
                                <td style="padding:10px; border-bottom:1px solid #f1f5f9; text-align:right;">Rp <?php echo number_format($item['harga_jual']); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>

                    <!-- BUKTI TRANSFER TERKINI -->
                    <?php if(!empty($data['bukti_bayar'])): ?>
                        <div style="margin-bottom:20px; padding:10px; border:1px dashed #4f46e5; background:#eef2ff; border-radius:10px; display:flex; justify-content:space-between; align-items:center;">
                            <div style="display:flex; align-items:center; gap:10px;">
                                <i class="ph-fill ph-file-pdf" style="font-size:24px; color:#4f46e5;"></i>
                                <span style="font-size:12px; color:#4338ca;"><b>Bukti Pembayaran Tersimpan</b><br>Klik tombol di kanan untuk melihat.</span>
                            </div>
                            <a href="../uploads/pembayaran/<?php echo $data['bukti_bayar']; ?>" target="_blank" class="btn btn-outline" style="font-size:11px; padding:5px 10px;">
                                Lihat Bukti
                            </a>
                        </div>
                    <?php endif; ?>

                    <!-- FORM BAYAR -->
                    <?php if(!$lunas): ?>
                    <div style="background:#f8fafc; padding:20px; border-radius:15px; border:1px dashed #cbd5e1;">
                        <h4 style="margin-top:0; margin-bottom:15px; color:var(--primary);"><i class="ph-bold ph-wallet"></i> Form Penerimaan Uang</h4>
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="id_order" value="<?php echo $data['id_order']; ?>">
                            
                            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:20px;">
                                <div>
                                    <label style="font-weight:700; font-size:11px;">NOMINAL (RP)</label>
                                    <input type="number" name="nominal" value="<?php echo $kurang; ?>" max="<?php echo $kurang; ?>" required style="margin:0; font-size:18px; font-weight:bold; color:var(--primary);">
                                </div>
                                <div>
                                    <label style="font-weight:700; font-size:11px;">KETERANGAN</label>
                                    <input type="text" name="keterangan" placeholder="Cth: Transfer Bank BNI" style="margin:0;">
                                </div>
                            </div>

                            <div style="margin-top:15px;">
                                <label style="font-weight:700; font-size:11px;">UPLOAD BUKTI (FOTO/PDF)</label>
                                <input type="file" name="bukti_transfer" accept=".jpg, .jpeg, .png, .pdf" style="background:white; padding:10px; border:1px solid #d1d5db;">
                                <small style="color:var(--text-muted); font-size:10px;">*Opsional. Mendukung JPG, PNG, PDF.</small>
                            </div>
                            
                            <button type="submit" name="simpan_bayar" class="btn btn-primary" style="width:100%; margin-top:20px; justify-content:center; padding:15px;">
                                SIMPAN PEMBAYARAN
                            </button>
                        </form>
                    </div>
                    <?php else: ?>
                        <div style="text-align:center; padding:20px; background:#f0fdf4; border-radius:10px; color:#166534;">
                            <i class="ph-fill ph-check-circle" style="font-size:32px;"></i><br>
                            <b>Tagihan Lunas.</b>
                        </div>
                    <?php endif; ?>

                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

</body>
</html>