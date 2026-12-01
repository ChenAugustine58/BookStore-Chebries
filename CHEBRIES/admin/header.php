<?php
require_once "cek.php";

$batasStok = 5;   // buku dengan stok sama dengan atau di bawah angka ini dianggap "hampir habis"
$cari = $_GET['cari'] ?? "";
$menunggu = satu($db, "SELECT COUNT(*) AS n FROM pesanan WHERE status = 'Menunggu'")['n'];
$dikirim = satu($db, "SELECT COUNT(*) AS n FROM pesanan WHERE status = 'Dikirim'")['n'];   // pesanan yang menunggu konfirmasi "Pesanan Selesai" dari pembeli

// Menu admin (file => [ikon, tulisan]). Halaman yang sedang dibuka ditandai class "aktif".
$halaman = basename($_SERVER['SCRIPT_NAME']);
if ($halaman == "buku_form.php") $halaman = "buku.php";   // halaman tambah/edit termasuk menu Buku
$menu = [
    "index.php"    => ["🏠", "Dashboard"],
    "pesanan.php"  => ["🧾", "Pesanan"],
    "buku.php"     => ["📚", "Buku"],
    "kategori.php" => ["🗂️", "Kategori"],
    "stok.php"     => ["⚠️", "Stok Menipis"],
    "laporan.php"  => ["📊", "Laporan"],
    "pengguna.php" => ["👤", "Pelanggan"],
    "keluhan.php"  => ["💬", "Keluhan"],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin CHEBRIES</title>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;600&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../style.css">
</head>
<body class="admin">

<div class="admin-wrap">

  <!-- Menu samping (sidebar) -->
  <aside class="sidebar">
    <a href="index.php" class="logo-admin">CHEBRIES <small>admin panel</small></a>
    <nav>
      <?php foreach ($menu as $file => $m) { ?>
        <a href="<?= $file ?>" class="<?= $halaman == $file ? 'aktif' : '' ?>">
          <span class="ikon"><?= $m[0] ?></span><?= $m[1] ?>
          <?php if ($file == "pesanan.php" && $menunggu > 0) { ?><span class="lencana"><?= $menunggu ?></span><?php } ?>
          <?php if ($file == "pesanan.php" && $dikirim > 0) { ?><span class="lencana" title="Pesanan Dikirim (menunggu pembeli menyelesaikan)">🚚 <?= $dikirim ?></span><?php } ?>
        </a>
      <?php } ?>
    </nav>
    <a href="logout.php" class="keluar"><span class="ikon">🚪</span>Log out</a>
  </aside>

  <div class="admin-isi">
    <!-- Bar atas: pencarian buku + nama admin -->
    <div class="admin-top">
      <form action="buku.php" method="get">
        <input type="text" name="cari" placeholder="Cari buku (judul, penulis, kategori)..." value="<?= $halaman == 'buku.php' ? h($cari) : '' ?>">
      </form>
      <div class="profil">
        <span class="avatar"><?= h(substr($_SESSION['admin'], 0, 1)) ?></span>
        <span><b><?= h($_SESSION['admin']) ?></b><small>Administrator</small></span>
      </div>
    </div>

    <main>
    <?php if (!empty($_GET['pesan'])) { ?><div class="info"><?= h($_GET['pesan']) ?></div><?php } ?>
