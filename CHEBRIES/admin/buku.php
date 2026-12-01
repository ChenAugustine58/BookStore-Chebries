<?php
require_once "cek.php";

// Tombol Hapus diklik (DELETE)
if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $id = (int) $_POST['id'];
    $b = satu($db, "SELECT foto FROM buku WHERE id = ?", "i", $id);

    if (mysqli_query($db, "DELETE FROM buku WHERE id = $id")) {
        if ($b && $b['foto'] != "") @unlink("../foto/" . $b['foto']);   // hapus file fotonya juga
        $pesan = "Buku dihapus.";
    } else {
        $pesan = "Buku tidak bisa dihapus karena sudah pernah dipesan. Ubah stoknya menjadi 0 saja.";
    }
    header("Location: buku.php?pesan=" . urlencode($pesan));
    exit;
}

include "header.php";

// Pencarian: judul, penulis, atau kategori
$kata = "%" . $cari . "%";
$daftar = semua($db, "SELECT * FROM buku WHERE judul LIKE ? OR penulis LIKE ? OR kategori LIKE ? ORDER BY id DESC",
                "sss", $kata, $kata, $kata);
?>

<h2>Data Buku</h2>

<form method="get" class="cari">
  <input type="text" name="cari" placeholder="Cari judul, penulis, atau kategori" value="<?= h($cari) ?>">
  <button>Cari</button>
  <a href="buku_form.php" class="tombol">+ Tambah Buku</a>
</form>

<!-- Tampilan sama seperti katalog di toko, ditambah tombol Edit & Hapus -->
<div class="grid">
  <?php foreach ($daftar as $b) { ?>
    <div class="kartu <?= $b['stok'] <= 0 ? 'habis' : '' ?>">

      <?php if ($b['foto'] != "") { ?>
        <div class="frame"><img src="../foto/<?= h($b['foto']) ?>" alt="<?= h($b['judul']) ?>"></div>
      <?php } else { ?>
        <div class="cover" style="background:<?= h($b['warna']) ?>"><?= h($b['judul']) ?></div>
      <?php } ?>

      <h3><?= h($b['judul']) ?></h3>
      <p><?= h($b['penulis']) ?> · <?= h($b['kategori']) ?></p>
      <p class="harga"><?= rupiah($b['harga']) ?></p>
      <p><?= $b['stok'] <= 0 ? '<span class="label-habis">Stok habis</span>' : 'Stok: ' . $b['stok'] ?></p>

      <form method="post" class="sebaris">
        <a href="buku_form.php?id=<?= $b['id'] ?>" class="tombol">Edit</a>
        <input type="hidden" name="id" value="<?= $b['id'] ?>">
        <button class="merah">Hapus</button>
      </form>
    </div>
  <?php } ?>
</div>
<?php if (empty($daftar)) { ?><p>Buku tidak ditemukan.</p><?php } ?>

<?php include "footer.php"; ?>
