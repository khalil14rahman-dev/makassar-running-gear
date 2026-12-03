<?php
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Metode request tidak diizinkan.']);
    exit;
}

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);

if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Format data pesanan tidak valid.']);
    exit;
}

$customerName  = trim((string) ($data['customer_name'] ?? ''));
$phone         = trim((string) ($data['phone'] ?? ''));
$address       = trim((string) ($data['address'] ?? ''));
$city          = trim((string) ($data['city'] ?? ''));
$courier       = trim((string) ($data['courier'] ?? 'JNE Reguler'));
$paymentMethod = trim((string) ($data['payment_method'] ?? 'Transfer bank'));
$items         = $data['items'] ?? [];

if ($customerName === '' || $phone === '' || $address === '' || $city === '') {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Lengkapi nama, telepon, alamat, dan kota.']);
    exit;
}

if (!is_array($items) || count($items) === 0) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Keranjang belanja masih kosong.']);
    exit;
}

$shippingCost = 20000;
$validatedItems = [];
$subtotal = 0;

$conn->begin_transaction();

try {
    $stmtLock = $conn->prepare('SELECT id, name, price, stock, is_preorder, po_estimate FROM products WHERE id = ? FOR UPDATE');

    foreach ($items as $item) {
        $productId = (int) ($item['id'] ?? 0);
        $size      = trim((string) ($item['size'] ?? ''));
        $qty       = (int) ($item['qty'] ?? 0);

        if ($productId <= 0 || $size === '' || $qty <= 0) {
            throw new RuntimeException('Data item keranjang tidak valid.');
        }

        $stmtLock->bind_param('i', $productId);
        $stmtLock->execute();
        $prod = $stmtLock->get_result()->fetch_assoc();

        if (!$prod) {
            throw new RuntimeException('Salah satu produk tidak ditemukan di database.');
        }

        $currentStock = (int) $prod['stock'];
        $isPo = ((int) ($prod['is_preorder'] ?? 0)) === 1;
        if ($currentStock < $qty) {
            $labelStock = $isPo ? 'Kuota Pre-Order' : 'Stok';
            throw new RuntimeException($labelStock . ' "' . $prod['name'] . '" tidak mencukupi (tersisa ' . $currentStock . ').');
        }

        $unitPrice = (int) $prod['price'];
        $subtotal += $unitPrice * $qty;

        $validatedItems[] = [
            'product_id'  => $productId,
            'name'        => (string) $prod['name'],
            'size'        => $size,
            'qty'         => $qty,
            'price'       => $unitPrice,
            'is_preorder' => $isPo,
            'po_estimate' => !empty($prod['po_estimate']) ? (string) $prod['po_estimate'] : null,
        ];
    }
    $stmtLock->close();

    $total = $subtotal + $shippingCost;
    $tempCode = 'TMP-' . bin2hex(random_bytes(5));
    $defaultStatus = 'Dikemas';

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
        $defaultStatus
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
    $stmtStock = $conn->prepare('
        UPDATE products SET stock = stock - ? WHERE id = ?
    ');

    foreach ($validatedItems as $vi) {
        $stmtItem->bind_param('iisii', $orderId, $vi['product_id'], $vi['size'], $vi['qty'], $vi['price']);
        $stmtItem->execute();

        $stmtStock->bind_param('ii', $vi['qty'], $vi['product_id']);
        $stmtStock->execute();
    }
    $stmtItem->close();
    $stmtStock->close();

    $conn->commit();

    echo json_encode([
        'success'       => true,
        'order_id'      => $orderId,
        'order_code'    => $orderCode,
        'subtotal'      => $subtotal,
        'shipping_cost' => $shippingCost,
        'total'         => $total,
        'items'         => $validatedItems,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    $conn->rollback();
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}