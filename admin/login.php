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
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
  <main style="max-width: 420px; margin: 48px auto; padding: 24px;">
    <h1>Login Admin</h1>
    <p>Masuk ke panel pengelola <?= htmlspecialchars(defined('APP_NAME') ? APP_NAME : 'Makassar Running Gear', ENT_QUOTES, 'UTF-8') ?>.</p>

    <?php if ($error !== ''): ?>
      <p role="alert" style="color: #b91c1c; font-weight: 600;"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form method="post" action="login.php" style="display: grid; gap: 12px;">
      <div>
        <label for="username">Username</label><br>
        <input id="username" name="username" type="text" value="<?= htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required autofocus style="width: 100%; padding: 10px;">
      </div>
      <div>
        <label for="password">Password</label><br>
        <input id="password" name="password" type="password" required style="width: 100%; padding: 10px;">
      </div>
      <button type="submit" class="btn">Masuk</button>
    </form>
  </main>
</body>
</html>