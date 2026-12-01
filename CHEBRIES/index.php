<?php
include "header.php";

$db = mysqli_connect("localhost", "root", "", "chebries");
if (!$db) {
    die("Koneksi database gagal. Pastikan MySQL di XAMPP sudah Start dan database.sql sudah di-import.");
}

// Ambil pilihan kategori & kata pencarian dari alamat URL (contoh: index.php?kategori=Fiksi)
$kategori = $_GET['kategori'] ?? "Semua";
$kata = "%" . $cari . "%";
$kat = ($kategori == "Semua") ? "%" : $kategori;   // tanda % artinya "apa saja"

// Ambil kategori & buku dari database (SELECT)
$daftarKategori = semua($db, "SELECT nama FROM kategori ORDER BY nama");
$daftarBuku = semua($db, "SELECT * FROM buku WHERE (judul LIKE ? OR penulis LIKE ?) AND kategori LIKE ? ORDER BY id",
                    "sss", $kata, $kata, $kat);
?>

<section class="hero">
  <h1>Temukan buku yang ingin kamu baca!.</h1>
  <p>CHEBRIES, Toko buku yang siap melayanimu dan menemukan buku yang kamu inginkan.</p>
</section>

<h2>Koleksi Buku</h2>

<!-- Tombol kategori (diambil dari tabel kategori, bisa ditambah lewat admin) -->
<div id="kategori">
  <a href="index.php" class="<?= $kategori == 'Semua' ? 'aktif' : '' ?>">Semua</a>
  <?php foreach ($daftarKategori as $k) { ?>
    <a href="index.php?kategori=<?= urlencode($k['nama']) ?>" class="<?= $kategori == $k['nama'] ? 'aktif' : '' ?>"><?= h($k['nama']) ?></a>
  <?php } ?>
</div>

<?php if (empty($daftarBuku)) { ?>
  <p>Buku tidak ditemukan.</p>
<?php } ?>

<!-- Daftar buku: bagian di dalam foreach diulang untuk setiap buku -->
<div class="grid">
  <?php foreach ($daftarBuku as $b) { ?>
    <div class="kartu <?= $b['stok'] <= 0 ? 'habis' : '' ?>">

      <?php if ($b['foto'] != "") { ?>
        <!-- Foto buku: ukuran bingkai SAMA untuk semua buku (diatur di style.css, bagian 12) -->
        <div class="frame"><img src="foto/<?= h($b['foto']) ?>" alt="<?= h($b['judul']) ?>"></div>
      <?php } else { ?>
        <div class="cover" style="background:<?= h($b['warna']) ?>"><?= h($b['judul']) ?></div>
      <?php } ?>

      <!-- Kartu menampilkan judul, stok & harga. Detail lengkap ada di halaman Info Buku -->
      <!-- Judul berisi link ke Info Buku. Link-nya "direntangkan" (class tautan) sehingga SELURUH kartu bisa diklik -->
      <h3 class="potong-2"><a href="info.php?id=<?= $b['id'] ?>" class="tautan"><?= h($b['judul']) ?></a></h3>
      <!-- Stok langsung tampil di kartu (tidak perlu buka Info Buku) -->
      <?php if ($b['stok'] > 0) { ?>
        <p class="kecil">Stok: <b><?= $b['stok'] ?></b></p>
      <?php } else { ?>
        <p class="label-habis">Stok Habis!</p>
      <?php } ?>
      <p class="harga"><?= rupiah($b['harga']) ?></p>

      <div class="aksi">
        <?php if ($b['stok'] > 0) { ?>
          <form method="post" action="keranjang.php">
            <input type="hidden" name="id" value="<?= $b['id'] ?>">
            <button name="aksi" value="tambah">Tambah ke Keranjang</button>
          </form>
        <?php } else { ?>
          <button disabled>Tambah ke Keranjang</button>
        <?php } ?>
        <a href="info.php?id=<?= $b['id'] ?>" class="tombol abu">Info Buku</a>
      </div>
    </div>
  <?php } ?>
</div>

<?php include "footer.php"; ?>
