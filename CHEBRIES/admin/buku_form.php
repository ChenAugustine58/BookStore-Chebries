<?php
// Satu halaman untuk TAMBAH buku (tanpa ?id) dan EDIT buku (buku_form.php?id=3)
require_once "cek.php";

$id = (int) ($_GET['id'] ?? 0);
$b = ["judul" => "", "penulis" => "", "kategori" => "", "harga" => "", "stok" => "", "warna" => "#8f5d32", "deskripsi" => "", "foto" => "", "rating" => 0];
if ($id > 0) {
    $b = satu($db, "SELECT * FROM buku WHERE id = ?", "i", $id);
    if (!$b) {
        header("Location: buku.php");
        exit;
    }
}

$error = "";
if ($_SERVER['REQUEST_METHOD'] == "POST") {
    foreach (["judul", "penulis", "kategori", "warna", "deskripsi"] as $kolom) {
        $b[$kolom] = trim($_POST[$kolom]);
    }
    $b['harga'] = max(0, (int) $_POST['harga']);
    $b['stok'] = max(0, (int) $_POST['stok']);
    $b['rating'] = min(5, max(0, (float) $_POST['rating']));   // rating 0 - 5
    $fotoLama = $b['foto'];

    // Foto baru dipilih lewat "Choose File"
    $file = $_FILES['foto'] ?? null;
    if ($file && $file['error'] == 0) {
        $ekstensi = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ekstensi, ["jpg", "jpeg", "png", "webp"]) || !@getimagesize($file['tmp_name'])) {
            $error = "Foto harus berupa gambar JPG, PNG, atau WEBP.";
        } elseif ($file['size'] > 2 * 1024 * 1024) {
            $error = "Ukuran foto maksimal 2 MB.";
        } else {
            if (!is_dir("../foto")) mkdir("../foto");
            $b['foto'] = "buku" . time() . rand(10, 99) . "." . $ekstensi;
            move_uploaded_file($file['tmp_name'], "../foto/" . $b['foto']);
        }
    }

    if ($b['judul'] == "" || $b['penulis'] == "" || $b['kategori'] == "") {
        $error = $error ?: "Judul, penulis, dan kategori wajib diisi.";
    }

    if ($error == "") {
        if ($id > 0) {
            // EDIT buku (UPDATE)
            $stmt = mysqli_prepare($db, "UPDATE buku SET judul=?, penulis=?, kategori=?, harga=?, stok=?, warna=?, deskripsi=?, foto=?, rating=? WHERE id=?");
            mysqli_stmt_bind_param($stmt, "sssiisssdi", $b['judul'], $b['penulis'], $b['kategori'], $b['harga'], $b['stok'], $b['warna'], $b['deskripsi'], $b['foto'], $b['rating'], $id);
        } else {
            // TAMBAH buku (INSERT)
            $stmt = mysqli_prepare($db, "INSERT INTO buku (judul, penulis, kategori, harga, stok, warna, deskripsi, foto, rating) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "sssiisssd", $b['judul'], $b['penulis'], $b['kategori'], $b['harga'], $b['stok'], $b['warna'], $b['deskripsi'], $b['foto'], $b['rating']);
        }
        mysqli_stmt_execute($stmt);

        if ($fotoLama != "" && $fotoLama != $b['foto']) @unlink("../foto/" . $fotoLama);   // hapus foto lama
        header("Location: buku.php?pesan=" . urlencode("Buku disimpan."));
        exit;
    }
    if ($b['foto'] != $fotoLama) {      // ada error: batalkan foto yang sudah terlanjur di-upload
        @unlink("../foto/" . $b['foto']);
        $b['foto'] = $fotoLama;
    }
}

$kategori = semua($db, "SELECT nama FROM kategori ORDER BY nama");
include "header.php";
?>

<h2><?= $id > 0 ? "Edit Buku" : "Tambah Buku" ?></h2>

<?php if ($error != "") { ?><div class="error"><?= h($error) ?></div><?php } ?>

<!-- enctype="multipart/form-data" wajib ada supaya form bisa mengirim file foto -->
<form method="post" enctype="multipart/form-data" class="kartu-form form-sedang">
  <label>Judul</label>
  <input type="text" name="judul" value="<?= h($b['judul']) ?>" required>

  <label>Penulis</label>
  <input type="text" name="penulis" value="<?= h($b['penulis']) ?>" required>

  <label>Kategori <small>(tambah kategori baru di menu Kategori)</small></label>
  <select name="kategori" required>
    <option value="">-- pilih kategori --</option>
    <?php foreach ($kategori as $k) { ?>
      <option value="<?= h($k['nama']) ?>" <?= $b['kategori'] == $k['nama'] ? "selected" : "" ?>><?= h($k['nama']) ?></option>
    <?php } ?>
  </select>

  <label>Harga (Rp)</label>
  <input type="number" name="harga" min="0" value="<?= h($b['harga']) ?>" required>

  <label>Stok</label>
  <input type="number" name="stok" min="0" value="<?= h($b['stok']) ?>" required>

  <label>Rating <small>(0 sampai 5, boleh desimal, contoh 4.5)</small></label>
  <input type="number" name="rating" min="0" max="5" step="0.1" value="<?= h($b['rating'] ?? 0) ?>">

  <label>Deskripsi</label>
  <textarea name="deskripsi" rows="3"><?= h($b['deskripsi']) ?></textarea>

  <label>Foto buku</label>
  <?php if ($b['foto'] != "") { ?>
    <div class="frame frame-kecil"><img src="../foto/<?= h($b['foto']) ?>" alt="Foto buku"></div>
    <p class="kecil">Foto sekarang. Pilih file baru kalau ingin menggantinya.</p>
  <?php } ?>
  <input type="file" name="foto" accept="image/png, image/jpeg, image/webp">
  <p class="kecil">JPG / PNG / WEBP, maksimal 2 MB. Bingkai otomatis mengikuti ukuran foto.</p>

  <label>Warna cover <small>(dipakai kalau buku belum punya foto)</small></label>
  <input type="color" name="warna" value="<?= h($b['warna']) ?>">

  <button class="penuh">Simpan</button>
  <p class="kecil"><a href="buku.php">← Kembali ke daftar buku</a></p>
</form>

<?php include "footer.php"; ?>
