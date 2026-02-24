<?php
session_start();
include 'koneksi.php';

if(!$conn){
  die("Koneksi database gagal");
}

/* ================= AMBIL 3 PRODUK UTAMA ================= */
$q = mysqli_query($conn,"
  SELECT * FROM produk 
  WHERE status='aktif' 
  ORDER BY stok ASC 
  LIMIT 3
");

$data_menu = [];
while($r = mysqli_fetch_assoc($q)){
  $data_menu[] = $r;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Coffee Shop - Luxury Gold & Dark</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;1,700&family=Poppins:wght@300;400;500;600&family=Sacramento&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <style>
        :root {
            --primary-red: #e63946; 
            --dark-bg: #050505;    
            --card-gray: rgba(26, 26, 26, 0.8);
            --light-text: #ffffff; 
            --accent-pink: #ffb3c1;
            --gold: #bf953f;
            --gold-gradient: linear-gradient(45deg, #bf953f 20%, #fcf6ba 40%, #b38728 50%, #fcf6ba 60%, #aa771c 80%);
        }

        html { scroll-behavior: smooth; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body { 
            font-family: 'Poppins', sans-serif; 
            background-color: var(--dark-bg); 
            color: #fff; 
            overflow-x: hidden;
            line-height: 1.6;
        }

        /* Helper Classes */
        .text-gold {
            background: var(--gold-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* --- HERO SECTION --- */
        .hero-lite {
            position: relative;
            background: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.9)), url('upload/cafe marsya.jpg') center/cover no-repeat fixed;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 20px;
        }

        .hero-content h1 {
            font-family: 'Playfair Display';
            font-size: clamp(50px, 12vw, 110px);
            line-height: 1;
            margin-bottom: 20px;
            letter-spacing: -3px;
            background: var(--gold-gradient);
            background-size: 200% auto;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            animation: shine 5s linear infinite;
        }

        @keyframes shine { to { background-position: 200% center; } }

        /* Icon Scroll Gerak (Interactive) */
        .scroll-btn {
            position: absolute;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%);
            cursor: pointer;
            z-index: 10;
            transition: 0.5s;
        }

        .scroll-btn:hover { transform: translateX(-50%) scale(1.1); }

        .mouse-icon {
            width: 30px;
            height: 50px;
            border: 2px solid var(--gold);
            border-radius: 20px;
            position: relative;
            margin: 0 auto;
        }

        .mouse-wheel {
            width: 6px;
            height: 6px;
            background: var(--gold-gradient);
            border-radius: 50%;
            position: absolute;
            top: 10px;
            left: 50%;
            transform: translateX(-50%);
            animation: scroll-anim 1.5s infinite;
        }

        @keyframes scroll-anim {
            0% { opacity: 1; top: 10px; }
            100% { opacity: 0; top: 30px; }
        }

        /* --- MENU SECTION --- */
        .menu-section { padding: 100px 8%; background: #0a0a0a; position: relative; }
        
        .section-title {
            margin-bottom: 80px;
            text-align: center;
        }

        .section-title h2 {
            font-family: 'Playfair Display';
            font-size: clamp(35px, 6vw, 55px);
            font-weight: 700;
        }

        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 30px;
        }

        .menu-card {
            background: var(--card-gray);
            backdrop-filter: blur(10px);
            border-radius: 25px;
            overflow: hidden;
            border: 1px solid rgba(191, 149, 63, 0.1);
            transition: 0.6s cubic-bezier(0.25, 1, 0.5, 1);
            text-decoration: none;
            color: white;
        }

        .menu-card:hover {
            transform: translateY(-15px);
            border-color: var(--gold);
            box-shadow: 0 20px 40px rgba(0,0,0,0.6);
        }

        .img-container {
            width: 100%;
            height: 350px;
            overflow: hidden;
            position: relative;
        }

        .menu-card img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: 1s;
        }

        .menu-card:hover img { transform: scale(1.1); }

        /* Badge Best Seller (Opsional) */
        .best-seller {
            position: absolute;
            top: 20px; right: 20px;
            background: var(--gold-gradient);
            padding: 5px 15px;
            border-radius: 50px;
            font-size: 10px;
            font-weight: 600;
            color: #000;
            text-transform: uppercase;
        }

        .menu-info { padding: 35px; text-align: center; }
        .menu-info h4 { font-size: 22px; font-family: 'Playfair Display'; margin-bottom: 15px; letter-spacing: 2px; }
        
        .price-tag {
            font-size: 28px;
            font-weight: 600;
            font-family: 'Playfair Display';
            background: var(--gold-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* --- STORY SECTION --- */
        .story-section {
            padding: 100px 8%;
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 60px;
            background: var(--dark-bg);
        }

        .story-text { flex: 1; min-width: 300px; }
        .story-img { 
            flex: 1; 
            min-width: 300px; 
            position: relative;
        }

        .story-img img {
            width: 100%;
            border-radius: 20px;
            box-shadow: 15px 15px 0px var(--gold);
        }

        /* --- FOOTER --- */
        footer { padding: 80px 8% 40px; background: #000; border-top: 1px solid rgba(191, 149, 63, 0.1); }
        .footer-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 40px; }
        .footer-box h5 { font-family: 'Playfair Display'; font-size: 24px; color: var(--gold); margin-bottom: 25px; }
        
        .social-links a {
            font-size: 20px;
            color: #fff;
            margin-right: 20px;
            transition: 0.3s;
        }
        .social-links a:hover { color: var(--gold); }

        .copyright { margin-top: 60px; padding-top: 30px; border-top: 1px solid #111; text-align: center; font-size: 12px; color: #444; letter-spacing: 3px; }
    </style>
</head>
<body>

<?php include 'navbar_pelanggan.php'; ?>

<section class="hero-lite">
    <div class="hero-content" data-aos="zoom-out" data-aos-duration="1500">
        <p style="letter-spacing: 8px; font-size: 12px; margin-bottom: 10px; color: var(--accent-pink);">ESTABLISHED 2024</p>
        <h1>THE PERFECT<br>BREW</h1>
        <div style="font-family:'Sacramento'; font-size: clamp(30px, 5vw, 45px); color: var(--gold);">
            Handcrafted for your aesthetic soul...
        </div>
    </div>

<a href="#menu" class="scroll-btn" id="exploreBtn">
    <div class="mouse-icon">
        <div class="mouse-wheel"></div>
    </div>
    <p style="font-size: 9px; margin-top: 10px; letter-spacing: 2px; color: var(--gold);">EXPLORE</p>
</a>
</section>

<section class="menu-section" id="menu">
    <div class="section-title" data-aos="fade-up">
        <h2>Our <span class="text-gold">Signature</span></h2>
        <div style="font-family:'Sacramento'; font-size: 28px; color: var(--gold); margin-top: -5px;">Selection of the day</div>
    </div>
    
    <div class="menu-grid">
        <?php foreach($data_menu as $index => $m): ?>
        <a href="menu_pelanggan.php" class="menu-card" data-aos="fade-up" data-aos-delay="<?= $index * 150; ?>">
            <div class="img-container">
                <span class="best-seller">Luxury</span>
                <img src="upload/produk/<?= $m['foto']; ?>" alt="<?= $m['nama_produk']; ?>">
            </div>
            <div class="menu-info">
                <h4><?= strtoupper($m['nama_produk']); ?></h4>
                <div class="price-tag">Rp <?= number_format($m['harga'], 0, ',', '.'); ?></div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
</section>

<section class="story-section">
    <div class="story-text" data-aos="fade-right">
        <h2 style="font-family: 'Playfair Display'; font-size: 45px; line-height: 1.2; margin-bottom: 25px;">
            Beyond Coffee, It's an <span class="text-gold">Experience.</span>
        </h2>
        <p style="color: #888; font-size: 16px; margin-bottom: 30px; font-weight: 300;">
            Kami percaya keindahan bukan hanya soal rasa, tapi soal momen. Terletak di jantung Makassar, kami menghadirkan nuansa premium untuk menemani setiap cerita Anda.
        </p>
        <div style="font-family:'Sacramento'; font-size: 35px; color: var(--gold);">Matcha Coffe Crew ✨</div>
    </div>
    <div class="story-img" data-aos="fade-left">
        <img src="upload/gambar cafe.jpg" alt="Atmosphere">
    </div>
</section>

<footer>
    <div class="footer-grid">
        <div class="footer-box">
            <h5>Connect</h5>
            <p style="color: #666; font-size: 14px; margin-bottom: 20px;">Temukan inspirasi harianmu lewat sosial media kami.</p>
            <div class="social-links">
                <a href="#"><i class="fab fa-instagram"></i></a>
                <a href="#"><i class="fab fa-tiktok"></i></a>
                <a href="#"><i class="fab fa-whatsapp"></i></a>
            </div>
        </div>
        <div class="footer-box">
            <h5>Visit Us</h5>
            <p style="color: #666; font-size: 14px;"><i class="fas fa-map-marker-alt" style="color: var(--gold); margin-right: 10px;"></i> Jl. Urip Sumoharjo Lr. 5, Makassar</p>
            <p style="color: #666; font-size: 14px; margin-top: 10px;"><i class="far fa-clock" style="color: var(--gold); margin-right: 10px;"></i> 09:00 AM - 11:00 PM</p>
        </div>
        <div class="footer-box">
            <h5>Location</h5>
            <div style="border-radius: 15px; overflow: hidden; border: 1px solid #222;">
                <iframe src="https://www.google.com/maps/embed?pb=..." width="100%" height="120" style="border:0;" allowfullscreen="" loading="lazy"></iframe>
            </div>
        </div>
    </div>
    <div class="copyright">
        © <?= date('Y'); ?> MATCHA COFFE — CRAFTED WITH PRIDE
    </div>
</footer>

<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
<script>

   document.getElementById('exploreBtn').addEventListener('click', function(e) {
        // 1. Mencegah lompatan kasar (default behavior)
        e.preventDefault();

        // 2. Ambil target section (#menu)
        const targetId = this.getAttribute('href');
        const targetSection = document.querySelector(targetId);

        if (targetSection) {
            // 3. Hitung posisi target (dikurangi sedikit jarak agar tidak terlalu mepet ke atas)
            const targetPosition = targetSection.getBoundingClientRect().top + window.pageYOffset;
            const startPosition = window.pageYOffset;
            const distance = targetPosition - startPosition;
            
            // Atur waktu scroll (semakin besar angkanya, semakin lambat/perlahan)
            let duration = 1200; // 1.2 detik
            let start = null;

            // 4. Fungsi animasi (Linear or Ease-in-out)
            window.requestAnimationFrame(function step(timestamp) {
                if (!start) start = timestamp;
                const progress = timestamp - start;
                
                // Rumus matematika untuk gerakan 'ease-in-out' (lembut di awal dan akhir)
                const time = Math.min(progress / duration, 1);
                const easing = time < 0.5 ? 2 * time * time : -1 + (4 - 2 * time) * time;
                
                window.scrollTo(0, startPosition + (distance * easing));

                if (progress < duration) {
                    window.requestAnimationFrame(step);
                }
            });
        }
    });

    AOS.init({
        duration: 1000,
        once: true
    });
</script>

</body>
</html>