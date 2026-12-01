<?php
require_once "koneksi.php";

// Hanya pemilik pesanan yang boleh membuka halaman ini
wajibLogin();
$kode = $_GET['kode'] ?? "";
$p = satu($db, "SELECT * FROM pesanan WHERE kode = ? AND pengguna_id = ?", "si", $kode, $_SESSION['user_id']);
if (!$p) {
    header("Location: pesanan.php");
    exit;
}

include "header.php";
?>

<div class="langkah"><span>1 Keranjang</span><span>2 Pembayaran</span><span class="aktif">3 Selesai</span></div>

<h2>Pesanan Berhasil!</h2>
<p class="sukses">Terima kasih, <?= h($p['nama']) ?>! Pesananmu sudah kami terima dan menunggu persetujuan admin.</p>

<div class="kartu-form">
  <div class="ringkasan-baris"><span>Kode pesanan</span><b><?= h($p['kode']) ?></b></div>
  <div class="ringkasan-baris"><span>Pembayaran</span><span><?= h($p['pembayaran']) ?></span></div>
  <div class="ringkasan-baris"><span>Status</span><span class="status <?= strtolower($p['status']) ?>"><?= h($p['status']) ?></span></div>
  <?php if ($p['bukti'] != "") { ?>
    <div class="ringkasan-baris"><span>Bukti transfer</span><span>Sudah diupload ✔</span></div>
  <?php } ?>
  <div class="ringkasan-baris"><span>Total</span><b><?= rupiah($p['total']) ?></b></div>
</div>

<a href="struk.php?kode=<?= h($p['kode']) ?>" target="_blank" class="tombol">Cetak Struk (PDF)</a>
<a href="pesanan.php" class="tombol abu">Lihat Pesanan Saya</a>
<a href="index.php" class="tombol abu">Kembali Belanja</a>

<?php include "footer.php"; ?>
