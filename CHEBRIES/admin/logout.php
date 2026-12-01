<?php
require_once "../koneksi.php";
unset($_SESSION['admin']);
header("Location: login.php");
