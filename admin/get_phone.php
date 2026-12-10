<?php
include '../config/koneksi.php';

// Pastikan ada parameter 'nama' yang dikirim melalui AJAX
if (isset($_GET['nama'])) {
    $nama = mysqli_real_escape_string($conn, $_GET['nama']);

    // Query untuk mengambil nomor HP terbaru berdasarkan nama siswa
    // Kita ambil dari order yang paling baru (ORDER BY id_order DESC)
    $sql = "SELECT nomor_hp FROM orders 
            WHERE nama_siswa = '$nama' 
            AND nomor_hp IS NOT NULL 
            AND nomor_hp != '' 
            ORDER BY id_order DESC LIMIT 1";
            
    $query = mysqli_query($conn, $sql);

    if (mysqli_num_rows($query) > 0) {
        $data = mysqli_fetch_assoc($query);
        
        // Kirimkan response sukses dalam format JSON
        echo json_encode([
            'status' => 'success',
            'phone'  => $data['nomor_hp']
        ]);
    } else {
        // Jika nama tidak ditemukan atau belum pernah ada datanya
        echo json_encode([
            'status' => 'failed'
        ]);
    }
} else {
    // Jika diakses langsung tanpa parameter nama
    echo json_encode([
        'status' => 'error',
        'message' => 'Parameter nama tidak ditemukan'
    ]);
}
?>