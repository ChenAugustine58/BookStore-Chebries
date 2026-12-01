<?php
require_once "../koneksi.php";

$error = "";
if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $a = satu($db, "SELECT * FROM admin WHERE username = ?", "s", trim($_POST['username']));
    if ($a && password_verify($_POST['password'], $a['password'])) {
        $_SESSION['admin'] = $a['username'];
        header("Location: index.php");
        exit;
    }
    $error = "Username atau password salah.";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login Admin - CHEBRIES</title>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;600&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../style.css">
</head>
<body>
  <header>
    <a href="../index.php" class="logo">CHEBRIES <small>admin panel</small></a>
  </header>
  <main>
    <div class="kartu-form form-kecil">
      <h2>Login Admin</h2>
      <?php if ($error != "") { ?><div class="error"><?= h($error) ?></div><?php } ?>
      <form method="post">
        <input type="text" name="username" placeholder="Username" required>
        <input type="password" name="password" placeholder="Password" required>
        <button class="penuh">Masuk</button>
      </form>
      <p class="kecil"><a href="../index.php">← Kembali ke toko</a></p>
    </div>
  </main>
  <footer>© 2026 CHEBRIES - Admin Panel</footer>
</body>
</html>
