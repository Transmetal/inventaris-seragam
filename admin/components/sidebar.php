<?php
// Mendapatkan nama file yang sedang dibuka untuk efek menu aktif
$current_page = basename($_SERVER['PHP_SELF']);

// Mendapatkan role dari session (Default: admin jika tidak ada)
$role = $_SESSION['role'] ?? 'admin';

// Ambil jumlah notifikasi belum terbaca di database untuk ditaruh di dekat menu log
$q_notif = mysqli_query($conn, "SELECT COUNT(*) as unread FROM internal_messages WHERE receiver_role = '$role' AND is_read = 0");
$unreads = mysqli_fetch_assoc($q_notif)['unread'] ?? 0;
?>

<div class="sidebar">
    <!-- Header Logo -->
    <div class="sidebar-header" style="display: flex; align-items: center; gap: 15px; margin-bottom: 30px;">
        <div style="background: #eff6ff; padding: 10px; border-radius: 12px; color: #2563eb; display: flex; justify-content: center; align-items: center;">
            <i class="ph-fill ph-house" style="font-size: 24px;"></i>
        </div>
        <div class="brand-text">
            <strong style="font-size: 16px; color: #1e293b; letter-spacing: 1px; display: block;">INVENTARIS</strong>
            <span style="font-size: 11px; color: #64748b; font-weight: 700; letter-spacing: 1px;">SERAGAM</span>
        </div>
    </div>

    <!-- Informasi Pengguna -->
    <div class="user-info" style="margin-bottom: 25px; padding-bottom: 20px; border-bottom: 1px dashed #cbd5e1;">
        <small style="display: block; font-size: 10px; font-weight: 800; color: #94a3b8; margin-bottom: 5px; text-transform: uppercase;">Akses Sistem</small>
        <strong style="font-size: 13px; color: #0f172a; text-transform: uppercase;">
            <?php echo $role; ?> : <?php echo $_SESSION['username'] ?? 'USER'; ?>
        </strong>
    </div>

    <!-- ========================================== -->
    <!-- MENU GLOBAL: BISA DIAKSES ADMIN & MANAGER -->
    <!-- ========================================== -->
    <div class="menu-label">Inventaris & Logistik</div>
    <nav>
        <a href="index.php" class="nav-link <?php echo ($current_page == 'index.php') ? 'active' : ''; ?>">
            <i class="ph ph-squares-four"></i> Dashboard
        </a>
        
        <!-- REVISI: Mengubah kartu besar di sidebar menjadi nav-link baris biasa yang rapi -->
        <a href="log_aktivitas.php" class="nav-link <?php echo ($current_page == 'log_aktivitas.php') ? 'active' : ''; ?>" style="display: flex; justify-content: space-between; align-items: center;">
            <div style="display:flex; align-items:center; gap:12px;">
                <i class="ph ph-bell-ringing"></i> Log Aktivitas Admin
            </div>
            <?php if($unreads > 0): ?>
                <span style="background: #ef4444; color: white; font-size: 9px; padding: 2px 6px; border-radius: 10px; font-weight: bold;"><?php echo $unreads; ?></span>
            <?php endif; ?>
        </a>

        <a href="riwayat_transaksi.php" class="nav-link <?php echo ($current_page == 'riwayat_transaksi.php') ? 'active' : ''; ?>">
            <i class="ph ph-clock-counter-clockwise"></i> Log Distribusi Barang
        </a>
        <a href="stok_opname.php" class="nav-link <?php echo ($current_page == 'stok_opname.php') ? 'active' : ''; ?>">
            <i class="ph ph-package"></i> Laporan Stok & Defisit
        </a>
        <a href="laporan_matriks.php" class="nav-link <?php echo ($current_page == 'laporan_matriks.php') ? 'active' : ''; ?>">
            <i class="ph ph-grid-nine"></i> Matriks Stok (Excel View)
        </a>
        <a href="laporan_audit.php" class="nav-link <?php echo ($current_page == 'laporan_audit.php') ? 'active' : ''; ?>">
            <i class="ph ph-clipboard-text"></i> Audit Mutasi Stok
        </a>
        <a href="laporan_keuangan.php" class="nav-link <?php echo ($current_page == 'laporan_keuangan.php') ? 'active' : ''; ?>">
            <i class="ph ph-chart-line-up"></i> Rekap Penjualan Tunai
        </a>
    </nav>

    <!-- ========================================== -->
    <!-- MENU EKSEKUSI: HANYA UNTUK ADMIN           -->
    <!-- ========================================== -->
    <?php if ($role == 'admin'): ?>
        <div class="menu-label" style="margin-top: 25px;">Produksi & Supply</div>
        <nav>
            <a href="po_vendor.php" class="nav-link <?php echo ($current_page == 'po_vendor.php' || $current_page == 'detail_po_vendor.php') ? 'active' : ''; ?>">
                <i class="ph ph-truck"></i> PO Vendor
            </a>
            <a href="jual_langsung.php" class="nav-link <?php echo ($current_page == 'jual_langsung.php') ? 'active' : ''; ?>">
                <i class="ph ph-shopping-cart-simple"></i> Penjualan Langsung
            </a>
            <a href="koreksi_stok_massal.php" class="nav-link <?php echo ($current_page == 'koreksi_stok_massal.php') ? 'active' : ''; ?>">
                <i class="ph ph-stack"></i> Inject Stok Sisa
            </a>
            <a href="atur_harga.php" class="nav-link <?php echo ($current_page == 'atur_harga.php') ? 'active' : ''; ?>">
                <i class="ph ph-tag"></i> Master Harga Jual
            </a>
        </nav>

        <div class="menu-label" style="margin-top: 25px;">Operasional Kedai</div>
        <nav>
            <a href="input_ukur.php" class="nav-link <?php echo ($current_page == 'input_ukur.php') ? 'active' : ''; ?>">
                <i class="ph ph-ruler"></i> Pengukuran Siswa
            </a>
            <a href="tukar_barang.php" class="nav-link <?php echo ($current_page == 'tukar_barang.php') ? 'active' : ''; ?>">
                <i class="ph ph-arrows-left-right"></i> Tukar Ukuran
            </a>
            <a href="koreksi_stok.php" class="nav-link <?php echo ($current_page == 'koreksi_stok.php') ? 'active' : ''; ?>">
                <i class="ph ph-wrench"></i> Koreksi Barang Rusak
            </a>
            <a href="validasi_ambil.php" class="nav-link <?php echo ($current_page == 'validasi_ambil.php') ? 'active' : ''; ?>">
                <i class="ph ph-qr-code"></i> Penyerahan Barang
            </a>
            <a href="tambah.php" class="nav-link <?php echo ($current_page == 'tambah.php' || $current_page == 'tambah_ukuran.php') ? 'active' : ''; ?>">
                <i class="ph ph-plus-circle"></i> Master Produk
            </a>
            <a href="manajemen_gelombang.php" class="nav-link <?php echo ($current_page == 'manajemen_gelombang.php') ? 'active' : ''; ?>">
                <i class="ph ph-calendar-blank"></i> Master Gelombang
            </a>
        </nav>
    <?php endif; ?>

    <!-- Logout -->
    <div style="margin-top: 40px; padding-bottom: 30px;">
        <a href="..kedai/logout.php" style="display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; background: #fff1f2; color: #e11d48; border: 1px solid #fecaca; padding: 12px; border-radius: 10px; font-weight: bold; text-decoration: none; box-sizing: border-box;">
            <i class="ph-bold ph-sign-out"></i> Keluar Sistem
        </a>
    </div>
</div>