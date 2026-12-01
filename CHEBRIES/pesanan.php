<?php
require_once "koneksi.php";
wajibLogin();

$pesan = "";

// Tombol di halaman ini: "Pesanan Selesai" atau "Batalkan Pesanan"
if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $id = (int) $_POST['id'];

    if (($_POST['aksi'] ?? "") == "selesai") {
        // Hanya PELANGGAN pemilik pesanan yang bisa menyelesaikan, dan hanya saat status "Dikirim"
        $stmt = mysqli_prepare($db, "UPDATE pesanan SET status = 'Selesai' WHERE id = ? AND pengguna_id = ? AND status = 'Dikirim'");
        mysqli_stmt_bind_param($stmt, "ii", $id, $_SESSION['user_id']);
        mysqli_stmt_execute($stmt);
        $pesan = mysqli_stmt_affected_rows($stmt) > 0 ? "Terima kasih! Pesanan ditandai selesai." : "Pesanan ini tidak bisa diselesaikan.";
    } else {
        // Ambil alasan; kalau pilih "Lainnya", pakai tulisan dari kolom isian
        $alasan = $_POST['alasan'] ?? "";
        if ($alasan == "Lainnya") {
            $alasan = "Lainnya: " . trim($_POST['alasan_lain'] ?? "");
        }

        if ($alasan == "") {
            $pesan = "Pilih alasan pembatalan dulu.";
        } else {
            // Hanya pesanan milik sendiri yang masih "Menunggu" yang bisa dibatalkan (UPDATE)
            $stmt = mysqli_prepare($db, "UPDATE pesanan SET status = 'Dibatalkan', alasan_batal = ? WHERE id = ? AND pengguna_id = ? AND status = 'Menunggu'");
            mysqli_stmt_bind_param($stmt, "sii", $alasan, $id, $_SESSION['user_id']);
            mysqli_stmt_execute($stmt);

            if (mysqli_stmt_affected_rows($stmt) > 0) {
                kembalikanStok($db, $id);   // stok buku dikembalikan
                $pesan = "Pesanan berhasil dibatalkan dan stok buku dikembalikan.";
            } else {
                $pesan = "Pesanan ini sudah diproses admin, jadi tidak bisa dibatalkan.";
            }
        }
    }
}

// Pencarian pesanan: berdasarkan kode pesanan atau judul buku di dalamnya
$kata = $_GET['kata'] ?? "";
$cocok = "%" . $kata . "%";
$daftar = semua($db, "SELECT * FROM pesanan
                      WHERE pengguna_id = ?
                      AND (kode LIKE ? OR id IN (SELECT d.pesanan_id FROM detail_pesanan d
                                                 JOIN buku b ON b.id = d.buku_id
                                                 WHERE b.judul LIKE ?))
                      ORDER BY id DESC", "iss", $_SESSION['user_id'], $cocok, $cocok);

include "header.php";
?>

<h2>Pesanan Saya</h2>

<?php if ($pesan != "") { ?><div class="info"><?= h($pesan) ?></div><?php } ?>

<form method="get" class="cari">
  <input type="text" name="kata" placeholder="Cari kode pesanan atau judul buku" value="<?= h($kata) ?>">
  <button>Cari</button>
</form>

<?php if (empty($daftar)) { ?>
  <p>Belum ada pesanan<?= $kata != "" ? " yang cocok" : "" ?>. <a href="index.php">Belanja dulu</a></p>
<?php } ?>

<?php foreach ($daftar as $p) {
    $items = semua($db, "SELECT d.jumlah, d.harga, b.judul FROM detail_pesanan d
                         JOIN buku b ON b.id = d.buku_id WHERE d.pesanan_id = ?", "i", $p['id']);
?>
  <div class="kartu-form">
    <div class="ringkasan-baris">
      <b><?= h($p['kode']) ?></b>
      <span class="status <?= strtolower($p['status']) ?>"><?= h($p['status']) ?></span>
    </div>
    <p class="kecil"><?= date("d-m-Y H:i", strtotime($p['tanggal'])) ?> · <?= h($p['pembayaran']) ?></p>

    <?php foreach ($items as $i) { ?>
      <div class="ringkasan-baris">
        <span><?= h($i['judul']) ?> x <?= $i['jumlah'] ?></span>
        <span><?= rupiah($i['harga'] * $i['jumlah']) ?></span>
      </div>
    <?php } ?>

    <hr>
    <div class="ringkasan-baris"><b>Total (termasuk ongkir)</b><b><?= rupiah($p['total']) ?></b></div>

    <a href="struk.php?kode=<?= h($p['kode']) ?>" target="_blank" class="tombol abu">Struk (PDF)</a>

    <?php if ($p['status'] == "Menunggu") { ?>
      <!-- Form pembatalan + alasan -->
      <form method="post" class="sebaris-form">
        <input type="hidden" name="id" value="<?= $p['id'] ?>">
        <input type="hidden" name="aksi" value="batal">

        <select name="alasan" required>
          <option value="">-- Alasan membatalkan pesanan --</option>
          <option>Salah memesan buku</option>
          <option>Ingin mengubah pesanan</option>
          <option>Menemukan harga lebih murah</option>
          <option>Tidak jadi membeli</option>
          <option>Lainnya</option>
        </select>
        <input type="text" name="alasan_lain" placeholder="Jika memilih Lainnya, tulis di sini">

        <button class="merah">Batalkan Pesanan</button>
      </form>
    <?php } ?>

    <?php if ($p['resi'] != "") { ?>
      <p>Nomor resi: <b><?= h($p['resi']) ?></b></p>
    <?php } ?>

    <?php if ($p['status'] == "Dikirim") { ?>
      <!-- Barang sudah sampai -> pelanggan menekan tombol ini, status di panel admin ikut berubah jadi Selesai -->
      <form method="post" class="sebaris-form">
        <input type="hidden" name="id" value="<?= $p['id'] ?>">
        <button name="aksi" value="selesai">✔ Pesanan Selesai</button>
      </form>
    <?php } ?>

    <?php if ($p['status'] == "Dibatalkan" && $p['alasan_batal'] != "") { ?>
      <p class="kecil">Alasan dibatalkan: <?= h($p['alasan_batal']) ?></p>
    <?php } ?>
  </div>
<?php } ?>

<?php include "footer.php"; ?>