<?php
include '../config/koneksi.php';
include '../config/helper.php';

// Cek ID Order
if (!isset($_GET['id'])) {
    echo "ID Order tidak ditemukan.";
    exit;
}

$id_order = mysqli_real_escape_string($conn, $_GET['id']);

// Ambil Data Header Order
$query_header = mysqli_query($conn, "
    SELECT o.*, w.nama_gelombang 
    FROM orders o 
    JOIN waves w ON o.id_wave = w.id_wave 
    WHERE o.id_order = '$id_order'
");
$d = mysqli_fetch_assoc($query_header);

if (!$d) {
    echo "Data pesanan tidak ditemukan.";
    exit;
}

// Format Nomor Nota: 001/26 (ID 3 digit / Tahun 2 digit)
$nomor_nota = sprintf('%03d', $d['id_order']) . '/' . date('y', strtotime($d['tgl_ukur']));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Bukti Pengukuran #<?php echo $d['id_order']; ?></title>
    <style>
        body {
            font-family: Arial, sans-serif; /* Mengubah font agar lebih modern */
            margin: 0;
            padding: 20px;
            background: #eee;
            color: #333;
        }

        .nota-container {
            background: white;
            width: 210mm; /* Lebar A4 */
            min-height: 297mm; /* Tinggi A4 */
            padding: 15mm;
            margin: 0 auto;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            position: relative;
            box-sizing: border-box;
        }

        .header-section {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 20px;
            border-bottom: 1px solid #ccc;
            padding-bottom: 15px;
        }

        .koperasi-info h1 {
            margin: 0;
            font-size: 20px;
            color: #333;
        }
        .koperasi-info p {
            margin: 2px 0;
            font-size: 11px;
            color: #666;
        }

        .bukti-pengukuran {
            text-align: right;
        }
        .bukti-pengukuran h2 {
            margin: 0;
            font-size: 22px;
            color: #000;
        }
        .bukti-pengukuran p {
            margin: 2px 0;
            font-size: 12px;
            color: #666;
        }
        .bukti-pengukuran .status {
            font-size: 14px;
            font-weight: bold;
            color: green; /* Warna bisa disesuaikan */
            margin-top: 10px;
        }
        .bukti-pengukuran .barcode {
            margin-top: 5px;
            font-family: 'Code39', sans-serif; /* Font barcode jika ada */
            font-size: 24px;
            line-height: 1;
        }

        .client-info, .item-table {
            width: 100%;
            margin-bottom: 20px;
            border-collapse: collapse;
        }

        .client-info td {
            padding: 4px 0;
            font-size: 12px;
        }
        .client-info td:first-child {
            width: 120px;
            font-weight: bold;
        }

        .item-table th, .item-table td {
            border: 1px solid #ddd;
            padding: 8px;
            font-size: 12px;
            text-align: left;
        }
        .item-table th {
            background-color: #f2f2f2;
            font-weight: bold;
            text-transform: uppercase;
        }
        .item-table td.qty, .item-table td.size {
            text-align: center;
        }
        .item-table td.notes {
            font-size: 11px;
            color: #555;
        }

        .signatures {
            display: flex;
            justify-content: space-between;
            margin-top: 40px;
            text-align: center;
        }
        .signature-block {
            width: 30%;
        }
        .signature-line {
            border-bottom: 1px solid #000;
            margin-top: 60px; /* Space for signature */
            padding-bottom: 5px;
            font-weight: bold;
        }
        .signature-label {
            font-size: 11px;
            margin-top: 5px;
        }

        .action-bar {
            text-align: center;
            margin-bottom: 20px;
            padding: 10px;
            background: #f8f8f8;
            border-bottom: 1px solid #eee;
        }
        .btn {
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
            font-size: 14px;
            cursor: pointer;
            border: none;
            margin: 0 5px;
        }
        .btn-back { background: #64748b; color: white; }
        .btn-export { background: #10b981; color: white; } /* Green for Excel */
        
        @media print {
            .action-bar { display: none !important; }
            body { background: white; padding: 0; }
            .nota-container { box-shadow: none; margin: 0; min-height: auto; }
        }
    </style>
</head>
<body>

    <div class="action-bar">
        <a href="input_ukur.php" class="btn btn-back">← Kembali</a>
        <a href="export_bukti_ukur_excel.php?id=<?php echo $id_order; ?>" class="btn btn-export">
            <i class="ph-bold ph-microsoft-excel-logo"></i> Export ke Excel
        </a>
    </div>

    <div class="nota-container">
        <div class="header-section">
            <div class="koperasi-info">
                <h1>KEDAI NUSA PUTERA</h1>
                <p>Yayasan Pendidikan Nusa Putera - Unit Inventaris Seragam</p>
                <p>Jl. Raya Pendidikan No. 123, Jawa Tengah | Telp: (021) 12345678</p>
            </div>
            <div class="bukti-pengukuran">
                <h2>BUKTI PENGUKURAN</h2>
                <p>Ref: #ORD-<?php echo $d['id_order']; ?></p>
                <p>Tgl: <?php echo date('d M Y', strtotime($d['tgl_ukur'])); ?></p>
                <!-- Barcode Placeholder - jika ada library barcode yang digunakan -->
                <!-- <div class="barcode">*<?php echo $d['id_order']; ?>*</div> -->
                <p>Status Pengambilan: <span class="status"><?php echo strtoupper($d['status_order']); ?></span></p>
            </div>
        </div>

        <table class="client-info">
            <tr>
                <td>Diberikan Kepada:</td>
                <td><b><?php echo strtoupper($d['nama_siswa']); ?></b></td>
            </tr>
            <tr>
                <td>Kelas/Unit:</td>
                <td><?php echo $d['kelas_calon']; ?> (Unit <?php echo $d['jenjang_siswa']; ?>)</td>
            </tr>
            <tr>
                <td>Gelombang:</td>
                <td><?php echo $d['nama_gelombang']; ?></td>
            </tr>
            <tr>
                <!-- Informasi Bordir Nama diambil dari detail item -->
                <td>Teks Bordir:</td>
                <td>
                    <?php 
                        $q_bordir_catatan = mysqli_query($conn, "SELECT catatan_item FROM order_details od JOIN products p ON od.id_produk = p.id_produk WHERE od.id_order = '$id_order' AND p.nama_produk = 'Bordir Nama' LIMIT 1");
                        $bordir_catatan = mysqli_fetch_assoc($q_bordir_catatan)['catatan_item'] ?? '-';
                        echo str_replace('Teks Bordir: ', '', $bordir_catatan); // Hapus "Teks Bordir: "
                    ?>
                </td>
            </tr>
        </table>

        <table class="item-table">
            <thead>
                <tr>
                    <th>NO</th>
                    <th>NAMA PAKAIAN / SERAGAM</th>
                    <th>SIZE</th>
                    <th>QTY</th>
                    <th>CATATAN KHUSUS (LD/PJ)</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $q_items = mysqli_query($conn, "
                    SELECT od.*, p.nama_produk, v.ukuran 
                    FROM order_details od
                    JOIN variants v ON od.id_variant = v.id_variant
                    JOIN products p ON v.id_produk = p.id_produk
                    WHERE od.id_order = '$id_order'
                    ORDER BY p.kategori ASC, p.nama_produk ASC
                ");

                $no = 1;
                while($item = mysqli_fetch_assoc($q_items)):
                ?>
                <tr>
                    <td class="no"><?php echo $no++; ?></td>
                    <td><?php echo $item['nama_produk']; ?></td>
                    <td class="size"><?php echo $item['ukuran']; ?></td>
                    <td class="qty"><?php echo $item['qty']; ?></td>
                    <td class="notes"><?php echo $item['catatan_item'] ?: '-'; ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <div class="signatures">
            <div class="signature-block">
                <p>Kedai,</p>
                <div class="signature-line"></div>
                <p class="signature-label">(Nama Terang & Cap)</p>
            </div>
            <div class="signature-block">
                <p>Tanda Terima (Penerima)</p>
                <div class="signature-line"></div>
                <p class="signature-label">(Nama Terang / Siswa)</p>
            </div>
        </div>
    </div>

</body>
</html>