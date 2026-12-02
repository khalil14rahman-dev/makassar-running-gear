<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';

$productsData = [];
$res =$conn->query("
    SELECT id, name, subtitle, brand, category, gender, price, stock, sizes, popularity, description, image
    FROM products
    ORDER BY id ASC
");

if ($res) {
    while ($row = $res->fetch_assoc()) {$rawSizes = array_filter(array_map('trim', explode(',', (string) $row['sizes'])));$productsData[] = [
            'id'    => (int) $row['id'],
            'n'     => (string) $row['name'],
            'd'     => (string) $row['subtitle'],
            'b'     => (string) $row['brand'],
            't'     => (string) $row['category'],
            'g'     => (string) $row['gender'],
            'p'     => (int) $row['price'],
            'stock' => (int) $row['stock'],
            'z'     => array_values($rawSizes),
            'pop'   => (int) $row['popularity'],
            'x'     => (string) ($row['description'] ?? ''),
            'img'   => !empty($row['image']) ? (string)$row['image'] : null,
        ];
    }
}

$waNumber = defined('WA_NUMBER') ? WA_NUMBER : '6281234567890';

require_once __DIR__ . '/includes/header.php';
?>
<main id="app"></main>
<script>
  window.INITIAL_PRODUCTS = <?= json_encode($productsData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  window.STORE_WA = <?= json_encode($waNumber, JSON_UNESCAPED_UNICODE) ?>;
</script>
<?php
require_once __DIR__ . '/includes/footer.php';
?>