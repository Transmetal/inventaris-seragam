<?php
include '../config/koneksi.php';
include '../config/helper.php';

// Ambil ID Batch dari URL
$id = mysqli_real_escape_string($conn, $_GET['id']);

// 1. Ambil Data Induk Batch
$q_batch = mysqli_query($conn, "SELECT * FROM production_batches WHERE id_produksi = '$id'");
$batch = mysqli_fetch_assoc($q_batch);

if (!$batch) {
    echo "Data batch tidak ditemukan.";
    exit;
}

// 2. Query Rekap Agregasi (Total per Size untuk Vendor)
$q_rekap = mysqli_query($conn, "
    SELECT p.nama_produk, v.ukuran, SUM(od.qty) as total_qty 
    FROM order_details od
    JOIN orders o ON od.id_order = o.id_order
    JOIN variants v ON od.id_variant = v.id_variant
    JOIN products p ON v.id_produk = p.id_produk
    WHERE o.id_produksi = '$id'
    GROUP BY v.id_variant
    ORDER BY p.nama_produk ASC, v.ukuran ASC
");

// 3. Query Daftar Nama Siswa (Untuk Verifikasi Vendor)
$q_siswa = mysqli_query($conn, "
    SELECT o.nama_siswa, o.kelas_calon, GROUP_CONCAT(CONCAT(p.nama_produk, ' (', v.ukuran, ')') SEPARATOR ', ') as item_detail
    FROM orders o
    JOIN order_details od ON o.id_order = od.id_order
    JOIN variants v ON od.id_variant = v.id_variant
    JOIN products p ON v.id_produk = p.id_produk
    WHERE o.id_produksi = '$id'
    GROUP BY o.id_order
    ORDER BY o.nama_siswa ASC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>PO Produksi #<?php echo $id; ?> - <?php echo $batch['nama_batch']; ?></title>
    <style>
        /* Gaya Tampilan Dokumen Formal */
        body { 
            font-family: 'Times New Roman', Times, serif; 
            padding: 30px; 
            line-height: 1.5; 
            color: #000;
            background: #fff;
        }
        
        .header { 
            text-align: center; 
            border-bottom: 3px double #000; 
            padding-bottom: 10px; 
            margin-bottom: 20px; 
        }
        
        .header h1 { margin: 0; font-size: 22px; text-transform: uppercase; }
        .header p { margin: 5px 0; font-size: 14px; }

        .info-table { width: 100%; margin-bottom: 20px; font-size: 14px; }
        .info-table td { padding: 3px 0; }

        h3 { 
            border-left: 5px solid #000; 
            padding-left: 10px; 
            text-transform: uppercase; 
            font-size: 16px; 
            margin-top: 30px;
        }

        table.data-table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-top: 10px; 
        }
        
        table.data-table th, table.data-table td { 
            border: 1px solid #000; 
            padding: 10px; 
            text-align: left; 
        }
        
        table.data-table th { 
            background-color: #f2f2f2; 
            font-weight: bold; 
            text-transform: uppercase;
            font-size: 12px;
        }

        .footer-grid { 
            display: grid; 
            grid-template-columns: 1fr 1fr; 
            margin-top: 50px; 
            text-align: center;
        }
        
        .signature-box { margin-top: 70px; font-weight: bold; text-decoration: underline; }

        /* Pengaturan Cetak */
        @media print {
            .no-print { display: none; }
            @page { margin: 1cm; }
            body { padding: 0; }
        }

        .btn-print {
            padding: 10px 20px;
            background: #1e293b;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            margin-bottom: 20px;
        }
    </style>
</head>
<body onload="window.print()">

    <!-- Tombol Navigasi (Hanya muncul di Layar) -->
    <div class="no-print" style="text-align: right;">
        <button class="btn-print" onclick="window.print()">🖨️ Cetak Dokumen</button>
        <button class="btn-print" style="background:#64748b;" onclick="window.close()">Tutup</button>
    </div>

    <!-- KOP SURAT -->
    <div class="header">
        <h1>Surat Pesanan Produksi (Purchase Order)</h1>
        <p>Koperasi Yayasan Nusa Putera - Departemen Inventaris Seragam</p>
        <p>Jl. Pendidikan No. 123, Indonesia | Telp: (021) 12345678</p>
    </div>

    <!-- INFO BATCH -->
    <table class="info-table">
        <tr>
            <td width="150">Nomor Batch PO</td>
            <td width="20">:</td>
            <td><strong>#BATCH-<?php echo $id; ?></strong></td>
            <td width="150" align="right">Tanggal Buat:</td>
            <td width="120" align="right"><?php echo date('d/m/Y', strtotime($batch['tgl_buat'])); ?></td>
        </tr>
        <tr>
            <td>Nama Gelombang</td>
            <td>:</td>
            <td><?php echo $batch['nama_batch']; ?></td>
            <td align="right">Unit Jenjang:</td>
            <td align="right"><strong><?php echo $batch['jenjang']; ?></strong></td>
        </tr>
        <tr>
            <td>Status Batch</td>
            <td>:</td>
            <td>DALAM PROSES PRODUKSI</td>
            <td></td>
            <td></td>
        </tr>
    </table>

    <!-- SECTION 1: REKAP AGREGASI -->
    <h3>I. Rekapitulasi Total Kebutuhan Bahan & Ukuran</h3>
    <table class="data-table">
        <thead>
            <tr>
                <th width="40">No</th>
                <th>Deskripsi Item Seragam</th>
                <th width="120">Ukuran (Size)</th>
                <th width="100" style="text-align:center;">Total Qty</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $no=1; 
            $grand_total = 0;
            while($rk = mysqli_fetch_assoc($q_rekap)): 
                $grand_total += $rk['total_qty'];
            ?>
            <tr>
                <td align="center"><?php echo $no++; ?></td>
                <td><?php echo $rk['nama_produk']; ?></td>
                <td align="center"><strong><?php echo $rk['ukuran']; ?></strong></td>
                <td align="center"><strong><?php echo $rk['total_qty']; ?> PCS</strong></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
        <tfoot>
            <tr style="background:#f2f2f2; font-weight:bold;">
                <td colspan="3" align="right">GRAND TOTAL PESANAN</td>
                <td align="center"><?php echo $grand_total; ?> PCS</td>
            </tr>
        </tfoot>
    </table>

    <!-- SECTION 2: RINCIAN NAMA -->
    <h3>II. Daftar Rincian Pesanan Siswa</h3>
    <table class="data-table" style="font-size: 11px;">
        <thead>
            <tr>
                <th width="30">No</th>
                <th>Nama Lengkap Siswa</th>
                <th width="80">Kelas</th>
                <th>Rincian Ukuran Item</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $n=1; 
            while($s = mysqli_fetch_assoc($q_siswa)): 
            ?>
            <tr>
                <td align="center"><?php echo $n++; ?></td>
                <td><?php echo strtoupper($s['nama_siswa']); ?></td>
                <td><?php echo $s['kelas_calon']; ?></td>
                <td><?php echo $s['item_detail']; ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

    <!-- TANDA TANGAN -->
    <div class="footer-grid">
        <div>
            <p>Pihak Vendor / Penjahit,</p>
            <div class="signature-box">
                <br><br><br>
                ( .................................... )
            </div>
            <p>Tgl: ____/____/20__</p>
        </div>
        <div>
            <p>Petugas Koperasi Yayasan,</p>
            <div class="signature-box">
                <br><br><br>
                ( <?php echo strtoupper($_SESSION['nama'] ?? 'Admin Koperasi'); ?> )
            </div>
            <p>Dicetak pada: <?php echo date('d/m/Y H:i'); ?></p>
        </div>
    </div>

    <div style="margin-top: 30px; font-size: 10px; font-style: italic; color: #666;">
        * Dokumen ini dihasilkan secara otomatis oleh Sistem Inventaris Koperasi Nusa Putera.
    </div>

</body>
</html>