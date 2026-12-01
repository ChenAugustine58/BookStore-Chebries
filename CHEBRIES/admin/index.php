<?php
require_once "cek.php";
include "header.php";

// Hanya pesanan "Disetujui" yang dihitung sebagai penjualan
$jual = satu($db, "SELECT COUNT(*) AS pesanan, COALESCE(SUM(total), 0) AS uang FROM pesanan WHERE status IN ('Disetujui', 'Dikirim', 'Selesai')");
$terjual = satu($db, "SELECT COALESCE(SUM(d.jumlah), 0) AS n FROM detail_pesanan d
                      JOIN pesanan p ON p.id = d.pesanan_id WHERE p.status IN ('Disetujui', 'Dikirim', 'Selesai')")['n'];
$pelanggan = satu($db, "SELECT COUNT(*) AS n FROM pengguna")['n'];
$hampirHabis = satu($db, "SELECT COUNT(*) AS n FROM buku WHERE stok <= ?", "i", $batasStok)['n'];

// Data untuk kartu ringkasan, pesanan terbaru, dan stok menipis
$totalBuku = satu($db, "SELECT COUNT(*) AS n, COALESCE(SUM(stok), 0) AS stok FROM buku");
$totalKategori = satu($db, "SELECT COUNT(*) AS n FROM kategori")['n'];
$totalPesanan = satu($db, "SELECT COUNT(*) AS n FROM pesanan")['n'];
$pesananBaru = semua($db, "SELECT kode, nama, total, status, tanggal FROM pesanan ORDER BY id DESC LIMIT 5");
$stokTipis = semua($db, "SELECT judul, penulis, stok, warna, foto FROM buku WHERE stok <= ? ORDER BY stok, judul LIMIT 5", "i", $batasStok);

// 5 buku terlaris & penjualan per kategori
$terlaris = semua($db, "SELECT b.judul, SUM(d.jumlah) AS terjual FROM detail_pesanan d
                        JOIN pesanan p ON p.id = d.pesanan_id JOIN buku b ON b.id = d.buku_id
                        WHERE p.status IN ('Disetujui', 'Dikirim', 'Selesai') GROUP BY b.id ORDER BY terjual DESC LIMIT 5");
$perKategori = semua($db, "SELECT b.kategori AS judul, SUM(d.jumlah) AS terjual FROM detail_pesanan d
                           JOIN pesanan p ON p.id = d.pesanan_id JOIN buku b ON b.id = d.buku_id
                           WHERE p.status IN ('Disetujui', 'Dikirim', 'Selesai') GROUP BY b.kategori ORDER BY terjual DESC");
?>

<h2 style="margin-top:0">Dashboard</h2>
<p class="kecil">Halo, <?= h($_SESSION['admin']) ?>! Kelola pesanan, buku, dan laporan toko CHEBRIES dari sini.</p>

<div class="kartu-ringkas">
  <div><span class="bulat">📚</span><span><b><?= $totalBuku['n'] ?></b>Total Buku (stok <?= $totalBuku['stok'] ?>)</span></div>
  <div><span class="bulat">🗂️</span><span><b><?= $totalKategori ?></b>Kategori</span></div>
  <div><span class="bulat">👤</span><span><b><?= $pelanggan ?></b>Pelanggan Terdaftar</span></div>
  <div><span class="bulat">🧾</span><span><b><?= $totalPesanan ?></b>Total Pesanan</span></div>
</div>

<div class="dash-grid">
  <!-- Kiri: pesanan terbaru -->
  <div class="panel">
    <div class="panel-judul">
      <h3>Pesanan Terbaru</h3>
      <a href="pesanan.php" class="tombol abu" style="margin-left:0">Lihat Semua</a>
    </div>
    <?php if (empty($pesananBaru)) { ?><p class="kecil">Belum ada pesanan.</p><?php } else { ?>
    <table>
      <tr><th>Kode</th><th>Pelanggan</th><th>Tanggal</th><th>Total</th><th>Status</th></tr>
      <?php foreach ($pesananBaru as $p) { ?>
        <tr>
          <td><?= h($p['kode']) ?></td>
          <td><?= h($p['nama']) ?></td>
          <td><?= date("d M Y", strtotime($p['tanggal'])) ?></td>
          <td><?= rupiah($p['total']) ?></td>
          <td><span class="status <?= strtolower($p['status']) ?>"><?= h($p['status']) ?></span></td>
        </tr>
      <?php } ?>
    </table>
    <?php } ?>
  </div>

  <!-- Kanan: aksi cepat + stok menipis -->
  <div>
    <div class="panel aksi-cepat">
      <h3 style="margin-top:0">Aksi Cepat</h3>
      <a href="buku_form.php">+ Tambah Buku Baru<small>Tambahkan buku ke katalog</small></a>
      <a href="kategori.php">+ Tambah Kategori<small>Buat kategori buku baru</small></a>
      <a href="laporan.php">Lihat Laporan<small>Laporan penjualan &amp; export PDF</small></a>
    </div>
    <div class="panel">
      <div class="panel-judul">
        <h3>Stok Menipis</h3>
        <a href="stok.php">Lihat semua</a>
      </div>
      <?php if (empty($stokTipis)) { ?><p class="kecil">Semua stok masih aman 👍</p><?php } ?>
      <?php foreach ($stokTipis as $s) { ?>
        <div class="stok-baris">
          <?php if ($s['foto'] != "") { ?>
            <img class="mini" src="../foto/<?= h($s['foto']) ?>" alt="">
          <?php } else { ?>
            <span class="mini" style="background:<?= h($s['warna']) ?>"></span>
          <?php } ?>
          <div><b><?= h($s['judul']) ?></b><small><?= h($s['penulis']) ?></small></div>
          <span class="badge-stok">Stok: <?= $s['stok'] ?></span>
        </div>
      <?php } ?>
    </div>
  </div>
</div>

<h2>Statistik Penjualan</h2>

<div class="kotak-angka">
  <div><b><?= rupiah($jual['uang']) ?></b>Total pendapatan</div>
  <div><b><?= $jual['pesanan'] ?></b>Pesanan terjual</div>
  <div><b><?= $terjual ?></b>Buku terjual</div>
  <div><b><?= $menunggu ?></b><a href="pesanan.php?status=Menunggu">Pesanan menunggu</a></div>
  <div><b><?= $hampirHabis ?></b><a href="stok.php">Buku stok menipis</a></div>
  <div><b><?= $pelanggan ?></b>Pelanggan terdaftar</div>
</div>

<?php
// Diagram batang tanpa JavaScript: lebar batang = persen dari angka terbesar
$grafik = ["Buku Terlaris (top 5)" => $terlaris, "Penjualan per Kategori" => $perKategori];
foreach ($grafik as $judul => $data) { ?>
  <div class="kartu-form">
    <h3><?= $judul ?></h3>
    <?php if (empty($data)) { ?><p class="kecil">Belum ada penjualan yang disetujui.</p><?php } ?>
    <?php foreach ($data as $d) { ?>
      <div class="batang-baris">
        <span><?= h($d['judul']) ?></span>
        <div class="batang"><div style="width:<?= $d['terjual'] / $data[0]['terjual'] * 100 ?>%"></div></div>
        <b><?= $d['terjual'] ?></b>
      </div>
    <?php } ?>
  </div>
<?php } ?>

<?php include "footer.php"; ?>
