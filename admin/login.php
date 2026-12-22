<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

if (!empty($_SESSION['admin_logged_in'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = $conn->prepare('SELECT id, username, password_hash, full_name FROM admins WHERE username = ? LIMIT 1');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $result = $stmt->get_result();
        $admin = $result->fetch_assoc();
        $stmt->close();

        if ($admin && password_verify($password, $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_id'] = (int) $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            $_SESSION['admin_name'] = $admin['full_name'];

            header('Location: index.php');
            exit;
        }

        $error = 'Username atau password tidak sesuai.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login Admin - <?= htmlspecialchars(defined('APP_NAME') ? APP_NAME : 'Makassar Running Gear', ENT_QUOTES, 'UTF-8') ?></title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
  <main class="auth" style="padding:24px;min-height:100vh">
    <div class="auth-card">
      <span class="logo" style="display:inline-flex;align-items:center;gap:10px">
        <span class="logo-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2 4 14h7l-1 8 9-12h-7l1-8z"/></svg></span>
        <?= htmlspecialchars(defined('APP_NAME') ? APP_NAME : 'Makassar Running Gear', ENT_QUOTES, 'UTF-8') ?>
      </span>
      <h1>Login Admin</h1>
      <p class="mu">Masuk ke panel pengelola toko.</p>

      <?php if ($error !== ''): ?>
        <p role="alert" class="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
      <?php endif; ?>

      <form method="post" action="login.php" style="display:grid;gap:16px;margin-top:20px">
        <div>
          <label for="username">Username</label>
          <input id="username" name="username" type="text" value="<?= htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required autofocus autocomplete="username">
        </div>
        <div>
          <label for="password">Password</label>
          <input id="password" name="password" type="password" required autocomplete="current-password">
        </div>
        <button type="submit" class="btn block" style="padding:15px">Masuk</button>
      </form>
      <p style="margin:20px 0 0;font-size:13px"><a href="../index.php" class="link mu">&larr; Kembali ke toko</a></p>
    </div>
  </main>
</body>
</html>