<?php
include '../config/koneksi.php';
include '../config/helper.php';

// Proteksi akses
if ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'manager') {
    die("Akses Ditolak");
}

// Ambil Filter
$f_wave = $_GET['gelombang'] ?? '';
$f_jenjang = $_GET['jenjang'] ?? '';

if (empty($f_wave) || empty($f_jenjang)) {
    die("Pilih Gelombang dan Jenjang terlebih dahulu di halaman laporan.");
}

// Ambil Nama Gelombang untuk Judul
$q_w = mysqli_query($conn, "SELECT nama_gelombang FROM waves WHERE id_wave = '$f_wave'");
$data_w = mysqli_fetch_assoc($q_w);
$nama_gelombang = $data_w['nama_gelombang'] ?? 'SEMUA GELOMBANG';

// 1. SET HEADER EXCEL
$filename = "Rekap_Ukur_" . $f_jenjang . "_" . date('d-m-Y') . ".xls";
header("Content-type: application/vnd-ms-excel");
header("Content-Disposition: attachment; filename=$filename");

// 2. AMBIL DAFTAR PRODUK UNTUK JENJANG INI (Header Kolom)
$produk_header = [];
$q_p = mysqli_query($conn, "SELECT id_produk, nama_produk FROM products WHERE jenjang = '$f_jenjang' AND is_active = 1 ORDER BY kategori ASC");
while ($p = mysqli_fetch_assoc($q_p)) {
    $produk_header[$p['id_produk']] = $p['nama_produk'];
}

// 3. AMBIL DATA PESANAN SISWA (BARIS)
$sql_siswa = "SELECT id_order, nama_siswa, bordir_nama FROM orders 
              WHERE id_wave = '$f_wave' AND jenjang_siswa = '$f_jenjang' 
              ORDER BY nama_siswa ASC";
$res_siswa = mysqli_query($conn, $sql_siswa);

// 4. AMBIL DETAIL ITEM (UNTUK ISI CELLS & SUMMARY)
$item_siswa = [];
$summary = []; // Untuk tabel total di bawah
$sql_detail = "SELECT od.id_order, p.id_produk, v.ukuran 
               FROM order_details od
               JOIN variants v ON od.id_variant = v.id_variant
               JOIN products p ON v.id_produk = p.id_produk
               JOIN orders o ON od.id_order = o.id_order
               WHERE o.id_wave = '$f_wave' AND o.jenjang_siswa = '$f_jenjang'";
$res_detail = mysqli_query($conn, $sql_detail);

while ($d = mysqli_fetch_assoc($res_detail)) {
    // Simpan ukuran per siswa per produk
    $item_siswa[$d['id_order']][$d['id_produk']] = $d['ukuran'];
    
    // Hitung akumulasi untuk tabel summary di bawah
    // format: $summary[id_produk][ukuran] = jumlah
    if (!isset($summary[$d['id_produk']][$d['ukuran']])) {
        $summary[$d['id_produk']][$d['ukuran']] = 0;
    }
    $summary[$d['id_produk']][$d['ukuran']]++;
}
?>

<!-- TAMPILAN TABEL UTAMA -->
<table border="1">
    <thead>
        <tr>
            <th colspan="<?php echo count($produk_header) + 3; ?>" style="font-size: 14pt; font-weight: bold; height: 40px; vertical-align: middle;">
                REKAP PENGUKURAN SERAGAM <?php echo $f_jenjang; ?> - <?php echo strtoupper($nama_gelombang); ?>
            </th>
        </tr>
        <tr style="background-color: #f1f5f9;">
            <th width="50">NO</th>
            <th width="250">NAMA SISWA</th>
            <th width="200">BORDIR NAMA</th>
            <?php foreach ($produk_header as $nama_p): ?>
                <th width="120"><?php echo strtoupper($nama_p); ?></th>
            <?php endforeach; ?>
        </tr>
    </thead>
    <tbody>
        <?php 
        $no = 1;
        while ($s = mysqli_fetch_assoc($res_siswa)): 
        ?>
        <tr>
            <td align="center"><?php echo $no++; ?></td>
            <td><?php echo strtoupper($s['nama_siswa']); ?></td>
            <td><?php echo strtoupper($s['bordir_nama']); ?></td>
            <?php foreach ($produk_header as $id_p => $nama_p): ?>
                <td align="center" style="color: red; font-weight: bold;">
                    <?php echo $item_siswa[$s['id_order']][$id_p] ?? '-'; ?>
                </td>
            <?php endforeach; ?>
        </tr>
        <?php endwhile; ?>
    </tbody>
</table>

<br><br>

<!-- 5. TABEL SUMMARY (TOTAL PER UKURAN) - Mirip di PDF kamu -->
<table border="0">
    <tr>
        <td colspan="3"><strong>TOTAL KEBUTUHAN PER UKURAN:</strong></td>
    </tr>
</table>

<?php foreach ($produk_header as $id_p => $nama_p): ?>
    <?php if (isset($summary[$id_p])): ?>
    <table border="1" style="float: left; margin-right: 20px; margin-bottom: 20px;">
        <thead>
            <tr style="background-color: #e2e8f0;">
                <th colspan="2"><?php echo strtoupper($nama_p); ?></th>
            </tr>
            <tr style="background-color: #f8fafc;">
                <th width="100">UKURAN</th>
                <th width="80">JUMLAH</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $total_produk = 0;
            // Urutkan ukuran agar rapi (S, M, L, dst)
            ksort($summary[$id_p]); 
            foreach ($summary[$id_p] as $uk => $jml): 
                $total_produk += $jml;
            ?>
            <tr>
                <td align="center"><?php echo $uk; ?></td>
                <td align="center"><?php echo $jml; ?></td>
            </tr>
            <?php endforeach; ?>
            <tr style="background-color: #f1f5f9; font-weight: bold;">
                <td align="center">TOTAL</td>
                <td align="center"><?php echo $total_produk; ?></td>
            </tr>
        </tbody>
    </table>
    <?php endif; ?>
<?php endforeach; ?>

<div style="clear: both;"></div>
<p><i>Dicetak pada: <?php echo date('d/m/Y H:i'); ?></i></p>