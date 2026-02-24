<?php
session_start();
include 'koneksi.php';

// --- LOGIKA PENERIMA NOTIFIKASI TANPA REFRESH (TAMBAHAN) ---
if (isset($_GET['cek_jumlah_pesanan'])) {
    $count_query = mysqli_query($conn, "SELECT COUNT(id) as total FROM pesanan");
    $count_data = mysqli_fetch_assoc($count_query);
    echo $count_data['total'];
    exit; // Berhenti di sini agar tidak memuat sisa HTML
}

// --- LOGIKA UPDATE STATUS ---
if (isset($_POST['update_status'])) {
    $id = mysqli_real_escape_string($conn, $_POST['pesanan_id']);
    $status_p = mysqli_real_escape_string($conn, $_POST['status_pesanan']);
    
    $check_query = mysqli_query($conn, "SELECT metode_pembayaran FROM pesanan WHERE id = '$id'");
    $data_pesanan = mysqli_fetch_assoc($check_query);
    $is_tunai = (strtolower($data_pesanan['metode_pembayaran'] ?? '') == 'tunai');

    if ($is_tunai) {
        $status_b = 'paid';
    } else {
        $status_b = mysqli_real_escape_string($conn, $_POST['status_pembayaran'] ?? 'pending');
    }

    mysqli_begin_transaction($conn);
    try {
        mysqli_query($conn, "UPDATE pesanan SET status_pesanan = '$status_p' WHERE id = '$id'");
        mysqli_query($conn, "UPDATE payment SET payment_status = '$status_b' WHERE pesanan_id = '$id'");
        
        mysqli_commit($conn);
        echo "<script>alert('Status berhasil diperbarui!'); window.location='kelola_pesanan_admin.php';</script>";
    } catch (Exception $e) {
        mysqli_rollback($conn);
        echo "<script>alert('Gagal memperbarui status.');</script>";
    }
}

// Ambil jumlah awal untuk variabel JS
$count_query = mysqli_query($conn, "SELECT COUNT(id) as total FROM pesanan");
$count_data = mysqli_fetch_assoc($count_query);
$current_total = $count_data['total'];

// Query Utama
$query = "SELECT p.*, u.nama as nama_pelanggan, u.no_hp, u.alamat, 
          pay.payment_status, pay.payment_type
          FROM pesanan p
          LEFT JOIN users u ON p.user_id = u.id
          LEFT JOIN payment pay ON p.id = pay.pesanan_id
          ORDER BY p.tanggal DESC";
$sql = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Manajemen Pesanan | Admin Cafe</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600&display=swap');
        * { margin:0; padding:0; box-sizing:border-box; font-family: 'Inter', sans-serif; }
        body { background: #0f0f0f; color: #e0e0e0; padding: 20px; }
        
        .container { 
            max-width: 1400px; 
            margin: 80px auto 20px auto; 
        }

        .header-section { margin-bottom: 25px; border-left: 4px solid #c89b6c; padding-left: 15px; }
        h2 { color: #c89b6c; font-size: 22px; }
        h2 span { color: #666; font-size: 14px; font-weight: 300; }
        table { width: 100%; border-collapse: separate; border-spacing: 0 12px; }
        th { color: #666; padding: 0 15px; text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: 1px; }
        td { background: #161616; padding: 18px; vertical-align: top; border-top: 1px solid #222; border-bottom: 1px solid #222; }
        td:first-child { border-left: 1px solid #222; border-radius: 10px 0 0 10px; }
        td:last-child { border-right: 1px solid #222; border-radius: 0 10px 10px 0; }
        
        .cust-name { color: #c89b6c; font-weight: 600; font-size: 14px; margin-bottom: 4px; display: block; }
        .cust-info { font-size: 11px; color: #888; margin-top: 2px; line-height: 1.4; }
        .item-row { background: #1f1f1f; padding: 10px; border-radius: 6px; margin-bottom: 8px; display: flex; justify-content: space-between; align-items: center; border-left: 2px solid #c89b6c; }
        .item-label { font-size: 13px; font-weight: 400; }
        .item-qty { background: #c89b6c; color: #000; padding: 2px 8px; border-radius: 4px; font-weight: 600; font-size: 12px; }
        .item-meta { font-size: 10px; color: #666; display: block; margin-top: 3px; }
        
        .pill { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 4px; font-size: 10px; font-weight: 600; }
        .pill-delivery { background: #1e3a8a; color: #60a5fa; }
        .pill-pickup { background: #371d53; color: #a855f7; }
        
        .status-badge { padding: 4px 8px; border-radius: 4px; font-size: 10px; font-weight: bold; display: inline-block; }
        .bg-paid { background: #064e3b; color: #34d399; }
        .bg-pending { background: #450a0a; color: #f87171; }
        
        select { width: 100%; background: #000; color: #fff; border: 1px solid #333; padding: 6px; border-radius: 4px; font-size: 11px; margin-bottom: 5px; }
        .btn-save { width: 100%; background: #c89b6c; color: #000; border: none; padding: 8px; border-radius: 4px; font-weight: 600; cursor: pointer; font-size: 11px; }

        #notification-popup {
    display: none; /* Awalnya sembunyi */
    position: fixed;
    top: 30px;
    right: 30px;
    background: #c89b6c;
    color: #000;
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0 15px 50px rgba(0,0,0,0.8);
    /* Gunakan z-index tertinggi agar tidak tertutup navbar atau tabel */
    z-index: 999999 !important; 
    min-width: 300px;
    border: 2px solid #fff;
    animation: slideIn 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}

@keyframes slideIn { 
    from { transform: translateX(150%); opacity: 0; } 
    to { transform: translateX(0); opacity: 1; } 
}
    </style>
</head>
<body>
<?php include 'navbar _admin.php'; ?>

<audio id="notifSound" src="https://assets.mixkit.co/active_storage/sfx/2869/2869-preview.mp3" preload="auto"></audio>

<div id="notification-popup">
    <div style="display: flex; align-items: center; gap: 15px;">
        <i class="fas fa-bell fa-2x"></i>
        <div>
            <strong style="display: block; font-size: 16px;">PESANAN BARU MASUK!</strong>
            <span style="font-size: 12px;">Data akan diperbarui secara otomatis.</span>
        </div>
        <button onclick="closeNotif()" style="background:none; border:none; cursor:pointer; font-size:18px; margin-left:10px;">&times;</button>
    </div>
</div>

<div class="container">
    <div class="header-section">
        <h2>DASHBOARD PESANAN <span>| Manajemen Antrean Admin</span></h2>
    </div>

    <table>
        <thead>
            <tr>
                <th width="20%">Pelanggan & Alamat</th>
                <th width="33%">Daftar Menu & Jumlah</th>
                <th width="15%">Metode Ambil</th>
                <th width="15%">Total Bayar</th>
                <th width="17%">Aksi Status</th>
            </tr>
        </thead>
        <tbody>
            <?php while($row = mysqli_fetch_assoc($sql)): 
                $metode = strtolower($row['metode_pembayaran'] ?? '');
                $is_transfer = ($metode != 'tunai' && !empty($metode));
            ?>
            <tr>
                <td>
                    <span class="cust-name"><?= strtoupper($row['nama_pelanggan'] ?? 'Guest') ?></span>
                    <div class="cust-info"><i class="fas fa-phone fa-fw"></i> <?= $row['no_hp'] ?: '-' ?></div>
                    <div class="cust-info"><i class="fas fa-map-marker-alt fa-fw"></i> <?= $row['alamat'] ?: '-' ?></div>
                    <div class="cust-info" style="color:#555; margin-top:5px;"><i class="far fa-clock fa-fw"></i> <?= date('H:i | d M', strtotime($row['tanggal'])) ?></div>
                </td>

                <td>
                    <?php 
                    $p_id = $row['id'];
                    $q_item = "SELECT p.nama_produk, p.kategori, IFNULL(s.nama_size, '-') as ukuran, dp.catatan, dp.temperature, dp.qty
                               FROM detail_pesanan dp
                               INNER JOIN produk p ON dp.produk_id = p.id
                               LEFT JOIN size s ON dp.size_id = s.id
                               WHERE dp.pesanan_id = '$p_id'";
                    
                    $res_item = mysqli_query($conn, $q_item);
                    while($item = mysqli_fetch_assoc($res_item)):
                    ?>
                    <div class="item-row">
                        <div>
                            <span class="item-label"><?= $item['nama_produk'] ?></span>
                            <span class="item-meta">
                                <?php 
                                    if (strtolower($item['kategori'] ?? '') == 'minuman') {
                                        $temp = (!empty($item['temperature'])) ? " (" . ucfirst($item['temperature']) . ")" : "";
                                        echo $item['ukuran'] . $temp . " | ";
                                    }
                                ?>
                                Note: <?= $item['catatan'] ?: '-' ?>
                            </span>
                        </div>
                        <div class="item-qty"><?= $item['qty'] ?>x</div>
                    </div>
                    <?php endwhile; ?>
                </td>

                <td>
                    <div class="pill <?= $row['pengambilan'] == 'delivery' ? 'pill-delivery' : 'pill-pickup' ?>">
                        <i class="fas <?= $row['pengambilan'] == 'delivery' ? 'fa-truck' : 'fa-box' ?>"></i> 
                        <?= strtoupper($row['pengambilan']) ?>
                    </div>
                </td>

                <td>
                    <div style="font-size: 15px; font-weight: bold; color: #c89b6c;">
                        Rp <?= number_format($row['total'], 0, ',', '.') ?>
                    </div>
                    <div style="font-size: 10px; color: #555; margin: 4px 0;">
                        <?= strtoupper($row['metode_pembayaran']) ?>
                    </div>
                    <span class="status-badge bg-paid"><?= strtoupper($row['payment_status'] ?? 'PAID') ?></span>
                </td>

                <td>
                    <form method="POST">
                        <input type="hidden" name="pesanan_id" value="<?= $row['id'] ?>">
                        <select name="status_pesanan">
                            <option value="menunggu" <?= $row['status_pesanan']=='menunggu'?'selected':'' ?>>Menunggu</option>
                            <option value="diproses" <?= $row['status_pesanan']=='diproses'?'selected':'' ?>>Diproses</option>
                            <option value="siap" <?= $row['status_pesanan']=='siap'?'selected':'' ?>>Siap Ambil</option>
                            <option value="diantar" <?= $row['status_pesanan']=='diantar' ? 'selected' : '' ?>>Diantar</option>
                            <option value="selesai" <?= $row['status_pesanan']=='selesai'?'selected':'' ?>>Selesai</option>
                        </select>
                        <?php if($is_transfer): ?>
                        <select name="status_pembayaran">
                            <option value="pending" <?= $row['payment_status']=='pending'?'selected':'' ?>>Pending (Transfer)</option>
                            <option value="paid" <?= $row['payment_status']=='paid'?'selected':'' ?>>Paid (Lunas)</option>
                        </select>
                        <?php endif; ?>
                        <button type="submit" name="update_status" class="btn-save">UPDATE STATUS</button>
                    </form>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<script>
    // Variabel untuk menyimpan jumlah pesanan terakhir
    let lastCount = <?= $current_total ?>;

    function checkNewOrders() {
    // Menggunakan fetch ke file itu sendiri
    fetch('?cek_jumlah_pesanan=1')
        .then(response => response.text())
        .then(data => {
            let currentCount = parseInt(data.trim());
            
            // Cek di console browser (F12) untuk melihat apakah angka berubah
            console.log("Jumlah lama: " + lastCount + " | Jumlah baru: " + currentCount);

            if (currentCount > lastCount) {
                lastCount = currentCount; 
                playNotification();
            }
        })
        .catch(err => console.error("Gagal mengecek data:", err));
}

function playNotification() {
    const popup = document.getElementById('notification-popup');
    const sound = document.getElementById('notifSound');

    if (popup) {
        // Paksa tampil menggunakan inline style tertinggi
        popup.style.setProperty('display', 'block', 'important');
        
        // Putar suara
        if (sound) {
            sound.play().catch(e => console.log("Izin suara diperlukan"));
        }

        // Jangan langsung reload, beri waktu admin melihat popup (misal 5 detik)
        setTimeout(() => {
            window.location.reload();
        }, 5000);
    }
}

    function playNotification() {
        document.getElementById('notification-popup').style.display = 'block';
        let sound = document.getElementById('notifSound');
        sound.play().catch(e => console.log("Butuh interaksi user untuk suara"));
    }

    function closeNotif() {
        document.getElementById('notification-popup').style.display = 'none';
    }

    // Jalankan pengecekan setiap 5 detik secara otomatis di latar belakang
    setInterval(checkNewOrders, 5000);

    // Sekali saja: izinkan audio setelah admin klik di mana saja dalam halaman
    document.addEventListener('click', function() {
        const sound = document.getElementById('notifSound');
        sound.muted = false;
    }, { once: true });
</script>

</body>
</html>