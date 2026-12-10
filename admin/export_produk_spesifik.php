<?php
include '../config/koneksi.php';
include '../config/helper.php';

if ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'manager') { die("Akses Ditolak"); }

$f_wave = $_GET['gelombang'] ?? '';
$f_produk = $_GET['produk'] ?? '';
$f_ukuran = $_GET['ukuran'] ?? '';

if (empty($f_wave) || empty($f_produk)) {
    die("Data tidak lengkap. Pilih Gelombang dan Produk.");
}

// Ambil Nama Produk & Info
$q_p = mysqli_query($conn, "SELECT nama_produk, jenjang FROM products WHERE id_produk = '$f_produk'");
$dp = mysqli_fetch_assoc($q_p);
$nama_p = $dp['nama_produk'];

// Ambil Nama Gelombang
$q_w = mysqli_query($conn, "SELECT nama_gelombang FROM waves WHERE id_wave = '$f_wave'");
$dw = mysqli_fetch_assoc($q_w);
$nama_w = $dw['nama_gelombang'];

// SET HEADER EXCEL
$filename = "REKAP_" . str_replace(' ', '_', $nama_p) . "_" . date('dmy') . ".xls";
header("Content-type: application/vnd-ms-excel");
header("Content-Disposition: attachment; filename=$filename");

// Logika Filter Ukuran
$where_u = $f_ukuran ? "AND v.ukuran = '$f_ukuran'" : "";

// Query Daftar Siswa yang pesan produk ini
$sql = "SELECT o.nama_siswa, o.bordir_nama, v.ukuran, od.catatan_item
        FROM orders o
        JOIN order_details od ON o.id_order = od.id_order
        JOIN variants v ON od.id_variant = v.id_variant
        WHERE o.id_wave = '$f_wave' 
        AND v.id_produk = '$f_produk'
        $where_u
        ORDER BY o.nama_siswa ASC";
$res = mysqli_query($conn, $sql);

$summary = [];
$total_item = 0;
?>

<table border="1">
    <tr>
        <th colspan="5" style="background:#1e293b; color:white; font-size:14pt; height:30px;">
            REKAP PESANAN: <?php echo strtoupper($nama_p); ?> (<?php echo $dp['jenjang']; ?>)
        </th>
    </tr>
    <tr>
        <th colspan="5" style="background:#f1f5f9;">GELOMBANG: <?php echo strtoupper($nama_w); ?></th>
    </tr>
    <tr style="background:#cbd5e1;">
        <th width="50">NO</th>
        <th width="250">NAMA SISWA</th>
        <th width="200">BORDIR NAMA</th>
        <th width="100">UKURAN</th>
        <th width="300">CATATAN / KUSTOM</th>
    </tr>
    <?php 
    $no = 1;
    while($row = mysqli_fetch_assoc($res)): 
        $total_item++;
        // Hitung Summary Ukuran
        $uk = $row['ukuran'];
        if(!isset($summary[$uk])) $summary[$uk] = 0;
        $summary[$uk]++;
    ?>
    <tr>
        <td align="center"><?php echo $no++; ?></td>
        <td><?php echo strtoupper($row['nama_siswa']); ?></td>
        <td><?php echo strtoupper($row['bordir_nama']); ?></td>
        <td align="center" style="font-weight:bold; color:red;"><?php echo $uk; ?></td>
        <td><?php echo $row['catatan_item'] ?: '-'; ?></td>
    </tr>
    <?php endwhile; ?>
</table>

<br>

<!-- TABEL TOTAL -->
<table border="1" style="width: 300px;">
    <tr style="background:#1e293b; color:white;">
        <th colspan="2">TOTAL RINGKASAN</th>
    </tr>
    <tr style="background:#f1f5f9;">
        <td><strong>TOTAL PESANAN</strong></td>
        <td align="center"><strong><?php echo $total_item; ?> PCS</strong></td>
    </tr>
    <?php 
    ksort($summary);
    foreach($summary as $size => $qty): 
    ?>
    <tr>
        <td>UKURAN <?php echo $size; ?></td>
        <td align="center"><?php echo $qty; ?></td>
    </tr>
    <?php endforeach; ?>
</table>

<br>
<p><i>Laporan otomatis dicetak pada: <?php echo date('d/m/Y H:i'); ?></i></p>