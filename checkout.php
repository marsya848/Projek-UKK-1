<?php
session_start();
include 'koneksi.php';

if(!isset($_SESSION['user_id'])){
  header("Location: login.php");
  exit;
}

$user_id = $_SESSION['user_id'];

/* ================= PROSES CHECKOUT ================= */
if(isset($_POST['proses_checkout'])){
  $pengambilan = $_POST['pengambilan'];
  $metode      = $_POST['metode'];
  $jarak       = (float) $_POST['jarak'];

  // Hitung Ongkir
  if($pengambilan == 'delivery'){
    if($jarak <= 1)      $ongkir = 5000;
    elseif($jarak <= 3)  $ongkir = 10000;
    elseif($jarak <= 5)  $ongkir = 15000;
    else                 $ongkir = 20000;
  } else {
    $ongkir = 0;
  }

  // 1. Ambil data keranjang dulu
  $k = mysqli_query($conn,"
    SELECT k.produk_id, k.qty, k.catatan, k.temperature, k.size_id,
           p.harga AS harga_produk,
           s.naik_harga
    FROM keranjang k
    JOIN produk p ON k.produk_id = p.id
    LEFT JOIN size s ON s.id = k.size_id
    WHERE k.user_id = '$user_id'
  ");

  $subtotal = 0;
  $items = [];
  while($r = mysqli_fetch_assoc($k)){
    $naik = (int)($r['naik_harga'] ?? 0);
    $harga_final = $r['harga_produk'] + $naik;
    $subtotal += $harga_final * $r['qty'];

    $items[] = [
      'produk_id'  => $r['produk_id'],
      'qty'        => $r['qty'],
      'catatan'    => $r['catatan'],
      'temperature'=> $r['temperature'],
      'size_id'    => $r['size_id']
    ];
  }

  $total = $subtotal + $ongkir;

  // 2. Insert ke tabel pesanan (Tambahkan status_pesanan dan tanggal)
  // Pastikan nama kolom 'status_pesanan' dan 'tanggal' sesuai dengan databasemu
  $query_p = "INSERT INTO pesanan (user_id, total, metode_pembayaran, pengambilan, ongkir, status_pesanan, tanggal) 
              VALUES ('$user_id', '$total', '$metode', '$pengambilan', '$ongkir', 'menunggu', NOW())";
  
  $insert_p = mysqli_query($conn, $query_p);

  if($insert_p){
    $id_pesanan = mysqli_insert_id($conn);

    // 3. Insert ke detail_pesanan
    foreach($items as $r){
      $catatan = mysqli_real_escape_string($conn, $r['catatan']);
      $temp    = mysqli_real_escape_string($conn, $r['temperature']);
      $s_id    = ($r['size_id'] == '') ? "NULL" : $r['size_id'];
      
      $query_d = "INSERT INTO detail_pesanan (pesanan_id, produk_id, qty, catatan, size_id, temperature) 
                  VALUES ($id_pesanan, {$r['produk_id']}, {$r['qty']}, '$catatan', $s_id, '$temp')";
      
      mysqli_query($conn, $query_d);

      // 4. Update Stok
      mysqli_query($conn, "UPDATE produk SET stok = stok - {$r['qty']} WHERE id = {$r['produk_id']}");
    }

    // 5. Hapus Keranjang
    mysqli_query($conn, "DELETE FROM keranjang WHERE user_id = '$user_id'");

    // Redirect sesuai metode
    if($metode == 'transfer'){
      header("Location: payment.php?id=".$id_pesanan);
    }else{
      header("Location: detail_pesanan.php?id=".$id_pesanan);
    }
    exit;
  } else {
    // Jika gagal, tampilkan error MySQL untuk debugging
    die("Gagal simpan pesanan: " . mysqli_error($conn));
  }
}

/* ================= DATA CHECKOUT ================= */
$u = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM users WHERE id=$user_id"));

$k = mysqli_query($conn,"
  SELECT k.qty, k.temperature, k.catatan,
         p.nama_produk, p.foto, p.harga AS harga_produk, p.kategori,
         s.nama_size, s.naik_harga
  FROM keranjang k
  JOIN produk p ON k.produk_id = p.id
  LEFT JOIN size s ON s.id = k.size_id
  WHERE k.user_id = $user_id
");

if(mysqli_num_rows($k)==0){
  echo "<script>alert('Keranjang kosong');location='menu_pelanggan.php'</script>";
  exit;
}

$subtotal = 0;
$temp_k = mysqli_query($conn, "SELECT k.qty, p.harga, s.naik_harga FROM keranjang k JOIN produk p ON k.produk_id = p.id LEFT JOIN size s ON s.id = k.size_id WHERE k.user_id = $user_id");
while($tr = mysqli_fetch_assoc($temp_k)){
    $subtotal += ($tr['harga'] + (int)($tr['naik_harga'] ?? 0)) * $tr['qty'];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout | Cafe Hitam Merah Luxury</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;1,700&family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --gold-primary: #d4af37;
            --gold-light: #f1e5ac;
            --gold-dark: #996515;
            --dark-bg: #050505;
            --card-bg: #0f0f0f;
            --input-bg: #151515;
            --text-white: #ffffff;
            --text-krem: #e0e0e0;
        }

        body { 
            background-color: var(--dark-bg); 
            color: var(--text-white); 
            font-family: 'Poppins', sans-serif;
            background-image: radial-gradient(circle at top right, #111, #050505);
            min-height: 100vh;
        }

        h2, h3, h4, h5 { font-family: 'Playfair Display', serif; letter-spacing: 1px; color: var(--gold-light); }
        .text-gold { color: var(--gold-primary) !important; }
        .text-white-gold { color: var(--gold-light) !important; }

        /* Card Luxury - Full Black Theme */
        .bg-dark-card { 
            background: var(--card-bg); 
            border: 1px solid rgba(212, 175, 55, 0.15); 
            border-radius: 24px; 
            padding: 35px; 
            box-shadow: 0 20px 60px rgba(0,0,0,1);
        }

        /* Input, Select, Textarea - Hitam Sempurna */
        .form-control, .form-select, .input-group-text { 
            background-color: var(--input-bg) !important; 
            border: 1px solid #252525 !important; 
            color: var(--text-krem) !important; 
            border-radius: 12px;
        }

        /* Memastikan opsi di dalam select juga hitam */
        select option {
            background-color: #0f0f0f;
            color: var(--text-krem);
        }

        .form-control:focus, .form-select:focus { 
            border-color: var(--gold-primary) !important; 
            box-shadow: 0 0 10px rgba(212, 175, 55, 0.15) !important; 
            outline: none;
        }

        /* Readonly khusus untuk data pelanggan */
        .form-control[readonly] {
            background-color: #080808 !important;
            border-color: #1a1a1a !important;
            color: var(--gold-light) !important;
        }

        /* Table (Elegant Dark) */
        .table { color: var(--text-white); border-color: #222; }
        .table thead th { 
            background-color: #111;
            color: var(--gold-primary); 
            border-bottom: 2px solid var(--gold-dark);
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 2px;
            padding: 18px;
        }
        .table tbody td { padding: 18px; border-bottom: 1px solid #1a1a1a; background: transparent; }

        .img-produk { 
            width: 65px; height: 65px; 
            object-fit: cover; 
            border-radius: 12px; 
            border: 1px solid var(--gold-dark); 
        }

        /* Tombol Konfirmasi */
        .btn-cafe { 
            background: linear-gradient(135deg, var(--gold-dark), var(--gold-primary)); 
            color: #000 !important; 
            font-weight: 700; 
            border: none;
            border-radius: 50px;
            padding: 14px 40px;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: 0.3s;
        }
        .btn-cafe:hover { 
            transform: scale(1.03);
            box-shadow: 0 10px 30px rgba(212, 175, 55, 0.3);
        }

        /* Tombol Kembali Estetik */
        .btn-kembali {
            color: var(--gold-light);
            text-decoration: none;
            font-weight: 400;
            display: inline-flex;
            align-items: center;
            gap: 12px;
            padding: 12px 24px;
            border-radius: 50px;
            border: 1px solid rgba(212, 175, 55, 0.25);
            background: rgba(255,255,255,0.02);
            transition: all 0.3s ease;
        }
        .btn-kembali:hover {
            color: var(--text-white);
            background: rgba(212, 175, 55, 0.1);
            border-color: var(--gold-primary);
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
        }

        /* Summary Box */
        .summary-box { 
            background: #080808; 
            padding: 25px; 
            border-radius: 20px;
            border: 1px solid #1a1a1a;
        }
        .label-user { color: var(--gold-primary); font-size: 0.7rem; letter-spacing: 2px; text-transform: uppercase; margin-bottom: 10px; display: block; font-weight: 600;}

        /* Modal */
        .modal-content { border: 1px solid var(--gold-primary); border-radius: 25px; background: #0a0a0a; color: white; }
    </style>
</head>
<body>

<div class="container mt-5 mb-5">
    <div class="text-center mb-5">
        <h2 class="fw-bold mb-1 display-6">CHECKOUT <span class="text-gold">PREMIUM</span></h2>
        <p class="text-white-gold small letter-spacing-2" style="opacity: 0.8; letter-spacing: 5px;">CAFE HITAM MERAH</p>
    </div>

    <form id="checkoutForm" method="post">
        <input type="hidden" name="proses_checkout" value="1">

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="bg-dark-card h-100">
                    <h5 class="mb-4 text-gold fw-bold"><i class="bi bi-shield-lock me-2"></i>DATA PRIVASI</h5>
                    <div class="mb-3">
                        <label class="label-user">Nama Lengkap</label>
                        <input class="form-control" value="<?= $u['nama'] ?>" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="label-user">WhatsApp</label>
                        <input class="form-control" value="<?= $u['no_hp'] ?>" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="label-user">Alamat Pengiriman</label>
                        <textarea class="form-control" rows="5" readonly><?= $u['alamat'] ?></textarea>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="bg-dark-card">
                    <h5 class="mb-4 text-gold fw-bold"><i class="bi bi-bag-check me-2"></i>RINGKASAN PESANAN</h5>
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th>Menu</th>
                                    <th>Detail</th>
                                    <th>Harga</th>
                                    <th>Qty</th>
                                    <th class="text-end">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                mysqli_data_seek($k, 0);
                                while($r = mysqli_fetch_assoc($k)){ 
                                    $naik_harga = isset($r['naik_harga']) ? (int)$r['naik_harga'] : 0;
                                    $harga_final = $r['harga_produk'] + $naik_harga;
                                ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="/cafe_shop/upload/produk/<?= $r['foto'] ?>" class="img-produk me-3">
                                            <div>
                                                <div class="fw-bold text-white-gold"><?= $r['nama_produk'] ?></div>
                                                <small class="text-white italic" style="font-size: 0.7rem;"><?= $r['catatan'] ?: '-' ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if(strtolower($r['kategori']) == 'minuman'): ?>
                                            <span class="text-gold small"><?= strtoupper($r['nama_size'] ?? 'REGULAR') ?></span><br>
                                            <small class="text-white"><?= ucfirst($r['temperature']) ?></small>
                                        <?php else: ?>
                                            <span class="text-muted small">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-white-gold">Rp <?= number_format($harga_final) ?></td>
                                    <td class="text-white">x<?= $r['qty'] ?></td>
                                    <td class="text-end text-gold fw-bold">Rp <?= number_format($harga_final * $r['qty']) ?></td>
                                </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="row mt-4 g-3 p-3 rounded-4" style="background: #0a0a0a; border: 1px solid #1a1a1a;">
                        <div class="col-md-4">
                            <label class="label-user">Pengambilan</label>
                            <select name="pengambilan" id="pengambilan" class="form-select" onchange="hitungTotal()">
                                <option value="pickup">Ambil di Cafe (Pickup)</option>
                                <option value="delivery">Antar ke Lokasi (Delivery)</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="label-user">Jarak Antar</label>
                            <div class="input-group">
                                <input type="number" step="0.1" min="0" value="1" name="jarak" id="jarak" class="form-control" oninput="hitungTotal()">
                                <span class="input-group-text">KM</span>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="label-user">Metode Bayar</label>
                            <select name="metode" id="metode" class="form-select">
                                <option value="tunai">Tunai / COD</option>
                                <option value="transfer">Transfer Bank / E-Wallet</option>
                            </select>
                        </div>
                    </div>

                    <div class="row justify-content-end mt-4">
                        <div class="col-md-6">
                            <div class="summary-box">
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-white-gold">Subtotal Menu</span>
                                    <span class="text-white">Rp <?= number_format($subtotal) ?></span>
                                </div>
                                <div class="d-flex justify-content-between mb-3">
                                    <span class="text-white-gold">Biaya Layanan</span>
                                    <span id="ongkir" class="text-gold">Rp 0</span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center pt-3 border-top border-secondary">
                                    <h5 class="mb-0 text-gold fw-bold">TOTAL AKHIR</h5>
                                    <h3 class="mb-0 text-gold fw-bold" id="total">Rp <?= number_format($subtotal) ?></h3>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between mt-5 align-items-center">
                        <a href="menu_pelanggan.php" class="btn-kembali">
                            <i class="bi bi-chevron-left"></i> Kembali ke Menu
                        </a>
                        <button type="button" class="btn btn-cafe" onclick="handlePesan()">Konfirmasi Pesanan</button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<div class="modal fade" id="popupProses" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-body py-5 text-center">
                <i class="bi bi-stars text-gold display-3"></i>
                <h4 class="text-gold mt-3 fw-bold">PESANAN TERKIRIM</h4>
                <p class="text-white-gold px-4">Terima kasih. Tim ahli kami akan segera menyiapkan pesanan istimewa Anda.</p>
                <button class="btn btn-cafe w-100 mt-3" onclick="document.getElementById('checkoutForm').submit()">SIAP!</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
function hitungTotal(){
  let subtotal = <?= $subtotal ?>;
  let jarak = parseFloat(document.getElementById('jarak').value) || 0;
  let pengambilan = document.getElementById('pengambilan').value;
  let ongkir = 0;

  if(pengambilan === 'delivery'){
    document.getElementById('jarak').disabled = false;
    if(jarak <= 1) ongkir = 5000;
    else if(jarak <= 3) ongkir = 10000;
    else if(jarak <= 5) ongkir = 15000;
    else ongkir = 20000;
  } else {
    document.getElementById('jarak').disabled = true;
    ongkir = 0;
  }

  document.getElementById('ongkir').innerText = 'Rp ' + ongkir.toLocaleString('id-ID');
  document.getElementById('total').innerText = 'Rp ' + (subtotal + ongkir).toLocaleString('id-ID');
}

function handlePesan(){
  let metode = document.getElementById('metode').value;
  if(metode === 'transfer'){
    document.getElementById('checkoutForm').submit();
  }else{
    new bootstrap.Modal(document.getElementById('popupProses')).show();
  }
}
window.onload = hitungTotal;
</script>
</body>
</html>