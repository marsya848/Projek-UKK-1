<?php
// Mengambil nama file saat ini untuk menentukan link aktif
$current_page = basename($_SERVER['PHP_SELF']);
?>

<nav>
    <div class="logo">
        <div class="icon-wrapper">
            <div class="steam-container">
                <div class="steam-line"></div>
                <div class="steam-line"></div>
                <div class="steam-line"></div>
            </div>
            <i class="fas fa-coffee"></i>
        </div>
        
        <span class="brand-text">MATCHA COFFEE</span>
    </div>
    
    <ul>
        <li>
            <a href="dahsboard_admin.php" class="<?= ($current_page == 'dahsboard_admin.php') ? 'active' : '' ?>">
                <i class="fas fa-chart-line"></i> DASHBOARD
            </a>
        </li>
        <li>
            <a href="menu_admin.php" class="<?= ($current_page == 'menu_admin.php') ? 'active' : '' ?>">
                <i class="fas fa-cash-register"></i> KASIR
            </a>
        </li>
        <li>
            <a href="produk.php" class="<?= ($current_page == 'produk.php') ? 'active' : '' ?>">
                <i class="fas fa-box"></i> PRODUK
            </a>
        </li>
        <li>
            <a href="kelola_pesanan_admin.php" class="<?= ($current_page == 'kelola_pesanan_admin.php') ? 'active' : '' ?>">
                <i class="fas fa-shopping-cart"></i> PESANAN
            </a>
        </li>
       <li class="nav-logout">
            <a href="logout.php" class="btn-logout">
              <i class="fas fa-sign-out-alt"></i> LOGOUT
            </a>
       </li>
    </ul>
</nav>

<style>
    @import url('https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;1,700&family=Montserrat:wght@400;600;700&display=swap');

    /* --- Navbar Container --- */
    nav {
        width: 100%; 
        padding: 12px 60px;
        display: flex; 
        justify-content: space-between; 
        align-items: center;
        background: rgba(10, 10, 10, 0.98);
        backdrop-filter: blur(15px);
        border-bottom: 2px solid rgba(200, 155, 108, 0.3);
        position: sticky;
        top: 0;
        z-index: 1000;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.8);
    }

    /* --- Logo Section --- */
    .logo { 
        display: flex;
        align-items: center;
        gap: 18px; /* Jarak antara ikon dan tulisan */
        text-decoration: none;
    }

    .brand-text {
        font-family: 'Playfair Display', serif;
        font-weight: 700;
        font-style: italic;
        font-size: 26px;
        letter-spacing: 1.5px;
        background: linear-gradient(to right, #bf953f 20%, #fcf6ba 40%, #b38728 60%, #fcf6ba 80%, #bf953f 100%);
        background-size: 200% auto;
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        animation: shineGold 4s linear infinite;
    }

    /* --- Coffee Icon & Steam (GOLD VERSION) --- */
    .icon-wrapper {
        position: relative;
        display: flex;
        flex-direction: column;
        align-items: center;
    }

    .logo i {
        font-size: 28px;
        background: linear-gradient(135deg, #bf953f, #fcf6ba);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        filter: drop-shadow(0 0 5px rgba(191, 149, 63, 0.5));
        animation: cupFloat 3s ease-in-out infinite;
    }

    .steam-container {
        position: absolute;
        top: -15px;
        display: flex;
        gap: 4px;
    }

    .steam-line {
        width: 2px;
        height: 12px;
        /* Uap berubah menjadi warna Gold terang */
        background: linear-gradient(to bottom, #fcf6ba, #bf953f);
        border-radius: 50%;
        filter: blur(0.8px);
        opacity: 0;
        animation: steamRiseGold 2s infinite ease-in-out;
    }

    .steam-line:nth-child(2) { animation-delay: 0.5s; width: 3px; }
    .steam-line:nth-child(3) { animation-delay: 1s; }

    /* --- Animations --- */
    @keyframes shineGold {
        to { background-position: 200% center; }
    }

    @keyframes cupFloat {
        0%, 100% { transform: translateY(0) rotate(-5deg); }
        50% { transform: translateY(-4px) rotate(5deg); }
    }

    /* Animasi Uap Gold */
    @keyframes steamRiseGold {
        0% { transform: translateY(0) scaleX(1); opacity: 0; }
        30% { opacity: 0.7; }
        50% { transform: translateY(-10px) scaleX(1.8); opacity: 0.4; }
        100% { transform: translateY(-20px) scaleX(2.5); opacity: 0; }
    }

    /* --- Navigation Links --- */
    nav ul { 
        display: flex; 
        list-style: none; 
        gap: 25px; 
        align-items: center;
    }

    nav a { 
        color: #fff; 
        text-decoration: none; 
        font-size: 11px; 
        font-weight: 600;
        opacity: 0.5; 
        transition: all 0.4s ease; 
        letter-spacing: 1.2px;
        position: relative;
        padding: 8px 0;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    nav a:hover, nav a.active { 
        opacity: 1; 
        color: #fcf6ba; 
        text-shadow: 0 0 10px rgba(191, 149, 63, 0.5);
    }

    nav a::after {
        content: '';
        position: absolute;
        width: 0;
        height: 2px;
        bottom: 0;
        left: 0;
        background: linear-gradient(to right, #bf953f, #fcf6ba);
        transition: width 0.4s ease;
    }

    nav a:hover::after, nav a.active::after {
        width: 100%;
    }

    /* Memberikan jarak pemisah yang jelas untuk tombol logout */
nav ul li.nav-logout {
    margin-left: 40px; /* Memberikan jarak ekstra di sebelah kiri logout */
    position: relative;
}

/* Opsional: Memberikan garis pembatas tipis sebelum logout */
nav ul li.nav-logout::before {
    content: '';
    position: absolute;
    left: -20px; /* Posisi garis di tengah-tengah jarak margin */
    top: 20%;
    height: 60%;
    width: 1px;
    background: rgba(200, 155, 108, 0.2); /* Warna emas transparan */
}

/* Pastikan btn-logout tidak memicu garis bawah (pseudo-element after) seperti link biasa */
.btn-logout::after {
    display: none !important;
}

.btn-logout {
    color: #ff4d4d !important;
    border: 1.5px solid rgba(255, 77, 77, 0.4); /* Sedikit lebih tebal agar terlihat sebagai tombol */
    padding: 8px 20px !important;
    border-radius: 30px;
    opacity: 0.9 !important; /* Sedikit lebih jelas dibanding menu lain */
    transition: all 0.3s ease;
}

.btn-logout:hover {
    background: #ff4d4d;
    color: #fff !important;
    transform: scale(1.05); /* Memberikan feedback visual saat akan diklik */
    box-shadow: 0 0 15px rgba(255, 77, 77, 0.4);
}

    /* --- Responsive --- */
    @media (max-width: 992px) {
        nav { padding: 12px 30px; }
        .brand-text { font-size: 22px; }
    }
</style>