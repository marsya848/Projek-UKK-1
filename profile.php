<?php
session_start();
include 'koneksi.php';

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];

// --- LOGIKA UPDATE PROFILE ---
if (isset($_POST['update_profile'])) {
    $nama_baru = mysqli_real_escape_string($conn, $_POST['nama']);
    $email_baru = mysqli_real_escape_string($conn, $_POST['email']);
    $no_hp_baru = mysqli_real_escape_string($conn, $_POST['no_hp']);
    $alamat_baru = mysqli_real_escape_string($conn, $_POST['alamat']);

    $update = mysqli_query($conn, "UPDATE users SET 
                nama = '$nama_baru', 
                email = '$email_baru', 
                no_hp = '$no_hp_baru', 
                alamat = '$alamat_baru' 
                WHERE id = $user_id AND role = 'pelanggan'");

    if ($update) {
        echo "<script>alert('Profil berhasil diperbarui!'); window.location='profile.php';</script>";
        exit;
    }
}

// Ambil data user
$query_user = mysqli_query($conn,"SELECT * FROM users WHERE id=$user_id AND role='pelanggan'");
$user = mysqli_fetch_assoc($query_user);

if(!$user) {
    session_destroy();
    header("Location: login.php");
    exit;
}

// Ambil riwayat pesanan
$pesanan = mysqli_query($conn,"SELECT * FROM pesanan WHERE user_id=$user_id ORDER BY tanggal DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Executive Profile | Matcha Coffe</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --gold: #bf953f;
            --gold-gradient: linear-gradient(45deg, #bf953f 20%, #fcf6ba 40%, #b38728 50%, #fcf6ba 60%, #aa771c 80%);
            --dark-card: rgba(20, 20, 20, 0.8);
        }

        body { 
            background-color: #050505; 
            color: #fff; 
            font-family: 'Poppins', sans-serif; 
            padding-top: 100px;
            background-image: radial-gradient(circle at top right, #1a1a1a, #050505);
        }

        .text-gold {
            background: var(--gold-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-weight: bold;
        }

        /* Profile Header Card */
        .profile-main-card {
            background: var(--dark-card);
            border: 1px solid rgba(191, 149, 63, 0.3);
            border-radius: 25px;
            padding: 40px;
            backdrop-filter: blur(10px);
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
        }

        .profile-main-card::before {
            content: "";
            position: absolute;
            top: 0; left: 0; width: 100%; height: 5px;
            background: var(--gold-gradient);
        }

        .avatar-circle {
            width: 110px;
            height: 110px;
            border: 3px solid #bf953f;
            background: #000;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            font-family: 'Playfair Display';
            font-size: 3rem;
            box-shadow: 0 0 20px rgba(191, 149, 63, 0.2);
        }

        /* Labels & Info */
        .info-label {
            font-size: 0.7rem;
            letter-spacing: 2px;
            color: var(--gold);
            text-transform: uppercase;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .info-value {
            font-size: 1rem;
            color: #e0e0e0;
        }

        /* Order History Cards */
        .order-item {
            background: rgba(255,255,255,0.03);
            border: 1px solid #222;
            border-radius: 18px;
            padding: 20px;
            transition: 0.4s;
            margin-bottom: 15px;
            text-decoration: none;
            display: block;
            color: inherit;
        }

        .order-item:hover {
            border-color: var(--gold);
            background: rgba(191, 149, 63, 0.05);
            transform: scale(1.01);
        }

        .status-pill {
            background: var(--gold-gradient);
            color: #000;
            font-size: 0.7rem;
            font-weight: 700;
            padding: 4px 12px;
            border-radius: 50px;
            text-transform: uppercase;
        }

        /* Buttons */
        .btn-gold {
            background: var(--gold-gradient);
            border: none;
            color: #000;
            font-weight: 600;
            border-radius: 50px;
            padding: 10px 25px;
            transition: 0.3s;
        }

        .btn-gold:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(191, 149, 63, 0.4);
            color: #000;
        }

        .btn-outline-gold {
            border: 1px solid var(--gold);
            color: var(--gold);
            border-radius: 50px;
            transition: 0.3s;
        }

        .btn-outline-gold:hover {
            background: var(--gold-gradient);
            color: #000;
            border-color: transparent;
        }

        /* Modal Custom */
        .modal-content {
            background: #111;
            border: 1px solid var(--gold);
            border-radius: 20px;
        }

        .form-control {
            background: #000;
            border: 1px solid #333;
            color: #fff;
            border-radius: 10px;
        }

        .form-control:focus {
            background: #050505;
            border-color: var(--gold);
            box-shadow: none;
            color: #fff;
        }

        /* Animasi & Style Tombol Logout Baru */
.btn-logout {
    background: transparent;
    border: 2px solid #CFB53B; /* Dasar merah lembut untuk kesan 'danger/logout' */
    color: #D4AF37;
    padding: 8px 20px;
    border-radius: 50px;
    font-weight: 600;
    font-size: 0.8rem;
    letter-spacing: 1px;
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    display: inline-flex;
    align-items: center;
    text-decoration: none;
    position: relative;
    overflow: hidden;
}

/* Efek Hover: Berubah jadi Gold White sesuai permintaan */
.btn-logout:hover {
    background: var(--gold-gradient);
    border-color: transparent;
    color: #000;
    transform: translateY(-3px);
    box-shadow: 0 0 20px rgba(191, 149, 63, 0.6);
}

.btn-logout i {
    transition: transform 0.3s;
}

.btn-logout:hover i {
    transform: rotate(90deg);
}

/* Animasi Pulse lembut pada border */
@keyframes borderPulse {
    0% { box-shadow: 0 0 0 0 rgba(191, 149, 63, 0.4); }
    70% { box-shadow: 0 0 0 10px rgba(191, 149, 63, 0); }
    100% { box-shadow: 0 0 0 0 rgba(191, 149, 63, 0); }
}

.btn-logout:active {
    transform: scale(0.95);
}

.order-hidden {
    animation: fadeIn 0.5s ease forwards;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

.btn-view-more {
    background: transparent;
    border: 2px solid #bf953f;
    color: #bf953f;
    padding: 8px 20px;
    border-radius: 50px;
    font-weight: 600;
    font-size: 0.8rem;
    letter-spacing: 1px;
    transition: all 0.4s ease;
    display: inline-flex;
    align-items: center;
    cursor: pointer;
}

.btn-view-more:hover {
    background: var(--gold-gradient);
    border-color: transparent;
    color: #000 !important;
    transform: translateY(-3px);
    box-shadow: 0 0 20px rgba(191, 149, 63, 0.6);
}

.btn-view-more i {
    transition: transform 0.3s ease;
}

.btn-view-more:hover i {
    transform: translateY(3px); /* Efek ikon sedikit turun saat hover */
}
    </style>
</head>
<body>

<?php include 'navbar_pelanggan.php'; ?>

<div class="container mb-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            
            <div class="d-flex justify-content-between align-items-end mb-4">
                <div>
                    <h1 class="Playfair Display fw-bold mb-0">My <span class="text-gold">Account</span></h1>
                    <p class="text-secondary small">Manage your profile and track your aesthetic orders.</p>
                </div>
               <div class="pb-2">
    <a href="logout.php" class="btn-logout" onclick="return confirm('Apakah Anda yakin ingin mengakhiri sesi mewah ini?')">
        <i class="bi bi-power fs-6 me-2"></i> 
        <span>SIGN OUT</span>
    </a>
</div>
            </div>

            <div class="profile-main-card mb-5" data-aos="fade-up">
                <div class="row align-items-center">
                    <div class="col-md-3 text-center mb-4 mb-md-0">
                        <div class="avatar-circle mx-auto">
                            <span class="text-gold"><?= strtoupper(substr($user['nama'] ?? 'U', 0, 1)) ?></span>
                        </div>
                    </div>
                    <div class="col-md-9">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <h2 class="fw-bold mb-0"><?= htmlspecialchars($user['nama']) ?></h2>
                                <p class="text-gold small mb-4">Premium Member</p>
                            </div>
                            <button class="btn btn-outline-gold btn-sm" data-bs-toggle="modal" data-bs-target="#modalUpdate">
                                <i class="bi bi-pencil-square me-1"></i> Edit Profile
                            </button>
                        </div>

                        <div class="row g-4">
                            <div class="col-md-4">
                                <div class="info-label">Email Address</div>
                                <div class="info-value"><?= htmlspecialchars($user['email']) ?></div>
                            </div>
                            <div class="col-md-4">
                                <div class="info-label">Contact Number</div>
                                <div class="info-value"><?= htmlspecialchars($user['no_hp']) ?></div>
                            </div>
                            <div class="col-md-4">
                                <div class="info-label">Delivery Address</div>
                                <div class="info-value small text-with"><?= htmlspecialchars($user['alamat']) ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

           <div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold"><i class="bi bi-stars text-gold me-2"></i> Order History</h4>
    <?php if(mysqli_num_rows($pesanan) > 3): ?>
        <button id="btnShowAll" class="btn-view-more" onclick="showAllOrders()">
            <i class="bi bi-stack fs-6 me-2"></i> 
            <span>VIEW MORE</span>
        </button>
    <?php endif; ?>
</div>

<?php if(mysqli_num_rows($pesanan) > 0): ?>
    <?php 
    $counter = 0; 
    while($p = mysqli_fetch_assoc($pesanan)): 
        $counter++;
        // Pesanan ke-4 dan seterusnya akan disembunyikan secara default
        $hideClass = ($counter > 3) ? 'order-hidden d-none' : '';
    ?>
        <a href="detail_pesanan.php?id=<?= $p['id'] ?>" class="order-item <?= $hideClass ?>">
            <div class="row align-items-center">
                <div class="col-6 col-md-3">
                    <div class="info-label">Order ID</div>
                    <div class="fw-bold text-white">#MTC-<?= $p['id'] ?></div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="info-label">Date</div>
                    <div class="small"><?= date('d M Y', strtotime($p['tanggal'])) ?></div>
                </div>
                <div class="col-6 col-md-3 mt-3 mt-md-0">
                    <div class="info-label">Total Amount</div>
                    <div class="text-gold fw-bold">Rp <?= number_format($p['total'], 0, ",", ".") ?></div>
                </div>
                <div class="col-6 col-md-3 mt-3 mt-md-0 text-md-end">
                    <span class="status-pill"><?= htmlspecialchars($p['status_pesanan']) ?></span>
                </div>
            </div>
        </a>
    <?php endwhile; ?>
<?php else: ?>
    <div class="text-center py-5 rounded-4" style="background: rgba(255,255,255,0.02); border: 1px dashed #333;">
        <i class="bi bi-cup-hot fs-1 text-secondary mb-3"></i>
        <p class="text-secondary">You haven't ordered anything yet.</p>
    </div>
<?php endif; ?>

        </div>
    </div>
</div>

<div class="modal fade" id="modalUpdate" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold text-gold">Update Profile</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="" method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="info-label">Full Name</label>
                        <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($user['nama']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="info-label">Email</label>
                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="info-label">Phone Number</label>
                        <input type="text" name="no_hp" class="form-control" value="<?= htmlspecialchars($user['no_hp']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="info-label">Full Address</label>
                        <textarea name="alamat" class="form-control" rows="3" required><?= htmlspecialchars($user['alamat']) ?></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="submit" name="update_profile" class="btn btn-gold w-100">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
function showAllOrders() {
    // Ambil semua elemen yang tersembunyi
    const hiddenOrders = document.querySelectorAll('.order-hidden');
    const btn = document.getElementById('btnShowAll');

    hiddenOrders.forEach(order => {
        order.classList.remove('d-none');
    });

    // Sembunyikan tombol setelah semua item muncul
    btn.style.display = 'none';
}
</script>
</body>
</html>