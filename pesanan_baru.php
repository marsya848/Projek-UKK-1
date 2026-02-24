<?php include 'koneksi.php'; ?>
<!DOCTYPE html>
<html>
<head>
<title>Pesanan Baru</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-4">
<h3>Pesanan Pelanggan</h3>

<table class="table table-bordered">
<tr>
<th>ID</th><th>Total</th><th>Status</th><th>Aksi</th>
</tr>
<?php
$q = mysqli_query($conn,"SELECT * FROM pesanan WHERE status_pesanan!='selesai'");
while($p = mysqli_fetch_assoc($q)){
?>
<tr>
<td><?= $p['id'] ?></td>
<td>Rp <?= number_format($p['total'],0,',','.') ?></td>
<td><?= $p['status_pesanan'] ?></td>
<td>
<a href="?siap=<?= $p['id'] ?>" class="btn btn-warning btn-sm">Siap</a>
</td>
</tr>
<?php } ?>
</table>
</div>
</body>
</html>
