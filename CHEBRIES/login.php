<?php
require_once "koneksi.php";

$error = "";
if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $u = satu($db, "SELECT * FROM pengguna WHERE email = ?", "s", trim($_POST['email']));

    // password_verify membandingkan password yang diketik dengan hash di database
    if ($u && password_verify($_POST['password'], $u['password'])) {
        $_SESSION['user_id'] = $u['id'];
        $_SESSION['user_nama'] = $u['nama'];
        $_SESSION['keranjang'] = [];   // keranjang selalu mulai kosong untuk akun yang baru masuk

        // Kembali ke halaman yang tadi dibuka (hanya halaman yang diizinkan di bawah ini)
        $kembali = $_GET['kembali'] ?? "";
        if (!in_array($kembali, ["checkout.php", "pesanan.php", "hubungi.php", "keranjang.php"])) {
            $kembali = "index.php";
        }
        header("Location: $kembali");
        exit;
    }
    $error = "Email atau password salah.";
}

include "header.php";
?>

<div class="kartu-form form-kecil">
  <h2>Masuk</h2>
  <?php if (isset($_GET['kembali'])) { ?><p class="kecil">Silakan masuk dulu untuk melanjutkan.</p><?php } ?>
  <?php if ($error != "") { ?><div class="error"><?= h($error) ?></div><?php } ?>

  <form method="post">
    <input type="text" name="email" placeholder="Email" required>
    <input type="password" name="password" placeholder="Password" required>
    <button class="penuh">Masuk</button>
  </form>
  <p class="kecil">Belum punya akun? <a href="register.php">Daftar di sini</a></p>
</div>

<?php include "footer.php"; ?>
