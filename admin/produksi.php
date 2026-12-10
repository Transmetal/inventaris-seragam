<?php
include '../config/koneksi.php';
include '../config/helper.php';

// Mendapatkan role dari session
$role = $_SESSION['role'] ?? 'admin';

// --- LOGIC: PROSES SELESAI JAHIT (HANYA UNTUK ADMIN) ---
if (isset($_GET['selesai_id'])) {
    // PROTEKSI KEAMANAN: Jika bukan admin, blokir proses
    if ($role !== 'admin') {
        echo "<script>alert('Akses Ditolak! Manager hanya diizinkan memantau.'); window.location='produksi.php';</script>";
        exit;
    }

    $id_order = mysqli_real_escape_string($conn, $_GET['selesai_id']);
    
    // Update status order menjadi ready
    $update = mysqli_query($conn, "UPDATE orders SET status_order = 'ready' WHERE id_order = '$id_order'");
    
    if ($update) {
        echo "<script>alert('Status pesanan #$id_order telah diperbarui ke READY!'); window.location='produksi.php';</script>";
    } else {
        echo "<script>alert('Gagal memperbarui database.'); window.location='produksi.php';</script>";
    }
}

// --- QUERY DATA ---
// Filter berdasarkan jenjang aktif di dashboard (TK, SD, SMP, dll)
$where_jenjang = ($jenjang_aktif != 'ALL') ? " AND o.jenjang_siswa = '$jenjang_aktif'" : "";

// Query mengambil data pesanan yang statusnya masih JAHIT atau UKUR
// Kita gunakan GROUP_CONCAT agar list barang muncul rapi dalam satu baris
$query = "
    SELECT o.*, 
    GROUP_CONCAT(CONCAT(p.nama_produk, ' (', v.ukuran, ')') SEPARATOR '<br>') as rincian_item
    FROM orders o
    JOIN order_details od ON o.id_order = od.id_order
    JOIN variants v ON od.id_variant = v.id_variant
    JOIN products p ON v.id_produk = p.id_produk
    WHERE o.status_order IN ('jahit', 'ukur') 
    $where_jenjang
    GROUP BY o.id_order
    ORDER BY o.tgl_ukur DESC
";

$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitoring Produksi - Nusa Putera</title>
    <!-- CSS & Icons -->
    <link rel="stylesheet" href="../assets/style.css?v=<?php echo time(); ?>">
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
</head>
<body>

    <!-- SIDEBAR FIX (Receipt Style) -->
    <?php include 'components/sidebar.php'; ?>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        
        <!-- HEADER AREA -->
        <div class="header-area">
            <div>
                <h2>🧵 Monitoring Produksi</h2>
                <p>Pantau progres pengerjaan unit: <b style="color:var(--primary);"><?php echo $jenjang_aktif; ?></b></p>
            </div>
            <a href="index.php" class="btn btn-outline">
                <i class="ph ph-arrow-left"></i> Kembali ke Dashboard
            </a>
        </div>

        <!-- INFO BOX PETUNJUK -->
        <div class="card" style="padding:15px 25px; border-left:4px solid #f59e0b; background:#fffbeb; margin-bottom:30px; display:flex; align-items:center; gap:15px;">
            <i class="ph-fill ph-info" style="font-size:24px; color:#d97706;"></i>
            <div>
                <h4 style="margin:0; font-size:14px; color:#92400e;">Informasi Operasional</h4>
                <p style="margin:0; font-size:12px; color:#b45309;">
                    <?php if($role == 'admin'): ?>
                        Klik tombol <b>"✅ Selesai"</b> jika penjahit sudah menyetorkan barang fisik ke koperasi.
                    <?php else: ?>
                        Halaman ini menampilkan antrean jahit. Perubahan data hanya dapat dilakukan oleh akun <b>Admin</b>.
                    <?php endif; ?>
                </p>
            </div>
        </div>

        <!-- TABEL ANTREAN PRODUKSI -->
        <div class="card" style="padding:0; overflow:hidden;">
            <div style="padding:25px; border-bottom:1px solid #f1f5f9; display:flex; justify-content:space-between; align-items:center;">
                <h4 style="margin:0;"><i class="ph ph-list-dashes"></i> Daftar Antrean Siswa</h4>
                <span class="badge bg-blue" style="font-size:10px;">TOTAL: <?php echo mysqli_num_rows($result); ?> PESANAN</span>
            </div>
            
            <div style="overflow-x:auto;">
                <table style="width:100%; border-spacing:0;">
                    <thead>
                        <tr style="background:#f8fafc;">
                            <th style="padding-left:25px;">Waktu Pesan</th>
                            <th>Nama Siswa / Kelas</th>
                            <th>Rincian Item</th>
                            <th style="text-align:center;">Status</th>
                            <th style="text-align:center; padding-right:25px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if (mysqli_num_rows($result) > 0):
                            while($row = mysqli_fetch_assoc($result)): 
                                $id_o = $row['id_order'];
                        ?>
                        <tr>
                            <td style="padding-left:25px;">
                                <span style="font-weight:700; color:var(--text-main);">#<?php echo $id_o; ?></span><br>
                                <span style="font-size:11px; color:var(--text-muted);">
                                    <?php echo date('d M Y', strtotime($row['tgl_ukur'])); ?><br>
                                    <?php echo date('H:i', strtotime($row['tgl_ukur'])); ?> WIB
                                </span>
                            </td>
                            <td>
                                <strong style="color:var(--text-main); font-size:14px;"><?php echo strtoupper($row['nama_siswa']); ?></strong><br>
                                <span style="font-size:11px; color:var(--text-muted); font-weight:600;"><?php echo $row['kelas_calon']; ?></span>
                            </td>
                            <td style="font-size:12px; line-height:1.5; color:var(--text-main);">
                                <?php echo $row['rincian_item']; ?>
                            </td>
                            <td style="text-align:center;">
                                <span class="badge bg-yellow" style="font-size:10px; padding:6px 12px;">
                                    <i class="ph ph-clock"></i> PROSES JAHIT
                                </span>
                            </td>
                            <td style="text-align:center; padding-right:25px;">
                                <div style="display:flex; gap:8px; justify-content:center; align-items:center;">
                                    
                                    <!-- TOMBOL SELESAI: HANYA TAMPIL UNTUK ADMIN -->
                                    <?php if($role == 'admin'): ?>
                                        <a href="produksi.php?selesai_id=<?php echo $id_o; ?>" 
                                           class="btn btn-primary" 
                                           style="background:#10b981; padding:8px 15px; font-size:12px; border-radius:10px;"
                                           onclick="return confirm('Apakah barang untuk siswa ini sudah benar-benar selesai dan siap diambil?')">
                                            <i class="ph-bold ph-check"></i> Selesai
                                        </a>
                                    <?php else: ?>
                                        <!-- Penanda View-Only untuk Manager -->
                                        <span style="font-size:11px; color:#cbd5e1; font-style:italic;">Monitoring</span>
                                    <?php endif; ?>
                                    
                                    <!-- TOMBOL PRINT: TAMPIL UNTUK SEMUA ROLE -->
                                    <a href="cetak_nota.php?id=<?php echo $id_o; ?>" 
                                       target="_blank" 
                                       class="btn btn-outline" 
                                       style="padding:8px; border-radius:50px; border:1px solid #e2e8f0;"
                                       title="Cetak/Lihat Rincian Nota">
                                        <i class="ph-bold ph-printer" style="font-size:16px;"></i>
                                    </a>
                                    
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        <?php else: ?>
                        <tr>
                            <td colspan="5" style="text-align:center; padding:100px; color:var(--text-muted);">
                                <i class="ph ph-mask-happy" style="font-size:48px; opacity:0.2;"></i><br><br>
                                Antrean jahit kosong. Semua pesanan unit ini sudah siap atau telah diambil.
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

</body>
</html>