<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Matcha Coffee | Luxury Lounge</title>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative:wght@700&family=Montserrat:wght@300;500&family=Playfair+Display:wght@600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* --- LUXURY GOLDEN NAVBAR --- */
        :root {
            --gold-primary: #D4AF37;
            --gold-gradient: linear-gradient(135deg, #c5a059 0%, #f7e0a1 50%, #8a6d3b 100%);
            --dark-luxury: #0a0a0a;
        }

        .custom-nav {
            position: fixed; 
            top: 0;
            left: 0;
            width: 100%;
            padding: 15px 80px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            z-index: 9999; 
            background: rgba(10, 10, 10, 0.9);
            backdrop-filter: blur(15px); 
            border-bottom: 1px solid rgba(197, 160, 89, 0.3);
            box-sizing: border-box;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.5);
        }

        .brand-container {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .coffee-icon {
            font-size: 24px;
            background: var(--gold-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            animation: coffeeFloat 3s ease-in-out infinite;
        }

        @keyframes coffeeFloat {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-5px) rotate(5deg); }
        }

        /* --- LOGO ANIMATION (SHINY & SMOOTH) --- */
        .custom-nav .logo {
            font-family: 'Cinzel Decorative', cursive;
            font-size: 20px;
            letter-spacing: 4px;
            font-weight: bold;
            text-transform: uppercase;
            position: relative;
            
            /* Gradient Background untuk Efek Kilau */
            background: linear-gradient(to right, #8a6d3b 0%, #f7e0a1 25%, #D4AF37 50%, #f7e0a1 75%, #8a6d3b 100%);
            background-size: 200% auto;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            
            /* Animasi Kilau dan Napas Cahaya */
            animation: shinyLogo 5s linear infinite, logoGlow 3s ease-in-out infinite;
            filter: drop-shadow(0 0 2px rgba(212, 175, 55, 0.3));
        }

        /* Animasi Mengalirkan Warna Emas */
        @keyframes shinyLogo {
            0% { background-position: 0% center; }
            100% { background-position: 200% center; }
        }

        /* Animasi Efek Cahaya Halus */
        @keyframes logoGlow {
            0%, 100% { filter: drop-shadow(0 0 2px rgba(212, 175, 55, 0.2)); transform: scale(1); }
            50% { filter: drop-shadow(0 0 8px rgba(212, 175, 55, 0.6)); transform: scale(1.02); }
        }

        .custom-nav ul {
            list-style: none;
            display: flex;
            gap: 40px;
            margin: 0; 
            padding: 0;
        }

        .custom-nav li { position: relative; }

        .custom-nav a {
            color: #e0e0e0;
            text-decoration: none;
            font-family: 'Montserrat', sans-serif;
            font-size: 12px;
            letter-spacing: 2px;
            font-weight: 500;
            transition: 0.4s;
            text-transform: uppercase;
        }

        .custom-nav a::after {
            content: "";
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 0;
            height: 1px;
            background: var(--gold-gradient);
            transition: 0.4s;
        }

        .custom-nav a:hover, .custom-nav a.active-link {
            color: var(--gold-primary);
            letter-spacing: 3px;
        }

        .custom-nav a:hover::after, .custom-nav a.active-link::after {
            width: 100%;
        }

        .menu-toggle {
            display: none;
            flex-direction: column;
            cursor: pointer;
            gap: 6px;
        }

        .menu-toggle span {
            display: block;
            width: 28px;
            height: 2px;
            background: var(--gold-gradient);
            transition: 0.3s;
        }

        @media(max-width:900px){
            .custom-nav { padding: 15px 20px; }
            .menu-toggle { display: flex; }
            .custom-nav ul {
                display: none;
                flex-direction: column;
                position: absolute;
                top: 100%;
                left: 0;
                width: 100%;
                background: rgba(10, 10, 10, 0.98);
                padding: 30px 0;
                text-align: center;
                gap: 25px;
                border-bottom: 1px solid var(--gold-primary);
            }
            .custom-nav ul.active { display: flex; }
            .custom-nav a::after { display: none; }
        }
    </style>
</head>
<body>

<nav class="custom-nav">
  <div class="brand-container">
    <i class="fas fa-mug-hot coffee-icon"></i> 
    <div class="logo">MATCHA COFFEE</div>
  </div>
  
  <div class="menu-toggle" onclick="toggleMenu()">
    <span></span>
    <span></span>
    <span></span>
  </div>

  <ul id="nav-list">
    <li><a href="dashboard_pelanggan.php">Home</a></li>
    <li><a href="menu_pelanggan.php">Menu</a></li>
    <li><a href="profile.php">Profile</a></li>
  </ul>
</nav>

<script>
function toggleMenu() {
    const navList = document.getElementById('nav-list');
    navList.classList.toggle('active');
    
    const spans = document.querySelectorAll('.menu-toggle span');
    spans.forEach(span => span.style.boxShadow = navList.classList.contains('active') ? "0 0 10px #D4AF37" : "none");
}

document.addEventListener("DOMContentLoaded", function() {
    const currentPath = window.location.pathname.split("/").pop();
    const navLinks = document.querySelectorAll('.custom-nav a');

    navLinks.forEach(link => {
        const linkPath = link.getAttribute('href');
        if (currentPath === linkPath) {
            link.classList.add('active-link');
        }
        link.addEventListener('click', () => {
            document.getElementById('nav-list').classList.remove('active');
        });
    });
});
</script>

</body>
</html>