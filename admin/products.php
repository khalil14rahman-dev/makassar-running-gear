<?php
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

$appName = defined('APP_NAME') ? APP_NAME : 'Makassar Running Gear';
$storeAddress = defined('STORE_ADDRESS') ? STORE_ADDRESS : 'Jl. Setapak Pengayoman No.4 Blk F21';

$uploadDir = __DIR__ . '/../assets/uploads/products';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0775, true);
}

$message = '';
$error = '';

function format_rupiah_prod(int $amount): string
{
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

function handle_product_upload(array $file, string $uploadDir, string &$error): ?string
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = 'Gagal mengunggah gambar produk.';
        return null;
    }
    if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
        $error = 'Ukuran gambar maksimal 2 MB.';
        return null;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowed[$mime])) {
        $error = 'Format gambar harus JPG, PNG, atau WEBP.';
        return null;
    }

    $ext = $allowed[$mime];
    $filename = 'prod_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $targetPath = $uploadDir . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        $error = 'Tidak dapat menyimpan file gambar ke folder uploads/products.';
        return null;
    }

    return $filename;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        $id = (int) ($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $subtitle = trim($_POST['subtitle'] ?? '');
        $brand = trim($_POST['brand'] ?? '');
        $category = in_array($_POST['category'] ?? '', ['s', 'k'], true) ? $_POST['category'] : 's';
        $gender = in_array($_POST['gender'] ?? '', ['u', 'm', 'f'], true) ? $_POST['gender'] : 'u';
        $price = max(0, (int) ($_POST['price'] ?? 0));
        $stock = max(0, (int) ($_POST['stock'] ?? 0));
        $sizes = trim($_POST['sizes'] ?? ($category === 's' ? '40,41,42,43,44,45' : 'S,M,L,XL'));
        $popularity = max(0, (int) ($_POST['popularity'] ?? 0));
        $isPreorder = (($_POST['is_preorder'] ?? '0') === '1') ? 1 : 0;
        $poEstimateRaw = trim($_POST['po_estimate'] ?? '');
        $poEstimate = ($isPreorder === 1) ? ($poEstimateRaw !== '' ? $poEstimateRaw : '7-14 hari kerja') : null;
        $description = trim($_POST['description'] ?? '');

        if ($name === '' || $brand === '') {
            $error = 'Nama produk dan brand wajib diisi.';
        } else {
            $uploadedImage = handle_product_upload($_FILES['image'] ?? [], $uploadDir, $error);

            if ($error === '') {
                if ($action === 'create') {
                    $stmt = $conn->prepare('
                        INSERT INTO products (name, subtitle, brand, category, gender, price, stock, sizes, popularity, is_preorder, po_estimate, description, image)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ');
                    $stmt->bind_param(
                        'sssssiisiisss',
                        $name,
                        $subtitle,
                        $brand,
                        $category,
                        $gender,
                        $price,
                        $stock,
                        $sizes,
                        $popularity,
                        $isPreorder,
                        $poEstimate,
                        $description,
                        $uploadedImage
                    );
                    if ($stmt->execute()) {
                        $message = 'Produk baru berhasil ditambahkan.';
                    } else {
                        $error = 'Gagal menambah produk: ' . $stmt->error;
                    }
                    $stmt->close();
                } else {
                    if ($id <= 0) {
                        $error = 'ID produk tidak valid.';
                    } else {
                        if ($uploadedImage !== null) {
                            $stmt = $conn->prepare('
                                UPDATE products
                                SET name = ?, subtitle = ?, brand = ?, category = ?, gender = ?, price = ?, stock = ?, sizes = ?, popularity = ?, is_preorder = ?, po_estimate = ?, description = ?, image = ?
                                WHERE id = ?
                            ');
                            $stmt->bind_param(
                                'sssssiisiisssi',
                                $name,
                                $subtitle,
                                $brand,
                                $category,
                                $gender,
                                $price,
                                $stock,
                                $sizes,
                                $popularity,
                                $isPreorder,
                                $poEstimate,
                                $description,
                                $uploadedImage,
                                $id
                            );
                        } else {
                            $stmt = $conn->prepare('
                                UPDATE products
                                SET name = ?, subtitle = ?, brand = ?, category = ?, gender = ?, price = ?, stock = ?, sizes = ?, popularity = ?, is_preorder = ?, po_estimate = ?, description = ?
                                WHERE id = ?
                            ');
                            $stmt->bind_param(
                                'sssssiisiissi',
                                $name,
                                $subtitle,
                                $brand,
                                $category,
                                $gender,
                                $price,
                                $stock,
                                $sizes,
                                $popularity,
                                $isPreorder,
                                $poEstimate,
                                $description,
                                $id
                            );
                        }

                        if ($stmt->execute()) {
                            $message = 'Data produk berhasil diperbarui.';
                        } else {
                            $error = 'Gagal memperbarui produk: ' . $stmt->error;
                        }
                        $stmt->close();
                    }
                }
            }
        }
    } elseif ($action === 'quick_stock') {
        $id = (int) ($_POST['id'] ?? 0);
        $stock = max(0, (int) ($_POST['stock'] ?? 0));
        if ($id > 0) {
            $stmt = $conn->prepare('UPDATE products SET stock = ? WHERE id = ?');
            $stmt->bind_param('ii', $stock, $id);
            if ($stmt->execute()) {
                $message = 'Stok/kuota produk diperbarui.';
            } else {
                $error = 'Gagal memperbarui stok.';
            }
            $stmt->close();
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $conn->prepare('DELETE FROM products WHERE id = ?');
            $stmt->bind_param('i', $id);
            if ($stmt->execute()) {
                $message = 'Produk berhasil dihapus.';
            } else {
                $error = 'Produk tidak bisa dihapus karena sudah tercatat pada riwayat pesanan.';
            }
            $stmt->close();
        }
    }
}

$editProduct = null;
if (isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    if ($editId > 0) {
        $stmt = $conn->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $editId);
        $stmt->execute();
        $editProduct = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
}

$lowStockFilter = (($_GET['filter'] ?? '') === 'low_stock');
$sqlList = $lowStockFilter
    ? 'SELECT * FROM products WHERE stock <= 5 ORDER BY id DESC'
    : 'SELECT * FROM products ORDER BY id DESC';
$resProducts = $conn->query($sqlList);
$products = [];
if ($resProducts) {
    while ($row = $resProducts->fetch_assoc()) {
        $products[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kelola Produk - <?= htmlspecialchars($appName, ENT_QUOTES, 'UTF-8') ?></title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
  <header>
    <a href="../index.php" class="logo"><?= htmlspecialchars(strtoupper($appName), ENT_QUOTES, 'UTF-8') ?></a>
    <nav>
      <a href="../index.php">Home</a>
      <a href="index.php">Ringkasan</a>
      <a href="products.php" class="on">Produk</a>
      <a href="transactions.php">Pesanan</a>
      <a href="logout.php">Logout</a>
    </nav>
  </header>

  <main>
    <div class="dash">
      <aside class="side">
        <div class="logo"><?= htmlspecialchars(strtoupper($appName), ENT_QUOTES, 'UTF-8') ?></div>
        <br>
        <a href="index.php">Ringkasan</a>
        <a href="products.php"><b style="color:#fff">Produk</b></a>
        <a href="transactions.php">Pesanan</a>
        <a href="products.php?filter=low_stock">Stok Menipis</a>
      </aside>

      <div>
        <h2><?= $editProduct ? 'Edit Produk #' . (int) $editProduct['id'] : 'Kelola Produk' ?></h2>
        <p class="mu">
          <?php if ($lowStockFilter): ?>
            Menampilkan produk dengan stok &le; 5 &bull; <a href="products.php" style="text-decoration:underline">Tampilkan semua</a>
          <?php else: ?>
            Tambah, ubah stok/status Pre-Order, atau hapus produk katalog Makassar Running Gear.
          <?php endif; ?>
        </p>

        <?php if ($message !== ''): ?>
          <p role="status" style="font-weight:600;margin:12px 0"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
          <p role="alert" style="color:#b91c1c;font-weight:600;margin:12px 0"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <div class="box" style="margin-bottom:24px">
          <b><?= $editProduct ? 'Form Edit Produk' : 'Form Tambah Produk Baru' ?></b>
          <form method="post" action="products.php" enctype="multipart/form-data" class="f" style="margin-top:12px">
            <input type="hidden" name="action" value="<?= $editProduct ? 'update' : 'create' ?>">
            <?php if ($editProduct): ?>
              <input type="hidden" name="id" value="<?= (int) $editProduct['id'] ?>">
            <?php endif; ?>

            <input type="text" name="name" placeholder="Nama produk (contoh: On Cloudtilt Moon)" required
              value="<?= htmlspecialchars($editProduct['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

            <input type="text" name="subtitle" placeholder="Keterangan singkat (contoh: Sepatu lari)"
              value="<?= htmlspecialchars($editProduct['subtitle'] ?? 'Sepatu lari', ENT_QUOTES, 'UTF-8') ?>">

            <input type="text" name="brand" placeholder="Brand (contoh: On Cloud, Adidas, Nike, Alo)" required
              value="<?= htmlspecialchars($editProduct['brand'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

            <select name="category" aria-label="Kategori">
              <option value="s" <?= (($editProduct['category'] ?? 's') === 's') ? 'selected' : '' ?>>Footwear (Sepatu)</option>
              <option value="k" <?= (($editProduct['category'] ?? '') === 'k') ? 'selected' : '' ?>>Apparel (Pakaian)</option>
            </select>

            <select name="gender" aria-label="Gender">
              <option value="u" <?= (($editProduct['gender'] ?? 'u') === 'u') ? 'selected' : '' ?>>Unisex</option>
              <option value="m" <?= (($editProduct['gender'] ?? '') === 'm') ? 'selected' : '' ?>>Pria</option>
              <option value="f" <?= (($editProduct['gender'] ?? '') === 'f') ? 'selected' : '' ?>>Wanita</option>
            </select>

            <select name="is_preorder" aria-label="Status Ketersediaan">
              <option value="0" <?= ((int) ($editProduct['is_preorder'] ?? 0) === 0) ? 'selected' : '' ?>>Ready Stock</option>
              <option value="1" <?= ((int) ($editProduct['is_preorder'] ?? 0) === 1) ? 'selected' : '' ?>>Pre-Order (PO)</option>
            </select>

            <input type="text" name="po_estimate" placeholder="Estimasi Pre-Order (isi jika Pre-Order, misal: 7-14 hari kerja)"
              value="<?= htmlspecialchars($editProduct['po_estimate'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

            <input type="number" name="price" placeholder="Harga (Rupiah, misal: 3700000)" min="0" required
              value="<?= htmlspecialchars((string) ($editProduct['price'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">

            <input type="number" name="stock" placeholder="Stok / Kuota PO" min="0" required
              value="<?= htmlspecialchars((string) ($editProduct['stock'] ?? '10'), ENT_QUOTES, 'UTF-8') ?>">

            <input type="text" name="sizes" placeholder="Ukuran dipisah koma (misal: 40,41,42,43,44,45 atau S,M,L,XL)" required
              value="<?= htmlspecialchars($editProduct['sizes'] ?? '40,41,42,43,44,45', ENT_QUOTES, 'UTF-8') ?>">

            <input type="number" name="popularity" placeholder="Skor popularitas (opsional)" min="0"
              value="<?= htmlspecialchars((string) ($editProduct['popularity'] ?? '50'), ENT_QUOTES, 'UTF-8') ?>">

            <input type="text" name="description" placeholder="Deskripsi produk"
              value="<?= htmlspecialchars($editProduct['description'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

            <label style="font-size:14px">
              Gambar Produk (JPG/PNG/WEBP, maks 2 MB):
              <input type="file" name="image" accept="image/jpeg,image/png,image/webp" style="margin-top:6px">
            </label>

            <div style="display:flex;gap:10px;flex-wrap:wrap">
              <button type="submit" class="btn"><?= $editProduct ? 'Simpan Perubahan' : 'Tambah Produk' ?></button>
              <?php if ($editProduct): ?>
                <a href="products.php" class="btn o">Batal Edit</a>
              <?php endif; ?>
            </div>
          </form>
        </div>

        <div class="box" style="overflow-x:auto">
          <b>Daftar Produk (<?= count($products) ?>)</b>
          <table style="margin-top:10px">
            <tr>
              <th>ID</th>
              <th>Produk</th>
              <th>Kategori &amp; Status</th>
              <th>Harga</th>
              <th>Stok Cepat</th>
              <th>Aksi</th>
            </tr>
            <?php if (empty($products)): ?>
              <tr><td colspan="6" class="mu">Belum ada produk.</td></tr>
            <?php else: ?>
              <?php foreach ($products as $p): ?>
                <?php $isPo = ((int) ($p['is_preorder'] ?? 0)) === 1; ?>
                <tr>
                  <td><?= (int) $p['id'] ?></td>
                  <td>
                    <b><?= htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8') ?></b> (<?= htmlspecialchars($p['brand'], ENT_QUOTES, 'UTF-8') ?>)<br>
                    <small class="mu"><?= htmlspecialchars($p['subtitle'], ENT_QUOTES, 'UTF-8') ?> &bull; Ukuran: <?= htmlspecialchars($p['sizes'], ENT_QUOTES, 'UTF-8') ?></small>
                  </td>
                  <td>
                    <span class="tg"><?= $p['category'] === 's' ? 'Footwear' : 'Apparel' ?></span>
                    <?php if ($isPo): ?>
                      <span class="tg" style="background:#000;color:#fff">Pre-Order</span><br>
                      <small class="mu">Est: <?= htmlspecialchars($p['po_estimate'] ?: '7-14 hari kerja', ENT_QUOTES, 'UTF-8') ?></small>
                    <?php else: ?>
                      <span class="tg">Ready Stock</span>
                    <?php endif; ?>
                  </td>
                  <td><?= htmlspecialchars(format_rupiah_prod((int) $p['price']), ENT_QUOTES, 'UTF-8') ?></td>
                  <td>
                    <form method="post" action="products.php" style="display:flex;gap:6px;align-items:center">
                      <input type="hidden" name="action" value="quick_stock">
                      <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                      <input type="number" name="stock" min="0" value="<?= (int) $p['stock'] ?>" style="width:72px;padding:6px">
                      <button type="submit" class="sz">Update</button>
                    </form>
                  </td>
                  <td style="white-space:nowrap">
                    <a href="products.php?edit=<?= (int) $p['id'] ?>" class="sz">Edit</a>
                    <form method="post" action="products.php" style="display:inline" onsubmit="return confirm('Hapus produk ini?');">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                      <button type="submit" class="sz">Hapus</button>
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