<?php
session_start();
include "../koneksi.php";
if(!isset($_SESSION['admin'])) header("Location: ../login.php");

$id = mysqli_real_escape_string($conn, $_GET['id']);

$protokol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$rootProject = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/');
$baseUrl = $protokol . "://" . $_SERVER['HTTP_HOST'] . $rootProject;

$qHead = mysqli_query($conn, "
  SELECT pesanan.*, user.nama
  FROM pesanan
  JOIN user ON pesanan.id_user = user.id_user
  WHERE pesanan.id='$id'
");
$head = mysqli_fetch_assoc($qHead);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Detail Pesanan - Dare Coffee Admin</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,700;1,400&display=swap" rel="stylesheet">

  <style>
    :root {
      --bg: #fdf8f2; --bg2: #f5ede0; --brown: #3b1f0e; --espresso: #5c2d0e;
      --caramel: #c97b2a; --cream: #fff8ee; --muted: #9c8878;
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

    .page-container { flex: 1; max-width: 800px; width: 100%; margin: 40px auto; padding: 0 20px; }
    .page-title { font-family: 'Playfair Display', serif; font-size: 26px; font-weight: 700; color: var(--brown); margin-bottom: 20px; }

    .box { background: var(--white); border-radius: var(--card-r); padding: 32px; box-shadow: var(--shadow); border: 1px solid var(--bg2); margin-bottom: 24px; }

    .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px 24px; font-size: 14px; margin-bottom: 4px; }
    .info-grid .label { color: var(--muted); font-size: 12px; text-transform: uppercase; letter-spacing: .03em; margin-bottom: 2px; }
    .info-grid .value { font-weight: 600; }

    .status-pill { display: inline-block; font-size: 12px; font-weight: 600; padding: 5px 12px; border-radius: 100px; }
    .status-Menunggu { background: #fff3e0; color: #e65100; }
    .status-Diproses { background: #e3f2fd; color: #1565c0; }
    .status-Selesai  { background: #e6f4ea; color: var(--green); }

    .status-select {
      font-family: 'Sora', sans-serif;
      font-size: 12px;
      font-weight: 600;
      padding: 6px 10px;
      border-radius: 100px;
      border: 1.5px solid var(--bg2);
      cursor: pointer;
      background: var(--bg);
      color: var(--brown);
    }
    .status-select:focus { outline: none; border-color: var(--caramel); }
    .status-select.st-Menunggu { background: #fff3e0; color: #e65100; }
    .status-select.st-Diproses { background: #e3f2fd; color: #1565c0; }
    .status-select.st-Selesai  { background: #e6f4ea; color: var(--green); }

    .btn-wa {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      font-size: 13px;
      font-weight: 600;
      text-decoration: none;
      padding: 8px 14px;
      border-radius: 10px;
      margin-top: 10px;
      background: #e6f7ee;
      color: #1b8a4c;
      border: none;
      cursor: pointer;
      font-family: 'Sora', sans-serif;
    }
    .btn-wa:hover { background: #d1f0dd; }

    table { width: 100%; border-collapse: collapse; font-size: 14px; }
    th { background: var(--cream); color: var(--brown); font-weight: 600; padding: 14px 16px; text-align: left; border-bottom: 2px solid var(--bg2); }
    td { padding: 14px 16px; border-bottom: 1px solid var(--bg2); }
    tr:last-child td { border-bottom: none; }
    td.right { text-align: right; }

    .bukti-preview img { max-width: 240px; border-radius: 12px; border: 4px solid var(--white); box-shadow: var(--shadow); display: block; margin-top: 8px; }

    .btn-back { display: inline-block; margin-top: 4px; padding: 12px 24px; border-radius: 12px; background: var(--bg2); color: var(--brown); text-decoration: none; font-weight: 600; font-size: 14px; }
    .btn-back:hover { background: #e0cdb8; }

    footer { text-align: center; padding: 24px; font-size: 13px; color: var(--muted); background: var(--white); border-top: 1.5px solid var(--bg2); margin-top: auto; }
  </style>
  <link rel="stylesheet" href="../efek.css">
</head>
<body>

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
        <a href="laporan.php">📊 Laporan</a>
      </nav>
    </div>
  </div>
</header>

<div class="page-container">
  <h2 class="page-title">Detail Pesanan <?= $head ? '#' . (int)$head['id'] : '' ?></h2>

  <?php if($head): ?>
  <div class="box">
    <div class="info-grid">
      <div>
        <div class="label">Nama Pemesan</div>
        <div class="value"><?= htmlspecialchars($head['nama']) ?></div>
      </div>
      <div>
        <div class="label">Status</div>
        <div class="value">
          <form method="get" action="status.php">
            <input type="hidden" name="id" value="<?= (int)$head['id'] ?>">
            <input type="hidden" name="kembali" value="pesanan_detail.php">
            <select name="s" class="status-select st-<?= htmlspecialchars($head['status']) ?>" onchange="this.form.submit()">
              <option value="Menunggu" <?= $head['status']=='Menunggu'?'selected':'' ?>>Menunggu</option>
              <option value="Diproses" <?= $head['status']=='Diproses'?'selected':'' ?>>Diproses</option>
              <option value="Selesai" <?= $head['status']=='Selesai'?'selected':'' ?>>Selesai</option>
            </select>
          </form>
        </div>
      </div>
      <div>
        <div class="label">Total</div>
        <div class="value">Rp <?= number_format($head['total'],0,',','.') ?></div>
      </div>
      <div>
        <div class="label">Metode Bayar</div>
        <div class="value"><?= htmlspecialchars($head['metode_bayar'] ?? '-') ?></div>
      </div>
      <div>
        <div class="label">Tanggal</div>
        <div class="value"><?= htmlspecialchars($head['tgl']) ?></div>
      </div>
    </div>

    <?php if(!empty($head['bukti_pembayaran'])):
      $urlBukti = $baseUrl . "/bukti_pembayaran/" . rawurlencode($head['bukti_pembayaran']);
    ?>
      <div class="bukti-preview">
        <div class="label" style="margin-top:16px;">Bukti Pembayaran</div>
        <a href="../bukti_pembayaran/<?= htmlspecialchars($head['bukti_pembayaran']) ?>" target="_blank">
          <img src="../bukti_pembayaran/<?= htmlspecialchars($head['bukti_pembayaran']) ?>" alt="Bukti Pembayaran">
        </a>
        <button type="button" class="btn-wa"
          onclick="kirimBuktiWA('<?= htmlspecialchars($head['nama'], ENT_QUOTES) ?>', <?= (int)$head['id'] ?>, <?= (int)$head['total'] ?>, '<?= htmlspecialchars($head['status'], ENT_QUOTES) ?>', '<?= htmlspecialchars($urlBukti, ENT_QUOTES) ?>')">
          💬 Kirim ke WA
        </button>
      </div>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <div class="box">
    <table>
      <thead>
        <tr><th>Produk</th><th>Qty</th><th class="right">Harga</th></tr>
      </thead>
      <tbody>
      <?php
      $q=mysqli_query($conn,"
      SELECT pd.*, p.nama_produk
      FROM pesanan_detail pd
      JOIN produk p ON pd.id_produk=p.id_produk
      WHERE pd.id_pesanan='$id'
      ");

      while($d=mysqli_fetch_assoc($q)){
      ?>
        <tr>
          <td><?= htmlspecialchars($d['nama_produk']) ?></td>
          <td><?= (int)$d['qty'] ?></td>
          <td class="right">Rp <?= number_format($d['harga'],0,',','.') ?></td>
        </tr>
      <?php } ?>
      </tbody>
    </table>
  </div>

  <a href="pesanan.php" class="btn-back">⬅ Kembali ke Daftar Pesanan</a>
</div>

<footer>
  <strong>Dare Coffee Admin Area</strong> &nbsp;·&nbsp; &copy; 2026
</footer>

<script>
function kirimBuktiWA(nama, idPesanan, total, status, urlBukti) {
  const totalFormat = 'Rp ' + total.toLocaleString('id-ID');
  const pesan = `Halo ${nama},

Ini konfirmasi bukti pembayaran untuk pesanan #${idPesanan} 🧾
Total: ${totalFormat}
Status pesanan: ${status}

📎 Bukti pembayaran: ${urlBukti}

Terima kasih ya, Dare Coffee ☕`;

  window.open("https://wa.me/?text=" + encodeURIComponent(pesan), "_blank");
}
</script>

  <script src="../efek.js"></script>
</body>
</html>
