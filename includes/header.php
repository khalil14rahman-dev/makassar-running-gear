<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
    <title><?= htmlspecialchars(APP_NAME) ?> — Sepatu &amp; Pakaian Lari</title>
    <meta name="description" content="<?= htmlspecialchars(APP_NAME) ?>: sepatu dan pakaian lari pilihan dari On, Adidas, Nike, dan Alo. Pesan mudah lewat WhatsApp." />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" />
    <link rel="stylesheet" href="assets/css/style.css" />
  </head>
  <body>
    <div class="topbar">
      <span>Produk 100% original. Pesan mudah lewat WhatsApp. <a href="#tentang" class="link">Pelajari</a></span>
      <span class="tb-right">
        <a href="#tentang">Lokasi Toko</a>
        <a href="admin/index.php">Admin</a>
      </span>
    </div>
    <header class="site" id="siteHeader">
      <a href="#home" class="logo">
        <?php if (defined('STORE_LOGO') && STORE_LOGO !== ''): ?>
          <img src="assets/uploads/<?= htmlspecialchars(STORE_LOGO, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?>" style="height:30px;width:auto;display:block">
        <?php else: ?>
          <span class="logo-mark" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2 4 14h7l-1 8 9-12h-7l1-8z"/></svg>
          </span>
        <?php endif; ?>
        <span><?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?></span>
      </a>
      <nav id="nav" aria-label="Navigasi utama"></nav>
      <div class="tools">
        <a href="#produk" id="searchBtn" aria-label="Cari produk">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
        </a>
        <a href="#keranjang" aria-label="Keranjang">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5.500 8h13l1 12h-15l1-12z"/><path d="M9 8V7a3 3 0 0 1 6 0v1"/></svg>
          <span class="cart-count" id="cartCount" data-n="0"></span>
        </a>
        <button class="burger" id="burger" aria-label="Menu" aria-expanded="false">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 8h16M4 16h16"/></svg>
        </button>
      </div>
    </header>
