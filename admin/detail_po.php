<?php
include '../config/koneksi.php';
include '../config/helper.php';

$id_po = mysqli_real_escape_string($conn, $_GET['id']);
$q_batch = mysqli_query($conn, "SELECT * FROM production_batches WHERE id_produksi = '$id_po'");
$batch = mysqli_fetch_assoc($q_batch);

if (!$batch) { echo "<script>window.location='manajemen_po.php';</script>"; exit; }

// PROSES TAMBAH SISWA
if (isset($_POST['add_to_batch']) && $_SESSION['role'] == 'admin') {
    if (!empty($_POST['selected_orders'])) {
        $ids = implode(",", $_POST['selected_orders']);
        mysqli_query($conn, "UPDATE orders SET id_produksi = '$id_po' WHERE id_order IN ($ids)");
        echo "<script>window.location='detail_po.php?id=$id_po';</script>";
    }
}

// PROSES HAPUS SISWA
if (isset($_GET['remove_id']) && $_SESSION['role'] == 'admin') {
    $id_rm = $_GET['remove_id'];
    mysqli_query($conn, "UPDATE orders SET id_produksi = NULL WHERE id_order = '$id_rm'");
    header("Location: detail_po.php?id=$id_po");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Batch PO - <?php echo $batch['nama_batch']; ?></title>
    <link rel="stylesheet" href="../assets/style.css?v=<?php echo time(); ?>">
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <style>
        .section-gap { margin-bottom: 45px; }
        .inner-padding { padding: 35px !important; }
        .grid-gap-large { gap: 45px !important; }
        .card-rekap { padding: 20px; border-radius: 18px; border: 1px solid #f1f5f9; background: #fff; transition: 0.3s; }
        .card-rekap:hover { border-color: var(--primary); transform: translateY(-3px); }
    </style>
</head>
<body>

    <?php include 'components/sidebar.php'; ?>

    <div class="main-content">
        
        <div class="header-area" style="margin-bottom: 40px;">
            <div>
                <h2 style="font-size: 28px;"><i class="ph-fill ph-factory"></i> <?php echo $batch['nama_batch']; ?></h2>
                <div style="display:flex; align-items:center; gap:12px; margin-top:8px;">
                    <span class="badge bg-blue" style="padding: 6px 15px;">UNIT: <?php echo $batch['jenjang']; ?></span>
                    <span class="badge bg-yellow" style="padding: 6px 15px;">STATUS: <?php echo strtoupper($batch['status']); ?></span>
                </div>
            </div>
            <div style="display:flex; gap:15px;">
                <a href="cetak_po_vendor.php?id=<?php echo $id_po; ?>" target="_blank" class="btn btn-primary" style="background:#1e293b; padding: 12px 25px;">
                    <i class="ph-bold ph-printer"></i> Cetak Dokumen Vendor
                </a>
                <a href="manajemen_po.php" class="btn btn-outline" style="padding: 12px 25px;">
                    <i class="ph ph-arrow-left"></i> Kembali
                </a>
            </div>
        </div>

        <div class="section-gap">
            <h4 class="menu-label" style="margin-bottom: 20px; font-size: 12px; display:flex; align-items:center; gap:10px;">
                <i class="ph-bold ph-chart-pie-slice"></i> Rekapitulasi Kebutuhan Produksi
            </h4>
            <div style="display:grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap:25px;">
                <?php
                $q_rekap = mysqli_query($conn, "SELECT p.nama_produk, v.ukuran, SUM(od.qty) as tot FROM order_details od JOIN orders o ON od.id_order=o.id_order JOIN variants v ON od.id_variant=v.id_variant JOIN products p ON v.id_produk=p.id_produk WHERE o.id_produksi='$id_po' GROUP BY v.id_variant");
                if(mysqli_num_rows($q_rekap) == 0):
                    echo "<div class='card' style='grid-column: 1/-1; text-align:center; padding:40px; color:#94a3b8; border: 2px dashed #e2e8f0; background:none;'>Belum ada data pesanan di dalam batch ini.</div>";
                endif;
                while($rk = mysqli_fetch_assoc($q_rekap)):
                ?>
                <div class="card-rekap">
                    <div style="font-size: 11px; font-weight: 700; color:var(--text-muted); text-transform: uppercase; margin-bottom:10px;"><?php echo $rk['nama_produk']; ?></div>
                    <div style="display:flex; justify-content:space-between; align-items:center;">
                        <span style="font-size: 22px; font-weight: 800; color:var(--text-main);">Size <?php echo $rk['ukuran']; ?></span>
                        <span style="background:var(--primary); color:white; padding:5px 15px; border-radius:12px; font-weight:800; font-size:18px;"><?php echo $rk['tot']; ?> <small style="font-size:10px; font-weight:400;">PCS</small></span>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>

        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:45px;" class="grid-gap-large">
            
            <div>
                <h4 class="menu-label" style="margin-bottom: 20px;"><i class="ph-bold ph-users-four"></i> Siswa Terdaftar di Batch</h4>
                <div class="card" style="padding: 0 !important; overflow:hidden;">
                    <table style="width:100%; border-spacing: 0;">
                        <thead>
                            <tr style="background:#f8fafc;">
                                <th style="padding: 20px;">Nama Lengkap</th>
                                <th style="padding: 20px;">Kelas</th>
                                <th style="padding: 20px; text-align:center;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $q_list = mysqli_query($conn, "SELECT * FROM orders WHERE id_produksi = '$id_po' ORDER BY nama_siswa ASC");
                            if(mysqli_num_rows($q_list) == 0) echo "<tr><td colspan='3' align='center' style='padding:40px; color:#94a3b8;'>Belum ada siswa dipilih.</td></tr>";
                            while($ls = mysqli_fetch_assoc($q_list)):
                            ?>
                            <tr style="border-bottom: 1px solid #f1f5f9;">
                                <td style="padding: 18px 20px;"><strong><?php echo strtoupper($ls['nama_siswa']); ?></strong></td>
                                <td style="padding: 18px 20px;"><?php echo $ls['kelas_calon']; ?></td>
                                <td style="padding: 18px 20px; text-align:center;">
                                    <?php if($_SESSION['role'] == 'admin'): ?>
                                    <a href="detail_po.php?id=<?php echo $id_po; ?>&remove_id=<?php echo $ls['id_order']; ?>" 
                                       class="btn bg-red" style="padding:8px; border-radius:10px;" onclick="return confirm('Keluarkan siswa ini?')">
                                        <i class="ph-bold ph-trash" style="color:white; font-size:16px;"></i>
                                    </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php if($_SESSION['role'] == 'admin'): ?>
            <div>
                <h4 class="menu-label" style="margin-bottom: 20px;"><i class="ph-bold ph-user-plus"></i> Tambah Siswa Pending</h4>
                <div class="card inner-padding" style="background:#fcfcfc;">
                    <p style="font-size:13px; color:var(--text-muted); margin-bottom:25px; line-height:1.6;">
                        Menampilkan siswa unit <b><?php echo $batch['jenjang']; ?></b> yang statusnya <b>JAHIT</b> dan belum masuk antrean batch manapun.
                    </p>
                    
                    <form method="POST">
                        <div style="max-height: 450px; overflow-y: auto; background:white; border-radius:18px; padding:15px; border:1px solid #e2e8f0;">
                            <?php
                            $jn = $batch['jenjang'];
                            $q_pen = mysqli_query($conn, "SELECT * FROM orders WHERE jenjang_siswa='$jn' AND status_order='jahit' AND id_produksi IS NULL");
                            if(mysqli_num_rows($q_pen) == 0):
                                // DISINI TADI LETAK ERRORNYA (Sudah diperbaiki kutipnya)
                                echo "<div style='text-align:center; padding:50px; color:#94a3b8;'>
                                        <i class='ph ph-check-circle' style='font-size:40px; opacity:0.2;'></i><br>
                                        Semua antrean sudah masuk batch.
                                      </div>";
                            endif;
                            while($av = mysqli_fetch_assoc($q_pen)):
                            ?>
                            <label style="display:flex; align-items:center; gap:15px; padding:15px; border-bottom: 1px solid #f8fafc; cursor:pointer;">
                                <input type="checkbox" name="selected_orders[]" value="<?php echo $av['id_order']; ?>" style="width:22px; height:22px; accent-color: var(--primary);">
                                <div>
                                    <div style="font-weight:700; font-size:14px; color:var(--text-main);"><?php echo strtoupper($av['nama_siswa']); ?></div>
                                    <div style="font-size:11px; color:var(--text-muted);">KELAS: <?php echo $av['kelas_calon']; ?> | ID: #<?php echo $av['id_order']; ?></div>
                                </div>
                            </label>
                            <?php endwhile; ?>
                        </div>

                        <?php if(mysqli_num_rows($q_pen) > 0): ?>
                        <button type="submit" name="add_to_batch" class="btn btn-primary" style="width:100%; margin-top:25px; justify-content:center; padding:18px; font-size:15px; border-radius:15px;">
                            <i class="ph-bold ph-plus"></i> Gabungkan Pesanan ke Batch
                        </button>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
            <?php endif; ?>

        </div>
    </div>
</body>
</html>