<?php
// Aktifkan error reporting untuk debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

include '../config/koneksi.php';
include '../config/helper.php';

// Proteksi: Pastikan hanya admin yang bisa mengakses
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    die("Akses Ditolak! Anda tidak memiliki otoritas.");
}

// Pastikan ini adalah request POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php"); // Redirect jika diakses langsung
    exit;
}

// 1. Ambil dan Sanitasi Input
$barcode = mysqli_real_escape_string($conn, $_POST['barcode'] ?? '');
$qty     = isset($_POST['qty']) ? intval($_POST['qty']) : 0;
$keterangan = mysqli_real_escape_string($conn, $_POST['keterangan'] ?? 'Pengeluaran manual'); // Opsional, bisa ditambah di form

// Validasi input
if (empty($barcode) || $qty <= 0) {
    echo "<script>alert('GAGAL! Barcode atau Jumlah tidak valid.'); window.history.back();</script>";
    exit;
}

// --- MULAI DATABASE TRANSACTION ---
mysqli_begin_transaction($conn);

try {
    // 2. Cek barang dan Lock baris untuk keamanan
    $sql_cek = "SELECT id_variant, stok FROM variants WHERE kode_barcode = '$barcode' FOR UPDATE";
    $cek_barang = mysqli_query($conn, $sql_cek);
    
    if (mysqli_num_rows($cek_barang) > 0) {
        $data = mysqli_fetch_assoc($cek_barang);
        $stok_sekarang = $data['stok'];
        $id_variant    = $data['id_variant'];

        // 3. Cek apakah stok cukup
        if ($stok_sekarang >= $qty) {
            
            // 4. Kurangi Stok
            $stok_baru = $stok_sekarang - $qty;
            $update_stok = mysqli_query($conn, "UPDATE variants SET stok = '$stok_baru' WHERE id_variant = '$id_variant'");
            if (!$update_stok) {
                throw new Exception("Gagal mengupdate stok.");
            }

            // 5. [FIXED] CATAT KE STOCK LOGS (Paling Penting!)
            $admin_name = $_SESSION['nama_lengkap'] ?? 'Admin';
            $log_keterangan = "$keterangan oleh $admin_name";
            $insert_log = mysqli_query($conn, "INSERT INTO stock_logs (id_variant, jenis_aksi, qty, keterangan, tgl_log) 
                                               VALUES ('$id_variant', 'KELUAR', '$qty', '$log_keterangan', NOW())");
            if (!$insert_log) {
                throw new Exception("Gagal mencatat log aktivitas.");
            }
            
            // Jika semua query berhasil
            mysqli_commit($conn);
            echo "<script>
                    alert('SUKSES! Stok berkurang $qty pcs.\\nSisa Stok sekarang: $stok_baru');
                    window.location='index.php'; // Atau ke halaman Log Distribusi
                  </script>";

        } else {
            // Stok tidak cukup, tidak perlu throw exception, cukup beri tahu user
            mysqli_rollback($conn); // Batalkan lock 'FOR UPDATE'
            echo "<script>
                    alert('GAGAL! Stok tidak cukup. Stok saat ini hanya $stok_sekarang');
                    window.history.back();
                  </script>";
        }

    } else {
        // Barcode tidak ditemukan
        mysqli_rollback($conn);
        echo "<script>
                alert('Barang tidak ditemukan! Cek kembali kode barcode.');
                window.history.back();
              </script>";
    }

} catch (Exception $e) {
    // Jika terjadi error di tengah-tengah (misal log gagal), batalkan semua
    mysqli_rollback($conn);
    echo "<h3>Gagal Memproses Data</h3>";
    echo "Pesan Error: " . $e->getMessage();
    echo "<br><br><a href='index.php'>Kembali ke Dashboard</a>";
}
?>