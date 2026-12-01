<?php
require_once "koneksi.php";
require_once "pdf.php";

// Hanya pemilik pesanan yang boleh mencetak struk
wajibLogin();
$kode = $_GET['kode'] ?? "";
$p = satu($db, "SELECT * FROM pesanan WHERE kode = ? AND pengguna_id = ?", "si", $kode, $_SESSION['user_id']);
if (!$p) {
    die("Struk tidak ditemukan.");
}

// Ambil isi pesanan; JOIN menggabungkan tabel detail_pesanan dengan tabel buku untuk mendapat judul
$items = semua($db, "SELECT d.jumlah, d.harga, b.judul
                     FROM detail_pesanan d
                     JOIN buku b ON b.id = d.buku_id
                     WHERE d.pesanan_id = ?", "i", $p['id']);

// Fungsi bantu untuk merapikan tulisan (lebar struk 36 karakter)
function tengah($teks) {
    return str_pad($teks, 36, " ", STR_PAD_BOTH);
}
function kiriKanan($kiri, $kanan) {
    return $kiri . str_pad($kanan, 36 - strlen($kiri), " ", STR_PAD_LEFT);
}

// Susun isi struk baris demi baris
$garis = str_repeat("-", 36);
$baris = [];
$baris[] = tengah("CHEBRIES");
$baris[] = tengah("cozy reading corner");
$baris[] = $garis;
$baris[] = "Kode    : " . $p['kode'];
$baris[] = "Tanggal : " . date("d-m-Y H:i", strtotime($p['tanggal']));
$baris[] = "Nama    : " . $p['nama'];
$baris[] = "Bayar   : " . $p['pembayaran'];
$baris[] = "Status  : " . $p['status'];
$baris[] = $garis;

$subtotal = 0;
foreach ($items as $i) {
    $hargaItem = $i['jumlah'] * $i['harga'];
    $subtotal += $hargaItem;
    $baris[] = substr($i['judul'], 0, 36);
    $baris[] = kiriKanan("  " . $i['jumlah'] . " x " . rupiah($i['harga']), rupiah($hargaItem));
}

$baris[] = $garis;
$baris[] = kiriKanan("Subtotal", rupiah($subtotal));
$baris[] = kiriKanan("Ongkir", rupiah($p['total'] - $subtotal));
$baris[] = kiriKanan("TOTAL", rupiah($p['total']));
$baris[] = $garis;
$baris[] = tengah($p['bukti'] != "" ? "Terima kasih sudah belanja!" : "Bayar di tempat (COD)");
$baris[] = tengah("Chen Libraries Payment");

// Kirim sebagai file PDF ke browser
header("Content-Type: application/pdf");
header("Content-Disposition: inline; filename=struk-" . $p['kode'] . ".pdf");
echo buatPdf($baris);
