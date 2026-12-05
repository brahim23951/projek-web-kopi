<?php
session_start();
include "../koneksi.php";
include "laporan_query.php";
if(!isset($_SESSION['admin'])) { header("Location: ../login.php"); exit; }

$jenis = $_GET['jenis'] ?? 'harian';
$nilai = $_GET['nilai'] ?? '';

list($mulai, $selesai, $label) = tentukan_rentang_tanggal($jenis, $nilai);

$pesanan = ambil_data_pesanan($conn, $mulai, $selesai);
$produkTerjual = ambil_produk_terjual($conn, $mulai, $selesai);

$totalOmzet = 0;
foreach ($pesanan as $p) { $totalOmzet += $p['total']; }

$namaFile = "laporan_" . $jenis . "_" . date('Ymd_His') . ".xls";

// Header supaya browser mengunduhnya sebagai file Excel
header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=\"$namaFile\"");
header("Pragma: no-cache");
header("Expires: 0");

echo "\xEF\xBB\xBF"; // BOM supaya karakter (Rp, dsb) tampil benar di Excel
?>
<table border="1">
  <tr><td colspan="6"><b>Laporan Penjualan Dare Coffee</b></td></tr>
  <tr><td colspan="6"><?= htmlspecialchars($label) ?></td></tr>
  <tr><td colspan="6"></td></tr>
  <tr>
    <td><b>Total Pesanan</b></td>
    <td><?= count($pesanan) ?></td>
    <td><b>Total Omzet</b></td>
    <td><?= $totalOmzet ?></td>
    <td colspan="2"></td>
  </tr>
  <tr><td colspan="6"></td></tr>

  <tr>
    <th>ID Pesanan</th>
    <th>Tanggal</th>
    <th>Nama User</th>
    <th>Total</th>
    <th>Status</th>
    <th>Metode Bayar</th>
  </tr>
  <?php foreach ($pesanan as $p): ?>
  <tr>
    <td><?= $p['id'] ?></td>
    <td><?= htmlspecialchars($p['tgl']) ?></td>
    <td><?= htmlspecialchars($p['nama']) ?></td>
    <td><?= (int) $p['total'] ?></td>
    <td><?= htmlspecialchars($p['status']) ?></td>
    <td><?= htmlspecialchars($p['metode_bayar'] ?? '-') ?></td>
  </tr>
  <?php endforeach; ?>

  <tr><td colspan="6"></td></tr>
  <tr><td colspan="6"><b>Produk Terlaris</b></td></tr>
  <tr>
    <th>Produk</th>
    <th>Qty Terjual</th>
    <th colspan="4">Total Omzet</th>
  </tr>
  <?php foreach ($produkTerjual as $pt): ?>
  <tr>
    <td><?= htmlspecialchars($pt['nama_produk']) ?></td>
    <td><?= (int) $pt['total_qty'] ?></td>
    <td colspan="4"><?= (int) $pt['total_omzet'] ?></td>
  </tr>
  <?php endforeach; ?>
</table>
