<?php
include '../config/koneksi.php';
include '../config/helper.php';

if ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'manager') { die("Akses Ditolak"); }

$f_wave = $_GET['gelombang'] ?? '';
$f_jenjang = $_GET['jenjang'] ?? '';
$sizes_raw = $_GET['sizes'] ?? ''; // Berbentuk string: "XL,L,S"
$sizes_arr = explode(',', $sizes_raw);

if (empty($f_wave) || empty($sizes_raw)) {
    die("Data tidak lengkap. Pilih gelombang dan ukuran.");
}

// Persiapan Query Filter Ukuran
$size_placeholders = "'" . implode("','", $sizes_arr) . "'";

// SET HEADER EXCEL
$filename = "REKAP_UKURAN_KHUSUS_" . date('dmy') . ".xls";
header("Content-type: application/vnd-ms-excel");
header("Content-Disposition: attachment; filename=$filename");

// 1. Ambil data produk yang relevan (hanya yang ada di jenjang terpilih/semua)
$where_p = $f_jenjang ? "AND jenjang = '$f_jenjang'" : "";
$q_p = mysqli_query($conn, "SELECT id_produk, nama_produk FROM products WHERE is_active = 1 $where_p ORDER BY kategori ASC");
$produk_header = [];
while ($p = mysqli_fetch_assoc($q_p)) { $produk_header[$p['id_produk']] = $p['nama_produk']; }

// 2. Ambil data siswa yang HANYA memesan ukuran terpilih
$where_j = $f_jenjang ? "AND o.jenjang_siswa = '$f_jenjang'" : "";
$sql_siswa = "SELECT DISTINCT o.id_order, o.nama_siswa, o.bordir_nama, o.jenjang_siswa 
              FROM orders o
              JOIN order_details od ON o.id_order = od.id_order
              JOIN variants v ON od.id_variant = v.id_variant
              WHERE o.id_wave = '$f_wave' 
              AND v.ukuran IN ($size_placeholders)
              $where_j
              ORDER BY o.jenjang_siswa ASC, o.nama_siswa ASC";
$res_siswa = mysqli_query($conn, $sql_siswa);

// 3. Ambil detail untuk isi cell
$sql_detail = "SELECT od.id_order, p.id_produk, v.ukuran 
               FROM order_details od
               JOIN variants v ON od.id_variant = v.id_variant
               JOIN products p ON v.id_produk = p.id_produk
               WHERE v.ukuran IN ($size_placeholders)";
$res_detail = mysqli_query($conn, $sql_detail);
$item_siswa = [];
while ($d = mysqli_fetch_assoc($res_detail)) {
    $item_siswa[$d['id_order']][$d['id_produk']] = $d['ukuran'];
}
?>

<table border="1">
    <tr>
        <th colspan="<?php echo count($produk_header) + 4; ?>" style="background:#f59e0b; color:white; font-size:14pt;">
            LAPORAN KHUSUS UKURAN: <?php echo $sizes_raw; ?>
        </th>
    </tr>
    <tr style="background:#e2e8f0;">
        <th>NO</th>
        <th>JENJANG</th>
        <th>NAMA SISWA</th>
        <th>BORDIR NAMA</th>
        <?php foreach ($produk_header as $nama_p): ?>
            <th><?php echo strtoupper($nama_p); ?></th>
        <?php endforeach; ?>
    </tr>
    <?php 
    $no = 1;
    while ($s = mysqli_fetch_assoc($res_siswa)): 
    ?>
    <tr>
        <td align="center"><?php echo $no++; ?></td>
        <td align="center"><?php echo $s['jenjang_siswa']; ?></td>
        <td><?php echo strtoupper($s['nama_siswa']); ?></td>
        <td><?php echo strtoupper($s['bordir_nama']); ?></td>
        <?php foreach ($produk_header as $id_p => $nama_p): ?>
            <td align="center" style="font-weight:bold; color:blue;">
                <?php 
                $val = $item_siswa[$s['id_order']][$id_p] ?? '';
                // Hanya tampilkan jika ukurannya termasuk dalam filter
                echo in_array($val, $sizes_arr) ? $val : ''; 
                ?>
            </td>
        <?php endforeach; ?>
    </tr>
    <?php endwhile; ?>
</table>