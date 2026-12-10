<?php
include '../config/koneksi.php';
include '../config/helper.php';

// Ambil ID Batch PO dari URL
$id_po = mysqli_real_escape_string($conn, $_GET['id']);

// 1. Ambil Data Header PO
$q_po = mysqli_query($conn, "SELECT * FROM po_vendor WHERE id_po = '$id_po'");
$po = mysqli_fetch_assoc($q_po);

if (!$po) {
    die("Data PO tidak ditemukan.");
}

// 2. Query Rekap Agregasi (Total per Size untuk mempermudah penjahit)
$q_rekap = mysqli_query($conn, "
    SELECT p.nama_produk, v.ukuran, SUM(pvi.qty_pesan) as total_qty 
    FROM po_vendor_items pvi
    JOIN variants v ON pvi.id_variant = v.id_variant
    JOIN products p ON v.id_produk = p.id_produk
    WHERE pvi.id_po = '$id_po'
    GROUP BY v.id_variant
    ORDER BY p.nama_produk ASC, v.ukuran ASC
");

// 3. Query Rincian Kustom (Jika ada siswa yang minta LD khusus / Badge Nama)
// Kita ambil dari order_details yang terhubung dengan stok cicil ini
$q_kustom = mysqli_query($conn, "
    SELECT o.nama_siswa, o.kelas_calon, p.nama_produk, v.ukuran, od.catatan_kustom
    FROM order_details od
    JOIN orders o ON od.id_order = o.id_order
    JOIN variants v ON od.id_variant = v.id_variant
    JOIN products p ON v.id_produk = p.id_produk
    JOIN po_vendor_items pvi ON v.id_variant = pvi.id_variant
    WHERE pvi.id_po = '$id_po' AND od.catatan_kustom IS NOT NULL AND od.catatan_kustom != ''
    ORDER BY o.nama_siswa ASC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Pesanan Produksi #<?php echo $po['no_po']; ?></title>
    <style>
        /* Gaya Dokumen Formal (Print Friendly) */
        body { 
            font-family: 'Times New Roman', Times, serif; 
            padding: 30px; 
            line-height: 1.4; 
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
        .header p { margin: 5px 0; font-size: 13px; }

        .info-table { width: 100%; margin-bottom: 20px; font-size: 14px; }
        .info-table td { padding: 3px 0; }

        h3 { 
            border-left: 5px solid #000; 
            padding-left: 10px; 
            text-transform: uppercase; 
            font-size: 15px; 
            margin-top: 30px;
            background: #f2f2f2;
            padding: 5px 10px;
        }

        table.data-table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-top: 10px; 
        }
        
        table.data-table th, table.data-table td { 
            border: 1px solid #000; 
            padding: 8px; 
            text-align: left; 
        }
        
        table.data-table th { 
            background-color: #eee; 
            font-weight: bold; 
            text-transform: uppercase;
            font-size: 11px;
            text-align: center;
        }

        .footer-sign { 
            margin-top: 50px; 
            display: grid; 
            grid-template-columns: 1fr 1fr; 
            text-align: center;
        }
        
        .signature-box { margin-top: 60px; font-weight: bold; text-decoration: underline; }

        @media print {
            .no-print { display: none; }
            @page { margin: 1.5cm; }
            body { padding: 0; }
        }

        .btn-print {
            padding: 10px 20px;
            background: #1e293b;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin-bottom: 20px;
        }
    </style>
</head>
<body onload="window.print()">

    <div class="no-print" style="text-align: right;">
        <button class="btn-print" onclick="window.print()">🖨️ Cetak Surat Pesanan</button>
        <button class="btn-print" style="background:#64748b;" onclick="window.close()">Tutup</button>
    </div>

    <!-- KOP SURAT -->
    <div class="header">
        <h1>Surat Pesanan Produksi (PO)</h1>
        <p>Koperasi Yayasan Nusa Putera | Departemen Inventaris & Kedai</p>
        <p>Jl. Raya Pendidikan No. 123 | Telp: (021) 12345678</p>
    </div>

    <!-- INFO BATCH -->
    <table class="info-table">
        <tr>
            <td width="150">Nomor Dokumen</td>
            <td width="20">:</td>
            <td><strong>#<?php echo $po['no_po'] ?: 'BATCH-'.$id_po; ?></strong></td>
            <td width="150" align="right">Tanggal Pesan:</td>
            <td width="120" align="right"><?php echo date('d/m/Y', strtotime($po['tgl_pesan'])); ?></td>
        </tr>
        <tr>
            <td>Nama Vendor</td>
            <td>:</td>
            <td><?php echo strtoupper($po['nama_vendor']); ?></td>
            <td align="right">Unit Jenjang:</td>
            <td align="right"><strong><?php echo $po['jenjang']; ?></strong></td>
        </tr>
    </table>

    <!-- SECTION 1: REKAP UNTUK LOGISTIK VENDOR -->
    <h3>I. Rekapitulasi Kebutuhan Ukuran (Massal)</h3>
    <table class="data-table">
        <thead>
            <tr>
                <th>No</th>
                <th>Jenis Seragam / Pakaian</th>
                <th>Ukuran (Size / Nomor)</th>
                <th>Total Produksi</th>
                <th>Satuan</th>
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
                <td align="center" style="font-size: 16px;"><strong><?php echo $rk['total_qty']; ?></strong></td>
                <td align="center">Pcs</td>
            </tr>
            <?php endwhile; ?>
        </tbody>
        <tfoot>
            <tr style="background:#eee; font-weight:bold;">
                <td colspan="3" align="right">GRAND TOTAL PESANAN</td>
                <td align="center"><?php echo $grand_total; ?></td>
                <td align="center">Pcs</td>
            </tr>
        </tfoot>
    </table>

    <!-- SECTION 2: RINCIAN KUSTOM (LD KHUSUS / BADGE NAMA) -->
    <?php if(mysqli_num_rows($q_kustom) > 0): ?>
    <h3>II. Rincian Ukuran Khusus & Kustomisasi</h3>
    <p style="font-size: 11px; margin: 0; color: red;">* Mohon perhatikan catatan pada tabel ini karena ukuran berbeda dari standar S-12XL.</p>
    <table class="data-table">
        <thead>
            <tr>
                <th>No</th>
                <th>Nama Siswa</th>
                <th>Barang</th>
                <th>Size Standar</th>
                <th>Catatan Kustom (LD/Tinggi/Nama)</th>
            </tr>
        </thead>
        <tbody>
            <?php $nk=1; while($sk = mysqli_fetch_assoc($q_kustom)): ?>
            <tr>
                <td align="center"><?php echo $nk++; ?></td>
                <td><?php echo strtoupper($sk['nama_siswa']); ?></td>
                <td><?php echo $sk['nama_produk']; ?></td>
                <td align="center"><?php echo $sk['ukuran']; ?></td>
                <td style="background: #fff8e1;"><strong><?php echo $sk['catatan_kustom']; ?></strong></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <!-- TANDA TANGAN -->
    <div class="footer-sign">
        <div>
            <p>Pihak Vendor (Penjahit),</p>
            <div class="signature-box">
                <br><br><br>
                ( .................................... )
            </div>
        </div>
        <div>
            <p>Petugas Kedai Koperasi,</p>
            <div class="signature-box">
                <br><br><br>
                ( <?php echo strtoupper($_SESSION['nama_lengkap']); ?> )
            </div>
            <p>Dicetak: <?php echo date('d/m/Y H:i'); ?></p>
        </div>
    </div>

    <div style="margin-top: 40px; font-size: 10px; font-style: italic;">
        * Nota ini hanya berisi rincian produksi stok. Segala bentuk penagihan pembayaran dilakukan terpisah melalui sistem Manajer Keuangan.
    </div>

</body>
</html>