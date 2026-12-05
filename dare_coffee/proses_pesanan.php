<?php


session_start();
include "koneksi.php";
header("Content-Type: application/json");

function balas($success, $message, $extra = []) {
  echo json_encode(array_merge([
    "success" => $success,
    "message" => $message
  ], $extra));
  exit;
}

if (!isset($_SESSION['user'])) {
  balas(false, "Sesi login sudah habis, silakan login ulang.");
}

if (empty($_SESSION['cart'])) {
  balas(false, "Keranjang belanja kosong.");
}

$id_user = (int) $_SESSION['user'];
$nama    = trim($_POST['nama'] ?? '');
$email   = trim($_POST['email'] ?? '');
$alamat  = trim($_POST['alamat'] ?? '');
$ket     = trim($_POST['keterangan'] ?? '');
$metode  = ($_POST['metode'] ?? '') === 'QRIS' ? 'QRIS' : 'WhatsApp';

if ($nama === '' || $email === '' || $alamat === '') {
  balas(false, "Lengkapi nama, email, dan alamat terlebih dahulu.");
}

mysqli_begin_transaction($conn);

try {
  // 1. Ambil data produk & pastikan stok masih cukup untuk semua item
  $items = [];
  $total = 0;

  foreach ($_SESSION['cart'] as $id_produk => $qty) {
    $id_produk = (int) $id_produk;
    $qty = (int) $qty;

    $q = mysqli_query($conn, "SELECT * FROM produk WHERE id_produk='$id_produk' FOR UPDATE");
    $p = mysqli_fetch_assoc($q);

    if (!$p) {
      throw new Exception("Produk tidak ditemukan (mungkin sudah dihapus).");
    }
    if ((int)$p['stok'] < $qty) {
      throw new Exception("Stok " . $p['nama_produk'] . " tidak mencukupi (sisa " . $p['stok'] . ").");
    }

    $items[] = [
      'id_produk'   => $id_produk,
      'qty'         => $qty,
      'harga'       => (int) $p['harga'],
      'nama_produk' => $p['nama_produk'],
    ];
    $total += $qty * (int) $p['harga'];
  }

  // 2. Simpan file bukti pembayaran (opsional)
  $bukti_filename = null;
  if (!empty($_FILES['bukti']['name']) && $_FILES['bukti']['error'] === UPLOAD_ERR_OK) {
    $allowed = ['jpg', 'jpeg', 'png', 'webp'];
    $ext = strtolower(pathinfo($_FILES['bukti']['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, $allowed)) {
      throw new Exception("Format bukti pembayaran harus JPG, JPEG, PNG, atau WEBP.");
    }
    if ($_FILES['bukti']['size'] > 5 * 1024 * 1024) {
      throw new Exception("Ukuran bukti pembayaran maksimal 5MB.");
    }

    $bukti_filename = "bukti_" . $id_user . "_" . time() . "_" . mt_rand(1000, 9999) . "." . $ext;
    $tujuan = __DIR__ . "/bukti_pembayaran/" . $bukti_filename;

    if (!move_uploaded_file($_FILES['bukti']['tmp_name'], $tujuan)) {
      throw new Exception("Gagal menyimpan file bukti pembayaran.");
    }
  }

  // 3. Simpan pesanan induk
  $bukti_sql = $bukti_filename ? "'" . mysqli_real_escape_string($conn, $bukti_filename) . "'" : "NULL";
  mysqli_query($conn, "
    INSERT INTO pesanan (id_user, total, status, bukti_pembayaran, metode_bayar)
    VALUES ('$id_user', '$total', 'Menunggu', $bukti_sql, '$metode')
  ");
  $id_pesanan = mysqli_insert_id($conn);

  // 4. Simpan detail pesanan + kurangi stok tiap produk
  foreach ($items as $it) {
    mysqli_query($conn, "
      INSERT INTO pesanan_detail (id_pesanan, id_produk, qty, harga)
      VALUES ('$id_pesanan', '{$it['id_produk']}', '{$it['qty']}', '{$it['harga']}')
    ");

    mysqli_query($conn, "
      UPDATE produk SET stok = stok - {$it['qty']}
      WHERE id_produk = '{$it['id_produk']}'
    ");
  }

  mysqli_commit($conn);

  // 5. Kosongkan keranjang setelah berhasil
  unset($_SESSION['cart']);

  balas(true, "Pesanan berhasil disimpan.", [
    "id_pesanan" => $id_pesanan,
    "total"      => $total,
  ]);

} catch (Exception $e) {
  mysqli_rollback($conn);
  if (!empty($bukti_filename) && file_exists(__DIR__ . "/bukti_pembayaran/" . $bukti_filename)) {
    unlink(__DIR__ . "/bukti_pembayaran/" . $bukti_filename);
  }
  balas(false, $e->getMessage());
}
