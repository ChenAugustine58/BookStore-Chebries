<?php
require_once "koneksi.php";
wajibLogin();

$sukses = false;
$error = "";
if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $isi = trim($_POST['pesan']);
    if ($isi == "") {
        $error = "Tulis pesannya dulu ya.";
    } else {
        // Simpan keluhan (INSERT) - admin bisa membacanya di panel admin
        $stmt = mysqli_prepare($db, "INSERT INTO keluhan (pengguna_id, pesan) VALUES (?, ?)");
        mysqli_stmt_bind_param($stmt, "is", $_SESSION['user_id'], $isi);
        if (mysqli_stmt_execute($stmt)) {
            $sukses = true;
        } else {
            $error = "Pesan gagal dikirim: " . mysqli_stmt_error($stmt);
        }
    }
}

include "header.php";
?>

<div class="kartu-form form-kecil">
  <h2>Hubungi Admin</h2>
  <p class="kecil">Ada keluhan atau pertanyaan? Tulis di sini, admin akan membacanya.</p>

  <?php if ($sukses) { ?><div class="info">Pesan terkirim. Terima kasih!</div><?php } ?>
  <?php if ($error != "") { ?><div class="error"><?= h($error) ?></div><?php } ?>

  <form method="post">
    <textarea name="pesan" rows="6" placeholder="Tulis keluhan / pertanyaan kamu..." required></textarea>
    <button class="penuh">Kirim</button>
  </form>
</div>

<?php include "footer.php"; ?>
