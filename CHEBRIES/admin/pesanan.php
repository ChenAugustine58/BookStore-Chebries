<?php
require_once "cek.php";

// Tombol Setujui / Tolak / Kirim diklik
// Alur status: Menunggu -> Disetujui -> Dikirim -> Selesai (Selesai hanya bisa diklik PELANGGAN di pesanan.php)
if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $id = (int) $_POST['id'];
    $aksi = $_POST['aksi'];
    $resi = trim($_POST['resi'] ?? "");
    $pesan = "";

    // aksi => [status yang boleh diubah, status baru]
    // (tidak ada aksi "batal": pesanan yang sudah disetujui tidak bisa dibatalkan admin)
    $aturan = [
        "setuju" => ["Menunggu", "Disetujui"],
        "tolak"  => ["Menunggu", "Ditolak"],
        "kirim"  => ["Disetujui", "Dikirim"],
    ];

    if (isset($aturan[$aksi])) {
        [$dari, $ke] = $aturan[$aksi];
        if ($aksi == "kirim" && $resi == "") {
            $pesan = "Isi nomor resi dulu sebelum mengirim.";
        } else {
            $stmt = mysqli_prepare($db, "UPDATE pesanan SET status = ?, resi = IF(?, ?, resi) WHERE id = ? AND status = ?");
            $adaResi = ($aksi == "kirim") ? 1 : 0;
            mysqli_stmt_bind_param($stmt, "sisis", $ke, $adaResi, $resi, $id, $dari);
            mysqli_stmt_execute($stmt);

            // Hanya kalau ditolak: stok buku dikembalikan seperti semula
            if (mysqli_stmt_affected_rows($stmt) > 0 && $ke == "Ditolak") {
                kembalikanStok($db, $id);
            }
            $pesan = "Pesanan $ke.";
        }
    }
    header("Location: pesanan.php?pesan=" . urlencode($pesan) . "&status=" . urlencode($_POST['status']) . "&cari=" . urlencode($_POST['cari']));
    exit;
}

include "header.php";

// Filter status (tombol) + pencarian (kode pesanan, nama penerima, nama / email pelanggan)
$status = $_GET['status'] ?? "Semua";
$kata = "%" . $cari . "%";
$st = ($status == "Semua") ? "%" : $status;
$daftar = semua($db, "SELECT p.*, u.nama AS nama_akun, u.email FROM pesanan p
                      JOIN pengguna u ON u.id = p.pengguna_id
                      WHERE p.status LIKE ? AND (p.kode LIKE ? OR p.nama LIKE ? OR u.nama LIKE ? OR u.email LIKE ?)
                      ORDER BY p.id DESC", "sssss", $st, $kata, $kata, $kata, $kata);
?>

<h2>Daftar Pesanan</h2>

<?php if (!empty($_GET['pesan'])) { ?><div class="info"><?= h($_GET['pesan']) ?></div><?php } ?>

<form method="get" class="cari">
  <input type="hidden" name="status" value="<?= h($status) ?>">
  <input type="text" name="cari" placeholder="Cari kode, nama penerima, nama / email pelanggan" value="<?= h($cari) ?>">
  <button>Cari</button>
</form>

<div class="pilihan">
  <?php foreach (["Semua", "Menunggu", "Disetujui", "Dikirim", "Selesai", "Ditolak", "Dibatalkan"] as $s) { ?>
    <a href="pesanan.php?status=<?= $s ?>&amp;cari=<?= urlencode($cari) ?>" class="<?= $status == $s ? 'aktif' : '' ?>"><?= $s ?></a>
  <?php } ?>
</div>

<?php if (empty($daftar)) { ?><p>Tidak ada pesanan.</p><?php } ?>

<?php foreach ($daftar as $p) {
    $items = semua($db, "SELECT d.jumlah, d.harga, b.judul FROM detail_pesanan d
                         JOIN buku b ON b.id = d.buku_id WHERE d.pesanan_id = ?", "i", $p['id']);
?>
  <div class="kartu-form">
    <div class="ringkasan-baris">
      <b><?= h($p['kode']) ?></b>
      <span class="status <?= strtolower($p['status']) ?>"><?= h($p['status']) ?></span>
    </div>
    <p class="kecil"><?= date("d-m-Y H:i", strtotime($p['tanggal'])) ?> · Akun: <?= h($p['nama_akun']) ?> (<?= h($p['email']) ?>)</p>
    <p>Penerima: <b><?= h($p['nama']) ?></b><br>Alamat: <?= h($p['alamat']) ?><br>Telepon: <?= h($p['telepon']) ?><br>Pengiriman: <?= h($p['pengiriman']) ?><br>Pembayaran: <?= h($p['pembayaran']) ?></p>

    <?php foreach ($items as $i) { ?>
      <div class="ringkasan-baris">
        <span><?= h($i['judul']) ?> x <?= $i['jumlah'] ?></span>
        <span><?= rupiah($i['harga'] * $i['jumlah']) ?></span>
      </div>
    <?php } ?>
    <hr>
    <div class="ringkasan-baris"><b>Total (termasuk ongkir)</b><b><?= rupiah($p['total']) ?></b></div>

    <?php if ($p['bukti'] != "") { ?>
      <p class="kecil">Bukti transfer (klik untuk memperbesar):</p>
      <a href="../bukti/<?= h($p['bukti']) ?>" target="_blank"><img src="../bukti/<?= h($p['bukti']) ?>" alt="Bukti transfer" class="bukti"></a>
    <?php } ?>

    <?php if ($p['resi'] != "") { ?>
      <p>Nomor resi: <b><?= h($p['resi']) ?></b></p>
    <?php } ?>

    <?php if ($p['status'] == "Menunggu" || $p['status'] == "Disetujui") { ?>
      <form method="post" class="sebaris-form">
        <input type="hidden" name="id" value="<?= $p['id'] ?>">
        <input type="hidden" name="status" value="<?= h($status) ?>">
        <input type="hidden" name="cari" value="<?= h($cari) ?>">
        <?php if ($p['status'] == "Menunggu") { ?>
          <button name="aksi" value="setuju">✔ Setujui</button>
          <button name="aksi" value="tolak" class="merah">✘ Tidak Setujui</button>
        <?php } else { ?>
          <!-- Sudah disetujui: tidak ada tombol batal. Admin hanya mengisi resi lalu mengirim -->
          <input type="text" name="resi" placeholder="Nomor resi pengiriman">
          <button name="aksi" value="kirim">🚚 Kirim Pesanan</button>
        <?php } ?>
      </form>
    <?php } ?>

    <?php if ($p['status'] == "Dikirim") { ?>
      <p class="kecil">Menunggu pembeli menekan "Pesanan Selesai".</p>
    <?php } ?>
  </div>
<?php } ?>

<?php include "footer.php"; ?>
