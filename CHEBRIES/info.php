<?php
// Halaman "Info Buku": detail 1 buku. Dibuka lewat info.php?id=3
// Tombol + dan - memuat ulang halaman ini dengan jumlah baru (info.php?id=3&jumlah=2), tanpa JavaScript.
include "header.php";

$id = (int) ($_GET['id'] ?? 0);
$b = satu($db, "SELECT * FROM buku WHERE id = ?", "i", $id);

if (!$b) {
    echo '<p>Buku tidak ditemukan. <a href="index.php">Kembali ke koleksi</a></p>';
    include "footer.php";
    exit;
}

// Jumlah yang mau dibeli: minimal 1, maksimal sebanyak stok
$jumlah = (int) ($_GET['jumlah'] ?? 1);
$jumlah = max(1, min($jumlah, max(1, $b['stok'])));

// Rating dibulatkan untuk bintang (contoh 4.5 -> 5 bintang terisi), angka aslinya tetap ditampilkan
$rating = (float) ($b['rating'] ?? 0);
$bintang = (int) round($rating);
$link = "info.php?id=" . $b['id'] . "&jumlah=";
?>

<p><a href="index.php">← Kembali ke koleksi</a></p>

<div class="info-buku">

  <!-- SISI KIRI: judul, penulis, rating, deskripsi, harga, jumlah -->
  <div class="info-kiri">
    <h1><?= h($b['judul']) ?></h1>
    <p class="penulis"><?= h($b['penulis']) ?> · <?= h($b['kategori']) ?></p>

    <p class="rating">
      <?php if ($rating > 0) { ?>
        <span class="bintang"><?= str_repeat("★", $bintang) . str_repeat("☆", 5 - $bintang) ?></span> <?= number_format($rating, 1) ?> / 5
      <?php } else { ?>
        Belum ada rating
      <?php } ?>
    </p>

    <p class="isi-deskripsi"><?= h($b['deskripsi']) ?></p>

    <p class="harga harga-besar"><?= rupiah($b['harga']) ?></p>

    <?php if ($b['stok'] > 0) { ?>
      <p class="kecil">Stok tersedia: <?= $b['stok'] ?></p>

      <p class="kecil">Subtotal: <?= rupiah($b['harga'] * $jumlah) ?></p>

      <div class="beli">
        <!-- Tombol - dan + : link biasa yang mengubah angka jumlah di alamat halaman -->
        <div class="jumlah">
          <?php if ($jumlah > 1) { ?><a href="<?= $link . ($jumlah - 1) ?>">−</a><?php } else { ?><span class="mati">−</span><?php } ?>
          <b><?= $jumlah ?></b>
          <?php if ($jumlah < $b['stok']) { ?><a href="<?= $link . ($jumlah + 1) ?>">+</a><?php } else { ?><span class="mati">+</span><?php } ?>
        </div>

        <form method="post" action="keranjang.php">
          <input type="hidden" name="id" value="<?= $b['id'] ?>">
          <input type="hidden" name="jumlah" value="<?= $jumlah ?>">
          <button name="aksi" value="tambah">Tambah ke Keranjang</button>
        </form>
      </div>
    <?php } else { ?>
      <p class="label-habis">Stok Habis!</p>
      <button disabled>Tambah ke Keranjang</button>
    <?php } ?>
  </div>

  <!-- SISI KANAN: cover buku -->
  <div class="info-kanan <?= $b['stok'] <= 0 ? 'habis' : '' ?>">
    <?php if ($b['foto'] != "") { ?>
      <div class="frame"><img src="foto/<?= h($b['foto']) ?>" alt="<?= h($b['judul']) ?>"></div>
    <?php } else { ?>
      <div class="cover cover-besar" style="background:<?= h($b['warna']) ?>"><?= h($b['judul']) ?></div>
    <?php } ?>
  </div>

</div>

<?php include "footer.php"; ?>
