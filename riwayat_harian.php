<?php include 'koneksi.php'; ?>
<h3>Riwayat Pesanan Harian</h3>
<table class="table table-bordered">
<tr><th>ID</th><th>Total</th><th>Tanggal</th></tr>
<?php
$q = mysqli_query($conn,"SELECT * FROM pesanan WHERE status_pesanan='selesai'");
while($r=mysqli_fetch_assoc($q)){
?>
<tr>
<td><?= $r['id'] ?></td>
<td>Rp <?= number_format($r['total'],0,',','.') ?></td>
<td><?= $r['tanggal'] ?></td>
</tr>
<?php } ?>
</table>
