<?php
include 'koneksi.php';

/* ===== FOLDER UPLOAD ===== */
$uploadDir = __DIR__ . "/upload/produk/";
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

/* ========== TAMBAH PRODUK ========== */
if (isset($_POST['tambah'])) {
    $nama      = mysqli_real_escape_string($conn, $_POST['nama']);
    $kategori  = $_POST['kategori'];
    $harga     = $_POST['harga'];
    $stok      = $_POST['stok'];
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);

    $status = ($stok > 0) ? 'aktif' : 'habis';
    $foto   = 'default.jpg';

    if (!empty($_FILES['foto']['name'])) {
        $ext  = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
        $foto = time() . "_" . uniqid() . "." . $ext;
        move_uploaded_file($_FILES['foto']['tmp_name'], $uploadDir . $foto);
    }

    mysqli_query($conn, "INSERT INTO produk (nama_produk, kategori, harga, stok, deskripsi, foto, status) 
                        VALUES ('$nama', '$kategori', '$harga', '$stok', '$deskripsi', '$foto', '$status')");

    header("Location: produk.php");
    exit;
}

/* ========== HAPUS PRODUK ========== */
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    $q = mysqli_query($conn, "SELECT foto FROM produk WHERE id=$id");
    $p = mysqli_fetch_assoc($q);

    if ($p && $p['foto'] != 'default.jpg') {
        $path = $uploadDir . $p['foto'];
        if (file_exists($path)) unlink($path);
    }

    mysqli_query($conn, "DELETE FROM produk WHERE id=$id");
    header("Location: produk.php");
    exit;
}

/* ========== UPDATE PRODUK ========== */
if (isset($_POST['update'])) {
    $id        = (int)$_POST['id'];
    $nama      = mysqli_real_escape_string($conn, $_POST['nama']);
    $kategori  = $_POST['kategori'];
    $harga     = $_POST['harga'];
    $stok      = $_POST['stok'];
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    $status    = ($stok > 0) ? 'aktif' : 'habis';

    if (!empty($_FILES['foto']['name'])) {
        $ext  = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
        $foto = time() . "_" . uniqid() . "." . $ext;
        move_uploaded_file($_FILES['foto']['tmp_name'], $uploadDir . $foto);

        $old = mysqli_fetch_assoc(mysqli_query($conn, "SELECT foto FROM produk WHERE id=$id"));
        if ($old && $old['foto'] != 'default.jpg' && file_exists($uploadDir . $old['foto'])) {
            unlink($uploadDir . $old['foto']);
        }
        mysqli_query($conn, "UPDATE produk SET nama_produk='$nama', kategori='$kategori', harga='$harga', stok='$stok', deskripsi='$deskripsi', foto='$foto', status='$status' WHERE id=$id");
    } else {
        mysqli_query($conn, "UPDATE produk SET nama_produk='$nama', kategori='$kategori', harga='$harga', stok='$stok', deskripsi='$deskripsi', status='$status' WHERE id=$id");
    }
    header("Location: produk.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Produk | Coffee Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background-color: #0a0a0a; color: #fff; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        
        /* Card & UI Styling */
        .card-coffee { background: #1a1a1a; border: 1px solid #222; border-radius: 15px; padding: 25px; margin-bottom: 30px; }
        .coffee-title { color: #c89b6c; font-weight: 600; letter-spacing: 1px; margin-bottom: 20px; }
        
        /* Form Styling */
        .form-control, .form-select {
            background: #222; border: 1px solid #333; color: #fff; border-radius: 8px; padding: 10px;
        }
        .form-control:focus, .form-select:focus {
            background: #252525; border-color: #c89b6c; color: #fff; box-shadow: none;
        }
        ::placeholder { color: #666 !important; }

        /* Table Styling */
        .table { color: #fff; border-color: #333; }
        .table-dark { background-color: #111; }
        .table-hover tbody tr:hover { background-color: #1a1a1a; }
        
        /* Button & Animation Styling */
        .btn-coffee { background: #c89b6c; color: #000; font-weight: 600; border: none; transition: 0.3s; }
        .btn-coffee:hover { background: #a67c52; color: #fff; transform: translateY(-2px); }
        .badge-aktif { background: #28a745; }
        .badge-habis { background: #dc3545; }

        /* Tombol Tambah Animasi */
        #btnToggleForm {
            width: 50px; height: 50px; border-radius: 50%; display: flex; align-items: center; justify-content: center;
            font-size: 20px; cursor: pointer; transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        #btnToggleForm.active { transform: rotate(135deg); background: #dc3545; }

        /* Dropdown Animation */
        #formTambah {
            display: none;
            overflow: hidden;
            animation: slideIn 0.5s forwards;
        }
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Modal Customization */
        .modal-content { background: #1a1a1a; border: 1px solid #c89b6c; color: #fff; border-radius: 15px; }
        .modal-header { border-bottom: 1px solid #333; }
        .modal-footer { border-top: 1px solid #333; }
    </style>
</head>
<body>

<?php include 'navbar _admin.php'; ?>

<div class="container mt-5">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="text-white m-0">Dashboard <span style="color: #c89b6c;">Produk</span></h3>
        <div class="d-flex align-items-center">
            <span class="me-3 d-none d-md-block text-muted">Klik untuk tambah menu</span>
            <button id="btnToggleForm" class="btn btn-coffee" onclick="toggleForm()">
                <i class="fas fa-plus"></i>
            </button>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-12">
            <div id="formTambah" class="card-coffee">
                <h4 class="coffee-title"><i class="fas fa-edit"></i> Daftarkan Produk Baru</h4>
                <form method="post" enctype="multipart/form-data" class="row g-3">
                    <div class="col-md-4">
                        <label class="small text-muted">Nama Produk</label>
                        <input name="nama" class="form-control" placeholder="Contoh: Caramel Macchiato" required>
                    </div>
                    <div class="col-md-2">
                        <label class="small text-muted">Kategori</label>
                        <select name="kategori" class="form-select" required>
                            <option value="makanan">Makanan</option>
                            <option value="minuman" selected>Minuman</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="small text-muted">Harga (Rp)</label>
                        <input name="harga" type="number" class="form-control" placeholder="25000" required>
                    </div>
                    <div class="col-md-3">
                        <label class="small text-muted">Stok Awal</label>
                        <input name="stok" type="number" class="form-control" placeholder="50" required>
                    </div>
                    <div class="col-md-8">
                        <label class="small text-muted">Deskripsi Singkat</label>
                        <textarea name="deskripsi" class="form-control" rows="1" placeholder="Ceritakan keunikan rasa menu ini..."></textarea>
                    </div>
                    <div class="col-md-4">
                        <label class="small text-muted">Foto Produk</label>
                        <input type="file" name="foto" class="form-control" accept="image/*">
                    </div>
                    <div class="col-12 mt-4 text-end">
                        <button name="tambah" class="btn btn-coffee px-5 py-2">KONFIRMASI & SIMPAN</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-12">
            <div class="card-coffee">
                <h4 class="coffee-title"><i class="fas fa-list"></i> Daftar Menu Saat Ini</h4>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr class="table-dark">
                                <th>Foto</th>
                                <th>Info Produk</th>
                                <th>Kategori</th>
                                <th>Harga</th>
                                <th>Stok</th>
                                <th>Status</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $q = mysqli_query($conn, "SELECT * FROM produk ORDER BY id DESC");
                            while ($p = mysqli_fetch_assoc($q)) {
                            ?>
                            <tr>
                                <td>
                                    <img src="upload/produk/<?= $p['foto'] ?>" class="rounded" width="60" height="60" style="object-fit: cover; border: 1px solid #333;">
                                </td>
                                <td>
                                    <strong><?= $p['nama_produk'] ?></strong><br>
                                    <small class="text-muted"><?= substr($p['deskripsi'], 0, 40) ?>...</small>
                                </td>
                                <td class="text-uppercase" style="font-size: 12px;"><?= $p['kategori'] ?></td>
                                <td class="text-warning">Rp <?= number_format($p['harga'], 0, ',', '.') ?></td>
                                <td><?= $p['stok'] ?></td>
                                <td>
                                    <span class="badge <?= $p['status']=='aktif'?'badge-aktif':'badge-habis' ?>">
                                        <?= strtoupper($p['status']) ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <div class="btn-group">
                                        <button class="btn btn-outline-warning btn-sm" data-bs-toggle="modal" data-bs-target="#edit<?= $p['id'] ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <a href="?hapus=<?= $p['id'] ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Hapus produk ini?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>

                            <div class="modal fade" id="edit<?= $p['id'] ?>">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <form method="post" enctype="multipart/form-data">
                                            <div class="modal-header">
                                                <h5 class="coffee-title m-0">Edit Menu</h5>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body text-start">
                                                <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                                <div class="mb-3">
                                                    <label class="form-label">Nama Produk</label>
                                                    <input name="nama" class="form-control" value="<?= $p['nama_produk'] ?>">
                                                </div>
                                                <div class="row mb-3">
                                                    <div class="col-6">
                                                        <label class="form-label">Kategori</label>
                                                        <select name="kategori" class="form-select">
                                                            <option value="makanan" <?= $p['kategori']=='makanan'?'selected':'' ?>>Makanan</option>
                                                            <option value="minuman" <?= $p['kategori']=='minuman'?'selected':'' ?>>Minuman</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-6">
                                                        <label class="form-label">Harga</label>
                                                        <input name="harga" type="number" class="form-control" value="<?= $p['harga'] ?>">
                                                    </div>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Stok</label>
                                                    <input name="stok" type="number" class="form-control" value="<?= $p['stok'] ?>">
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Deskripsi</label>
                                                    <textarea name="deskripsi" class="form-control" rows="3"><?= $p['deskripsi'] ?></textarea>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Ganti Foto <small class="text-muted">(Abaikan jika tidak ganti)</small></label>
                                                    <input type="file" name="foto" class="form-control">
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button name="update" class="btn btn-coffee w-100 py-2">SIMPAN PERUBAHAN</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function toggleForm() {
        const form = document.getElementById('formTambah');
        const btn = document.getElementById('btnToggleForm');
        
        if (form.style.display === 'block') {
            form.style.display = 'none';
            btn.classList.remove('active');
        } else {
            form.style.display = 'block';
            btn.classList.add('active');
            form.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }
</script>
</body>
</html>