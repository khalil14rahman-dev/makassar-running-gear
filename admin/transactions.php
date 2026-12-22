<?php
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

$appName = defined('APP_NAME') ? APP_NAME : 'Makassar Running Gear';
$storeAddress = defined('STORE_ADDRESS') ? STORE_ADDRESS : 'Jl. Setapak Pengayoman No.4 Blk F21';

$allowedStatuses = [
    'Menunggu Pembayaran',
    'Dikemas',
    'Dikirim',
    'Selesai',
    'Dibatalkan',
];

$message = '';
$error = '';

function format_rupiah_trx(int $amount): string
{
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create_manual') {
        $customerName  = trim($_POST['customer_name'] ?? '');
        $phone         = trim($_POST['phone'] ?? '');
        $address       = trim($_POST['address'] ?? '');
        $city          = trim($_POST['city'] ?? '');
        $courier       = trim($_POST['courier'] ?? 'Ambil di Toko (Offline)');
        $paymentMethod = trim($_POST['payment_method'] ?? 'Tunai / Cash');
        $status        = trim($_POST['status'] ?? 'Selesai');
        $productId     = (int) ($_POST['product_id'] ?? 0);
        $size          = trim($_POST['size'] ?? '');
        $qty           = max(1, (int) ($_POST['qty'] ?? 1));
        $shippingCost  = max(0, (int) ($_POST['shipping_cost'] ?? 0));
        $deductStock   = isset($_POST['deduct_stock']) && $_POST['deduct_stock'] === '1';

        if (!in_array($status, $allowedStatuses, true)) {
            $status = 'Selesai';
        }
        if ($phone === '') {
            $phone = '-';
        }
        if ($address === '') {
            $address = 'Transaksi Langsung di Toko';
        }
        if ($city === '') {
            $city = 'Makassar';
        }

        if ($customerName === '' || $productId <= 0 || $size === '') {
            $error = 'Nama pembeli, produk, dan ukuran wajib diisi.';
        } else {
            $conn->begin_transaction();

            try {
                $stmtProd = $conn->prepare('SELECT id, name, price, stock, is_preorder FROM products WHERE id = ? FOR UPDATE');
                $stmtProd->bind_param('i', $productId);
                $stmtProd->execute();
                $prod = $stmtProd->get_result()->fetch_assoc();
                $stmtProd->close();

                if (!$prod) {
                    throw new RuntimeException('Produk yang dipilih tidak ditemukan.');
                }

                $currentStock = (int) $prod['stock'];
                if ($deductStock && $currentStock < $qty) {
                    throw new RuntimeException('Stok "' . $prod['name'] . '" tidak mencukupi (tersisa ' . $currentStock . ').');
                }

                $unitPrice = (int) $prod['price'];
                $subtotal  = $unitPrice * $qty;
                $total     = $subtotal + $shippingCost;
                $tempCode  = 'TMP-' . bin2hex(random_bytes(5));

                $stmtOrder = $conn->prepare('
                    INSERT INTO orders (order_code, customer_name, phone, address, city, courier, payment_method, subtotal, shipping_cost, total, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ');
                $stmtOrder->bind_param(
                    'sssssssiiis',
                    $tempCode,
                    $customerName,
                    $phone,
                    $address,
                    $city,
                    $courier,
                    $paymentMethod,
                    $subtotal,
                    $shippingCost,
                    $total,
                    $status
                );
                $stmtOrder->execute();
                $orderId = (int) $conn->insert_id;
                $stmtOrder->close();

                $orderCode = 'SR-' . (1039 + $orderId);
                $stmtCode = $conn->prepare('UPDATE orders SET order_code = ? WHERE id = ?');
                $stmtCode->bind_param('si', $orderCode, $orderId);
                $stmtCode->execute();
                $stmtCode->close();

                $stmtItem = $conn->prepare('
                    INSERT INTO order_items (order_id, product_id, size, qty, price)
                    VALUES (?, ?, ?, ?, ?)
                ');
                $stmtItem->bind_param('iisii', $orderId, $productId, $size, $qty, $unitPrice);
                $stmtItem->execute();
                $stmtItem->close();

                if ($deductStock) {
                    $stmtStock = $conn->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');
                    $stmtStock->bind_param('ii', $qty, $productId);
                    $stmtStock->execute();
                    $stmtStock->close();
                }

                $conn->commit();
                $message = 'Transaksi manual ' . $orderCode . ' berhasil dicatat' . ($deductStock ? ' dan stok produk telah dikurangi.' : '.');
            } catch (Throwable $e) {
                $conn->rollback();
                $error = $e->getMessage();
            }
        }
    } elseif ($action === 'update_status') {
        $orderId   = (int) ($_POST['order_id'] ?? 0);
        $newStatus = trim($_POST['status'] ?? '');

        if ($orderId <= 0 || !in_array($newStatus, $allowedStatuses, true)) {
            $error = 'Data pembaruan status pesanan tidak valid.';
        } else {
            $stmt = $conn->prepare('UPDATE orders SET status = ? WHERE id = ?');
            $stmt->bind_param('si', $newStatus, $orderId);
            if ($stmt->execute()) {
                $message = 'Status pesanan berhasil diperbarui menjadi "' . $newStatus . '".';
            } else {
                $error = 'Gagal memperbarui status pesanan: ' . $stmt->error;
            }
            $stmt->close();
        }
    }
}

// Ambil daftar produk untuk dropdown form transaksi manual
$productOptions = [];
$resProd = $conn->query('SELECT id, name, brand, price, stock, sizes, is_preorder FROM products ORDER BY name ASC');
if ($resProd) {
    while ($row = $resProd->fetch_assoc()) {
        $productOptions[] = $row;
    }
}

// Filter status pesanan jika dipilih
$statusFilter = trim($_GET['status'] ?? '');
if ($statusFilter !== '' && in_array($statusFilter, $allowedStatuses, true)) {
    $stmtOrders = $conn->prepare('SELECT * FROM orders WHERE status = ? ORDER BY id DESC');
    $stmtOrders->bind_param('s', $statusFilter);
    $stmtOrders->execute();
    $resOrders = $stmtOrders->get_result();
} else {
    $statusFilter = '';
    $resOrders = $conn->query('SELECT * FROM orders ORDER BY id DESC');
}

$orders = [];
if ($resOrders) {
    while ($row = $resOrders->fetch_assoc()) {
        $orders[] = $row;
    }
}
if (isset($stmtOrders)) {
    $stmtOrders->close();
}

// Ambil rincian item untuk seluruh pesanan
$itemsByOrder = [];
$resItems = $conn->query('
    SELECT oi.order_id, oi.size, oi.qty, oi.price, p.name AS product_name, p.is_preorder
    FROM order_items oi
    LEFT JOIN products p ON p.id = oi.product_id
    ORDER BY oi.id ASC
');
if ($resItems) {
    while ($itemRow = $resItems->fetch_assoc()) {
        $oid = (int) $itemRow['order_id'];
        if (!isset($itemsByOrder[$oid])) {
            $itemsByOrder[$oid] = [];
        }
        $itemsByOrder[$oid][] = $itemRow;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Pesanan &amp; Transaksi - <?= htmlspecialchars($appName, ENT_QUOTES, 'UTF-8') ?></title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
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
        <h2>Pesanan &amp; Transaksi Manual</h2>
        <p class="mu">Catat transaksi langsung (toko fisik / chat manual) dan kelola status seluruh pesanan masuk.</p>

        <?php if ($message !== ''): ?>
          <p role="status" style="font-weight:600;margin:12px 0"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
          <p role="alert" style="color:#b91c1c;font-weight:600;margin:12px 0"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <div class="box" style="margin-bottom:24px">
          <b>Catat Transaksi Manual</b>
          <form method="post" action="transactions.php" class="f" style="margin-top:12px">
            <input type="hidden" name="action" value="create_manual">

            <input type="text" name="customer_name" placeholder="Nama pembeli (contoh: Andi Pratama)" required>

            <input type="text" name="phone" placeholder="Nomor WhatsApp / Telepon (opsional)">

            <select id="manualProduct" name="product_id" required onchange="syncManualProductInfo()">
              <option value="">-- Pilih Produk --</option>
              <?php foreach ($productOptions as $po): ?>
                <?php $isPo = ((int) ($po['is_preorder'] ?? 0)) === 1; ?>
                <option
                  value="<?= (int) $po['id'] ?>"
                  data-sizes="<?= htmlspecialchars((string) $po['sizes'], ENT_QUOTES, 'UTF-8') ?>"
                  data-price="<?= (int) $po['price'] ?>"
                >
                  <?= htmlspecialchars($po['name'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($po['brand'], ENT_QUOTES, 'UTF-8') ?>) - <?= htmlspecialchars(format_rupiah_trx((int) $po['price']), ENT_QUOTES, 'UTF-8') ?> | <?= $isPo ? 'Kuota PO' : 'Stok' ?>: <?= (int) $po['stock'] ?>
                </option>
              <?php endforeach; ?>
            </select>

            <input id="manualSize" type="text" name="size" placeholder="Ukuran (misal: 42 atau M)" required>
            <small id="sizeHint" class="mu" style="margin-top:-6px">Pilih produk untuk melihat daftar ukuran yang tersedia.</small>

            <input type="number" name="qty" placeholder="Jumlah beli" min="1" value="1" required>

            <input type="number" name="shipping_cost" placeholder="Ongkir (isi 0 jika ambil di toko)" min="0" value="0">

            <select name="courier" aria-label="Metode Pengambilan / Kurir">
              <option value="Ambil di Toko (Offline)">Ambil di Toko (Offline)</option>
              <option value="Kurir Lokal / Instan">Kurir Lokal / Instan</option>
              <option value="JNE Reguler">JNE Reguler</option>
              <option value="SiCepat">SiCepat</option>
              <option value="J&T Express">J&amp;T Express</option>
            </select>

            <input type="text" name="address" placeholder="Alamat pengiriman (kosongkan jika ambil di toko)">

            <input type="text" name="city" placeholder="Kota (default: Makassar)" value="Makassar">

            <select name="payment_method" aria-label="Metode Pembayaran">
              <option value="Tunai / Cash">Tunai / Cash</option>
              <option value="Transfer bank">Transfer bank</option>
              <option value="QRIS">QRIS</option>
              <option value="Kartu kredit">Kartu kredit</option>
              <option value="Bayar di tempat">Bayar di tempat</option>
            </select>

            <select name="status" aria-label="Status Pesanan">
              <option value="Selesai" selected>Selesai</option>
              <option value="Dikemas">Dikemas</option>
              <option value="Dikirim">Dikirim</option>
              <option value="Menunggu Pembayaran">Menunggu Pembayaran</option>
            </select>

            <label style="display:flex;align-items:center;gap:8px;font-size:14px">
              <input type="checkbox" name="deduct_stock" value="1" checked style="width:auto">
              Kurangi stok produk secara otomatis
            </label>

            <div>
              <button type="submit" class="btn">Simpan Transaksi Manual</button>
            </div>
          </form>
        </div>

        <div class="box" style="overflow-x:auto">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:10px">
            <b>Transaksi Masuk (<?= count($orders) ?>)</b>
            <form method="get" action="transactions.php" style="display:flex;gap:8px;align-items:center">
              <select name="status" onchange="this.form.submit()" aria-label="Filter Status">
                <option value="">Semua Status</option>
                <?php foreach ($allowedStatuses as $st): ?>
                  <option value="<?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?>" <?= $statusFilter === $st ? 'selected' : '' ?>>
                    <?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </form>
          </div>

          <table>
            <tr>
              <th>No. Pesanan</th>
              <th>Pelanggan &amp; Pengiriman</th>
              <th>Rincian Item</th>
              <th>Pembayaran &amp; Total</th>
              <th>Status</th>
            </tr>
            <?php if (empty($orders)): ?>
              <tr><td colspan="5" class="mu">Belum ada transaksi tercatat.</td></tr>
            <?php else: ?>
              <?php foreach ($orders as $ord): ?>
                <?php
                  $oid = (int) $ord['id'];
                  $ordItems = $itemsByOrder[$oid] ?? [];
                ?>
                <tr>
                  <td>
                    <b><?= htmlspecialchars($ord['order_code'], ENT_QUOTES, 'UTF-8') ?></b>
                  </td>
                  <td>
                    <b><?= htmlspecialchars($ord['customer_name'], ENT_QUOTES, 'UTF-8') ?></b><br>
                    <small class="mu">Telp: <?= htmlspecialchars($ord['phone'], ENT_QUOTES, 'UTF-8') ?></small><br>
                    <small class="mu"><?= htmlspecialchars($ord['address'] . ', ' . $ord['city'], ENT_QUOTES, 'UTF-8') ?></small><br>
                    <span class="tg"><?= htmlspecialchars($ord['courier'], ENT_QUOTES, 'UTF-8') ?></span>
                  </td>
                  <td>
                    <?php if (empty($ordItems)): ?>
                      <span class="mu">-</span>
                    <?php else: ?>
                      <?php foreach ($ordItems as $it): ?>
                        <div>
                          <?= htmlspecialchars($it['product_name'] ?? 'Produk', ENT_QUOTES, 'UTF-8') ?>
                          (<?= htmlspecialchars($it['size'], ENT_QUOTES, 'UTF-8') ?>)
                          <b>x<?= (int) $it['qty'] ?></b>
                          <?php if ((int) ($it['is_preorder'] ?? 0) === 1): ?>
                            <span class="tg" style="background:#000;color:#fff">PO</span>
                          <?php endif; ?>
                        </div>
                      <?php endforeach; ?>
                    <?php endif; ?>
                  </td>
                  <td>
                    <b><?= htmlspecialchars(format_rupiah_trx((int) $ord['total']), ENT_QUOTES, 'UTF-8') ?></b><br>
                    <small class="mu"><?= htmlspecialchars($ord['payment_method'], ENT_QUOTES, 'UTF-8') ?></small>
                  </td>
                  <td>
                    <form method="post" action="transactions.php" style="display:flex;gap:6px;align-items:center">
                      <input type="hidden" name="action" value="update_status">
                      <input type="hidden" name="order_id" value="<?= $oid ?>">
                      <select name="status" style="padding:6px">
                        <?php foreach ($allowedStatuses as $st): ?>
                          <option value="<?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?>" <?= ($ord['status'] === $st) ? 'selected' : '' ?>>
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

  <script>
    function syncManualProductInfo() {
      var sel = document.getElementById('manualProduct');
      var hint = document.getElementById('sizeHint');
      var sizeInput = document.getElementById('manualSize');
      var opt = sel.options[sel.selectedIndex];
      if (!opt || !opt.value) {
        hint.textContent = 'Pilih produk untuk melihat daftar ukuran yang tersedia.';
        return;
      }
      var sizes = opt.getAttribute('data-sizes') || '';
      hint.textContent = 'Ukuran tersedia untuk produk ini: ' + sizes;
      if (!sizeInput.value && sizes) {
        sizeInput.value = sizes.split(',')[0].trim();
      }
    }
  </script>
</body>
</html>