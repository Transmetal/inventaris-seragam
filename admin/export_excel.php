<?php
include '../config/koneksi.php';
include '../config/helper.php';

// Proteksi akses
if ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'manager') {
    die("Akses Ditolak");
}

// 1. SET HEADER UNTUK DOWNLOAD EXCEL
$filename = "Laporan_Seragam_" . date('d-m-Y_Hi') . ".xls";
header("Content-type: application/vnd-ms-excel");
header("Content-Disposition: attachment; filename=$filename");

// 2. LOGIKA FILTER (Sama dengan filter di halaman riwayat)
$where = "WHERE 1=1";
if (isset($_GET['jenjang']) && $_GET['jenjang'] != 'ALL') {
    $jenjang = $_GET['jenjang'];
    $where .= " AND p.jenjang = '$jenjang'";
}
if (isset($_GET['id_produk']) && $_GET['id_produk'] != '') {
    $idp = $_GET['id_produk'];
    $where .= " AND p.id_produk = '$idp'";
}

// 3. QUERY DATA DETAIL (Per Item Siswa)
$sql = "SELECT 
            o.nama_siswa, 
            o.kelas_calon, 
            p.jenjang,
            p.nama_produk, 
            v.ukuran, 
            od.catatan_kustom, 
            od.is_received, 
            od.tgl_terima,
            o.nama_pengambil
        FROM order_details od
        JOIN orders o ON od.id_order = o.id_order
        JOIN variants v ON od.id_variant = v.id_variant
        JOIN products p ON v.id_produk = p.id_produk
        $where
        ORDER BY o.nama_siswa ASC, p.kategori ASC";

$query = mysqli_query($conn, $sql);
?>

<!-- TAMPILAN TABEL EXCEL -->
<table border="1">
    <thead>
        <tr style="background-color: #e2e8f0;">
            <th colspan="8" style="font-size: 16px; height: 30px;">
                LAPORAN PENERIMAAN SERAGAM - YAYASAN NUSA PUTERA
            </th>
        </tr>
        <tr style="background-color: #f1f5f9;">
            <th>No</th>
            <th>Nama Siswa</th>
            <th>Kelas (Unit)</th>
            <th>Jenis Pakaian</th>
            <th>Ukuran</th>
            <th>Catatan Kustom (LD/Badge)</th>
            <th>Status Penerimaan</th>
            <th>Penerima / Tanggal Ambil</th>
        </tr>
    </thead>
    <tbody>
        <?php 
        $no = 1;
        while($row = mysqli_fetch_assoc($query)): 
            // LOGIKA WARNA PAK WAHYU
            // Hijau (#dcfce7) jika sudah diterima, Merah (#fee2e2) jika belum
            $bg_color = ($row['is_received'] == 1) ? "#dcfce7" : "#fee2e2";
            $status_text = ($row['is_received'] == 1) ? "SUDAH DITERIMA" : "BELUM (PROSES PO)";
        ?>
        <tr style="background-color: <?php echo $bg_color; ?>;">
            <td align="center"><?php echo $no++; ?></td>
            <td><?php echo strtoupper($row['nama_siswa']); ?></td>
            <td><?php echo $row['kelas_calon']; ?> (<?php echo $row['jenjang']; ?>)</td>
            <td><?php echo $row['nama_produk']; ?></td>
            <td align="center"><?php echo $row['ukuran']; ?></td>
            <td><?php echo $row['catatan_kustom'] ?: '-'; ?></td>
            <td align="center"><b><?php echo $status_text; ?></b></td>
            <td>
                <?php 
                if($row['is_received'] == 1) {
                    echo ($row['nama_pengambil'] ?: 'Siswa Bersangkutan') . " / " . date('d/m/y H:i', strtotime($row['tgl_terima']));
                } else {
                    echo "-";
                }
                ?>
            </td>
        </tr>
        <?php endwhile; ?>
    </tbody>
</table>

<br>
<p><i>Laporan ini dicetak otomatis dari Sistem Inventaris Kedai pada <?php echo date('d/m/Y H:i'); ?></i></p>