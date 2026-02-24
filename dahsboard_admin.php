<?php
session_start();
include 'koneksi.php';

if(!$conn){ die("Koneksi gagal"); }

// SET WAKTU MAKASSAR (WITA)
date_default_timezone_set('Asia/Makassar');

// 1. PENDAPATAN (Hanya yang statusnya bukan 'menunggu')
$res_pendapatan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(total) as total_duit FROM pesanan WHERE status_pesanan != 'menunggu'"));
$total_pendapatan = $res_pendapatan['total_duit'] ?? 0;

// 2. KELOLA PELANGGAN
$res_pelanggan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total_user FROM users WHERE role='pelanggan'"));
$total_user = $res_pelanggan['total_user'] ?? 0;

// 3. STOK KESELURUHAN
$res_stok = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(stok) as total_stok FROM produk"));
$stok_seluruh = $res_stok['total_stok'] ?? 0;

// 4. CHECKOUT MINGGUAN
$res_mingguan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as jumlah_checkout FROM pesanan WHERE tanggal >= DATE_SUB(NOW(), INTERVAL 7 DAY)"));
$checkout_minggu_ini = $res_mingguan['jumlah_checkout'] ?? 0;

// 5. DATA PRODUK TERLARIS
$q_produk = mysqli_query($conn, "
    SELECT p.*, SUM(dp.qty) as total_terjual 
    FROM produk p
    LEFT JOIN detail_pesanan dp ON p.id = dp.produk_id
    GROUP BY p.id
    ORDER BY total_terjual DESC LIMIT 14
");

// 6. LOGIKA DIAGRAM (Pendapatan 7 Hari Terakhir)
$labels = [];
$values = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $labels[] = date('D', strtotime($date)); // Nama hari (Mon, Tue, dst)
    
    // Perbaikan Query Diagram: Pastikan status pesanan yang ditarik adalah yang valid/sudah dibayar
    $q_chart = mysqli_query($conn, "SELECT SUM(total) as daily_total FROM pesanan 
               WHERE DATE(tanggal) = '$date' 
               AND status_pesanan NOT IN ('menunggu', 'dibatalkan')");
    $row_chart = mysqli_fetch_assoc($q_chart);
    
    // Pastikan jika null, diisi 0 agar grafik tidak patah
    $values[] = (int)($row_chart['daily_total'] ?? 0);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard | Coffee Blend</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { 
            font-family: 'Poppins', sans-serif; 
            background: #0a0a0a; 
            color: #fff; 
            height: 100vh; 
            overflow: hidden; 
        }

        .dashboard-container {
            display: grid;
            grid-template-columns: 1.5fr 1fr;
            grid-template-rows: auto 1fr;
            gap: 20px;
            padding: 20px;
            height: calc(100vh - 80px);
        }

        .stats-wrapper {
            grid-column: span 2;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
        }
        .stat-card {
            background: #151515; padding: 20px; border-radius: 12px;
            border: 1px solid #222; text-align: center;
        }
        .stat-card i { color: #c89b6c; font-size: 20px; margin-bottom: 10px; }
        .stat-card h3 { font-size: 18px; margin-bottom: 5px; }
        .stat-card p { font-size: 10px; opacity: 0.5; text-transform: uppercase; }

        .box {
            background: #111; border-radius: 15px; border: 1px solid #222;
            padding: 25px; display: flex; flex-direction: column;
            overflow-y: auto;
        }
        .box h2 { font-size: 16px; margin-bottom: 20px; color: #c89b6c; border-left: 3px solid #c89b6c; padding-left: 10px; }
        .chart-container { flex-grow: 1; min-height: 250px; position: relative; }

        .product-item {
            display: flex; align-items: center; gap: 15px;
            background: #1a1a1a; padding: 12px; border-radius: 10px; margin-bottom: 12px;
        }
        .product-item img { width: 50px; height: 50px; border-radius: 8px; object-fit: cover; }
        .product-info h4 { font-size: 13px; }
        .product-info p { font-size: 11px; opacity: 0.6; }
    </style>
</head>
<body>

<?php include 'navbar _admin.php'; ?>

<div class="dashboard-container">
    <div class="stats-wrapper">
        <div class="stat-card">
            <i class="fas fa-wallet"></i>
            <h3>Rp <?= number_format($total_pendapatan, 0, ',', '.'); ?></h3>
            <p>Total Pendapatan</p>
        </div>
        <div class="stat-card">
            <i class="fas fa-users"></i>
            <h3><?= $total_user; ?></h3>
            <p>Pelanggan</p>
        </div>
        <div class="stat-card">
            <i class="fas fa-boxes"></i>
            <h3><?= $stok_seluruh; ?></h3>
            <p>Stok Produk</p>
        </div>
        <div class="stat-card">
            <i class="fas fa-shopping-cart"></i>
            <h3><?= $checkout_minggu_ini; ?></h3>
            <p>Checkout (7 Hari)</p>
        </div>
    </div>

    <div class="box">
        <h2><i class="fas fa-chart-area"></i> Diagram Penjualan Mingguan</h2>
        <div class="chart-container">
            <canvas id="salesChart"></canvas>
        </div>
    </div>

    <div class="box">
        <h2><i class="fas fa-fire"></i> Menu Terbaru</h2>
        <?php while($p = mysqli_fetch_assoc($q_produk)): ?>
        <div class="product-item">
            <img src="upload/produk/<?= $p['foto']; ?>" onerror="this.src='assets/img/default.jpg'" alt="">
            <div class="product-info">
                <h4><?= strtoupper($p['nama_produk']); ?></h4>
                <p>Terjual: <b><?= $p['total_terjual'] ?? 0; ?></b> | Sisa Stok: <?= $p['stok']; ?></p>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
</div>

<script>
    const ctx = document.getElementById('salesChart').getContext('2d');
    
    // Membuat gradient untuk area chart
    const gradient = ctx.createLinearGradient(0, 0, 0, 400);
    gradient.addColorStop(0, 'rgba(200, 155, 108, 0.4)');
    gradient.addColorStop(1, 'rgba(200, 155, 108, 0)');

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?= json_encode($labels); ?>,
            datasets: [{
                label: 'Pendapatan (Rp)',
                data: <?= json_encode($values); ?>,
                borderColor: '#c89b6c',
                backgroundColor: gradient,
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#c89b6c',
                pointBorderColor: '#fff',
                pointRadius: 5,
                pointHoverRadius: 7
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return 'Rp ' + context.parsed.y.toLocaleString('id-ID');
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: 'rgba(255,255,255,0.05)' },
                    ticks: { 
                        color: '#888', 
                        font: { size: 10 },
                        callback: function(value) {
                            return 'Rp ' + value.toLocaleString('id-ID');
                        }
                    }
                },
                x: {
                    grid: { display: false },
                    ticks: { color: '#888', font: { size: 10 } }
                }
            }
        }
    });
</script>

</body>
</html>