<?php
// Masukkan koneksi database
include 'config/koneksi.php';

/**
 * LOGIKA PORTAL UMUM:
 * 1. Menerima data nama, jenjang, dan kelas dari siswa/orang tua.
 * 2. Mencari "Gelombang" (Wave) yang saat ini sedang aktif di sistem.
 * 3. Memasukkan data ke tabel 'orders' dengan status 'ukur'.
 * 4. Saldo kas tidak bertambah karena belum ada uang masuk (pembayaran dilakukan di koperasi).
 */

// Cek apakah data dikirim melalui metode POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Ambil dan bersihkan input untuk mencegah SQL Injection
    $nama_siswa  = mysqli_real_escape_string($conn, $_POST['nama_siswa']);
    $jenjang     = mysqli_real_escape_string($conn, $_POST['jenjang']);
    $kelas       = mysqli_real_escape_string($conn, $_POST['kelas']);

    // Validasi sederhana: Pastikan tidak ada field yang kosong
    if (empty($nama_siswa) || empty($jenjang) || empty($kelas)) {
        echo "<script>alert('Semua kolom wajib diisi!'); window.history.back();</script>";
        exit;
    }

    // 1. CARI GELOMBANG (WAVE) YANG SEDANG AKTIF
    $q_wave = mysqli_query($conn, "SELECT id_wave FROM waves WHERE is_active = 1 LIMIT 1");
    $wave = mysqli_fetch_assoc($q_wave);

    if (!$wave) {
        // Jika tidak ada gelombang aktif di database, pesanan ditolak
        echo "<script>alert('Mohon maaf, saat ini pemesanan seragam sedang ditutup atau belum dibuka oleh admin.'); window.location='index.php';</script>";
        exit;
    }

    $id_wave_aktif = $wave['id_wave'];

    // 2. INSERT DATA KE TABEL ORDERS
    /**
     * Keterangan default:
     * - status_order = 'ukur' (Siswa terdaftar di sistem, tapi harus datang ke sekolah untuk ukur baju)
     * - total_biaya  = 0 (Akan diupdate admin saat penentuan jenis seragam)
     * - sudah_bayar = 0 (Belum ada uang masuk)
     * - tgl_ukur     = NOW() (Timestamp pendaftaran online)
     */
    $sql = "INSERT INTO orders (id_wave, nama_siswa, kelas_calon, jenjang_siswa, status_order, total_biaya, sudah_bayar, tgl_ukur) 
            VALUES ('$id_wave_aktif', '$nama_siswa', '$kelas', '$jenjang', 'ukur', 0, 0, NOW())";

    if (mysqli_query($conn, $sql)) {
        // Jika berhasil, berikan pesan sukses dan arahkan kembali ke landing page
        echo "<script>
                alert('Pemesanan Berhasil Terkirim! \\n\\nSilakan datang ke Koperasi Sekolah dengan menyebutkan Nama Siswa untuk proses pengukuran dan pemilihan paket seragam.');
                window.location='index.php';
              </script>";
    } else {
        // Jika gagal karena error database
        echo "Terjadi kesalahan sistem: " . mysqli_error($conn);
    }

} else {
    // Jika mencoba akses file ini secara langsung tanpa form
    header("Location: index.php");
    exit;
}
?>