<?php
session_start();
include 'koneksi.php';

$id = (int)$_GET['id'];
$p = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM produk WHERE id=$id"));
$stok = $p['stok'] ?? 0;

$sizes = [];
if($p['kategori'] === 'minuman'){
    $res = mysqli_query($conn,"SELECT * FROM size");
    while($row = mysqli_fetch_assoc($res)) $sizes[] = $row;
}
?>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<style>
    /* Luxury Gold & Black Theme */
:root {
    --gold-primary: #d4af37;
    --gold-light: #f9e29c;
    --gold-dark: #aa8a2e;
    --luxury-black: #0a0a0a;
    --card-bg: #151515;
}

/* Background Form & Container */
#cartForm {
    background: var(--luxury-black);
    padding: 15px;
    border-radius: 20px;
    color: #fff;
}

/* Luxury Image Container */
.img-container {
    width: 100%; 
    height: 250px; 
    background: radial-gradient(circle, #222 0%, #000 100%); 
    border-radius: 15px;
    overflow: hidden; 
    display: flex; 
    justify-content: center; 
    align-items: center;
    border: 1px solid #2a2a2a;
    box-shadow: inset 0 0 40px rgba(0,0,0,0.8);
}

.img-container img { 
    width: 100%; 
    height: 100%; 
    object-fit: contain; 
    padding: 15px;
    filter: drop-shadow(0 10px 15px rgba(0,0,0,0.9));
}

/* Text Styling */
h4.fw-bold { color: #fff; letter-spacing: 0.5px; }
h5.text-danger, .text-danger { color: var(--gold-primary) !important; }
.text-white { color: #eee !important; }

/* Option Group (Radio Buttons) */
.option-group input[type="radio"] { display: none; }
.option-group label {
    display: block; 
    padding: 12px; 
    background: #111; 
    border: 1px solid #333; 
    border-radius: 10px; 
    cursor: pointer; 
    text-align: center; 
    transition: all 0.3s ease; 
    color: #888;
}

.option-group input[type="radio"]:checked + label {
    background: linear-gradient(145deg, var(--gold-dark), var(--gold-primary));
    border-color: var(--gold-light); 
    color: #000; 
    font-weight: bold;
    box-shadow: 0 4px 15px rgba(212, 175, 55, 0.3);
}

/* Qty Control */
.qty-control { 
    display: flex; 
    align-items: center; 
    gap: 10px; 
    background: #1a1a1a;
    border: 1px solid #333;
    border-radius: 30px;
    padding: 2px 10px;
}

.btn-qty {
    background: none; border: none; 
    color: var(--gold-primary); 
    font-size: 22px;
    font-weight: bold; cursor: pointer;
}

#qty {
    font-size: 16px; font-weight: bold; 
    color: white; width: 45px;
    text-align: center; background: transparent; 
    border: none;
}

/* Input & Textarea */
.form-control {
    background: #111 !important;
    border: 1px solid #333 !important;
    color: #ccc !important;
    border-radius: 10px;
}

.form-control:focus {
    border-color: var(--gold-primary) !important;
    box-shadow: 0 0 8px rgba(212, 175, 55, 0.2) !important;
}

/* Action Button */
.btn-danger {
    background: linear-gradient(135deg, var(--gold-primary), var(--gold-dark)) !important;
    border: none !important;
    color: #000 !important;
    font-weight: bold;
    text-transform: uppercase;
    letter-spacing: 1px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.4);
}

.btn-danger:hover {
    background: linear-gradient(135deg, var(--gold-light), var(--gold-primary)) !important;
    transform: translateY(-1px);
}
</style>

<form id="cartForm" onsubmit="addCart(event)">
    <input type="hidden" name="produk_id" value="<?= $p['id'] ?>">
    <input type="hidden" id="stok" value="<?= $stok ?>">
    <input type="hidden" id="hargaDasarHidden" value="<?= $p['harga'] ?>">

    <div class="img-container mb-3 shadow">
        <img src="upload/produk/<?= $p['foto'] ?>" alt="<?= $p['nama_produk'] ?>">
    </div>

    <div class="d-flex justify-content-between align-items-start mb-2 text-white">
        <div>
            <h4 class="fw-bold mb-0"><?= $p['nama_produk'] ?></h4>
            <p class="text-danger small mb-0"><?= $p['deskripsi'] ?></p>
        </div>
        <h5 class="text-danger fw-bold">Rp <?= number_format($p['harga'],0,',','.') ?></h5>
    </div>

    <hr style="border-color: #444;">

    <?php if($p['kategori'] === 'minuman'): ?>
    <h6 class="fw-bold mb-2 text-white">Temperature</h6>
    <div class="row g-2 option-group mb-3">
        <div class="col-6">
            <input type="radio" id="ice" name="temperature" value="ice" checked onchange="updateHarga()">
            <label for="ice"><i class="bi bi-snow2"></i> Ice</label>
        </div>
        <div class="col-6">
            <input type="radio" id="hot" name="temperature" value="hot" onchange="updateHarga()">
            <label for="hot"><i class="bi bi-fire"></i> Hot</label>
        </div>
    </div>

    <h6 class="fw-bold mb-2 text-white">Pilih Ukuran</h6>
    <div class="row g-2 option-group mb-3">
        <?php foreach($sizes as $s): 
              $naik = (int)$s['naik_harga'];
        ?>
        <div class="col-4">
            <input type="radio" id="size<?= $s['id'] ?>" name="size_id" value="<?= $s['id'] ?>" 
                   data-naik="<?= $naik ?>" <?= $naik == 0 ? 'checked' : '' ?> onchange="updateHarga()">
            <label for="size<?= $s['id'] ?>">
                <div class="small fw-bold"><?= strtoupper($s['nama_size']) ?></div>
                <div style="font-size: 10px; opacity: 0.8;"><?= $naik > 0 ? '+'.number_format($naik,0,',','.') : 'NORMAL' ?></div>
            </label>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <h6 class="fw-bold mb-2 text-white">Catatan</h6>
    <textarea name="catatan" class="form-control bg-dark text-white border-secondary mb-4" placeholder="Kurangi gula..."></textarea>

    <div class="d-flex gap-3 align-items-center">
        <div class="qty-control">
            <button type="button" class="btn-qty" onclick="adjustQty(-1)">&lt;</button>
            <input type="number" id="qty" name="qty" value="1" oninput="validasiInputManual()">
            <button type="button" class="btn-qty" onclick="adjustQty(1)">&gt;</button>
        </div>

        <button type="submit" class="btn btn-danger flex-fill fw-bold rounded-pill py-2 shadow-sm">
            + Tambah Rp <span id="btnHarga"><?= number_format($p['harga'],0,',','.') ?></span>
        </button>
    </div>
</form>

<script>
// Validasi saat user mengetik manual
function validasiInputManual() {
    const qtyInput = document.getElementById('qty');
    const stok = parseInt(document.getElementById('stok').value) || 0;
    let val = parseInt(qtyInput.value);

    if (isNaN(val) || val < 1) {
        qtyInput.value = 1; // Jika kosong atau 0, kembalikan ke 1
    } else if (val > stok) {
        alert("Stok tidak mencukupi! Maksimal: " + stok);
        qtyInput.value = stok; // Jika melebihi stok, set ke maksimal stok
    }
    updateHarga();
}

function adjustQty(val) {
    const qtyInput = document.getElementById('qty');
    const stok = parseInt(document.getElementById('stok').value) || 0;
    let currentQty = parseInt(qtyInput.value) || 1;
    let newQty = currentQty + val;

    if (newQty >= 1 && newQty <= stok) {
        qtyInput.value = newQty;
        updateHarga();
    }
}

function updateHarga() {
    const hargaDasar = <?= (int)$p['harga'] ?>;
    const qty = parseInt(document.getElementById('qty').value) || 1;
    let naik = 0;
    const sz = document.querySelector('input[name="size_id"]:checked');
    if(sz) naik = parseInt(sz.dataset.naik) || 0;

    const total = (hargaDasar + naik) * qty;
    document.getElementById('btnHarga').innerText = new Intl.NumberFormat('id-ID').format(total);
}

updateHarga();
</script>