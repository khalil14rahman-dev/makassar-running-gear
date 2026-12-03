<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';

$productsData = [];
$res = $conn->query("
    SELECT id, name, subtitle, brand, category, gender, price, stock, sizes, popularity, is_preorder, po_estimate, description, image
    FROM products
    ORDER BY id ASC
");

if ($res) {
    while ($row = $res->fetch_assoc()) {
        $rawSizes = array_filter(array_map('trim', explode(',', (string) $row['sizes'])));
        $productsData[] = [
            'id'     => (int) $row['id'],
            'n'      => (string) $row['name'],
            'd'      => (string) $row['subtitle'],
            'b'      => (string) $row['brand'],
            't'      => (string) $row['category'],
            'g'      => (string) $row['gender'],
            'p'      => (int) $row['price'],
            'stock'  => (int) $row['stock'],
            'z'      => array_values($rawSizes),
            'pop'    => (int) $row['popularity'],
            'po'     => ((int) ($row['is_preorder'] ?? 0)) === 1,
            'po_est' => !empty($row['po_estimate']) ? (string) $row['po_estimate'] : null,
            'x'      => (string) ($row['description'] ?? ''),
            'img'    => !empty($row['image']) ? (string) $row['image'] : null,
        ];
    }
}

$waNumber = defined('WA_NUMBER') ? WA_NUMBER : '6281234567890';
$storeAddress = defined('STORE_ADDRESS') ? STORE_ADDRESS : 'Jl. Setapak Pengayoman No.4 Blk F21';
$storeMapsUrl = defined('STORE_MAPS_URL') ? STORE_MAPS_URL : 'https://www.google.com/maps/search/?api=1&query=' . urlencode($storeAddress . ', Makassar');
$storeMapsEmbedUrl = defined('STORE_MAPS_EMBED_URL') ? STORE_MAPS_EMBED_URL : 'https://www.google.com/maps?q=' . urlencode($storeAddress . ', Makassar') . '&output=embed';

require_once __DIR__ . '/includes/header.php';
?>
<main id="app"></main>
<script>
  window.INITIAL_PRODUCTS = <?= json_encode($productsData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  window.STORE_WA = <?= json_encode($waNumber, JSON_UNESCAPED_UNICODE) ?>;
  window.STORE_INFO = {
    address: <?= json_encode($storeAddress, JSON_UNESCAPED_UNICODE) ?>,
    mapsUrl: <?= json_encode($storeMapsUrl, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
    mapsEmbedUrl: <?= json_encode($storeMapsEmbedUrl, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>
  };
</script>
<?php
require_once __DIR__ . '/includes/footer.php';
?>