<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Scan Barang Keluar</title>
    <link rel="stylesheet" href="../assets/style.css">
    <!-- Library Barcode Scanner -->
    <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
    <style>
        .scanner-area {
            width: 100%;
            max-width: 500px;
            margin: 0 auto;
            border-radius: 20px;
            overflow: hidden;
            background: #000;
        }
    </style>
</head>
<body>

<div class="neu-card" style="max-width: 800px; margin: 0 auto; text-align:center;">
    <h2>📸 Scan Barang Keluar</h2>
    <p>Arahkan Barcode Baju ke Kamera</p>

    <!-- Area Kamera -->
    <div class="scanner-area">
        <div id="reader"></div>
    </div>

    <hr style="margin: 30px 0;">

    <!-- Form Transaksi -->
    <form action="proses_keluar.php" method="POST" id="formTransaksi">
        <div style="display:flex; gap:10px; justify-content:center;">
            
            <div style="flex:2;">
                <label style="text-align:left; display:block;">Kode Barcode</label>
                <input type="text" name="barcode" id="inputBarcode" placeholder="Hasil Scan muncul di sini..." required readonly>
            </div>

            <div style="flex:1;">
                <label style="text-align:left; display:block;">Jumlah</label>
                <input type="number" name="qty" value="1" min="1" required>
            </div>

        </div>

        <button type="submit" class="btn btn-danger" style="width:100%; margin-top:10px;">
            ⚠️ Kurangi Stok (Barang Keluar)
        </button>
    </form>
    
    <br>
    <a href="index.php">Kembali ke Dashboard</a>
</div>

<!-- Script Logika Kamera -->
<script>
    function onScanSuccess(decodedText, decodedResult) {
        // 1. Masukkan hasil scan ke input text
        document.getElementById('inputBarcode').value = decodedText;
        
        // 2. Beri efek suara beep (opsional)
        // new Audio('beep.mp3').play();

        // 3. Matikan kamera setelah dapat hasil (biar admin bisa input jumlah)
        html5QrcodeScanner.clear();
        
        alert("Barcode Terdeteksi: " + decodedText + "\nSilahkan atur jumlah dan klik tombol Kurangi Stok.");
    }

    function onScanFailure(error) {
        // Biarkan kosong agar tidak spam console log
    }

    let html5QrcodeScanner = new Html5QrcodeScanner(
        "reader", 
        { fps: 10, qrbox: {width: 250, height: 250} },
        /* verbose= */ false);
    
    html5QrcodeScanner.render(onScanSuccess, onScanFailure);
</script>

</body>
</html>