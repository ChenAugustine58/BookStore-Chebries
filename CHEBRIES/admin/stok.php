<?php
require_once "cek.php";

// Simpan stok baru (UPDATE)
if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $stmt = mysqli_prepare($db, "UPDATE buku SET stok = ? WHERE id = ?");
    $stokBaru = max(0, (int) $_POST['stok']);
    $id = (int) $_POST['id'];
    mysqli_stmt_bind_param($stmt, "ii", $stokBaru, $id);
    mysqli_stmt_execute($stmt);
    header("Location: stok.php?pesan=" . urlencode("Stok diperbarui.") . "&cari=" . urlencode($_POST['cari']));
    exit;
}

include "header.php";

$kata = "%" . $cari . "%";
$daftar = semua($db, "SELECT * FROM buku WHERE stok <= ? AND (judul LIKE ? OR penulis LIKE ?) ORDER BY stok, judul",
                "iss", $batasStok, $kata, $kata);
?>

<h2>Stok Hampir Habis</h2>
<p class="kecil">Menampilkan buku dengan stok <?= $batasStok ?> atau kurang. (Batas bisa diubah di admin/header.php, cari <code>$batasStok</code>.)</p>

<form method="get" class="cari">
  <input type="text" name="cari" placeholder="Cari judul atau penulis" value="<?= h($cari) ?>">
  <button>Cari</button>
</form>

<?php if (empty($daftar)) { ?><p>Semua stok masih aman 👍</p><?php } else { ?>
<table>
  <tr><th>Judul</th><th>Kategori</th><th>Stok</th><th>Ubah stok</th></tr>
  <?php foreach ($daftar as $b) { ?>
    <tr>
      <td><?= h($b['judul']) ?></td>
      <td><?= h($b['kategori']) ?></td>
      <td><?= $b['stok'] <= 0 ? '<span class="label-habis">HABIS</span>' : $b['stok'] ?></td>
      <td>
        <form method="post" class="sebaris">
          <input type="hidden" name="id" value="<?= $b['id'] ?>">
          <input type="hidden" name="cari" value="<?= h($cari) ?>">
          <input type="number" name="stok" min="0" value="<?= $b['stok'] ?>">
          <button>Simpan</button>
        </form>
      </td>
    </tr>
  <?php } ?>
</table>
<?php } ?>

<?php include "footer.php"; ?>
