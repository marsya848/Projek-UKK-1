<?php
session_start();
include 'koneksi.php';

if(!$conn){
  die("Koneksi database gagal");
}

$user_id = $_SESSION['user_id'] ?? 0;

// ===== HITUNG TOTAL ITEM =====
if($user_id > 0){
  $q = mysqli_query($conn,"SELECT SUM(qty) total FROM keranjang WHERE user_id=$user_id");
  $r = mysqli_fetch_assoc($q);
  $totalItem = (int)($r['total'] ?? 0);
}else{
  $totalItem = 0;
}

// ===== AMBIL PRODUK =====
$produk = mysqli_query($conn,"
  SELECT * FROM produk 
  WHERE status='aktif'
  ORDER BY created_at DESC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
<title>Menu Cafe</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">

<style>
body{background:#0f0f0f;color:white}
.card{background:#000;border:none}
.card-img-top{height:180px;object-fit:cover}
.stok{font-size:13px;color:#aaa}

 .d-flex::-webkit-scrollbar { display: none; }
                .btn-filter { 
                    border-radius: 50px; 
                    padding: 8px 24px; 
                    white-space: nowrap; 
                    transition: 0.3s;
                    border: 1px solid #ffc107;
                    color: #ffc107;
                }
                .btn-filter.active {
                    background-color: #ffc107 !important;
                    color: #000 !important;
                    box-shadow: 0 4px 15px rgba(255, 193, 7, 0.3);
                }
                /* STYLE BOX KARTU AGAK GELAP */
                .bg-dark-card {
                    background-color: #1a1a1a; /* Abu-abu sangat gelap */
                    border: 1px solid #2a2a2a; /* Border tipis agar terlihat batasnya */
                    transition: transform 0.3s, box-shadow 0.3s;
                }
                .bg-dark-card:hover {
                    transform: translateY(-5px);
                    box-shadow: 0 10px 20px rgba(0,0,0,0.5);
                    border-color: #444;
                }

                /* Warna Gold Kustom */
.btn-gold {
    background-color: #c89b6c !important; /* Warna Gold Cafe */
    border: none;
    color: #000 !important; /* Tulisan/Ikon Hitam agar kontras */
    transition: 0.3s;
}

.btn-gold:hover {
    background-color: #b38455 !important; /* Gold agak gelap saat di-hover */
    transform: scale(1.1);
}
</style>
</head>

<body>

<body>

<?php include 'navbar_pelanggan.php'; ?>

<div class="container" style="margin-top: 120px;"> 
    
    <div class="mb-4">
        <h4 class="fw-bold text-white">Menu Kami</h4>
        <p class="text-secondary small">Pilih kategori yang kamu inginkan</p>
    </div>

    <div class="mb-5"> 
        <div class="d-flex gap-2 overflow-auto pb-2" style="scrollbar-width: none; -ms-overflow-style: none;">
            <button class="btn btn-filter active" onclick="filterProduk('all', this)">
                <i class="bi bi-grid-fill me-1"></i> Semua
            </button>
            <button class="btn btn-filter" onclick="filterProduk('makanan', this)">
                <i class="bi bi-egg-fried me-1"></i> Makanan
            </button>
            <button class="btn btn-filter" onclick="filterProduk('minuman', this)">
                <i class="bi bi-cup-hot-fill me-1"></i> Minuman
            </button>
        </div>
    </div>

    <div class="row g-4" id="produkContainer">
    <?php 
    mysqli_data_seek($produk, 0); 
    while($p = mysqli_fetch_assoc($produk)):
        $foto = (!empty($p['foto']) && file_exists("upload/produk/".$p['foto'])) ? $p['foto'] : 'default.jpg';
        $kat = strtolower($p['kategori'] ?? ''); 
    ?>
    <div class="col-6 col-md-3 produk-item" data-kategori="<?= $kat ?>">
        <div class="card h-100 bg-dark-card rounded-4 p-3"> 
            <div class="position-relative overflow-hidden rounded-4 mb-3">
                <img src="upload/produk/<?= $foto ?>" class="card-img-top" style="height: 150px; object-fit: cover; border-radius: 12px;">
            </div>
            <div class="card-body d-flex flex-column p-0">
                <h6 class="text-white fw-semibold mb-1" style="font-size: 0.95rem;"><?= $p['nama_produk'] ?></h6>
                <p class="text-warning fw-bold mb-3" style="font-size: 1.1rem;">
                    Rp <?= number_format($p['harga'], 0, ',', '.') ?>
                </p>
                
                <div class="d-flex align-items-center justify-content-between mt-auto">
                    <small class="text-secondary" style="font-size: 0.75rem;">Stok: <?= $p['stok'] ?></small>
                    <?php if($p['stok'] > 0): ?>
                        <button class="btn btn-gold btn-sm rounded-pill px-3" onclick="openDetail(<?= $p['id'] ?>)">
                             <i class="bi bi-plus-lg"></i>
                        </button>
                    <?php else: ?>
                        <span class="badge bg-secondary rounded-pill" style="font-size: 0.7rem;">Habis</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endwhile; ?>
    </div>
</div>


<div style="margin-top: 100px;"> 
    <div class="container mt-4">
        <button class="btn btn-warning shadow-lg" 
                onclick="openCart()" 
                style="position: fixed; bottom: 30px; right: 30px; z-index: 1000; border-radius: 50px; padding: 15px 25px;">
            <i class="bi bi-cart-fill"></i>
            <span id="cartInfo" class="ms-2 fw-bold"><?= $totalItem ?> Produk</span>
        </button>

        <div class="row g-3">
        </div>
    </div>
</div>




<!-- MODAL KERANJANG -->
<div class="modal fade" id="cartModal">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content bg-dark text-white">
      <div class="modal-header border-0">
        <h5 class="modal-title">Keranjang</h5>
        <button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="cartContent"></div>
    </div>
  </div>
</div>

<!-- LIST PRODUK -->
<div class="container mt-4">
<div class="row g-3">
<?php while($p = mysqli_fetch_assoc($produk)):
  $foto = (!empty($p['foto']) && file_exists("upload/produk/".$p['foto'])) ? $p['foto'] : 'default.jpg';
?>
<div class="col-6 col-md-3">
  <div class="card h-100 bg-transparent border-0"> 
    <img src="upload/produk/<?= $foto ?>" class="card-img-top">
    <div class="card-body d-flex flex-column">
      <h6 class="text-white"><?= $p['nama_produk'] ?></h6>
      <p class="text-warning fw-bold mb-1">
        Rp <?= number_format($p['harga'],0,',','.') ?>
      </p>
      <small class="stok mb-2">Stok: <?= $p['stok'] ?></small>

      <?php if($p['stok'] > 0): ?>
      <button class="btn btn-danger btn-sm w-100 mt-auto"
        onclick="openDetail(<?= $p['id'] ?>)">
        <i class="bi bi-plus-lg"></i> Tambah
      </button>
      <?php else: ?>
      <button class="btn btn-secondary btn-sm w-100 mt-auto" disabled>Habis</button>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php endwhile; ?>
</div>
</div>

<!-- MODAL DETAIL -->
<div class="modal fade" id="detailModal">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content bg-dark text-white">
      <div class="modal-body" id="detailContent"></div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
// ================= BUKA KERANJANG =================
function openCart(){
  fetch('cart_popup.php')
    .then(r => r.text())
    .then(html => {
      cartContent.innerHTML = html;
      new bootstrap.Modal(cartModal).show();
    });
}

// ================= DETAIL PRODUK =================
function openDetail(id){
  fetch('produk_detail.php?id='+id)
    .then(r => r.text())
    .then(html => {
      detailContent.innerHTML = html;
      new bootstrap.Modal(detailModal).show();
    });
}

// ================= KATEGORI =================

function filterProduk(kategori, btn) {
    // 1. Ubah tampilan tombol aktif
    const buttons = document.querySelectorAll('.btn-filter');
    buttons.forEach(b => b.classList.remove('active', 'btn-warning'));
    buttons.forEach(b => b.classList.add('btn-outline-warning'));
    
    btn.classList.remove('btn-outline-warning');
    btn.classList.add('active', 'btn-warning');

    // 2. Filter kartu produk
    const items = document.querySelectorAll('.produk-item');
    items.forEach(item => {
        const kategoriProduk = item.getAttribute('data-kategori');
        if (kategori === 'all' || kategoriProduk === kategori) {
            item.style.display = 'block';
        } else {
            item.style.display = 'none';
        }
    });
}


// ================= TAMBAH KE KERANJANG =================
function addCart(e){
    e.preventDefault();
    const form = document.getElementById('cartForm');
    
    fetch('add_cart_ajax.php',{
        method: 'POST',
        body: new FormData(form)
    })
    .then(async response => {
        const text = await response.text();
        try {
            return JSON.parse(text);
        } catch (err) {
            console.error("Respon rusak dari PHP:", text);
            throw new Error("Gagal memproses pesanan. Lihat Inspect (Console).");
        }
    })
    .then(r => {
        if(r.error) {
            alert("Gagal: " + r.error);
            return;
        }

        // 1. Update angka di navbar
        const cartInfo = document.getElementById('cartInfo');
        if(cartInfo) cartInfo.innerText = r.total_item + " Produk";

        // 2. Tutup modal detail produk
        const modalEl = document.getElementById('detailModal');
        if(modalEl) {
            const modalInstance = bootstrap.Modal.getInstance(modalEl);
            if(modalInstance) modalInstance.hide();
        }

        // 3. LANGSUNG BUKA KERANJANG (Tanpa Alert)
        openCart(); 
    })
    .catch(err => {
        alert(err.message);
    });
}

// ================= UPDATE QTY (INI YANG HILANG TADI) =================
function updateQty(id, aksi) {
    // Gunakan FormData agar lebih rapi mengirim ke PHP
    let formData = new URLSearchParams();
    formData.append('id', id);
    formData.append('aksi', aksi);

    fetch('cart_popup.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: formData.toString()
    })
    .then(r => r.text())
    .then(html => {
        // Ambil container lama
        const oldContainer = document.getElementById('cartPopupContent');
        if (oldContainer) {
            // Ganti isinya dengan HTML baru dari respon PHP
            oldContainer.outerHTML = html;
        }
    })
    .catch(err => console.error("Error updating cart:", err));
}

// --- Fungsi Logika Modal Detail (Taruh di menu_pelanggan.php) ---

function adjustQty(val) {
    const qtyInput = document.getElementById('qty');
    const stokEl = document.getElementById('stok');
    if(qtyInput && stokEl) {
        let currentQty = parseInt(qtyInput.value) || 1;
        let stok = parseInt(stokEl.value) || 0;
        let newQty = currentQty + val;
        if(newQty >= 1 && newQty <= stok) {
            qtyInput.value = newQty;
            updateHargaDetail();
        }
    }
}

function validasiInputManual() {
    const qtyInput = document.getElementById('qty');
    const stokEl = document.getElementById('stok');
    if(!qtyInput || !stokEl) return;

    const stok = parseInt(stokEl.value) || 0;
    let val = parseInt(qtyInput.value);

    if (isNaN(val) || val < 1) {
        qtyInput.value = 1;
    } else if (val > stok) {
        alert("Stok tidak mencukupi! Maksimal: " + stok);
        qtyInput.value = stok;
    }
    updateHargaDetail();
}

function updateHargaDetail() {
    // Kita ambil hargaDasar dari input hidden yang ada di modal
    const hargaEl = document.getElementById('hargaDasarHidden');
    const qtyInput = document.getElementById('qty');
    const btnHarga = document.getElementById('btnHarga');
    
    if(hargaEl && qtyInput && btnHarga) {
        const hargaDasar = parseInt(hargaEl.value);
        const qty = parseInt(qtyInput.value) || 1;
        let naik = 0;
        
        const sz = document.querySelector('input[name="size_id"]:checked');
        if(sz) naik = parseInt(sz.dataset.naik) || 0;

        const total = (hargaDasar + naik) * qty;
        btnHarga.innerText = new Intl.NumberFormat('id-ID').format(total);
    }
}

</script>

</body>
</html>
