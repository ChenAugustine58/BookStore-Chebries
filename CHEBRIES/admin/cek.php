<?php
// Dipanggil di baris pertama setiap halaman admin: kalau belum login sebagai admin, kirim ke halaman login.
require_once "../koneksi.php";
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}
