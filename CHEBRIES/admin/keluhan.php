<?php
require_once "cek.php";

// Hapus keluhan yang sudah selesai ditangani (DELETE)
if ($_SERVER['REQUEST_METHOD'] == "POST") {
    mysqli_query($db, "DELETE FROM keluhan WHERE id = " . (int) $_POST['id']);
    header("Location: keluhan.php?pesan=" . urlencode("Keluhan dihapus."));
    exit;
}

include "header.php";

$kata = "%" . $cari . "%";
$daftar = semua($db, "SELECT k.*, u.nama, u.email FROM keluhan k
                      JOIN pengguna u ON u.id = k.pengguna_id
                      WHERE k.pesan LIKE ? OR u.nama LIKE ? OR u.email LIKE ?
                      ORDER BY k.id DESC", "sss", $kata, $kata, $kata);
?>

<h2>Keluhan Pelanggan</h2>

<form method="get" class="cari">
  <input type="text" name="cari" placeholder="Cari isi pesan, nama, atau email" value="<?= h($cari) ?>">
  <button>Cari</button>
</form>

<?php if (empty($daftar)) { ?><p>Tidak ada keluhan.</p><?php } ?>

<?php foreach ($daftar as $k) { ?>
  <div class="kartu-form">
    <div class="ringkasan-baris">
      <b><?= h($k['nama']) ?> <small>(<?= h($k['email']) ?>)</small></b>
      <span class="kecil"><?= date("d-m-Y H:i", strtotime($k['tanggal'])) ?></span>
    </div>
    <p><?= nl2br(h($k['pesan'])) ?></p>
    <form method="post">
      <input type="hidden" name="id" value="<?= $k['id'] ?>">
      <button class="merah">Hapus</button>
    </form>
  </div>
<?php } ?>

<?php include "footer.php"; ?>
