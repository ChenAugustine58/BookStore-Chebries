<?php
require_once "cek.php";
include "header.php";

// Daftar pelanggan + jumlah pesanan & total belanja (hanya yang disetujui). Bisa dicari lewat nama / email.
$kata = "%" . $cari . "%";
$daftar = semua($db, "SELECT u.id, u.nama, u.email, u.tanggal,
                             COUNT(p.id) AS jumlah_pesanan,
                             COALESCE(SUM(CASE WHEN p.status IN ('Disetujui', 'Dikirim', 'Selesai') THEN p.total END), 0) AS belanja
                      FROM pengguna u
                      LEFT JOIN pesanan p ON p.pengguna_id = u.id
                      WHERE u.nama LIKE ? OR u.email LIKE ?
                      GROUP BY u.id ORDER BY u.id DESC", "ss", $kata, $kata);
?>

<h2>Daftar Pelanggan</h2>

<form method="get" class="cari">
  <input type="text" name="cari" placeholder="Cari nama atau email" value="<?= h($cari) ?>">
  <button>Cari</button>
</form>

<table>
  <tr><th>Nama</th><th>Email</th><th>Terdaftar</th><th>Pesanan</th><th>Total belanja</th></tr>
  <?php foreach ($daftar as $u) { ?>
    <tr>
      <td><?= h($u['nama']) ?></td>
      <td><?= h($u['email']) ?></td>
      <td><?= date("d-m-Y", strtotime($u['tanggal'])) ?></td>
      <td><a href="pesanan.php?cari=<?= urlencode($u['email']) ?>"><?= $u['jumlah_pesanan'] ?></a></td>
      <td><?= rupiah($u['belanja']) ?></td>
    </tr>
  <?php } ?>
</table>
<?php if (empty($daftar)) { ?><p>Pelanggan tidak ditemukan.</p><?php } ?>

<?php include "footer.php"; ?>
