<?php
session_start();
include 'koneksi.php';

if(!$conn){
    die("Koneksi database gagal");
}

$pesan = "";
if(isset($_POST['register'])){
    $nama     = mysqli_real_escape_string($conn, trim($_POST['nama']));
    $email    = mysqli_real_escape_string($conn, trim($_POST['email']));
    $password = $_POST['password'];
    $alamat   = mysqli_real_escape_string($conn, trim($_POST['alamat']));
    $no_hp    = mysqli_real_escape_string($conn, trim($_POST['no_hp']));

    $cek = mysqli_query($conn, "SELECT id FROM users WHERE email='$email'");
    
    if(mysqli_num_rows($cek) > 0){
        $pesan = "Email sudah terdaftar, silakan gunakan email lain.";
    } else {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $query = "INSERT INTO users (nama,email,password,role,alamat,no_hp) 
                  VALUES ('$nama', '$email', '$password_hash', 'pelanggan', '$alamat', '$no_hp')";
        
        if(mysqli_query($conn, $query)){
            echo "<script>
                alert('Registrasi Berhasil! Selamat bergabung di Cafe kami.');
                window.location.href = 'login.php';
            </script>";
            exit;
        } else {
            $pesan = "Maaf, terjadi kesalahan saat mendaftar.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Warm Brew | Royal Membership</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative:wght@700&family=Montserrat:wght@300;400;600&family=Playfair+Display:ital@1&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }

        body {
            font-family: 'Montserrat', sans-serif;
            background: #0a0a0a;
            background-image: radial-gradient(circle at center, #1a1a1a 0%, #000 100%);
            min-height: 100vh;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            color: #e0e0e0;
        }

        /* Latar belakang linen tipis */
        body::before {
            content: "";
            position: absolute;
            width: 100%; height: 100%;
            background-image: url('https://www.transparenttextures.com/patterns/black-linen.png');
            opacity: 0.3;
            pointer-events: none;
        }

        .luxury-card {
            position: relative;
            width: 100%;
            max-width: 450px;
            background: #121212;
            padding: 50px 35px;
            border: 1px solid #2a2215;
            border-radius: 4px;
            box-shadow: 0 25px 60px rgba(0,0,0,0.9);
            text-align: center;
            backdrop-filter: blur(10px);
            z-index: 10;
        }

        /* ORNAMEN BUNGA SUDUT (Vines) */
        .flower-corner {
            position: absolute;
            color: #c5a059;
            font-size: 1.5rem;
            opacity: 0.5;
            pointer-events: none;
        }
        .top-l { top: 15px; left: 15px; }
        .top-r { top: 15px; right: 15px; transform: rotate(90deg); }
        .bot-l { bottom: 15px; left: 15px; transform: rotate(-90deg); }
        .bot-r { bottom: 15px; right: 15px; transform: rotate(180deg); }

        .cafe-logo {
            font-size: 2.2rem;
            background: linear-gradient(135deg, #c5a059, #f7e0a1);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 10px;
        }

        h2 {
            font-family: 'Cinzel Decorative', cursive;
            color: #c5a059;
            letter-spacing: 4px;
            margin: 0;
            font-size: 1.5rem;
            text-transform: uppercase;
        }

        .tagline {
            font-family: 'Playfair Display', serif;
            font-style: italic;
            font-size: 0.8rem;
            color: #666;
            margin-bottom: 35px;
        }

        /* Form Styling Rapi */
        .input-group {
            position: relative;
            margin-bottom: 20px;
            border-bottom: 1px solid #333;
            text-align: left;
        }

        .input-group:focus-within {
            border-bottom: 1px solid #c5a059;
        }

        .input-group i.prefix {
            position: absolute;
            left: 5px;
            top: 12px;
            color: #c5a059;
            font-size: 0.9rem;
        }

        .input-group input, .input-group textarea {
            width: 100%;
            padding: 12px 10px 12px 35px;
            background: transparent;
            border: none;
            color: #fff;
            outline: none;
            font-family: 'Montserrat', sans-serif;
            font-size: 0.85rem;
        }

        .input-group textarea {
            resize: none;
            height: 70px;
        }

        /* Toggle Mata Password */
        .toggle-password {
            position: absolute;
            right: 5px;
            top: 12px;
            cursor: pointer;
            color: #444;
            transition: 0.3s;
        }
        .toggle-password:hover { color: #c5a059; }

        .btn-register {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #c5a059, #8a6d3b);
            border: none;
            color: #000;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 3px;
            cursor: pointer;
            margin-top: 10px;
            transition: 0.4s;
            box-shadow: 0 4px 15px rgba(0,0,0,0.3);
        }

        .btn-register:hover {
            filter: brightness(1.2);
            letter-spacing: 4px;
            box-shadow: 0 0 20px rgba(197, 160, 89, 0.4);
        }

        .msg-error {
            background: rgba(255, 107, 107, 0.1);
            color: #ff6b6b;
            padding: 10px;
            font-size: 0.75rem;
            margin-bottom: 20px;
            border-left: 3px solid #ff6b6b;
            text-align: left;
        }

        .footer {
            margin-top: 30px;
            font-size: 0.8rem;
            color: #555;
        }

        .footer a {
            color: #c5a059;
            text-decoration: none;
            font-weight: 600;
        }
        
        /* Custom Scrollbar untuk Textarea */
        textarea::-webkit-scrollbar { width: 5px; }
        textarea::-webkit-scrollbar-thumb { background: #2a2215; }
    </style>
</head>
<body>

<div class="luxury-card">
    <i class="fas fa-leaf flower-corner top-l"></i>
    <i class="fas fa-leaf flower-corner top-r"></i>
    <i class="fas fa-leaf flower-corner bot-l"></i>
    <i class="fas fa-leaf flower-corner bot-r"></i>

    <div class="cafe-logo"><i class="fas fa-feather-alt"></i></div>
    <h2>Join the Circle</h2>
    <p class="tagline">Experience the Art of Coffee</p>

    <?php if($pesan): ?>
        <div class="msg-error">
            <i class="fas fa-exclamation-circle"></i> <?= $pesan ?>
        </div>
    <?php endif; ?>

    <form method="POST">
        <div class="input-group">
            <i class="fas fa-user prefix"></i>
            <input type="text" name="nama" placeholder="Full Name" required>
        </div>

        <div class="input-group">
            <i class="fas fa-envelope prefix"></i>
            <input type="email" name="email" placeholder="Email Address" required>
        </div>

        <div class="input-group">
            <i class="fas fa-lock prefix"></i>
            <input type="password" name="password" id="password" placeholder="Create Password" required>
            <i class="fas fa-eye toggle-password" id="togglePassword"></i>
        </div>

        <div class="input-group">
            <i class="fas fa-phone prefix"></i>
            <input type="text" name="no_hp" placeholder="WhatsApp Number">
        </div>

        <div class="input-group">
            <i class="fas fa-map-marker-alt prefix"></i>
            <textarea name="alamat" placeholder="Residential Address"></textarea>
        </div>

        <button type="submit" name="register" class="btn-register">Begin Journey</button>
    </form>

    <div class="footer">
        ALREADY A MEMBER? <a href="login.php">SIGN IN</a>
    </div>
</div>

<script>
    const togglePassword = document.querySelector('#togglePassword');
    const password = document.querySelector('#password');

    togglePassword.addEventListener('click', function (e) {
        // Toggle tipe input
        const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
        password.setAttribute('type', type);
        
        // Toggle ikon mata
        this.classList.toggle('fa-eye-slash');
        this.classList.toggle('fa-eye');
    });
</script>

</body>
</html>