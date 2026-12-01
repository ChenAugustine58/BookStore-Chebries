<?php
require_once "cek.php";

if ($_SERVER['REQUEST_METHOD'] == "POST") {
    if ($_POST['aksi'] == "tambah") {
        // TAMBAH kategori (INSERT)
        $nama = trim($_POST['nama']);
        $stmt = mysqli_prepare($db, "INSERT INTO kategori (nama) VALUES (?)");
        mysqli_stmt_bind_param($stmt, "s", $nama);
        $pesan = ($nama != "" && mysqli_stmt_execute($stmt)) ? "Kategori ditambahkan." : "Kategori kosong atau sudah ada.";
    } else {
        // HAPUS kategori (DELETE), hanya kalau tidak ada buku di dalamnya
        $id = (int) $_POST['id'];
        $dipakai = satu($db, "SELECT COUNT(*) AS n FROM buku b JOIN kategori k ON k.nama = b.kategori WHERE k.id = ?", "i", $id)['n'];
        if ($dipakai > 0) {
            $pesan = "Kategori masih dipakai $dipakai buku, tidak bisa dihapus.";
        } else {
            mysqli_query($db, "DELETE FROM kategori WHERE id = $id");
            $pesan = "Kategori dihapus.";
        }
    }
    header("Location: kategori.php?pesan=" . urlencode($pesan));
    exit;
}

include "header.php";

$kata = "%" . $cari . "%";
$daftar = semua($db, "SELECT k.id, k.nama, COUNT(b.id) AS jumlah FROM kategori k
                      LEFT JOIN buku b ON b.kategori = k.nama
                      WHERE k.nama LIKE ? GROUP BY k.id ORDER BY k.nama", "s", $kata);
?>

<h2>Kategori Buku</h2>

<form method="post" class="cari">
  <input type="hidden" name="aksi" value="tambah">
  <input type="text" name="nama" placeholder="Nama kategori baru, contoh: Komik">
  <button>+ Tambah</button>
</form>

<form method="get" class="cari">
  <input type="text" name="cari" placeholder="Cari kategori" value="<?= h($cari) ?>">
  <button>Cari</button>
</form>

<table>
  <tr><th>Kategori</th><th>Jumlah buku</th><th>Aksi</th></tr>
  <?php foreach ($daftar as $k) { ?>
    <tr>
      <td><?= h($k['nama']) ?></td>
      <td><?= $k['jumlah'] ?></td>
      <td>
        <?php if ($k['jumlah'] == 0) { ?>
          <form method="post" class="sebaris">
            <input type="hidden" name="aksi" value="hapus">
            <input type="hidden" name="id" value="<?= $k['id'] ?>">
            <button class="merah">Hapus</button>
          </form>
        <?php } else { ?>
          <span class="kecil">sedang dipakai</span>
        <?php } ?>
      </td>
    </tr>
  <?php } ?>
</table>

<?php include "footer.php"; ?>
