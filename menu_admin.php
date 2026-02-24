<?php
session_start();
include 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['aksi']) && $_GET['aksi'] === 'simpan_transaksi') {
    header('Content-Type: application/json');
    $input = json_decode(file_get_contents('php://input'), true);
    $nama_pelanggan = mysqli_real_escape_string($conn, $input['nama_pelanggan']);
    $total_bayar    = $input['total'];
    $metode         = $input['metode']; 
    $app_payment    = isset($input['app_payment']) ? strtolower($input['app_payment']) : 'cash';
    $items          = $input['item'];

    mysqli_begin_transaction($conn);
    try {
        $check_user = mysqli_query($conn, "SELECT id FROM users WHERE nama = '$nama_pelanggan' LIMIT 1");
        if (mysqli_num_rows($check_user) > 0) {
            $user_id = mysqli_fetch_assoc($check_user)['id'];
        } else {
            mysqli_query($conn, "INSERT INTO users (nama, role) VALUES ('$nama_pelanggan', 'pelanggan')");
            $user_id = mysqli_insert_id($conn);
        }

        mysqli_query($conn, "INSERT INTO pesanan (user_id, total, metode_pembayaran, pengambilan, status_pesanan, tanggal) 
                             VALUES ('$user_id', '$total_bayar', '$metode', 'pickup', 'selesai', NOW())");
        $pesanan_id = mysqli_insert_id($conn);

        mysqli_query($conn, "INSERT INTO payment (pesanan_id, payment_type, payment_status, payment_date) 
                             VALUES ('$pesanan_id', '$app_payment', 'paid', NOW())");

        foreach ($items as $item) {
            $nama_p = $item['nama'];
            $qty    = $item['qty'];
            $note   = mysqli_real_escape_string($conn, $item['catatan']);
            $size_id = ($item['ukuran'] === 'large') ? 2 : (($item['ukuran'] === 'jumbo') ? 3 : 1);
            $temp   = mysqli_real_escape_string($conn, $item['suhu'] ?? '');

            $res_prod = mysqli_query($conn, "SELECT id FROM produk WHERE nama_produk = '$nama_p' LIMIT 1");
            $p_data = mysqli_fetch_assoc($res_prod);
            $produk_id = $p_data['id'];

            mysqli_query($conn, "INSERT INTO detail_pesanan (pesanan_id, produk_id, qty, catatan, size_id, temperature) 
                                 VALUES ('$pesanan_id', '$produk_id', '$qty', '$note', '$size_id', '$temp')");

            mysqli_query($conn, "UPDATE produk SET stok = stok - $qty WHERE id = '$produk_id'");
            mysqli_query($conn, "UPDATE produk SET status = 'habis' WHERE id = '$produk_id' AND stok <= 0");
        }

        mysqli_commit($conn);
        echo json_encode(['status' => 'success']);
    } catch (Exception $e) {
        mysqli_rollback($conn);
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}
$query_produk = mysqli_query($conn, "SELECT * FROM produk");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kasir Pro | Coffee Shopp</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; font-family: 'Poppins', sans-serif; }
        body { background: #0a0a0a; color: #fff; height: 100vh; display: flex; flex-direction: column; overflow: hidden; }
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.9); align-items: center; justify-content: center; }
        .modal-content { background: #1a1a1a; padding: 20px; border-radius: 12px; width: 400px; border: 1px solid #c89b6c; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; font-size: 11px; color: #c89b6c; margin-bottom: 5px; }
        .form-group input, .form-group select { width: 100%; padding: 10px; background: #222; border: 1px solid #333; color: #fff; border-radius: 6px; }
        .btn-confirm { background: #c89b6c; color: #000; border: none; padding: 12px; width: 100%; border-radius: 6px; font-weight: bold; cursor: pointer; margin-top: 10px; }
        .kasir-container { display: grid; grid-template-columns: 1fr 400px; flex-grow: 1; overflow: hidden; }
        .menu-section { padding: 20px; overflow-y: auto; background: #0f0f0f; }
        .grid-produk { display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 15px; }
        .card-produk { 
            background: #1a1a1a; 
            border-radius: 10px; 
            padding: 10px; 
            border: 1px solid #222; 
            cursor: pointer; 
            position: relative;
            /* Tambahkan transisi agar animasi halus */
            transition: all 0.3s ease;
            user-select: none;
        }

        /* Animasi saat kursor menyentuh kartu (Hover) */
        .card-produk:hover {
            transform: translateY(-5px) scale(1.03); /* Naik sedikit dan membesar */
            border-color: #c89b6c; /* Warna border berubah jadi emas */
            box-shadow: 0 10px 20px rgba(200, 155, 108, 0.2); /* Efek cahaya di bawah */
            background: #222;
        }

        /* Animasi saat kartu diklik (Efek Kepencet) */
        .card-produk:active {
            transform: scale(0.95); /* Mengecil sejenak seperti ditekan */
            transition: transform 0.1s;
        }

        /* Pastikan kartu yang habis tidak memiliki animasi */
        .card-produk.habis:hover {
            transform: none;
            border-color: #222;
            box-shadow: none;
        }
        .card-produk.habis { opacity: 0.4; cursor: not-allowed; }
        .status-badge { position: absolute; top: 8px; right: 8px; font-size: 9px; padding: 2px 6px; border-radius: 3px; color: #fff; font-weight: bold; }
        .billing-section { background: #111; border-left: 1px solid #222; padding: 20px; display: flex; flex-direction: column; }
        .cart-list { flex-grow: 1; overflow-y: auto; }
        .cart-item { background: #1a1a1a; padding: 12px; border-radius: 8px; margin-bottom: 8px; border-left: 3px solid #c89b6c; }
        .cart-item-info { display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px; }
        .qty-controls { display: flex; align-items: center; gap: 12px; background: #222; padding: 5px 10px; border-radius: 20px; border: 1px solid #333; }
        .qty-btn { background: none; border: none; color: #c89b6c; cursor: pointer; font-weight: bold; font-size: 16px; padding: 0 5px; }
        .qty-val { font-size: 14px; min-width: 20px; text-align: center; }

        #receipt-print { display: none; }
        @media print {
            body * { visibility: hidden; }
            #receipt-print, #receipt-print * { visibility: visible; }
            #receipt-print { display: block !important; position: absolute; left: 0; top: 0; width: 100%; color: #000; background: #fff; padding: 10px; font-family: monospace; font-size: 12px; }
            .receipt-item { display: flex; justify-content: space-between; margin-bottom: 2px; }
        }

/* Container khusus filter & search agar tidak mengganggu layout lain */
.header-filter-area {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.category-buttons { display: flex; gap: 8px; }
.category-buttons button { 
    background: #1a1a1a; border: 1px solid #333; color: #c89b6c; 
    padding: 7px 15px; border-radius: 6px; cursor: pointer; font-size: 12px;
}
.category-buttons button.active { background: #c89b6c; color: #000; font-weight: bold; }

/* Animasi Search Expand */
.search-box-wrapper {
    display: flex;
    align-items: center;
    background: #1a1a1a;
    border: 1px solid #333;
    border-radius: 50px;
    padding: 4px;
    transition: width 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    width: 38px;
    overflow: hidden;
}
.search-box-wrapper.active { width: 220px; border-color: #c89b6c; }
.search-box-wrapper input {
    background: transparent; border: none; outline: none;
    color: #fff; padding: 0 10px; width: 100%; display: none; font-size: 13px;
}
.search-box-wrapper.active input { display: block; }
.search-icon-trigger {
    min-width: 30px; height: 30px; display: flex;
    align-items: center; justify-content: center; color: #c89b6c; cursor: pointer;
}
    </style>
</head>
<body>

<?php include 'navbar _admin.php'; ?>

<div id="modalMenu" class="modal">
    <div class="modal-content">
        <h3 id="modalTitle" style="color:#c89b6c; margin-bottom:5px;">Pilihan Menu</h3>
        <p id="modalStockInfo" style="font-size: 11px; color: #888; margin-bottom: 15px;"></p>
        <input type="hidden" id="tempName"><input type="hidden" id="tempPrice"><input type="hidden" id="tempCat"><input type="hidden" id="tempMaxStock">
        <div id="drinkOptions">
            <div class="form-group"><label>Suhu</label><select id="selectTemp"><option value="Ice">Ice</option><option value="Hot">Hot</option></select></div>
            <div class="form-group"><label>Ukuran</label>
                <select id="selectSize">
                    <option value="regular">Regular (+0)</option>
                    <option value="large">Large (+3.000)</option>
                    <option value="jumbo">Jumbo (+5.000)</option>
                </select>
            </div>
        </div>
        <div class="form-group"><label>Catatan</label><input type="text" id="inputNote" placeholder="Contoh: Less Sugar"></div>
        <button class="btn-confirm" onclick="addToCartFinal()">MASUKKAN KERANJANG</button>
        <button class="btn-confirm" style="background:#333; color:#fff;" onclick="closeModal()">BATAL</button>
    </div>
</div>

<div id="modalPay" class="modal">
    <div class="modal-content">
        <h3 style="color:#c89b6c; text-align:center; margin-bottom:20px;">CHECKOUT</h3>
        <div class="form-group"><label>Nama Pelanggan</label><input type="text" id="mainCustomerName"></div>
        <div class="form-group">
            <label>Metode Pembayaran</label>
            <select id="mainMetode" onchange="togglePayType()">
                <option value="tunai">TUNAI (CASH)</option>
                <option value="transfer">TRANSFER (E-WALLET)</option>
            </select>
        </div>
        <div id="rowQR" style="display:none; text-align:center; margin-bottom:15px;">
            <p style="font-size:10px; color:#c89b6c;">Silahkan Scan QRIS:</p>
            <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=PAYMENT_QR" style="border:5px solid #fff; border-radius:5px;">
        </div>
        <div id="rowApp" class="form-group" style="display:none;">
            <label>Pilih Aplikasi</label>
            <select id="mainApp"><option value="dana">DANA</option><option value="ovo">OVO</option><option value="gopay">GOPAY</option><option value="qris">QRIS</option></select>
        </div>
        <div id="rowCash" class="form-group">
            <label>Uang Tunai</label>
            <input type="number" id="mainCash" oninput="calcChange()">
            <p style="margin-top:5px; font-size:12px; text-align:right;">Kembalian: <span id="mainChange" style="color:#00ff00; font-weight:bold;">Rp 0</span></p>
        </div>
        <button class="btn-confirm" onclick="prosesSimpan()">PROSES & CETAK STRUK</button>
        <button class="btn-confirm" style="background:#333; color:#fff;" onclick="document.getElementById('modalPay').style.display='none'">BATAL</button>
    </div>
</div>

<div class="kasir-container">
    <div class="menu-section">
    <div class="header-filter-area">
        <div class="category-buttons">
            <button class="active" onclick="filterMenu('all', this)">ALL</button>
            <button onclick="filterMenu('makanan', this)">MAKANAN</button>
            <button onclick="filterMenu('minuman', this)">MINUMAN</button>
        </div>

        <div class="search-box-wrapper" id="searchWrap">
            <input type="text" id="searchInput" placeholder="Cari menu..." onkeyup="runFilter()">
            <div class="search-icon-trigger" onclick="toggleSearch()">
                <i class="fa fa-search"></i>
            </div>
        </div>
    </div>

    <div class="grid-produk">
        <?php 
        mysqli_data_seek($query_produk, 0);
        while($p = mysqli_fetch_assoc($query_produk)): 
        ?>
        <div class="card-produk <?= ($p['stok'] <= 0) ? 'habis' : '' ?>" 
             data-nama="<?= strtolower($p['nama_produk']) ?>" 
             data-kategori="<?= strtolower($p['kategori']) ?>"
             onclick="<?= ($p['stok'] > 0) ? "openModal('".$p['nama_produk']."', ".$p['harga'].", '".$p['kategori']."', ".$p['stok'].")" : "" ?>">
             
            <span class="status-badge" style="background:<?= $p['stok'] > 0 ? '#28a745':'#dc3545' ?>"><?= $p['stok'] > 0 ? 'STOK: '.$p['stok'] : 'HABIS' ?></span>
            <img src="upload/produk/<?= $p['foto'] ?>" style="width:100%; height:100px; object-fit:cover; border-radius:6px;">
            <h4 style="font-size:13px; margin-top:8px;"><?= $p['nama_produk'] ?></h4>
            <p style="color:#c89b6c; font-weight:bold; font-size:14px;">Rp <?= number_format($p['harga'],0,',','.') ?></p>
        </div>
        <?php endwhile; ?>
    </div>
</div>

    <div class="billing-section">
        <h3>Keranjang</h3>
        <div class="cart-list" id="cart-list"></div>
        <div style="padding:15px; background:#1a1a1a; border-radius:8px; border:1px solid #c89b6c; margin-bottom:10px;">
            <div style="display:flex; justify-content:space-between; font-size:18px; font-weight:bold;">
                <span>Total</span><span id="total-cart" style="color:#c89b6c;">Rp 0</span>
            </div>
        </div>
        <button class="btn-confirm" onclick="document.getElementById('modalPay').style.display='flex'">CHECKOUT SEKARANG</button>
    </div>
</div>

<div id="receipt-print">
    <center>
        <h2>CAFE SHOPP</h2>
        <hr style="border:0.5px dashed #000;">
        <p id="r-date"></p>
    </center>
    <p>Pelanggan : <span id="r-name"></span></p>
    <p>Metode    : <span id="r-method"></span></p>
    <hr style="border:0.5px dashed #000;">
    <div id="r-items-box"></div>
    <hr style="border:0.5px dashed #000;">
    <div class="receipt-item"><b>TOTAL</b><b id="r-total"></b></div>
    <div id="r-cash-section">
        <div class="receipt-item"><span>Bayar</span><span id="r-pay"></span></div>
        <div class="receipt-item"><span>Kembali</span><span id="r-change"></span></div>
    </div>
    <center><p>TERIMA KASIH</p></center>
</div>

<script>
let keranjang = [];
let totalGlobal = 0;

// Update: Menangkap parameter stok
function openModal(n, h, k, stok) {
    document.getElementById('modalMenu').style.display = 'flex';
    document.getElementById('modalTitle').innerText = n;
    document.getElementById('modalStockInfo').innerText = "Tersedia: " + stok + " item";
    document.getElementById('tempName').value = n;
    document.getElementById('tempPrice').value = h;
    document.getElementById('tempCat').value = k;
    document.getElementById('tempMaxStock').value = stok; // Simpan stok maks ke hidden input
    document.getElementById('drinkOptions').style.display = (k.toLowerCase() === 'minuman') ? 'block' : 'none';
    document.getElementById('inputNote').value = ''; 
}

function closeModal() { document.getElementById('modalMenu').style.display = 'none'; }

function addToCartFinal() {
    const nama = document.getElementById('tempName').value;
    const kategori = document.getElementById('tempCat').value;
    const maxStok = parseInt(document.getElementById('tempMaxStock').value);
    let hargaAwal = parseInt(document.getElementById('tempPrice').value);
    const suhu = document.getElementById('selectTemp').value;
    const ukuran = document.getElementById('selectSize').value;
    const catatan = document.getElementById('inputNote').value;
    
    let hargaFix = hargaAwal;
    if(kategori.toLowerCase() === 'minuman') {
        if(ukuran === 'large') hargaFix += 3000;
        if(ukuran === 'jumbo') hargaFix += 5000;
    }

    const existingIndex = keranjang.findIndex(i => 
        i.nama === nama && i.suhu === suhu && i.ukuran === ukuran && i.catatan === catatan
    );

    if (existingIndex > -1) {
        // Cek stok sebelum tambah
        if (keranjang[existingIndex].qty + 1 > maxStok) {
            alert("Maaf, stok tidak mencukupi! Maksimal: " + maxStok);
            return;
        }
        keranjang[existingIndex].qty += 1;
    } else {
        keranjang.push({ 
            nama, 
            harga: hargaFix, 
            qty: 1, 
            suhu, 
            ukuran, 
            catatan, 
            kategori, 
            maxStok: maxStok // Simpan batas stok dalam objek keranjang
        });
    }

    closeModal();
    renderCart();
}

// Update: Validasi QTY tidak boleh lebih dari maxStok
function updateQty(index, delta) {
    const item = keranjang[index];
    
    if (delta > 0 && item.qty + delta > item.maxStok) {
        alert("Stok terbatas! Maksimal hanya " + item.maxStok);
        return;
    }

    item.qty += delta;
    if (item.qty <= 0) {
        keranjang.splice(index, 1);
    }
    renderCart();
}

function renderCart() {
    const list = document.getElementById('cart-list');
    list.innerHTML = ''; 
    totalGlobal = 0;
    keranjang.forEach((item, index) => {
        let subtotal = item.harga * item.qty;
        totalGlobal += subtotal;
        let detail = (item.kategori.toLowerCase() === 'minuman') ? `(${item.suhu}/${item.ukuran})` : '';
        
        list.innerHTML += `
        <div class="cart-item">
            <div class="cart-item-info">
                <div>
                    <b style="font-size:14px;">${item.nama}</b><br>
                    <small style="color:#888;">${detail} ${item.catatan ? '| '+item.catatan : ''}</small>
                </div>
                <div style="font-weight:bold; color:#c89b6c;">Rp ${subtotal.toLocaleString()}</div>
            </div>
            <div style="display:flex; justify-content:flex-end;">
                <div class="qty-controls">
                    <button class="qty-btn" onclick="updateQty(${index}, -1)">-</button>
                    <span class="qty-val">${item.qty}</span>
                    <button class="qty-btn" onclick="updateQty(${index}, 1)">+</button>
                </div>
            </div>
        </div>`;
    });
    document.getElementById('total-cart').innerText = 'Rp ' + totalGlobal.toLocaleString();
}

function togglePayType() {
    const m = document.getElementById('mainMetode').value;
    document.getElementById('rowQR').style.display = (m === 'transfer') ? 'block' : 'none';
    document.getElementById('rowApp').style.display = (m === 'transfer') ? 'block' : 'none';
    document.getElementById('rowCash').style.display = (m === 'tunai') ? 'block' : 'none';
}

function calcChange() {
    const cash = parseInt(document.getElementById('mainCash').value) || 0;
    document.getElementById('mainChange').innerText = 'Rp ' + Math.max(0, cash - totalGlobal).toLocaleString();
}

async function prosesSimpan() {
    const nama = document.getElementById('mainCustomerName').value;
    const metode = document.getElementById('mainMetode').value;
    const app = (metode === 'transfer') ? document.getElementById('mainApp').value : 'cash';
    const cash = parseInt(document.getElementById('mainCash').value) || 0;

    if(!nama) return alert("Isi Nama Pelanggan!");
    if(keranjang.length === 0) return alert("Keranjang Kosong!");
    if(metode === 'tunai' && cash < totalGlobal) return alert("Uang tunai kurang!");

    const res = await fetch('?aksi=simpan_transaksi', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ nama_pelanggan: nama, total: totalGlobal, metode, app_payment: app, item: keranjang })
    });

    const data = await res.json();
    if(data.status === 'success') {
        document.getElementById('r-date').innerText = new Date().toLocaleString();
        document.getElementById('r-name').innerText = nama;
        document.getElementById('r-method').innerText = (metode === 'tunai') ? 'CASH' : app.toUpperCase();
        document.getElementById('r-total').innerText = 'Rp ' + totalGlobal.toLocaleString();
        
        // --- PERBAIKAN DI SINI: Isi data Bayar & Kembali ---
        if (metode === 'tunai') {
            document.getElementById('r-cash-section').style.display = 'block';
            document.getElementById('r-pay').innerText = 'Rp ' + cash.toLocaleString();
            document.getElementById('r-change').innerText = 'Rp ' + (cash - totalGlobal).toLocaleString();
        } else {
            document.getElementById('r-cash-section').style.display = 'none';
        }
        // --------------------------------------------------

        let itemsHtml = '';
        keranjang.forEach(i => {
            itemsHtml += `<div class="receipt-item"><span>${i.nama} x${i.qty}</span><span>${(i.harga*i.qty).toLocaleString()}</span></div>`;
        });
        document.getElementById('r-items-box').innerHTML = itemsHtml;
        
        window.print();
        location.reload();
    } else {
        alert("Error: " + data.message);
    }
}

let currentCat = 'all';

function toggleSearch() {
    const wrap = document.getElementById('searchWrap');
    const input = document.getElementById('searchInput');
    wrap.classList.toggle('active');
    if(wrap.classList.contains('active')) {
        input.focus();
    } else {
        input.value = '';
        runFilter();
    }
}

function filterMenu(cat, btn) {
    currentCat = cat.toLowerCase();
    document.querySelectorAll('.category-buttons button').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    runFilter();
}

function runFilter() {
    const searchKey = document.getElementById('searchInput').value.toLowerCase();
    const cards = document.querySelectorAll('.card-produk');

    cards.forEach(card => {
        const nama = card.getAttribute('data-nama') || '';
        const kategori = card.getAttribute('data-kategori') || '';
        
        const matchSearch = nama.includes(searchKey);
        const matchCat = (currentCat === 'all' || kategori === currentCat);

        if (matchSearch && matchCat) {
            card.style.display = ""; // Mengembalikan ke display awal (grid)
        } else {
            card.style.display = "none";
        }
    });
}
</script>
</body>
</html>