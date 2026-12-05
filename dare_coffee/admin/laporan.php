<?php
session_start();
include "../koneksi.php";
include "laporan_query.php";
if(!isset($_SESSION['admin'])) header("Location: ../login.php");

$jenis = $_GET['jenis'] ?? 'harian';
$nilai = $_GET['nilai'] ?? '';

list($mulai, $selesai, $label) = tentukan_rentang_tanggal($jenis, $nilai);

$pesanan = ambil_data_pesanan($conn, $mulai, $selesai);
$produkTerjual = ambil_produk_terjual($conn, $mulai, $selesai);

$totalOmzet = 0;
$totalPesanan = count($pesanan);
foreach ($pesanan as $p) { $totalOmzet += $p['total']; }

$queryExport = http_build_query(['jenis' => $jenis, 'nilai' => $nilai]);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Laporan Penjualan - Dare Coffee Admin</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,700;1,400&display=swap" rel="stylesheet">

  <style>
    :root {
      --bg: #fdf8f2; --bg2: #f5ede0; --brown: #3b1f0e; --espresso: #5c2d0e;
      --caramel: #c97b2a; --caramel2: #e8a44a; --cream: #fff8ee; --muted: #9c8878;
      --green: #2e7d52; --red: #c0392b; --white: #ffffff;
      --card-r: 18px; --shadow: 0 4px 24px rgba(59,31,14,.10);
    }
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'Sora', sans-serif; background: var(--bg); color: var(--brown); min-height: 100vh; display: flex; flex-direction: column; }

    header { background: var(--white); border-bottom: 1.5px solid var(--bg2); position: sticky; top: 0; z-index: 50; }
    .header-inner { max-width: 1200px; margin: auto; padding: 0 32px; height: 68px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; }
    .logo { display: flex; align-items: center; gap: 10px; text-decoration: none; }
    .logo-icon { width: 38px; height: 38px; background: var(--caramel); border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 20px; }
    .logo-text { font-family: 'Playfair Display', serif; font-size: 20px; font-weight: 700; color: var(--brown); letter-spacing: .02em; }
    .header-right { display: flex; align-items: center; gap: 8px; }
    .admin-badge { font-size: 12px; font-weight: 600; background: var(--espresso); color: var(--white); padding: 6px 14px; border-radius: 20px; letter-spacing: 0.05em; margin-right: 4px; }
    nav a { font-size: 13px; font-weight: 500; text-decoration: none; color: var(--muted); padding: 8px 14px; border-radius: 8px; transition: background .18s, color .18s; }
    nav a:hover { background: var(--bg2); color: var(--brown); }

    .page-container { flex: 1; max-width: 1100px; width: 100%; margin: 40px auto; padding: 0 20px; }
    .page-title { font-family: 'Playfair Display', serif; font-size: 28px; font-weight: 700; color: var(--brown); margin-bottom: 8px; }
    .page-subtitle { font-size: 14px; color: var(--muted); margin-bottom: 24px; }

    .box { background: var(--white); border-radius: var(--card-r); padding: 28px 32px; box-shadow: var(--shadow); border: 1px solid var(--bg2); margin-bottom: 24px; }

    /* FILTER FORM */
    .filter-form { display: flex; align-items: flex-end; gap: 14px; flex-wrap: wrap; }
    .filter-group { display: flex; flex-direction: column; gap: 6px; }
    .filter-group label { font-size: 12px; font-weight: 600; color: var(--brown); text-transform: uppercase; letter-spacing: .03em; }

    select, input[type="date"], input[type="week"], input[type="month"], input[type="number"] {
      padding: 11px 14px;
      border-radius: 10px;
      border: 1.5px solid var(--bg2);
      background: var(--bg);
      color: var(--brown);
      font-family: 'Sora', sans-serif;
      font-size: 14px;
      min-width: 160px;
    }
    select:focus, input:focus { outline: none; border-color: var(--caramel); background: var(--white); }

    .btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 12px 22px; border-radius: 12px; font-family: 'Sora', sans-serif; font-size: 14px; font-weight: 600; cursor: pointer; border: none; text-decoration: none; transition: background .18s, transform .15s; }
    .btn-primary { background: var(--caramel); color: var(--white); }
    .btn-primary:hover { background: var(--espresso); }
    .btn-outline { background: var(--cream); color: var(--caramel); border: 2px solid var(--caramel); }
    .btn-outline:hover { background: var(--caramel); color: var(--white); }

    /* SUMMARY CARDS */
    .summary-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 24px; }
    .summary-card { background: var(--white); border-radius: var(--card-r); padding: 22px 24px; box-shadow: var(--shadow); border: 1px solid var(--bg2); }
    .summary-card .label { font-size: 12px; color: var(--muted); text-transform: uppercase; letter-spacing: .04em; margin-bottom: 8px; }
    .summary-card .value { font-family: 'Playfair Display', serif; font-size: 26px; font-weight: 700; color: var(--espresso); }
    .summary-card.period .value { font-size: 16px; font-family: 'Sora', sans-serif; font-weight: 600; color: var(--brown); }

    /* TABLES */
    .section-title { font-family: 'Playfair Display', serif; font-size: 20px; font-weight: 700; color: var(--brown); margin-bottom: 16px; }
    table { width: 100%; border-collapse: collapse; font-size: 14px; }
    th { background: var(--cream); color: var(--brown); font-weight: 600; padding: 14px 16px; text-align: left; border-bottom: 2px solid var(--bg2); white-space: nowrap; }
    td { padding: 14px 16px; border-bottom: 1px solid var(--bg2); }
    tr:last-child td { border-bottom: none; }
    tr:hover td { background: var(--bg); }
    .table-wrap { overflow-x: auto; }

    .status-pill { display: inline-block; font-size: 12px; font-weight: 600; padding: 5px 12px; border-radius: 100px; white-space: nowrap; }
    .status-Menunggu { background: #fff3e0; color: #e65100; }
    .status-Diproses { background: #e3f2fd; color: #1565c0; }
    .status-Selesai  { background: #e6f4ea; color: var(--green); }

    .rank-badge { display: inline-flex; align-items: center; justify-content: center; width: 24px; height: 24px; border-radius: 50%; background: var(--bg2); color: var(--brown); font-size: 12px; font-weight: 700; margin-right: 8px; }

    .empty-state { text-align: center; padding: 32px 20px; color: var(--muted); }

    footer { text-align: center; padding: 24px; font-size: 13px; color: var(--muted); background: var(--white); border-top: 1.5px solid var(--bg2); margin-top: auto; }

    @media (max-width: 760px) {
      .header-inner { padding: 0 16px; }
      .page-container { padding: 0 16px; }
      .box { padding: 20px; }
      .filter-form { flex-direction: column; align-items: stretch; }
      select, input { min-width: 0; }
    }
  </style>

  <script>
    function ubahInput(){
      const jenis = document.getElementById('jenis').value;
      document.getElementById('wrapHarian').style.display = jenis === 'harian' ? 'flex' : 'none';
      document.getElementById('wrapMingguan').style.display = jenis === 'mingguan' ? 'flex' : 'none';
      document.getElementById('wrapBulanan').style.display = jenis === 'bulanan' ? 'flex' : 'none';
      document.getElementById('wrapTahunan').style.display = jenis === 'tahunan' ? 'flex' : 'none';
    }
  </script>
  <link rel="stylesheet" href="../efek.css">
</head>
<body onload="ubahInput()">

<header>
  <div class="header-inner">
    <a href="../index.php" class="logo">
      <div class="logo-icon">☕</div>
      <span class="logo-text">Dare Coffee</span>
    </a>
    <div class="header-right">
      <div class="admin-badge">PANEL ADMIN</div>
      <nav>
        <a href="../index.php">🏠 Beranda</a>
        <a href="pesanan.php">📋 Pesanan</a>
      </nav>
    </div>
  </div>
</header>

<div class="page-container">
  <h2 class="page-title">📊 Laporan Penjualan</h2>
  <p class="page-subtitle">Pantau performa penjualan harian, mingguan, bulanan, hingga tahunan.</p>

  <div class="box">
    <form method="get" class="filter-form">
      <div class="filter-group">
        <label for="jenis">Jenis Laporan</label>
        <select name="jenis" id="jenis" onchange="ubahInput()">
          <option value="harian" <?= $jenis=='harian'?'selected':'' ?>>Harian</option>
          <option value="mingguan" <?= $jenis=='mingguan'?'selected':'' ?>>Mingguan</option>
          <option value="bulanan" <?= $jenis=='bulanan'?'selected':'' ?>>Bulanan</option>
          <option value="tahunan" <?= $jenis=='tahunan'?'selected':'' ?>>Tahunan</option>
        </select>
      </div>

      <div class="filter-group" id="wrapHarian" style="display:none;">
        <label for="nilai_harian">Tanggal</label>
        <input type="date" id="nilai_harian" name="nilai_harian"
               value="<?= $jenis=='harian' ? htmlspecialchars($nilai) : '' ?>"
               onchange="document.getElementById('nilai').value=this.value">
      </div>
      <div class="filter-group" id="wrapMingguan" style="display:none;">
        <label for="nilai_mingguan">Minggu</label>
        <input type="week" id="nilai_mingguan" name="nilai_mingguan"
               value="<?= $jenis=='mingguan' ? htmlspecialchars($nilai) : '' ?>"
               onchange="document.getElementById('nilai').value=this.value">
      </div>
      <div class="filter-group" id="wrapBulanan" style="display:none;">
        <label for="nilai_bulanan">Bulan</label>
        <input type="month" id="nilai_bulanan" name="nilai_bulanan"
               value="<?= $jenis=='bulanan' ? htmlspecialchars($nilai) : '' ?>"
               onchange="document.getElementById('nilai').value=this.value">
      </div>
      <div class="filter-group" id="wrapTahunan" style="display:none;">
        <label for="nilai_tahunan">Tahun</label>
        <input type="number" id="nilai_tahunan" name="nilai_tahunan" min="2020" max="2100" placeholder="2026"
               value="<?= $jenis=='tahunan' ? htmlspecialchars($nilai) : '' ?>"
               onchange="document.getElementById('nilai').value=this.value">
      </div>

      <input type="hidden" name="nilai" id="nilai" value="<?= htmlspecialchars($nilai) ?>">

      <button type="submit" class="btn btn-primary">🔍 Tampilkan</button>
      <a href="laporan_export.php?<?= $queryExport ?>" class="btn btn-outline">📥 Export ke Excel</a>
    </form>
  </div>

  <div class="summary-grid">
    <div class="summary-card period">
      <div class="label">Periode</div>
      <div class="value"><?= htmlspecialchars($label) ?></div>
    </div>
    <div class="summary-card">
      <div class="label">Total Pesanan</div>
      <div class="value"><?= $totalPesanan ?></div>
    </div>
    <div class="summary-card">
      <div class="label">Total Omzet</div>
      <div class="value">Rp <?= number_format($totalOmzet, 0, ',', '.') ?></div>
    </div>
  </div>

  <div class="box">
    <h3 class="section-title">Daftar Pesanan</h3>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>ID</th><th>Tanggal</th><th>Nama User</th><th>Total</th><th>Status</th><th>Metode Bayar</th></tr>
        </thead>
        <tbody>
        <?php if(empty($pesanan)): ?>
          <tr><td colspan="6"><div class="empty-state">☕ Tidak ada pesanan pada periode ini.</div></td></tr>
        <?php else: foreach($pesanan as $p): ?>
          <tr>
            <td>#<?= $p['id'] ?></td>
            <td><?= htmlspecialchars($p['tgl']) ?></td>
            <td><?= htmlspecialchars($p['nama']) ?></td>
            <td>Rp <?= number_format($p['total'],0,',','.') ?></td>
            <td><span class="status-pill status-<?= htmlspecialchars($p['status']) ?>"><?= htmlspecialchars($p['status']) ?></span></td>
            <td><?= htmlspecialchars($p['metode_bayar'] ?? '-') ?></td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="box">
    <h3 class="section-title">🏆 Produk Terlaris</h3>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>Produk</th><th>Qty Terjual</th><th>Total Omzet</th></tr>
        </thead>
        <tbody>
        <?php if(empty($produkTerjual)): ?>
          <tr><td colspan="3"><div class="empty-state">Belum ada data pada periode ini.</div></td></tr>
        <?php else: $rank=1; foreach($produkTerjual as $pt): ?>
          <tr>
            <td><span class="rank-badge"><?= $rank++ ?></span><?= htmlspecialchars($pt['nama_produk']) ?></td>
            <td><?= $pt['total_qty'] ?></td>
            <td>Rp <?= number_format($pt['total_omzet'],0,',','.') ?></td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<footer>
  <strong>Dare Coffee Admin Area</strong> &nbsp;·&nbsp; &copy; 2026
</footer>

  <script src="../efek.js"></script>
</body>
</html>
