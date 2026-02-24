<?php
session_start();
include 'koneksi.php';

if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

$payment_success = false;
$transaction_data = [];

// 1. AMBIL DATA PESANAN TERAKHIR
$query_pesanan = mysqli_query($conn, "
    SELECT p.id, p.total, u.nama 
    FROM pesanan p
    JOIN users u ON p.user_id = u.id 
    ORDER BY p.id DESC LIMIT 1
");

if ($query_pesanan && mysqli_num_rows($query_pesanan) > 0) {
    $data_pesanan = mysqli_fetch_assoc($query_pesanan);
    $pesanan_id_tersedia = $data_pesanan['id'];
    $nama_pelanggan = $data_pesanan['nama']; 
    $total_tagihan = $data_pesanan['total'];
} else {
    $pesanan_id_tersedia = null;
    $nama_pelanggan = "Pelanggan";
    $total_tagihan = 0;
}

// 2. LOGIKA PROSES SIMPAN
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['bayar'])) {
    $pesanan_id   = $_POST['pesanan_id'];
    $payment_type = $_POST['payment_type'];
    $payment_status = 'paid'; 
    $payment_date   = date('Y-m-d H:i:s');

    if (!empty($pesanan_id)) {
        mysqli_begin_transaction($conn);

        try {
            // A. Simpan ke tabel payment
            $sql_pay = "INSERT INTO payment (pesanan_id, payment_type, payment_status, payment_date) 
                        VALUES ('$pesanan_id', '$payment_type', '$payment_status', '$payment_date')";
            mysqli_query($conn, $sql_pay);

            // B. Update status di tabel pesanan menjadi 'diproses' (agar admin tahu ada pesanan masuk)
            $sql_update = "UPDATE pesanan SET status_pesanan = 'diproses' WHERE id = '$pesanan_id'";
            mysqli_query($conn, $sql_update);

            mysqli_commit($conn);

            $payment_success = true;
            $transaction_data = [
                'id_bayar' => mysqli_insert_id($conn),
                'pesanan_id' => $pesanan_id,
                'nama' => $_POST['nama_hidden'],
                'metode' => strtoupper($payment_type),
                'tanggal' => $payment_date,
                'status' => 'PAID', // Menambahkan data status paid untuk struk
                'total' => $_POST['total_hidden']
            ];
        } catch (Exception $e) {
            mysqli_rollback($conn);
            echo "Error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran Cafe</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        html, body { height: 100%; margin: 0; }
        body { 
            background-color: #f0f2f5; 
            font-family: 'Inter', sans-serif;
            display: flex; align-items: center; justify-content: center;
        }
        .card-custom { 
            max-width: 450px; width: 100%; border: none; border-radius: 20px; 
            box-shadow: 0 15px 35px rgba(0,0,0,0.1); background: white;
        }
        .method-item { 
            border: 2px solid #f0f0f0; border-radius: 12px; padding: 15px; 
            margin-bottom: 10px; cursor: pointer; transition: 0.2s; 
        }
        input[type="radio"]:checked + .method-item { 
            border-color: #0d6efd; background: #f0f7ff; 
        }
        .receipt-dashed { padding: 25px; border-radius: 20px; border: 2px dashed #d1d1d1; }
        
        @media print {
            .no-print { display: none !important; }
            body { background: white; align-items: flex-start; }
            .card-custom { box-shadow: none; border: none; }
        }
    </style>
</head>
<body>

<div class="container d-flex justify-content-center">
    <?php if (!$payment_success): ?>
    <div class="card card-custom shadow">
        <div class="card-header bg-white text-center py-4 border-0">
            <h4 class="fw-bold mb-1">Checkout Pembayaran</h4>
            <p class="text-muted small">Pelanggan: <strong><?php echo htmlspecialchars($nama_pelanggan); ?></strong></p>
        </div>
        <div class="card-body px-4 pb-4">
            <div class="bg-primary bg-opacity-10 p-4 rounded-4 mb-4 text-center">
                <span class="text-primary small d-block text-uppercase fw-bold">Total yang harus dibayar</span>
                <h2 class="fw-bold text-primary mb-0">Rp <?php echo number_format($total_tagihan, 0, ',', '.'); ?></h2>
            </div>

            <form method="POST">
                <input type="hidden" name="pesanan_id" value="<?php echo $pesanan_id_tersedia; ?>">
                <input type="hidden" name="nama_hidden" value="<?php echo $nama_pelanggan; ?>">
                <input type="hidden" name="total_hidden" value="Rp <?php echo number_format($total_tagihan, 0, ',', '.'); ?>">
                
                <p class="small fw-bold text-muted mb-3">PILIH METODE PEMBAYARAN</p>
                
                <?php 
                $methods = ['dana', 'ovo', 'shopeepay', 'gopay', 'bank']; 
                foreach($methods as $m): ?>
                <label class="d-block">
                    <input type="radio" name="payment_type" value="<?php echo $m; ?>" class="d-none" required>
                    <div class="method-item d-flex align-items-center">
                        <i class="fa-solid <?php echo ($m=='bank'?'fa-university':'fa-wallet'); ?> me-3 text-primary fs-5" style="width: 25px; text-align: center;"></i>
                        <span class="text-uppercase fw-bold text-secondary"><?php echo $m; ?></span>
                    </div>
                </label>
                <?php endforeach; ?>

                <button type="submit" name="bayar" class="btn btn-primary w-100 py-3 mt-3 fw-bold rounded-3 shadow">
                    KONFIRMASI PEMBAYARAN
                </button>
            </form>
        </div>
    </div>

    <?php else: ?>
    <div class="card card-custom">
        <div class="receipt-dashed">
            <div class="text-center mb-4">
                <i class="fa-solid fa-circle-check text-success mb-3" style="font-size: 4rem;"></i>
                <h4 class="fw-bold">Pembayaran Berhasil</h4>
                <p class="text-muted small"><?php echo date('d M Y, H:i', strtotime($transaction_data['tanggal'])); ?></p>
            </div>

            <div class="mb-3">
                <div class="d-flex justify-content-between mb-2 small">
                    <span class="text-muted">Nama Pelanggan</span>
                    <span class="fw-bold text-end"><?php echo htmlspecialchars($transaction_data['nama']); ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2 small">
                    <span class="text-muted">Order ID</span>
                    <span class="fw-bold">#<?php echo $transaction_data['pesanan_id']; ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2 small">
                    <span class="text-muted">Metode</span>
                    <span class="fw-bold text-uppercase"><?php echo $transaction_data['metode']; ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2 small">
                    <span class="text-muted">Status Pembayaran</span>
                    <span class="badge bg-success">PAID</span>
                </div>
                <hr>
                <div class="d-flex justify-content-between align-items-center">
                    <span class="fw-bold small">TOTAL BAYAR</span>
                    <span class="fw-bold text-primary fs-4"><?php echo $transaction_data['total']; ?></span>
                </div>
            </div>

            <div class="mt-4 no-print text-center">
    <button onclick="window.print()" class="btn btn-dark w-100 mb-2 py-2 fw-bold rounded-3">
        <i class="fa-solid fa-print me-2"></i> DOWNLOAD STRUK
    </button>
    
    <a href="detail_pesanan.php?id=<?= $transaction_data['pesanan_id']; ?>" class="btn btn-outline-primary w-100 py-2 fw-bold rounded-3">
        LIHAT STATUS PESANAN
    </a>
</div>
            
        </div>
        <p class="text-center mt-3 small text-muted no-print">Terima kasih atas kunjungannya!</p>
    </div>
    <?php endif; ?>
</div>

</body>
</html>