<?php
session_start(); // Membuka sesi yang sedang aktif

// Menghapus semua variabel sesi di memori server
session_unset(); 

// Menghancurkan data sesi
session_destroy(); 

// Melempar pengguna kembali ke halaman login
header("Location: login.php"); 
exit();
?>