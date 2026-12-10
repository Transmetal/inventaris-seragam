<?php
include '../config/koneksi.php';
include '../config/helper.php';

$bulan = $_GET['bulan'];
$tahun = $_GET['tahun'];
$bulan_nama = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];

$q_audit = mysqli_query($conn, "
    SELECT l.*, v.ukuran, p.nama_produk, r.nama_alasan 
    FROM stock_logs l 
    JOIN variants v ON l.id_variant = v.id_variant 
    JOIN products p ON v.id_produk = p.id_produk 
    LEFT JOIN defect_reasons r ON l.id_reason = r.id_reason 
    WHERE MONTH(l.tgl_log) = '$bulan' AND YEAR(l.tgl_log) = '$tahun'
    ORDER BY l.tgl_log ASC
");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Audit_Stok_<?php echo $bulan."_".$tahun; ?></title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; padding: 30px; color: #000; }
        .header { text-align: center; border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #000; padding: 8px; text-align: left; }
        th { background: #eee; text-align: center; }
        .footer { margin-top: 50px; display: flex; justify-content: space-between; text-align: center; }
        @media print { .no-print { display: none; } @page { margin: 1.5cm; } }
    </style>
</head>
<body onload="window.print()">
    <div class="header">
        <h2>LAPORAN AUDIT & KOREKSI STOK KEDAI</h2>
        <p>Yayasan Pendidikan Nusa Putera | Periode: <?php echo $bulan_nama[$bulan] . " " . $tahun; ?></p>
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Waktu</th>
                <th>Nama Barang & Size</th>
                <th>Aksi</th>
                <th>Alasan / Keterangan</th>
                <th>Qty</th>
            </tr>
        </thead>
        <tbody>
            <?php $n=1; while($r = mysqli_fetch_assoc($q_audit)): ?>
            <tr>
                <td align="center"><?php echo $n++; ?></td>
                <td><?php echo date('d/m/y H:i', strtotime($r['tgl_log'])); ?></td>
                <td><?php echo $r['nama_produk'] . " (".$r['ukuran'].")"; ?></td>
                <td align="center"><b><?php echo $r['jenis_aksi']; ?></b></td>
                <td><?php echo $r['nama_alasan'] ? $r['nama_alasan']." - " : ""; ?><?php echo $r['keterangan']; ?></td>
                <td align="right"><b><?php echo ($r['jenis_aksi'] == 'MASUK') ? '+' : '-'; ?> <?php echo $r['qty']; ?></b></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

    <div class="footer">
        <div style="width: 200px;">
            <p>Disetujui Oleh,<br>Manager Keuangan</p>
            <br><br><br><br>
            ( ................................ )
        </div>
        <div style="width: 200px;">
            <p>Dilaporkan Oleh,<br>Admin Kedai</p>
            <br><br><br><br>
            ( <?php echo strtoupper($_SESSION['nama_lengkap']); ?> )
        </div>
    </div>
</body>
</html>