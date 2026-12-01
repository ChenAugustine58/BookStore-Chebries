<?php
// File ini dipakai semua halaman: menyalakan session & menyambung ke database MySQL.
// Session admin dan pelanggan DIPISAH (nama cookie berbeda) supaya login admin tidak tercampur dengan akun pelanggan
session_name(strpos($_SERVER['SCRIPT_NAME'], "/admin/") !== false ? "CHEBRIES_ADMIN" : "CHEBRIES_USER");
session_start();
mysqli_report(MYSQLI_REPORT_OFF);
date_default_timezone_set("Asia/Jakarta");

//                        host         user    password  nama database
$db = mysqli_connect("localhost", "root", "", "chebries");
if (!$db) {
    die("Koneksi database gagal. Pastikan MySQL di XAMPP sudah Start dan database.sql sudah di-import.");
}

// Mengubah angka jadi format rupiah, contoh: 85000 -> Rp 85.000
function rupiah($angka) {
    return "Rp " . number_format($angka, 0, ",", ".");
}

// Mengamankan teks sebelum ditampilkan di halaman
function h($teks) {
    return htmlspecialchars($teks ?? "");
}

// Menjalankan SELECT lalu mengembalikan SEMUA barisnya (array). Tanda ? diisi aman lewat $isi.
// $tipe = huruf tipe tiap tanda ?  (s = teks, i = angka).
// Contoh: semua($db, "SELECT * FROM buku WHERE judul LIKE ?", "s", "%bumi%");
function semua($db, $sql, $tipe = "", ...$isi) {
    $stmt = mysqli_prepare($db, $sql);
    if ($stmt === false) return [];
    if ($tipe != "") mysqli_stmt_bind_param($stmt, $tipe, ...$isi);
    mysqli_stmt_execute($stmt);
    return mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
}

// Sama seperti semua(), tapi hanya mengembalikan 1 baris pertama (atau null kalau kosong)
function satu($db, $sql, $tipe = "", ...$isi) {
    return semua($db, $sql, $tipe, ...$isi)[0] ?? null;
}

// Halaman yang hanya boleh dibuka pelanggan yang sudah login
function wajibLogin() {
    global $db;
    // Kalau database pernah di-import ulang, akun lama di session sudah tidak ada -> anggap belum login
    if (isset($_SESSION['user_id']) && !satu($db, "SELECT id FROM pengguna WHERE id = ?", "i", $_SESSION['user_id'])) {
        unset($_SESSION['user_id'], $_SESSION['user_nama']);
    }
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php?kembali=" . urlencode(basename($_SERVER['SCRIPT_NAME'])));
        exit;
    }
}

// Mengembalikan stok buku saat pesanan dibatalkan / ditolak
// (jumlah di detail_pesanan ditambahkan lagi ke stok buku yang sama)
function kembalikanStok($db, $pesananId) {
    mysqli_query($db, "UPDATE buku b JOIN detail_pesanan d ON d.buku_id = b.id
                       SET b.stok = b.stok + d.jumlah
                       WHERE d.pesanan_id = " . (int) $pesananId);
}

// ID Transaksi dibuat dari tanggal, bulan, dan jam pesanan. Contoh: 09 Nov 14:30:05 -> TRX0911-143005
function idTransaksi($tanggal) {
    return "TRX" . date("dm-His", strtotime($tanggal));
}
