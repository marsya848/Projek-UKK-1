<?php
session_start();
include 'koneksi.php';

// Pastikan tidak ada spasi sebelum <?php di baris paling atas!
ob_clean(); 
header('Content-Type: application/json');

// Jika ada error, kirim sebagai JSON, bukan teks mati
if (!$conn) {
    echo json_encode(['error' => 'Koneksi database gagal']);
    exit;
}

$user_id     = $_SESSION['user_id'] ?? 0;
$produk_id   = (int)($_POST['produk_id'] ?? 0);
$qty         = (int)($_POST['qty'] ?? 1);
$catatan     = mysqli_real_escape_string($conn, $_POST['catatan'] ?? '');
$harga_final = (float)($_POST['harga_final'] ?? 0);

// LOGIKA MINUMAN - Bagian yang sering bikin Crash
$temp_raw    = strtolower($_POST['temperature'] ?? '');
$temperature = in_array($temp_raw, ['hot', 'ice', 'both']) ? "'$temp_raw'" : "NULL";

$size_raw    = (int)($_POST['size_id'] ?? 0);
$size_id     = ($size_raw > 0) ? $size_raw : "NULL";

$total = $harga_final * $qty;

// Query yang aman untuk minuman dan makanan
$query = "INSERT INTO keranjang (user_id, produk_id, qty, total, catatan, temperature, size_id) 
          VALUES ('$user_id', '$produk_id', '$qty', '$total', '$catatan', $temperature, $size_id)";

if(mysqli_query($conn, $query)){
    $q_count = mysqli_query($conn, "SELECT SUM(qty) as total FROM keranjang WHERE user_id = '$user_id' AND pesanan_id IS NULL");
    $d_count = mysqli_fetch_assoc($q_count);
    echo json_encode([
        'success' => true,
        'total_item' => (int)($d_count['total'] ?? 0)
    ]);
} else {
    // Ini akan memberitahu kita error database-nya apa (Misal: Foreign Key error)
    echo json_encode(['error' => mysqli_error($conn)]);
}