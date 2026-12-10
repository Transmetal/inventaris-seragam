<?php
include '../config/koneksi.php';
include '../config/helper.php';

// --- LOGIKA FILTER ---
$where_clause = "WHERE 1=1";

// 1. Filter Jenjang
if ($jenjang_aktif != 'ALL') {
    $where_clause .= " AND o.jenjang_siswa = '$jenjang_aktif'";
}

// 2. Filter Tanggal
$tgl_mulai = $_GET['tgl_mulai'] ?? date('Y-m-01');
$tgl_sampai = $_GET['tgl_sampai'] ?? date('Y-m-d');

if (!empty($tgl_mulai) && !empty($tgl_sampai)) {
    // FIX: Menggunakan tgl_pesan sesuai database Anda
    $where_clause .= " AND DATE(o.tgl_pesan) BETWEEN '$tgl_mulai' AND '$tgl_sampai'";
}

// 3. Filter Status Distribusi
if (isset($_GET['status_distribusi']) && $_GET['status_distribusi'] != '') {
    $status = $_GET['status_distribusi'];
    $where_clause .= " AND o.status_order = '$status'";
}

// --- QUERY DATA REKAPITULASI (Gaya Logistik) ---
$query = "
    SELECT o.*, 
    GROUP_CONCAT(CONCAT(p.nama_produk, ' [', v.ukuran, ']') SEPARATOR ', ') as rincian_barang
    FROM orders o
    LEFT JOIN order_details od ON o.id_order = od.id_order
    LEFT JOIN variants v ON od.id_variant = v.id_variant
    LEFT JOIN products p ON v.id_produk = p.id_produk
    $where_clause
    GROUP BY o.id_order
    ORDER BY o.tgl_pesan ASC
";

$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan_Distribusi_<?php echo $jenjang_aktif; ?>_<?php echo date('dmy'); ?></title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            font-size: 11px; 
            color: #000; 
            margin: 0; 
            padding: 20px;
            line-height: 1.4;
        }
        
        .header { 
            text-align: center; 
            border-bottom: 2px solid #000; 
            padding-bottom: 10px; 
            margin-bottom: 20px; 
        }
        .header h2 { margin: 0; font-size: 18px; text-transform: uppercase; }
        .header p { margin: 3px 0; font-size: 12px; }

        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-bottom: 20px; 
        }
        th, td { 
            border: 1px solid #000; 
            padding: 8px; 
            text-align: left; 
            vertical-align: top;
        }
        th { 
            background-color: #f2f2f2; 
            text-align: center; 
            text-transform: uppercase;
            font-size: 10px;
        }

        .text-center { text-align: center; }

        .signature-area { 
            margin-top: 50px; 
            display: flex; 
            justify-content: space-between; 
            text-align: center; 
        }
        .sig-box { width: 200px; }
        .sig-space { height: 70px; border-bottom: 1px solid #000; margin-bottom: 5px; }

        @media print {
            .no-print { display: none; }
            @page { margin: 0; size: landscape; }
            body { margin: 1cm; }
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

    <div class="no-print" style="text-align: center;">
        <button class="btn-print" onclick="window.print()">🖨️ CETAK LAPORAN</button>
        <button class="btn-print" style="background:#64748b;" onclick="window.close()">TUTUP</button>
    </div>

    <!-- KOP LAPORAN -->
    <div class="header">
        <h2>Laporan Rekapitulasi Distribusi Barang</h2>
        <p>Kedai Yayasan Nusa Putera - Unit: <strong><?php echo $jenjang_aktif; ?></strong></p>
        <p>Periode: <?php echo date('d/m/Y', strtotime($tgl_mulai)); ?> s/d <?php echo date('d/m/Y', strtotime($tgl_sampai)); ?></p>
    </div>

    <!-- TABEL DATA -->
    <table>
        <thead>
            <tr>
                <th width="30">No</th>
                <th width="80">Waktu</th>
                <th width="60">ID Pesanan</th>
                <th>Siswa / Kelas</th>
                <th>Rincian Item Barang [Ukuran]</th>
                <th width="90">Status</th>
                <th>Nama Pengambil (Fisik)</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $no = 1;
            if(mysqli_num_rows($result) > 0):
                while($row = mysqli_fetch_assoc($result)): 
                    $st = $row['status_order'];
                    $st_label = ($st == 'diambil') ? 'DISERAHKAN' : 'BELUM';
            ?>
            <tr>
                <td class="text-center"><?php echo $no++; ?></td>
                <td class="text-center"><?php echo date('d/m/Y H:i', strtotime($row['tgl_pesan'])); ?></td>
                <td class="text-center">#<?php echo $row['id_order']; ?></td>
                <td>
                    <b><?php echo strtoupper($row['nama_siswa']); ?></b><br>
                    <small><?php echo $row['kelas_calon']; ?></small>
                </td>
                <td style="font-size: 10px;"><?php echo $row['rincian_barang']; ?></td>
                <td class="text-center"><strong><?php echo $st_label; ?></strong></td>
                <td>
                    <?php 
                    if($st == 'diambil') {
                        echo $row['nama_pengambil'] . " <br><small>(" . date('d/m H:i', strtotime($row['tgl_ambil'])) . ")</small>";
                    } else {
                        echo "-";
                    }
                    ?>
                </td>
            </tr>
            <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="7" class="text-center" style="padding: 20px;">Tidak ada data distribusi pada periode ini.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- TANDA TANGAN -->
    <div class="signature-area">
        <div class="sig-box">
            <p>Dilaporkan Oleh,<br>Admin Kedai</p>
            <div class="sig-space"></div>
            <p>( <?php echo strtoupper($_SESSION['nama_lengkap'] ?? 'Admin Kedai'); ?> )</p>
        </div>
        <div class="sig-box">
            <p>Mengetahui,<br>Manager Inventaris</p>
            <div class="sig-space"></div>
            <p>( .................................... )</p>
        </div>
    </div>

    <div style="margin-top: 40px; font-size: 9px; color: #666; text-align: center;">
        Dokumen Laporan Inventaris Kedai - Dicetak pada <?php echo date('d/m/Y H:i:s'); ?>
    </div>

</body>
</html>