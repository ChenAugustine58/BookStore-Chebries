<?php
require_once "cek.php";
require_once "../pdf.php";

// Filter: tanggal awal, tanggal akhir, dan kata kunci judul buku (semuanya boleh kosong)
$dari = $_GET['dari'] ?? "";
$sampai = $_GET['sampai'] ?? "";
$cari = $_GET['cari'] ?? "";

// Penjualan per transaksi (1 baris = 1 buku dalam 1 pesanan).
// Yang dihitung: pesanan yang sudah disetujui admin (Disetujui, Dikirim, Selesai).
$data = semua($db, "SELECT p.tanggal, b.judul, b.kategori, d.jumlah AS terjual, d.jumlah * d.harga AS pendapatan
                    FROM detail_pesanan d
                    JOIN pesanan p ON p.id = d.pesanan_id
                    JOIN buku b ON b.id = d.buku_id
                    WHERE p.status IN ('Disetujui', 'Dikirim', 'Selesai') AND DATE(p.tanggal) BETWEEN ? AND ? AND b.judul LIKE ?
                    ORDER BY p.tanggal DESC",
              "sss", $dari ?: "1970-01-01", $sampai ?: "2999-12-31", "%" . $cari . "%");

$totalTerjual = array_sum(array_column($data, 'terjual'));
$totalUang = array_sum(array_column($data, 'pendapatan'));

// Tombol "Export PDF": susun baris teks lalu kirim sebagai PDF (kertas A4)
if (isset($_GET['pdf'])) {
    $garis = str_repeat("-", 80);
    $baris = [
        "LAPORAN PENJUALAN BUKU - CHEBRIES",
        "Periode : " . ($dari ?: "awal") . " s/d " . ($sampai ?: "sekarang"),
        "Dicetak : " . date("d-m-Y H:i"),
        $garis,
        sprintf("%-4s%-26s%-15s%-11s%8s%16s", "No", "Judul", "ID Transaksi", "Kategori", "Terjual", "Pendapatan"),
        $garis,
    ];
    foreach ($data as $no => $d) {
        $baris[] = sprintf("%-4d%-26s%-15s%-11s%8d%16s", $no + 1, substr($d['judul'], 0, 24), idTransaksi($d['tanggal']), substr($d['kategori'], 0, 9), $d['terjual'], rupiah($d['pendapatan']));
    }
    $baris[] = $garis;
    $baris[] = sprintf("%-56s%8d%16s", "TOTAL", $totalTerjual, rupiah($totalUang));

    header("Content-Type: application/pdf");
    header("Content-Disposition: inline; filename=laporan-penjualan.pdf");
    echo buatPdf($baris, 595, 80, 842);
    exit;
}

include "header.php";
?>

<h2>Laporan Penjualan Buku</h2>

<form method="get" class="cari">
  Dari <input type="date" name="dari" value="<?= h($dari) ?>">
  sampai <input type="date" name="sampai" value="<?= h($sampai) ?>">
  <input type="text" name="cari" placeholder="Cari judul buku" value="<?= h($cari) ?>">
  <button>Tampilkan</button>
  <a href="laporan.php?pdf=1&amp;dari=<?= urlencode($dari) ?>&amp;sampai=<?= urlencode($sampai) ?>&amp;cari=<?= urlencode($cari) ?>" target="_blank" class="tombol">⬇ Export PDF</a>
</form>

<table>
  <tr><th>No</th><th>Judul</th><th>ID Transaksi</th><th>Kategori</th><th>Terjual</th><th>Pendapatan</th></tr>
  <?php foreach ($data as $no => $d) { ?>
    <tr>
      <td><?= $no + 1 ?></td>
      <td><?= h($d['judul']) ?></td>
      <td><?= idTransaksi($d['tanggal']) ?></td>
      <td><?= h($d['kategori']) ?></td>
      <td><?= $d['terjual'] ?></td>
      <td><?= rupiah($d['pendapatan']) ?></td>
    </tr>
  <?php } ?>
  <tr><th colspan="4">TOTAL</th><th><?= $totalTerjual ?></th><th><?= rupiah($totalUang) ?></th></tr>
</table>
<?php if (empty($data)) { ?><p class="kecil">Belum ada penjualan (pesanan yang sudah disetujui) pada filter ini.</p><?php } ?>

<?php include "footer.php"; ?>
