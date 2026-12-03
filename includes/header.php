<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
    <title><?= htmlspecialchars(APP_NAME) ?></title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@75..125,400..800&display=swap" />
    <link rel="stylesheet" href="assets/css/style.css" />
  </head>
  <body>
    <header>
      <a href="#home" class="logo" style="display:inline-flex;align-items:center;gap:10px">
        <?php if (defined('STORE_LOGO') && STORE_LOGO !== ''): ?>
          <img src="assets/uploads/<?= htmlspecialchars(STORE_LOGO, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?>" style="height:32px;width:auto;display:block">
        <?php endif; ?>
        <span><?= htmlspecialchars(strtoupper(APP_NAME), ENT_QUOTES, 'UTF-8') ?></span>
      </a>
      <nav id="nav"></nav>
    </header>