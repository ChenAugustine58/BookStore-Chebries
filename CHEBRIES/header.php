<?php
require_once "koneksi.php";
// Angka keranjang hanya dihitung kalau sudah login (belum login = 0)
$jumlahKeranjang = isset($_SESSION['user_id']) ? array_sum($_SESSION['keranjang'] ?? []) : 0;
$cari = $_GET['cari'] ?? "";
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>CHEBRIES - Cozy Reading Corner</title>
  <!-- Font dari Google Fonts. Kalau ganti font, ganti di sini DAN di style.css (bagian :root) -->
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;600&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body>

  <!-- Header ini muncul di semua halaman -->
  <header>
    <a href="index.php" class="logo">CHEBRIES <small>cozy reading corner</small></a>

    <form action="index.php" method="get">
      <input type="text" name="cari" placeholder="Cari judul atau penulis, lalu tekan Enter" value="<?= h($cari) ?>">
    </form>

    <nav>
      <a href="pesanan.php">Pesanan</a>
      <a href="hubungi.php">Hubungi Admin</a>
      <a href="keranjang.php">🛒 Keranjang (<?= $jumlahKeranjang ?>)</a>
      <?php if (isset($_SESSION['user_id'])) { ?>
        <span class="sapa">Halo, <?= h($_SESSION['user_nama']) ?></span>
        <a href="logout.php">Keluar</a>
      <?php } else { ?>
        <a href="login.php">Masuk</a>
        <a href="register.php">Daftar</a>
      <?php } ?>
    </nav>
  </header>

  <main>
