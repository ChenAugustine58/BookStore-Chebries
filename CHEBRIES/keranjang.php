<?php
require_once "koneksi.php";
wajibLogin();   // keranjang hanya bisa dibuka setelah login (kalau belum, diarahkan ke halaman Masuk)

// Keranjang disimpan di session, bentuknya: [id_buku => jumlah]
if (!isset($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}

// Proses tombol yang diklik (tambah / kurang / hapus)
if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $id = (int) $_POST['id'];
    $aksi = $_POST['aksi'];
    $jumlah = $_SESSION['keranjang'][$id] ?? 0;

    // Cek stok buku di database
    $buku = mysqli_fetch_assoc(mysqli_query($db, "SELECT stok FROM buku WHERE id = $id"));
    $stok = $buku['stok'] ?? 0;

    // "jumlah" dikirim dari halaman Info Buku (tombol + dan -). Dari tempat lain otomatis 1.
    $tambah = max(1, (int) ($_POST['jumlah'] ?? 1));
    if ($aksi == "tambah" && $stok > 0) {
        $_SESSION['keranjang'][$id] = min($jumlah + $tambah, $stok);   // tidak boleh melebihi stok
    }
    if ($aksi == "kurang") {
        $_SESSION['keranjang'][$id] = $jumlah - 1;
        if ($_SESSION['keranjang'][$id] <= 0) unset($_SESSION['keranjang'][$id]);
    }
    if ($aksi == "hapus") {
        unset($_SESSION['keranjang'][$id]);
    }

    header("Location: keranjang.php");   // muat ulang halaman
    exit;
}

include "header.php";
$ongkir = 15000;
$subtotal = 0;
?>

<div class="langkah"><span class="aktif">1 Keranjang</span><span>2 Pembayaran</span><span>3 Selesai</span></div>

<h2>Keranjang Belanja</h2>

<?php if (empty($_SESSION['keranjang'])) { ?>
  <p>Keranjang masih kosong. <a href="index.php">Cari buku dulu</a></p>
<?php } else { ?>

  <?php foreach ($_SESSION['keranjang'] as $id => $jumlah) {
      $b = satu($db, "SELECT * FROM buku WHERE id = ?", "i", (int) $id);
      if (!$b) { unset($_SESSION['keranjang'][$id]); continue; }   // buku sudah dihapus admin
      $hargaItem = $b['harga'] * $jumlah;
      $subtotal += $hargaItem;
  ?>
    <form method="post" class="item-keranjang">
      <input type="hidden" name="id" value="<?= $b['id'] ?>">

      <!-- Cover buku: foto kalau ada, kalau tidak pakai cover berwarna -->
      <a href="info.php?id=<?= $b['id'] ?>" class="item-cover">
        <?php if ($b['foto'] != "") { ?>
          <img src="foto/<?= h($b['foto']) ?>" alt="<?= h($b['judul']) ?>">
        <?php } else { ?>
          <div class="cover-mini" style="background:<?= h($b['warna']) ?>"><?= h($b['judul']) ?></div>
        <?php } ?>
      </a>

      <!-- Info buku -->
      <div class="item-info">
        <h3><a href="info.php?id=<?= $b['id'] ?>"><?= h($b['judul']) ?></a></h3>
        <p class="kecil"><?= h($b['penulis']) ?> · <?= h($b['kategori']) ?></p>
        <p class="kecil">Harga satuan: <?= rupiah($b['harga']) ?> · Stok: <?= $b['stok'] ?></p>
        <?php if ($b['rating'] > 0) { ?><p class="kecil">★ <?= number_format($b['rating'], 1) ?> / 5</p><?php } ?>
      </div>

      <!-- Jumlah, subtotal item, hapus -->
      <div class="item-aksi">
        <div class="item-jumlah">
          <button name="aksi" value="kurang">-</button>
          <b><?= $jumlah ?></b>
          <button name="aksi" value="tambah" <?= $jumlah >= $b['stok'] ? 'disabled' : '' ?>>+</button>
        </div>
        <p class="harga"><?= rupiah($hargaItem) ?></p>
        <button name="aksi" value="hapus" class="merah">Hapus</button>
      </div>
    </form>
  <?php } ?>

  <div class="total">
    <p>Subtotal: <?= rupiah($subtotal) ?></p>
    <p>Ongkir: <?= rupiah($ongkir) ?></p>
    <p><b>Total: <?= rupiah($subtotal + $ongkir) ?></b></p>
    <a href="checkout.php" class="tombol">Lanjut ke Checkout</a>
  </div>

<?php } ?>

<?php include "footer.php"; ?>
