<?php
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

$appName = defined('APP_NAME') ? APP_NAME : 'Makassar Running Gear';
$storeAddress = defined('STORE_ADDRESS') ? STORE_ADDRESS : 'Jl. Setapak Pengayoman No.4 Blk F21';

$allowedStatuses = ['Menunggu', 'Dikemas', 'Dikirim', 'Selesai', 'Dibatalkan'];
$message = '';
$error = '';

function format_rupiah_trx(int $amount): string
{
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status') {
    $orderId = (int) ($_POST['order_id'] ?? 0);
    $newStatus = $_POST['status'] ?? '';

    if ($orderId <= 0 || !in_array($newStatus, $allowedStatuses, true)) {
        $error = 'Data status pesanan tidak valid.';
    } else {
        $stmt = $conn->prepare('UPDATE orders SET status = ? WHERE id = ?');
        $stmt->bind_param('si', $newStatus, $orderId);
        if ($stmt->execute()) {
            $message = 'Status pesanan #' . $orderId . ' diperbarui menjadi "' . $newStatus . '".';
        } else {
            $error = 'Gagal memperbarui status pesanan: ' . $stmt->error;
        }
        $stmt->close();
    }
}

$statusFilter = $_GET['status'] ?? '';
$whereSql = '';
$params = [];
$types = '';

if ($statusFilter !== '' && in_array($statusFilter, $allowedStatuses, true)) {
    $whereSql = 'WHERE o.status = ?';
    $params[] = $statusFilter;
    $types .= 's';
}

$sql = "
    SELECT
        o.id,
        o.order_code,
        o.customer_name,
        o.phone,
        o.address,
        o.city,
        o.courier,
        o.payment_method,
        o.subtotal,
        o.shipping_cost,
        o.total,
        o.status,
        o.created_at,
        COALESCE(
            GROUP_CONCAT(CONCAT(p.name, ' (', oi.size, ') x', oi.qty) SEPARATOR ', '),
            '-'
        ) AS items_summary
    FROM orders o
    LEFT JOIN order_items oi ON oi.order_id = o.id
    LEFT JOIN products p ON p.id = oi.product_id
    {$whereSql}
    GROUP BY o.id
    ORDER BY o.created_at DESC, o.id DESC
";

$orders = [];
if ($whereSql !== '') {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $orders[] = $row;
    }
    $stmt->close();
} else {
    $res = $conn->query($sql);
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $orders[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Daftar Pesanan - <?= htmlspecialchars($appName, ENT_QUOTES, 'UTF-8') ?></title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
  <header>
    <a href="../index.php" class="logo"><?= htmlspecialchars(strtoupper($appName), ENT_QUOTES, 'UTF-8') ?></a>
    <nav>
      <a href="../index.php">Home</a>
      <a href="index.php">Ringkasan</a>
      <a href="products.php">Produk</a>
      <a href="transactions.php" class="on">Pesanan</a>
      <a href="logout.php">Logout</a>
    </nav>
  </header>

  <main>
    <div class="dash">
      <aside class="side">
        <div class="logo"><?= htmlspecialchars(strtoupper($appName), ENT_QUOTES, 'UTF-8') ?></div>
        <br>
        <a href="index.php">Ringkasan</a>
        <a href="products.php">Produk</a>
        <a href="transactions.php"><b style="color:#fff">Pesanan</b></a>
        <a href="products.php?filter=low_stock">Stok Menipis</a>
      </aside>

      <div>
        <h2>Daftar Pesanan</h2>
        <p class="mu">Pantau data pembeli, rincian item, kurir, dan status pengiriman pesanan.</p>

        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px">
          <a href="transactions.php" class="sz <?= $statusFilter === '' ? 'on' : '' ?>">Semua</a>
          <?php foreach ($allowedStatuses as $st): ?>
            <a href="transactions.php?status=<?= urlencode($st) ?>" class="sz <?= $statusFilter === $st ? 'on' : '' ?>">
              <?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?>
            </a>
          <?php endforeach; ?>
        </div>

        <?php if ($message !== ''): ?>
          <p role="status" style="font-weight:600;margin:12px 0"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
          <p role="alert" style="color:#b91c1c;font-weight:600;margin:12px 0"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <div class="box" style="overflow-x:auto">
          <b>Transaksi Masuk (<?= count($orders) ?>)</b>
          <table style="margin-top:10px">
            <tr>
              <th>Kode</th>
              <th>Pembeli &amp; Tujuan</th>
              <th>Item Pesanan</th>
              <th>Kurir / Bayar</th>
              <th>Total</th>
              <th>Status</th>
            </tr>
            <?php if (empty($orders)): ?>
              <tr><td colspan="6" class="mu">Belum ada transaksi pada filter ini.</td></tr>
            <?php else: ?>
              <?php foreach ($orders as $o): ?>
                <tr>
                  <td>
                    <b><?= htmlspecialchars($o['order_code'], ENT_QUOTES, 'UTF-8') ?></b><br>
                    <small class="mu"><?= htmlspecialchars($o['created_at'], ENT_QUOTES, 'UTF-8') ?></small>
                  </td>
                  <td>
                    <b><?= htmlspecialchars($o['customer_name'], ENT_QUOTES, 'UTF-8') ?></b> (<?= htmlspecialchars($o['phone'], ENT_QUOTES, 'UTF-8') ?>)<br>
                    <small class="mu"><?= htmlspecialchars($o['address'] . ', ' . $o['city'], ENT_QUOTES, 'UTF-8') ?></small>
                  </td>
                  <td><?= htmlspecialchars($o['items_summary'], ENT_QUOTES, 'UTF-8') ?></td>
                  <td>
                    <?= htmlspecialchars($o['courier'], ENT_QUOTES, 'UTF-8') ?><br>
                    <small class="mu"><?= htmlspecialchars($o['payment_method'], ENT_QUOTES, 'UTF-8') ?></small>
                  </td>
                  <td><b><?= htmlspecialchars(format_rupiah_trx((int) $o['total']), ENT_QUOTES, 'UTF-8') ?></b></td>
                  <td>
                    <form method="post" action="transactions.php" style="display:flex;gap:6px;align-items:center">
                      <input type="hidden" name="action" value="update_status">
                      <input type="hidden" name="order_id" value="<?= (int) $o['id'] ?>">
                      <select name="status" style="padding:6px">
                        <?php foreach ($allowedStatuses as $st): ?>
                          <option value="<?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?>" <?= ($o['status'] === $st) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                      <button type="submit" class="sz">Simpan</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </table>
        </div>
      </div>
    </div>
  </main>

  <footer>
    <div class="logo"><?= htmlspecialchars($appName, ENT_QUOTES, 'UTF-8') ?></div>
    <div>&#9679; <?= htmlspecialchars($storeAddress, ENT_QUOTES, 'UTF-8') ?></div>
  </footer>
</body>
</html>