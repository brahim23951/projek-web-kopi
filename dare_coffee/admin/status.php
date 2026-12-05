<?php
session_start();
include "../koneksi.php";
if(!isset($_SESSION['admin'])) { header("Location: ../login.php"); exit; }

$id = (int) ($_GET['id'] ?? 0);
$s  = $_GET['s'] ?? '';

$statusValid = ['Menunggu', 'Diproses', 'Selesai'];

if ($id > 0 && in_array($s, $statusValid, true)) {
  mysqli_query($conn, "UPDATE pesanan SET status='" . mysqli_real_escape_string($conn, $s) . "' WHERE id='$id'");
}

// kembali ke halaman asal (pesanan.php atau pesanan_detail.php), fallback ke pesanan.php
$kembali = $_GET['kembali'] ?? 'pesanan.php';
$halamanDiizinkan = ['pesanan.php', 'pesanan_detail.php'];
if (!in_array($kembali, $halamanDiizinkan, true)) $kembali = 'pesanan.php';

$extra = ($kembali === 'pesanan_detail.php') ? "?id=$id" : "";
header("Location: $kembali$extra");
exit;
