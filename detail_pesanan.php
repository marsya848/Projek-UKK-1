<?php
session_start();
include 'koneksi.php';

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];

// --- LOGIKA AJAX CEK STATUS ---
if (isset($_GET['action']) && $_GET['action'] == 'cek_status') {
    header('Content-Type: application/json');
    $id_cek = (int)$_GET['id'];
    $q = mysqli_query($conn, "SELECT status_pesanan FROM pesanan WHERE id = $id_cek AND user_id = $user_id");
    $res = mysqli_fetch_assoc($q);
    echo json_encode(['status' => $res['status_pesanan'] ?? '']);
    exit;
}

$pesanan_id = (int)($_GET['id'] ?? 0);
if($pesanan_id <= 0){
    $q_last = mysqli_query($conn, "SELECT id FROM pesanan WHERE user_id = $user_id AND status_pesanan != 'keranjang' ORDER BY id DESC LIMIT 1");
    $d_last = mysqli_fetch_assoc($q_last);
    if($d_last) $pesanan_id = (int)$d_last['id'];
}

if($pesanan_id <= 0){
    echo "<p style='color:white; text-align:center; margin-top:50px;'>Pesanan tidak ditemukan.</p>";
    exit;
}

$pesanan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM pesanan WHERE id = $pesanan_id AND user_id = $user_id"));
if(!$pesanan){
    echo "<p style='color:white; text-align:center; margin-top:50px;'>Pesanan tidak ditemukan atau akses ditolak.</p>";
    exit;
}

$detail = mysqli_query($conn, "
    SELECT dp.qty, dp.catatan, dp.temperature, 
           p.nama_produk, p.kategori, p.harga AS harga_produk, p.foto, 
           s.nama_size, s.naik_harga
    FROM detail_pesanan dp
    JOIN produk p ON dp.produk_id = p.id
    LEFT JOIN size s ON dp.size_id = s.id
    WHERE dp.pesanan_id = $pesanan_id
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Luxury Receipt #<?= $pesanan_id ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700&family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --gold: #d4af37;
            --gold-light: #fcf6ba;
            --gold-gradient: linear-gradient(45deg, #bf953f, #fcf6ba, #b38728, #fcf6ba, #aa771c);
        }

        body { 
            background: #000; 
            color: #fff; 
            font-family: 'Poppins', sans-serif;
            margin: 0; padding: 0;
        }

        .receipt-card { 
            background: #0a0a0a; 
            border: 2px solid var(--gold);
            padding: 40px; 
            margin: 50px auto;
            max-width: 900px; /* Sedikit lebih lebar untuk kolom baru */
            box-shadow: 0 0 40px rgba(212, 175, 55, 0.2);
        }

        .luxury-title {
            font-family: 'Cinzel', serif;
            background: var(--gold-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: 4px;
            font-weight: 700;
        }

        .status-badge {
            border: 1px solid var(--gold);
            padding: 5px 15px;
            color: var(--gold);
            font-size: 0.8rem;
            text-transform: uppercase;
        }

        .table-luxury {
            width: 100%;
            margin-top: 30px;
            border-collapse: collapse;
        }

        .table-luxury th {
            border-bottom: 2px solid var(--gold);
            color: var(--gold);
            padding: 15px 10px;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .table-luxury td {
            border-bottom: 1px solid rgba(212, 175, 55, 0.1);
            padding: 15px 10px;
            vertical-align: middle;
            font-size: 0.9rem;
        }

        .img-item {
            width: 50px; height: 50px;
            object-fit: cover;
            border: 1px solid var(--gold);
        }

        .note-cell {
            font-size: 0.8rem;
            color: #aaa;
            font-style: italic;
            max-width: 200px;
            line-height: 1.4;
        }

        .temp-tag {
            font-size: 0.55rem;
            padding: 1px 5px;
            border-radius: 3px;
            border: 1px solid;
            vertical-align: middle;
        }
        .hot { color: #ff6b6b; border-color: #ff6b6b; }
        .ice { color: #6bcfff; border-color: #6bcfff; }

        .total-box {
            margin-top: 30px;
            border-top: 2px double var(--gold);
            padding-top: 20px;
            text-align: right;
        }

        .grand-total-val {
            font-family: 'Cinzel', serif;
            font-size: 1.8rem;
            color: var(--gold-light);
        }

        .btn-gold-action {
            background: var(--gold-gradient);
            color: #000;
            border: none;
            padding: 10px 20px;
            font-weight: 700;
            text-decoration: none;
            text-transform: uppercase;
            font-size: 0.8rem;
        }

        .btn-outline-action {
            border: 1px solid var(--gold);
            color: var(--gold);
            padding: 10px 20px;
            text-decoration: none;
            font-size: 0.8rem;
        }

        @media print {
            .no-print { display: none !important; }
            body { background: white; color: black; }
            .receipt-card { border: 1px solid black; box-shadow: none; margin: 0; max-width: 100%; }
            .table-luxury th { color: black; border-bottom: 2px solid black; }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="receipt-card">
        <div class="text-center mb-5">
            <h1 class="luxury-title mb-1">MATCHA COFFEE</h1>
            <p style="color: var(--gold); font-size: 0.7rem; letter-spacing: 3px;">OFFICIAL RECEIPT</p>
        </div>

        <div class="d-flex justify-content-between align-items-end mb-4">
            <div>
                <p class="small text-secondary mb-0">ORDER REFERENCE</p>
                <h5 class="fw-bold mb-0">#<?= $pesanan_id ?></h5>
            </div>
            <div class="text-end">
                <div id="status-badge-container" class="mb-2">
                    <span class="status-badge"><?= $pesanan['status_pesanan'] ?></span>
                </div>
                <small class="text-secondary"><?= date('d M Y | H:i', strtotime($pesanan['tanggal'])) ?></small>
            </div>
        </div>

        <table class="table-luxury">
            <thead>
                <tr>
                    <th style="width: 35%;">Description</th>
                    <th style="width: 25%;">Note</th>
                    <th class="text-center" style="width: 15%;">Rate</th>
                    <th class="text-center" style="width: 10%;">Qty</th>
                    <th class="text-end" style="width: 15%;">Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $subtotal_produk = 0;
                while($r = mysqli_fetch_assoc($detail)):
                    $harga_final = (int)$r['harga_produk'] + (int)($r['naik_harga'] ?? 0);
                    $subtotal_item = $harga_final * $r['qty'];
                    $subtotal_produk += $subtotal_item;
                ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center">
                            <img src="upload/produk/<?= $r['foto'] ?: 'default.jpg' ?>" class="img-item me-2">
                            <div>
                                <div class="fw-bold text-white">
                                    <?= htmlspecialchars($r['nama_produk']) ?>
                                    <?php if(!empty($r['temperature'])): ?>
                                        <span class="temp-tag <?= (strtolower($r['temperature']) == 'hot') ? 'hot' : 'ice' ?>">
                                            <?= strtoupper($r['temperature']) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <small style="color: var(--gold); font-size: 0.75rem;"><?= strtoupper($r['nama_size'] ?? 'Regular') ?></small>
                            </div>
                        </div>
                    </td>
                    <td class="note-cell">
                        <?= !empty($r['catatan']) ? '<i class="bi bi-quote me-1"></i>' . htmlspecialchars($r['catatan']) : '-' ?>
                    </td>
                    <td class="text-center">Rp<?= number_format($harga_final,0,',','.') ?></td>
                    <td class="text-center"><?= $r['qty'] ?></td>
                    <td class="text-end">Rp<?= number_format($subtotal_item,0,',','.') ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <div class="row justify-content-end">
            <div class="col-md-5 total-box">
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-secondary small">SUBTOTAL</span>
                    <span>Rp<?= number_format($subtotal_produk,0,',','.') ?></span>
                </div>
                <div class="d-flex justify-content-between mb-3">
                    <span class="text-secondary small">DELIVERY</span>
                    <span>Rp<?= number_format($pesanan['ongkir'],0,',','.') ?></span>
                </div>
                <div class="d-flex justify-content-between align-items-center">
                    <span class="fw-bold" style="color: var(--gold);">GRAND TOTAL</span>
                    <span class="grand-total-val">Rp<?= number_format($pesanan['total'],0,',','.') ?></span>
                </div>
            </div>
        </div>

        <div class="mt-5 d-flex justify-content-center gap-3 no-print">
            <a href="profile.php" class="btn-outline-action">
                <i class="bi bi-arrow-left me-2"></i> PROFILE
            </a>
            <button onclick="window.print()" class="btn-gold-action">
                <i class="bi bi-printer me-2"></i> PRINT RECEIPT
            </button>
        </div>
    </div>
</div>

<script>
let isFinished = false;
const pesananId = <?= $pesanan_id ?>;

function autoCheckStatus() {
    if(isFinished) return;
    if (sessionStorage.getItem('popup_selesai_' + pesananId)) {
        isFinished = true; return;
    }

    fetch(`detail_pesanan.php?action=cek_status&id=${pesananId}`)
    .then(res => res.json())
    .then(data => {
        if (!data.status) return;
        const status = data.status.toLowerCase();
        const container = document.getElementById('status-badge-container');
        if (container) container.innerHTML = `<span class="status-badge">${status}</span>`;

        if (status === 'selesai') {
            isFinished = true;
            sessionStorage.setItem('popup_selesai_' + pesananId, 'true');
            Swal.fire({
                title: 'EXQUISITE!',
                text: 'Your order is ready. Thank you!',
                icon: 'success',
                background: '#0a0a0a',
                color: '#d4af37',
                confirmButtonColor: '#d4af37'
            });
        }
    });
}
setInterval(autoCheckStatus, 5000);
</script>

</body>
</html>