<?php
/*
  laporan_query.php
  ------------------
  Fungsi bantuan untuk halaman laporan (admin/laporan.php) dan
  export Excel (admin/laporan_export.php). Dipisah supaya kedua
  halaman memakai logika filter & query yang persis sama.
*/

/**
 * Menentukan rentang tanggal (awal & akhir) berdasarkan jenis
 * laporan yang dipilih admin.
 *
 * @param string $jenis  harian|mingguan|bulanan|tahunan
 * @param string $nilai  nilai dari <input> sesuai jenis (date/week/month/number tahun)
 * @return array [$mulai, $selesai, $label]
 */
function tentukan_rentang_tanggal($jenis, $nilai) {
  $hariIni = date('Y-m-d');

  switch ($jenis) {
    case 'harian':
      $tgl = $nilai ?: $hariIni;
      $mulai   = $tgl . " 00:00:00";
      $selesai = $tgl . " 23:59:59";
      $label   = "Harian - " . date('d F Y', strtotime($tgl));
      break;

    case 'mingguan':
      // input type="week" formatnya: 2026-W23
      if ($nilai && preg_match('/^(\d{4})-W(\d{2})$/', $nilai, $m)) {
        $tahun = (int) $m[1];
        $minggu = (int) $m[2];
        $awalMinggu = new DateTime();
        $awalMinggu->setISODate($tahun, $minggu, 1); // Senin
      } else {
        $awalMinggu = new DateTime();
        $awalMinggu->setISODate((int) date('o'), (int) date('W'), 1);
      }
      $akhirMinggu = (clone $awalMinggu)->modify('+6 days');
      $mulai   = $awalMinggu->format('Y-m-d') . " 00:00:00";
      $selesai = $akhirMinggu->format('Y-m-d') . " 23:59:59";
      $label   = "Mingguan - " . $awalMinggu->format('d M Y') . " s/d " . $akhirMinggu->format('d M Y');
      break;

    case 'bulanan':
      // input type="month" formatnya: 2026-06
      $bulanStr = $nilai ?: date('Y-m');
      $mulai   = $bulanStr . "-01 00:00:00";
      $selesai = date('Y-m-t 23:59:59', strtotime($bulanStr . "-01"));
      $label   = "Bulanan - " . date('F Y', strtotime($bulanStr . "-01"));
      break;

    case 'tahunan':
      $tahun = $nilai ?: date('Y');
      $mulai   = $tahun . "-01-01 00:00:00";
      $selesai = $tahun . "-12-31 23:59:59";
      $label   = "Tahunan - " . $tahun;
      break;

    default:
      $mulai   = $hariIni . " 00:00:00";
      $selesai = $hariIni . " 23:59:59";
      $label   = "Harian - " . date('d F Y');
  }

  return [$mulai, $selesai, $label];
}

/**
 * Mengambil daftar pesanan pada rentang tanggal tertentu.
 */
function ambil_data_pesanan($conn, $mulai, $selesai) {
  $mulai   = mysqli_real_escape_string($conn, $mulai);
  $selesai = mysqli_real_escape_string($conn, $selesai);

  $q = mysqli_query($conn, "
    SELECT pesanan.*, user.nama
    FROM pesanan
    JOIN user ON pesanan.id_user = user.id_user
    WHERE pesanan.tgl BETWEEN '$mulai' AND '$selesai'
    ORDER BY pesanan.tgl ASC
  ");

  $data = [];
  while ($row = mysqli_fetch_assoc($q)) {
    $data[] = $row;
  }
  return $data;
}

/**
 * Mengambil rekap produk terlaris pada rentang tanggal tertentu.
 */
function ambil_produk_terjual($conn, $mulai, $selesai) {
  $mulai   = mysqli_real_escape_string($conn, $mulai);
  $selesai = mysqli_real_escape_string($conn, $selesai);

  $q = mysqli_query($conn, "
    SELECT p.nama_produk,
           SUM(pd.qty) AS total_qty,
           SUM(pd.qty * pd.harga) AS total_omzet
    FROM pesanan_detail pd
    JOIN pesanan ps ON pd.id_pesanan = ps.id
    JOIN produk p ON pd.id_produk = p.id_produk
    WHERE ps.tgl BETWEEN '$mulai' AND '$selesai'
    GROUP BY pd.id_produk
    ORDER BY total_qty DESC
  ");

  $data = [];
  while ($row = mysqli_fetch_assoc($q)) {
    $data[] = $row;
  }
  return $data;
}
