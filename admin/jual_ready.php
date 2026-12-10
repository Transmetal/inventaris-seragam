<?php
include '../config/koneksi.php';
include '../config/helper.php';

// Proteksi Admin
if ($_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit;
}

// Ambil tahun ajaran aktif untuk harga
$tahun_ajaran = date('Y') . "/" . (date('Y') + 1);

// PROSES PENJUAN LANGSUNG
if (isset($_POST['jual_langsung'])) {
    $id_variant = $_POST['id_variant'];
    $qty = $_POST['qty'];
    $pembeli = mysqli_real_escape_string($conn, $_POST['nama_pembeli']);

    // 1. Ambil Data Harga & Stok (Join ke tabel prices milik manager)
    $q_item = mysqli_query($conn, "
        SELECT v.*, p.nama_produk, p.id_produk, pr.harga_jual 
        FROM variants v 
        JOIN products p ON v.id_produk = p.id_produk 
        LEFT JOIN prices pr ON p.id_produk = pr.id_produk AND pr.tahun_ajaran = '$tahun_ajaran'
        WHERE v.id_variant = '$id_variant'
    ");
    $d = mysqli_fetch_assoc($q_item);
    
    if ($d['stok'] >= $qty) {
        $harga_satuan = $d['harga_jual'] ?? 0;
        $total_harga = $harga_satuan * $qty;

        mysqli_begin_transaction($conn);
        try {
            // A. Kurangi Stok Gudang
            mysqli_query($conn, "UPDATE variants SET stok = stok - $qty WHERE id_variant = '$id_variant'");
            
            // B. Catat di tabel Orders (Status Langsung DIAMBIL & LUNAS)
            $q_order = "INSERT INTO orders (nama_siswa, kelas_calon, jenjang_siswa, status_order, total_biaya, sudah_bayar, nama_pengambil, tgl_ambil, tgl_pesan) 
                        VALUES ('$pembeli', 'UMUM', '{$d['jenjang']}', 'diambil', '$total_harga', '$total_harga', '$pembeli', NOW(), NOW())";
            mysqli_query($conn, $q_order);
            $id_o = mysqli_insert_id($conn);
            
            // C. Masukkan detail barang
            mysqli_query($conn, "INSERT INTO order_details (id_order, id_variant, qty, is_received, tgl_terima) 
                                 VALUES ('$id_o', '$id_variant', '$qty', 1, NOW())");

            // D. Tambahkan Saldo ke Kas Kedai
            mysqli_query($conn, "UPDATE kas_kedai SET saldo_saat_ini = saldo_saat_ini + $total_harga WHERE id_kas = 1");

            // E. Catat di Log Stok untuk Audit
            mysqli_query($conn, "INSERT INTO stock_logs (id_variant, jenis_aksi, qty, keterangan) 
                                 VALUES ('$id_variant', 'KELUAR', '$qty', 'Jual Ready Stock ke $pembeli')");

            mysqli_commit($conn);
            echo "<script>alert('Penjualan Berhasil! Nota #$id_o dibuat.'); window.location='cetak_nota.php?id=$id_o';</script>";
        } catch (Exception $e) {
            mysqli_rollback($conn);
            echo "<script>alert('Terjadi kesalahan: " . $e->getMessage() . "');</script>";
        }
    } else {
        echo "<script>alert('Gagal! Stok di gudang tidak mencukupi.');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Jual Ready Stock - Nusa Putera</title>
    <link rel="stylesheet" href="../assets/style.css?v=<?php echo time(); ?>">
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
</head>
<body>
    
    <?php include 'components/sidebar.php'; ?>

    <div class="main-content">
        <div class="header-area">
            <div>
                <h2>🛍️ Jual Ready Stock</h2>
                <p>Penjualan langsung untuk barang yang tersedia di lemari kedai.</p>
            </div>
            <a href="index.php" class="btn btn-outline">Kembali</a>
        </div>

        <div style="display:grid; grid-template-columns: 1.2fr 0.8fr; gap:30px; align-items: start;">
            
            <!-- FORM PENJUALAN -->
            <div class="card">
                <h4 class="menu-label" style="color:var(--primary); margin-top:0;">Input Penjualan</h4>
                <form method="POST">
                    <label style="font-size:11px; font-weight:700;">NAMA PEMBELI (UMUM / SISWA LAMA)</label>
                    <input type="text" name="nama_pembeli" placeholder="Ketik nama pembeli..." required>

                    <label style="font-size:11px; font-weight:700;">PILIH BARANG & UKURAN</label>
                    <select name="id_variant" required>
                        <option value="">-- Pilih Barang (Ready Stock) --</option>
                        <?php
                        // Hanya tampilkan barang yang stoknya > 0
                        $q = mysqli_query($conn, "
                            SELECT v.*, p.nama_produk, p.jenjang 
                            FROM variants v 
                            JOIN products p ON v.id_produk = p.id_produk 
                            WHERE v.stok > 0
                            ORDER BY p.nama_produk ASC
                        ");
                        while($r = mysqli_fetch_assoc($q)){
                            echo "<option value='{$r['id_variant']}'>{$r['nama_produk']} - Size {$r['ukuran']} (Sisa: {$r['stok']} pcs)</option>";
                        }
                        ?>
                    </select>

                    <label style="font-size:11px; font-weight:700;">JUMLAH BELI (QTY)</label>
                    <input type="number" name="qty" min="1" value="1" required>

                    <button type="submit" name="jual_langsung" class="btn btn-primary" style="width:100%; justify-content:center; padding:15px; margin-top:10px;">
                        <i class="ph ph-shopping-cart-simple"></i> PROSES & TERIMA UANG
                    </button>
                </form>
            </div>

            <!-- INFO BOX -->
            <div class="card" style="background:#f0f9ff; border:1px solid #bae6fd;">
                <h4 style="margin-top:0; color:#0369a1;"><i class="ph ph-info"></i> Info Penjualan</h4>
                <p style="font-size:12px; color:#0c4a6e; line-height:1.6;">
                    Menu ini digunakan jika pembeli ingin membeli barang yang <b>sudah ready</b> di gudang tanpa melalui proses pengukuran.
                </p>
                <ul style="font-size:12px; color:#0c4a6e; padding-left:20px;">
                    <li>Status otomatis dianggap <b>LUNAS</b>.</li>
                    <li>Status barang otomatis <b>DIAMBIL</b>.</li>
                    <li>Stok gudang langsung terpotong.</li>
                    <li>Uang masuk ke Kas Kedai.</li>
                </ul>
            </div>

        </div>
    </div>
</body>
</html>