<?php
require_once "koneksi.php";
wajibLogin();   // harus login agar bisa memesan

// keranjang kosong balik ke halaman keranjang
if (empty($_SESSION['keranjang'])) {
    header("Location: keranjang.php");
    exit;
}

// ===== PENGATURAN (ubah angka / tulisan di sini) =====
$rekening = "BNI - 00146796";   // rekening toko, tampil saat memilih Transfer Bank

// Ongkir = biaya layanan + biaya jarak dari pusat toko
$layanan = ["Reguler" => 15000, "Express" => 45000];
$jarak = [
    "Sampai 5 km"                   => 5000,
    "Lebih dari 5 km sampai 100 km" => 10000,   // antara 10 km dan 100 km tetap memakai tarif 10 km
    "100 km atau lebih"             => 30000,
];

$error = "";
$pembayaran = "COD (Bayar di tempat)";
$pilihLayanan = "Reguler";
$pilihJarak = "Sampai 5 km";

// Nama, alamat, dan telepon otomatis terisi dari pesanan terakhir (kalau belum pernah pesan, kosong)
$nama = $_SESSION['user_nama'];
$alamat = "";
$telepon = "";
$terakhir = satu($db, "SELECT nama, alamat, telepon FROM pesanan WHERE pengguna_id = ? ORDER BY id DESC LIMIT 1", "i", $_SESSION['user_id']);
if ($terakhir) {
    $nama = $terakhir['nama'];
    $alamat = $terakhir['alamat'];
    $telepon = $terakhir['telepon'];
}

// Isi form dari pengguna (dipakai tombol "Hitung Total" maupun "Pesan Sekarang")
if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $nama = $_POST['nama'];
    $alamat = $_POST['alamat'];
    $telepon = trim($_POST['telepon']);
    $pembayaran = $_POST['pembayaran'];
    if (isset($layanan[$_POST['layanan'] ?? ""])) $pilihLayanan = $_POST['layanan'];
    if (isset($jarak[$_POST['jarak'] ?? ""])) $pilihJarak = $_POST['jarak'];
}
$ongkir = $layanan[$pilihLayanan] + $jarak[$pilihJarak];

//data buku dikeranjang dari database & hitung total
$daftar = [];
$subtotal = 0;
foreach ($_SESSION['keranjang'] as $id => $jumlah) {
    $b = mysqli_fetch_assoc(mysqli_query($db, "SELECT * FROM buku WHERE id = " . (int) $id));
    if (!$b) continue;   // buku sudah dihapus admin
    $b['jumlah'] = $jumlah;
    $daftar[] = $b;
    $subtotal += $b['harga'] * $jumlah;
}
$total = $subtotal + $ongkir;

//tombol "Pesan Sekarang" saat diklik
if ($_SERVER['REQUEST_METHOD'] == "POST" && ($_POST['aksi'] ?? "") == "pesan") {
    $kode = "CHB" . time() . rand(10, 99);   // kode pesanan unik (waktu + angka acak)
    $bukti = "";              // nama file bukti transfer (kosong kalau COD)

    if ($telepon == "") {
        $error = "Nomor telepon wajib diisi.";
    }

    // Cek stok ( sudah berkurang karena pembeli )
    foreach ($daftar as $b) {
        if ($b['jumlah'] > $b['stok']) {
            $error = "Stok \"" . $b['judul'] . "\" tidak cukup (sisa " . $b['stok'] . "). Ubah jumlah di keranjang.";
        }
    }

    // Transfer Bank, bukti transfer WAJIB diupload
    if ($error == "" && $pembayaran == "Transfer Bank") {
        $file = $_FILES['bukti'] ?? null;
        $ekstensi = strtolower(pathinfo($file['name'] ?? "", PATHINFO_EXTENSION));

        if ($file == null || $file['error'] != 0) {
            $error = "Upload bukti transfer dulu ya.";
        } elseif (!in_array($ekstensi, ["jpg", "jpeg", "png"]) || !@getimagesize($file['tmp_name'])) {
            $error = "Bukti transfer harus berupa gambar JPG atau PNG.";
        } elseif ($file['size'] > 2 * 1024 * 1024) {
            $error = "Ukuran file maksimal 2 MB.";
        } else {
            if (!is_dir("bukti")) mkdir("bukti");
            $bukti = $kode . "." . $ekstensi;
            move_uploaded_file($file['tmp_name'], "bukti/" . $bukti);
        }
    }

    // Kalau tidak ada error: simpan ke database
    if ($error == "") {
        // 1. Simpan data pesanan (INSERT)
        $stmt = mysqli_prepare($db, "INSERT INTO pesanan (pengguna_id, kode, nama, alamat, telepon, pengiriman, pembayaran, total, bukti) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $pengiriman = $pilihLayanan . ", " . $pilihJarak;
        mysqli_stmt_bind_param($stmt, "issssssis", $_SESSION['user_id'], $kode, $nama, $alamat, $telepon, $pengiriman, $pembayaran, $total, $bukti);
        if (!mysqli_stmt_execute($stmt)) {
            $error = "Pesanan gagal disimpan: " . mysqli_stmt_error($stmt);
        } else {
            $pesananId = mysqli_insert_id($db);   // id pesanan yang baru dibuat

            // 2. Simpan setiap buku yang dibeli (INSERT) & kurangi stoknya (UPDATE)
            foreach ($daftar as $b) {
                $bukuId = (int) $b['id'];
                $jumlah = (int) $b['jumlah'];
                $harga = (int) $b['harga'];
                if (!mysqli_query($db, "INSERT INTO detail_pesanan (pesanan_id, buku_id, jumlah, harga) VALUES ($pesananId, $bukuId, $jumlah, $harga)")) {
                    $error = "Detail pesanan gagal disimpan: " . mysqli_error($db);
                    break;
                }
                mysqli_query($db, "UPDATE buku SET stok = stok - $jumlah WHERE id = $bukuId");
            }

            // 3. Kosongkan keranjang lalu ke halaman selesai
            if ($error == "") {
                $_SESSION['keranjang'] = [];
                header("Location: selesai.php?kode=$kode");
                exit;
            }
        }
    }
}

include "header.php";
?>

<div class="langkah"><span>1 Keranjang</span><span class="aktif">2 Pembayaran</span><span>3 Selesai</span></div>

<h2>Checkout</h2>

<?php if ($error != "") { ?>
  <div class="error"><?= h($error) ?></div>
<?php } ?>

<!-- enctype="multipart/form-data" wajib ada supaya form bisa mengirim file -->
<form method="post" enctype="multipart/form-data" class="checkout">

  <!-- KOLOM KIRI -->
  <div>
    <div class="kartu-form">
      <h3>Data Pengiriman</h3>
      <input type="text" name="nama" placeholder="Nama lengkap" value="<?= h($nama) ?>" required>
      <input type="text" name="alamat" placeholder="Alamat lengkap" value="<?= h($alamat) ?>" required>
      <input type="tel" name="telepon" placeholder="No. Telepon" value="<?= h($telepon) ?>" required>
    </div>

    <div class="kartu-form">
      <h3>Pengiriman</h3>
      <select name="layanan">
        <?php foreach ($layanan as $nm => $biaya) { ?>
          <option value="<?= h($nm) ?>" <?= $pilihLayanan == $nm ? "selected" : "" ?>><?= h($nm) ?> (<?= rupiah($biaya) ?>)</option>
        <?php } ?>
      </select>
      <select name="jarak">
        <?php foreach ($jarak as $nm => $biaya) { ?>
          <option value="<?= h($nm) ?>" <?= $pilihJarak == $nm ? "selected" : "" ?>>Jarak dari pusat: <?= h($nm) ?> (<?= rupiah($biaya) ?>)</option>
        <?php } ?>
      </select>
      <!-- Tanpa JavaScript, total baru dihitung ulang setelah tombol ini diklik -->
      <button name="aksi" value="hitung" formnovalidate class="abu">Hitung Total</button>
    </div>

    <div class="kartu-form">
      <h3>Metode Pembayaran</h3>

      <input type="radio" name="pembayaran" value="COD (Bayar di tempat)" id="cod" <?= $pembayaran != "Transfer Bank" ? "checked" : "" ?>>
      <label for="cod" class="pilih">COD (Bayar di tempat)</label>

      <input type="radio" name="pembayaran" value="Transfer Bank" id="tf" <?= $pembayaran == "Transfer Bank" ? "checked" : "" ?>>
      <label for="tf" class="pilih">Transfer Bank</label>

      <!-- Kotak ini hanya muncul kalau "Transfer Bank" dipilih (diatur oleh CSS) -->
      <div class="box-transfer">
        <p>Scan QR ini, lalu bayar sebesar <b><?= rupiah($total) ?></b></p>
        <img src="gambar/qris.png" alt="QR Pembayaran" class="qr">
        <p>Atau transfer ke rekening: <b><?= h($rekening) ?></b></p>
        <p>Upload bukti transfer (JPG/PNG, maks. 2 MB):</p>
        <input type="file" name="bukti" accept="image/png, image/jpeg">
      </div>
    </div>
  </div>

  <!-- KOLOM KANAN -->
  <div class="kartu-form">
    <h3>Ringkasan Pesanan</h3>

    <?php foreach ($daftar as $b) { ?>
      <div class="ringkasan-baris">
        <span><?= h($b['judul']) ?> x <?= $b['jumlah'] ?></span>
        <span><?= rupiah($b['harga'] * $b['jumlah']) ?></span>
      </div>
    <?php } ?>

    <hr>
    <div class="ringkasan-baris"><span>Subtotal</span><span><?= rupiah($subtotal) ?></span></div>
    <div class="ringkasan-baris"><span>Ongkir (<?= h($pilihLayanan) ?>)</span><span><?= rupiah($ongkir) ?></span></div>
    <div class="ringkasan-baris"><b>Total</b><b><?= rupiah($total) ?></b></div>

    <button name="aksi" value="pesan" class="penuh">Pesan Sekarang</button>
  </div>

</form>

<?php include "footer.php"; ?>
