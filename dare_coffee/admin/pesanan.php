<?php
session_start();
include "../koneksi.php";
if(!isset($_SESSION['admin'])) header("Location: ../login.php");

// Base URL project (untuk link bukti pembayaran yang dikirim ke WhatsApp)
$protokol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$rootProject = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/');
$baseUrl = $protokol . "://" . $_SERVER['HTTP_HOST'] . $rootProject;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Daftar Pesanan - Dare Coffee Admin</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,700;1,400&display=swap" rel="stylesheet">

  <style>
    :root {
      --bg:       #fdf8f2;
      --bg2:      #f5ede0;
      --brown:    #3b1f0e;
      --espresso: #5c2d0e;
      --caramel:  #c97b2a;
      --caramel2: #e8a44a;
      --cream:    #fff8ee;
      --muted:    #9c8878;
      --green:    #2e7d52;
      --red:      #c0392b;
      --white:    #ffffff;
      --card-r:   18px;
      --shadow:   0 4px 24px rgba(59,31,14,.10);
    }

    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    body {
      font-family: 'Sora', sans-serif;
      background: var(--bg);
      color: var(--brown);
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }

    header {
      background: var(--white);
      border-bottom: 1.5px solid var(--bg2);
      position: sticky;
      top: 0;
      z-index: 50;
    }

    .header-inner {
      max-width: 1200px;
      margin: auto;
      padding: 0 32px;
      height: 68px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 10px;
    }

    .logo { display: flex; align-items: center; gap: 10px; text-decoration: none; }

    .logo-icon {
      width: 38px; height: 38px;
      background: var(--caramel);
      border-radius: 10px;
      display: flex; align-items: center; justify-content: center;
      font-size: 20px;
    }

    .logo-text {
      font-family: 'Playfair Display', serif;
      font-size: 20px;
      font-weight: 700;
      color: var(--brown);
      letter-spacing: .02em;
    }

    .header-right { display: flex; align-items: center; gap: 8px; }

    .admin-badge {
      font-size: 12px;
      font-weight: 600;
      background: var(--espresso);
      color: var(--white);
      padding: 6px 14px;
      border-radius: 20px;
      letter-spacing: 0.05em;
      margin-right: 4px;
    }

    nav a {
      font-size: 13px;
      font-weight: 500;
      text-decoration: none;
      color: var(--muted);
      padding: 8px 14px;
      border-radius: 8px;
      transition: background .18s, color .18s;
    }
    nav a:hover { background: var(--bg2); color: var(--brown); }

    /* ────────────── MAIN ────────────── */
    .page-container {
      flex: 1;
      max-width: 1200px;
      width: 100%;
      margin: 40px auto;
      padding: 0 20px;
    }

    .page-title {
      font-family: 'Playfair Display', serif;
      font-size: 28px;
      font-weight: 700;
      color: var(--brown);
      margin-bottom: 24px;
    }

    .box {
      background: var(--white);
      border-radius: var(--card-r);
      padding: 32px;
      box-shadow: var(--shadow);
      border: 1px solid var(--bg2);
      overflow-x: auto;
    }

    table { width: 100%; border-collapse: collapse; font-size: 14px; }

    th {
      background: var(--cream);
      color: var(--brown);
      font-weight: 600;
      padding: 14px 16px;
      text-align: left;
      border-bottom: 2px solid var(--bg2);
      white-space: nowrap;
    }

    td {
      padding: 14px 16px;
      border-bottom: 1px solid var(--bg2);
      color: var(--brown);
      vertical-align: middle;
    }

    tr:last-child td { border-bottom: none; }
    tr:hover td { background: var(--bg); }

    .status-pill {
      display: inline-block;
      font-size: 12px;
      font-weight: 600;
      padding: 5px 12px;
      border-radius: 100px;
      white-space: nowrap;
    }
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
      font-size: 12px;
      font-weight: 600;
      text-decoration: none;
      padding: 6px 10px;
      border-radius: 8px;
      margin-top: 6px;
      background: #e6f7ee;
      color: #1b8a4c;
      border: none;
      cursor: pointer;
      font-family: 'Sora', sans-serif;
    }
    .btn-wa:hover { background: #d1f0dd; }

    .bukti-thumb {
      width: 56px;
      height: 56px;
      object-fit: cover;
      border-radius: 8px;
      border: 2px solid var(--bg2);
      display: block;
    }

    .muted-text { color: var(--muted); font-size: 13px; }

    .btn-mini {
      display: inline-block;
      font-size: 12px;
      font-weight: 600;
      text-decoration: none;
      padding: 6px 12px;
      border-radius: 8px;
      margin: 2px 2px 2px 0;
      transition: background .15s;
    }
    .btn-mini.detail { background: var(--bg2); color: var(--brown); }
    .btn-mini.detail:hover { background: #e0cdb8; }
    .btn-mini.acc { background: #e3f2fd; color: #1565c0; }
    .btn-mini.acc:hover { background: #cfe8fd; }
    .btn-mini.selesai { background: #e6f4ea; color: var(--green); }
    .btn-mini.selesai:hover { background: #d3ecdc; }

    .empty-state { text-align: center; padding: 40px 20px; color: var(--muted); }

    footer {
      text-align: center;
      padding: 24px;
      font-size: 13px;
      color: var(--muted);
      background: var(--white);
      border-top: 1.5px solid var(--bg2);
      margin-top: auto;
    }

    @media (max-width: 760px) {
      .header-inner { padding: 0 16px; }
      .page-container { padding: 0 16px; }
      .box { padding: 20px; }
    }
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
  <h2 class="page-title">📋 Daftar Pesanan</h2>

  <div class="box">
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Nama User</th>
          <th>Total</th>
          <th>Status</th>
          <th>Metode Bayar</th>
          <th>Bukti Pembayaran</th>
          <th>Tanggal</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
      <?php
      $q = mysqli_query($conn,"
      SELECT pesanan.*, user.nama 
      FROM pesanan 
      JOIN user ON pesanan.id_user=user.id_user
      ORDER BY pesanan.id DESC
      ");

      if (mysqli_num_rows($q) === 0):
      ?>
        <tr><td colspan="8"><div class="empty-state">☕ Belum ada pesanan masuk.</div></td></tr>
      <?php else: while($p=mysqli_fetch_assoc($q)): ?>
        <tr>
          <td>#<?= $p['id'] ?></td>
          <td><?= htmlspecialchars($p['nama']) ?></td>
          <td>Rp <?= number_format($p['total'],0,',','.') ?></td>
          <td>
            <form method="get" action="status.php">
              <input type="hidden" name="id" value="<?= $p['id'] ?>">
              <input type="hidden" name="kembali" value="pesanan.php">
              <select name="s" class="status-select st-<?= htmlspecialchars($p['status']) ?>" onchange="this.form.submit()">
                <option value="Menunggu" <?= $p['status']=='Menunggu'?'selected':'' ?>>Menunggu</option>
                <option value="Diproses" <?= $p['status']=='Diproses'?'selected':'' ?>>Diproses</option>
                <option value="Selesai" <?= $p['status']=='Selesai'?'selected':'' ?>>Selesai</option>
              </select>
            </form>
          </td>
          <td><?= htmlspecialchars($p['metode_bayar'] ?? '-') ?></td>
          <td>
            <?php if(!empty($p['bukti_pembayaran'])):
              $urlBukti = $baseUrl . "/bukti_pembayaran/" . rawurlencode($p['bukti_pembayaran']);
            ?>
              <a href="../bukti_pembayaran/<?= htmlspecialchars($p['bukti_pembayaran']) ?>" target="_blank">
                <img src="../bukti_pembayaran/<?= htmlspecialchars($p['bukti_pembayaran']) ?>" alt="Bukti Pembayaran" class="bukti-thumb">
              </a>
              <br>
              <button type="button" class="btn-wa"
                onclick="kirimBuktiWA('<?= htmlspecialchars($p['nama'], ENT_QUOTES) ?>', <?= (int)$p['id'] ?>, <?= (int)$p['total'] ?>, '<?= htmlspecialchars($p['status'], ENT_QUOTES) ?>', '<?= htmlspecialchars($urlBukti, ENT_QUOTES) ?>')">
                💬 Kirim ke WA
              </button>
            <?php else: ?>
              <span class="muted-text">—</span>
            <?php endif; ?>
          </td>
          <td class="muted-text"><?= htmlspecialchars($p['tgl']) ?></td>
          <td>
            <a href="pesanan_detail.php?id=<?= $p['id'] ?>" class="btn-mini detail">Detail</a>
          </td>
        </tr>
      <?php endwhile; endif; ?>
      </tbody>
    </table>
  </div>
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
