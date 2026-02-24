<?php
session_start();
include 'koneksi.php';

$user_id = $_SESSION['user_id'] ?? 0;

/* =========================
   MODE AJAX UPDATE QTY
   ========================= */
if (isset($_POST['aksi'])) {
    $id   = (int)($_POST['id'] ?? 0);
    $aksi = $_POST['aksi'] ?? '';

    if ($user_id != 0 && $id != 0) {
        $q = mysqli_query($conn, "
            SELECT k.qty, p.harga, p.stok, s.naik_harga
            FROM keranjang k
            JOIN produk p ON p.id = k.produk_id
            LEFT JOIN size s ON s.id = k.size_id
            WHERE k.id='$id' AND k.user_id='$user_id'
        ");
        $c = mysqli_fetch_assoc($q);

        if ($c) {
            $qty = (int)$c['qty'];
            $harga_satuan = (int)$c['harga'] + (int)($c['naik_harga'] ?? 0);

            if ($aksi === 'plus') {
                if ($qty < $c['stok']) {
                    $qty++;
                }
            } elseif ($aksi === 'minus') {
                $qty--;
            }

            if ($qty <= 0) {
                mysqli_query($conn, "DELETE FROM keranjang WHERE id='$id'");
            } else {
                mysqli_query($conn, "
                    UPDATE keranjang 
                    SET qty='$qty', total='" . ($harga_satuan * $qty) . "'
                    WHERE id='$id'
                ");
            }
        }
    }
}

/* =========================
   MODE RENDER POPUP (HTML)
   ========================= */
if ($user_id == 0) {
    echo "<p class='text-center text-white'>Silakan login</p>";
    exit;
}

$cart = mysqli_query($conn, "
    SELECT k.id, k.qty, k.catatan, k.temperature,
           p.nama_produk, p.foto, p.harga, p.kategori,
           s.nama_size, s.naik_harga
    FROM keranjang k
    JOIN produk p ON p.id = k.produk_id
    LEFT JOIN size s ON s.id = k.size_id
    WHERE k.user_id='$user_id' AND k.pesanan_id IS NULL
");

$total = 0;
?>

<div class="p-3" id="cartPopupContent">
    <?php if (mysqli_num_rows($cart) > 0): ?>
        <?php while ($c = mysqli_fetch_assoc($cart)):
            $harga = (int)$c['harga'] + (int)($c['naik_harga'] ?? 0);
            $subtotal = $harga * $c['qty'];
            $total += $subtotal;

            $foto = (!empty($c['foto']) && file_exists("upload/produk/".$c['foto']))
                ? $c['foto']
                : 'default.jpg';
        ?>
        <div class="d-flex mb-3 border-bottom border-secondary pb-3 align-items-start">
            <img src="upload/produk/<?= $foto ?>" width="70" height="70" class="me-3 rounded object-fit-cover shadow-sm">

            <div class="flex-grow-1">
                <div class="fw-bold text-white"><?= htmlspecialchars($c['nama_produk']) ?></div>
                
                <?php if ($c['kategori'] === 'minuman'): ?>
                    <div class="text-info small" style="font-size: 0.8rem;">
                        <i class="bi bi-info-circle"></i> 
                        <?= htmlspecialchars(ucfirst($c['nama_size'] ?? 'Regular')) ?> | 
                        <?= htmlspecialchars(ucfirst($c['temperature'] ?? '-')) ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($c['catatan'])): ?>
                    <div class="text-white-50 small mt-1" style="font-style: italic; font-size: 0.75rem;">
                        "<?= htmlspecialchars($c['catatan']) ?>"
                    </div>
                <?php endif; ?>

                <div class="d-flex gap-2 mt-2 align-items-center">
                    <button type="button" class="btn btn-sm btn-outline-light py-0 px-2"
                        onclick="updateQty(<?= $c['id'] ?>,'minus')" style="font-size: 1.2rem; line-height: 1;">−</button>

                    <span class="fw-bold text-white mx-1"><?= $c['qty'] ?></span>

                    <button type="button" class="btn btn-sm btn-outline-light py-0 px-2"
                        onclick="updateQty(<?= $c['id'] ?>,'plus')" style="font-size: 1.2rem; line-height: 1;">+</button>
                </div>
            </div>

            <div class="text-end">
                <div class="fw-bold text-warning">
                    Rp <?= number_format($subtotal, 0, ',', '.') ?>
                </div>
                <small class="text-white-50" style="font-size: 0.7rem;">
                    @Rp <?= number_format($harga, 0, ',', '.') ?>
                </small>
            </div>
        </div>
        <?php endwhile; ?>

        <div class="d-flex justify-content-between align-items-center mt-3 p-3 bg-dark rounded border border-secondary">
            <span class="text-white-50">Total Pembayaran:</span>
            <span class="fw-bold text-warning fs-5">Rp <?= number_format($total, 0, ',', '.') ?></span>
        </div>

        <a href="checkout.php" class="btn btn-warning w-100 fw-bold mt-3 py-2 shadow-sm text-dark">
            Lanjutkan Checkout <i class="bi bi-arrow-right"></i>
        </a>

    <?php else: ?>
        <div class="text-center py-5">
            <i class="bi bi-cart-x text-white-50" style="font-size: 3rem;"></i>
            <p class="text-white-50 mt-2">Keranjang belanja Anda masih kosong.</p>
        </div>
    <?php endif; ?>
</div>