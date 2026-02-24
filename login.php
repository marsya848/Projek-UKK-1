<?php
session_start();
include 'koneksi.php';

if (!$conn) {
    die("Koneksi database gagal");
}

$pesan = "";

if (isset($_POST['login'])) {
    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    $q = mysqli_query($conn, "SELECT * FROM users WHERE email='$email'");
    $user = mysqli_fetch_assoc($q);

    if (!$user) {
        $pesan = "Akun belum terdaftar";
    } else {
        $login_valid = false;
        if (password_verify($password, $user['password'])) {
            $login_valid = true;
        } elseif ($password === $user['password']) {
            $login_valid = true;
            $hash_baru = password_hash($password, PASSWORD_DEFAULT);
            mysqli_query($conn, "UPDATE users SET password='$hash_baru' WHERE id=" . $user['id']);
        }

        if (!$login_valid) {
            $pesan = "Password salah";
        } else {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nama']    = $user['nama'];
            $_SESSION['role']    = $user['role'];

            if ($user['role'] === 'admin') {
                header("Location: dahsboard_admin.php");
            } else {
                header("Location: dashboard_pelanggan.php");
            }
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Warm Brew | Exclusive Lounge</title>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative:wght@700&family=Montserrat:wght@200;400;600&family=Playfair+Display:ital,wght@0,600;1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <style>
        :root {
            --gold-gradient: linear-gradient(135deg, #c5a059 0%, #f7e0a1 50%, #8a6d3b 100%);
            --deep-black: #0f0f0f;
            --silk-cream: #f4eee0;
            --gold-border: #b38728;
        }

        body {
            font-family: 'Montserrat', sans-serif;
            background: radial-gradient(circle at center, #1a1a1a 0%, #000000 100%);
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            color: var(--silk-cream);
        }

        /* Ornament Luxury Background */
        body::before {
            content: "";
            position: absolute;
            width: 100%;
            height: 100%;
            background-image: url('https://www.transparenttextures.com/patterns/black-linen.png');
            opacity: 0.5;
        }

        .luxury-wrapper {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 420px;
            padding: 20px;
        }

        .login-card {
            background: rgba(15, 15, 15, 0.85);
            padding: 60px 40px;
            border-radius: 4px;
            border: 1px solid var(--gold-border);
            box-shadow: 0 25px 50px rgba(0,0,0,0.8), 0 0 15px rgba(179, 135, 40, 0.2);
            text-align: center;
            position: relative;
            backdrop-filter: blur(10px);
        }

        /* Frame Detail (Feminim & Cantik) */
        .login-card::after {
            content: "";
            position: absolute;
            top: 15px; left: 15px; right: 15px; bottom: 15px;
            border: 1px solid rgba(197, 160, 89, 0.2);
            pointer-events: none;
        }

        .brand-icon {
            margin-bottom: 25px;
        }

        /* Logo Identik: Cangkir Kopi dengan sentuhan Art Deco */
        .brand-icon i {
            font-size: 3.5rem;
            background: var(--gold-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            filter: drop-shadow(0 4px 6px rgba(0,0,0,0.3));
        }

        .login-card h2 {
            font-family: 'Cinzel Decorative', cursive;
            font-size: 2rem;
            margin-bottom: 5px;
            background: var(--gold-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: 3px;
        }

        .login-card p.tagline {
            font-family: 'Playfair Display', serif;
            font-style: italic;
            font-size: 0.9rem;
            color: #8a6d3b;
            margin-bottom: 40px;
            letter-spacing: 1px;
        }

        .input-group {
            position: relative;
            margin-bottom: 30px;
            border-bottom: 1px solid rgba(197, 160, 89, 0.4);
            transition: 0.3s;
        }

        .input-group:focus-within {
            border-bottom: 1px solid var(--gold-border);
        }

        .input-group i.prefix-icon {
            position: absolute;
            left: 5px;
            bottom: 12px;
            color: var(--gold-border);
            font-size: 1rem;
        }

        .input-group input {
            width: 100%;
            padding: 10px 10px 10px 40px;
            background: transparent;
            border: none;
            color: var(--silk-cream);
            font-family: 'Montserrat', sans-serif;
            font-weight: 200;
            letter-spacing: 1.5px;
            outline: none;
            box-sizing: border-box;
        }

        .input-group input::placeholder {
            color: #555;
            font-size: 0.8rem;
            text-transform: uppercase;
        }

        .toggle-password {
            position: absolute;
            right: 5px;
            bottom: 12px;
            cursor: pointer;
            color: #555;
            font-size: 0.9rem;
        }

        .btn-luxury {
            width: 100%;
            padding: 14px;
            background: var(--gold-gradient);
            color: #000;
            border: none;
            font-family: 'Montserrat', sans-serif;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 4px;
            cursor: pointer;
            margin-top: 20px;
            transition: 0.4s;
            box-shadow: 0 10px 20px rgba(0,0,0,0.3);
        }

        .btn-luxury:hover {
            filter: brightness(1.1);
            letter-spacing: 6px;
        }

        .msg-error {
            background: rgba(255, 0, 0, 0.1);
            color: #ff6b6b;
            padding: 10px;
            font-size: 0.75rem;
            margin-bottom: 25px;
            border-left: 3px solid #ff6b6b;
            text-align: left;
            text-transform: uppercase;
        }

        .footer-link {
            margin-top: 35px;
            font-size: 0.8rem;
            font-weight: 200;
            color: #777;
        }

        .footer-link a {
            color: var(--gold-border);
            text-decoration: none;
            font-weight: 600;
            transition: 0.3s;
        }

        .footer-link a:hover {
            text-shadow: 0 0 8px var(--gold-border);
        }
    </style>
</head>
<body>

<div class="luxury-wrapper">
    <div class="login-card">
        <div class="brand-icon">
            <i class="fas fa-wine-glass-alt"></i> </div>
        
        <h2>MATCHA COFFE</h2>
        <p class="tagline">The Art of Fine Roasting</p>

        <?php if ($pesan): ?>
            <div class="msg-error">
                <i class="fas fa-info-circle"></i> <?= $pesan ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="input-group">
                <i class="fas fa-envelope prefix-icon"></i>
                <input type="email" name="email" placeholder="Email Address" required>
            </div>

            <div class="input-group">
                <i class="fas fa-lock prefix-icon"></i>
                <input type="password" name="password" id="password" placeholder="Password" required>
                <i class="fas fa-eye toggle-password" id="toggleEye"></i>
            </div>

            <button type="submit" name="login" class="btn-luxury">Authenticate</button>
        </form>

        <p class="footer-link">
            NOT A MEMBER? <a href="regist.php">JOIN CIRCLE</a>
        </p>
    </div>
</div>

<script>
    const toggleEye = document.querySelector('#toggleEye');
    const password = document.querySelector('#password');

    toggleEye.addEventListener('click', function (e) {
        // Toggle tipe input
        const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
        password.setAttribute('type', type);
        
        // Toggle ikon
        this.classList.toggle('fa-eye');
        this.classList.toggle('fa-eye-slash');
    });
</script>

</body>
</html>