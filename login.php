<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';

auth_start();
$user = current_user();
if ($user) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = strtolower(trim((string)($_POST['username'] ?? '')));
    $password = (string)($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Please enter your username and password.';
    } else {
        try {
            $users = load_users();
            $found = find_user($users, $username);
            if ($found && password_verify($password, (string)($found['password_hash'] ?? ''))) {
                session_regenerate_id(true);
                set_session_user($found);
                header('Location: index.php');
                exit;
            }
            $error = 'Invalid credentials.';
        } catch (RuntimeException $exception) {
            http_response_code(503);
            $error = 'Sign-in is temporarily unavailable. Contact your administrator.';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login • Task Portal</title>
  <meta name="robots" content="noindex,nofollow">
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
  <div class="ambient-layer"></div>
  <main class="page auth-page">
    <header class="hero">
      <div class="brand brand-login">
        <span>Performance Calculator</span>
      </div>
      <p class="subtitle">Sign in with your assigned ID and password.</p>
    </header>

    <section class="card auth-card">
      <form method="post" class="auth-form">
        <label>
          <span>Username</span>
          <input type="text" name="username" autocomplete="username" required>
        </label>
        <label>
          <span>Password</span>
          <input type="password" name="password" autocomplete="current-password" required>
        </label>
        <button class="btn primary" type="submit">Login</button>
      </form>
      <?php if ($error !== ''): ?>
        <p class="status error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
      <?php endif; ?>
      <p class="helper">First-time setup? Ask your administrator to provision an owner account locally.</p>
    </section>
  </main>
</body>
</html>
