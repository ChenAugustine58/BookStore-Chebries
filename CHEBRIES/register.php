<?php
require_once "koneksi.php";

$error = "";
$nama = "";
$email = "";
if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $nama = trim($_POST['nama']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if ($nama == "" || $email == "") {
        $error = "Nama dan email wajib diisi.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak benar.";
    } elseif (strlen($password) < 6) {
        $error = "Password minimal 6 karakter.";
    } elseif ($password != $_POST['password2']) {
        $error = "Ulangi password tidak sama.";
    } elseif (satu($db, "SELECT id FROM pengguna WHERE email = ?", "s", $email)) {
        $error = "Email ini sudah terdaftar.";
    } else {
        // Simpan akun baru (INSERT). Password diacak dulu dengan password_hash.
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($db, "INSERT INTO pengguna (nama, email, password) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sss", $nama, $email, $hash);
        mysqli_stmt_execute($stmt);

        // Langsung login
        $_SESSION['user_id'] = mysqli_insert_id($db);
        $_SESSION['user_nama'] = $nama;
        $_SESSION['keranjang'] = [];   // akun baru = keranjang kosong
        header("Location: index.php");
        exit;
    }
}

include "header.php";
?>

<div class="kartu-form form-kecil">
  <h2>Daftar Akun</h2>
  <?php if ($error != "") { ?><div class="error"><?= h($error) ?></div><?php } ?>

  <form method="post">
    <input type="text" name="nama" placeholder="Nama lengkap" value="<?= h($nama) ?>" required>
    <input type="text" name="email" placeholder="Email" value="<?= h($email) ?>" required>
    <input type="password" name="password" placeholder="Password (minimal 6 karakter)" required>
    <input type="password" name="password2" placeholder="Ulangi password" required>
    <button class="penuh">Daftar</button>
  </form>
  <p class="kecil">Sudah punya akun? <a href="login.php">Masuk</a></p>
</div>

<?php include "footer.php"; ?>
