<?php
require_once "koneksi.php";

// Hapus data login DAN isi keranjang, supaya akun berikutnya mulai dengan keranjang kosong
unset($_SESSION['user_id'], $_SESSION['user_nama'], $_SESSION['keranjang']);
header("Location: index.php");
