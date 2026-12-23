<?php
declare(strict_types=1);

require __DIR__ . '/auth.php';

if (!isset($_SESSION['login_csrf'])) {
    $_SESSION['login_csrf'] = bin2hex(random_bytes(32));
}

$error = '';
$email = '';
$loggedIn = isset($_SESSION['user_id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = (string) ($_POST['csrf_token'] ?? '');

    if (!hash_equals($_SESSION['login_csrf'], $csrfToken)) {
        http_response_code(400);
        $error = 'Your form session has expired. Reload the page and try again.';
    } elseif (($_POST['action'] ?? '') === 'logout') {
        if ($loggedIn) {
            $_SESSION = [];
            session_destroy();
            header('Location: login.php?logged_out=1');
            exit;
        }
        http_response_code(400);
        $error = 'You are not signed in.';
    } else {
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            $error = 'Enter a valid email address and password.';
        } else {
            try {
                require __DIR__ . '/db.php';

                $statement = $pdo->prepare(
                    'SELECT id, full_name, email, password_hash FROM users WHERE email = :email LIMIT 1'
                );
                $statement->execute(['email' => $email]);
                $user = $statement->fetch();

                if (!$user || !password_verify($password, $user['password_hash'])) {
                    $error = 'The email or password is incorrect.';
                } else {
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = (int) $user['id'];
                    $_SESSION['user_name'] = $user['full_name'];
                    $_SESSION['user_email'] = $user['email'];
                    header('Location: login.php');
                    exit;
                }
            } catch (PDOException $exception) {
                error_log('Sixth Side login error: ' . $exception->getMessage());
                $error = 'We could not sign you in. Check the database setup and try again.';
            }
        }
    }
}

$loggedIn = isset($_SESSION['user_id']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f5f4ed">
  <title>Sign in — Sixth Side</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="styles.css">
</head>
<body class="account-page">
  <div class="account-topbar">Your pitch. Your people. <span>●</span> Right here in Putrajaya.</div>
  <header class="account-header">
    <nav class="account-nav" aria-label="Main navigation">
      <a class="account-brand" href="index.html"><span class="account-brand-mark">6</span> sixth side</a>
      <a class="account-back-link" href="index.html">← Back to home</a>
    </nav>
  </header>
  <main class="account-main">
    <section class="account-card" aria-labelledby="login-title">
      <span class="account-eyebrow">Good to have you back</span>
      <h1 id="login-title"><?= $loggedIn ? 'You’re signed in.' : 'Welcome back.' ?></h1>

      <?php if ($error !== ''): ?>
        <p class="account-notice" role="alert"><?= escape($error) ?></p>
      <?php endif; ?>

      <?php if (isset($_GET['logged_out'])): ?>
        <p class="account-notice account-notice-success" role="status">You have been signed out.</p>
      <?php endif; ?>

      <?php if ($loggedIn): ?>
        <p class="account-intro">Signed in as <strong><?= escape((string) $_SESSION['user_name']) ?></strong> (<?= escape((string) $_SESSION['user_email']) ?>).</p>
        <a class="account-submit account-button-link" href="index.html#booking">Plan a game <span aria-hidden="true">→</span></a>
        <form method="post" action="login.php">
          <input type="hidden" name="csrf_token" value="<?= escape($_SESSION['login_csrf']) ?>">
          <input type="hidden" name="action" value="logout">
          <button class="account-secondary-button" type="submit">Sign out</button>
        </form>
      <?php else: ?>
        <p class="account-intro">Sign in to your Sixth Side account.</p>
        <form method="post" action="login.php">
          <input type="hidden" name="csrf_token" value="<?= escape($_SESSION['login_csrf']) ?>">
          <div class="account-field">
            <label for="email">Email address</label>
            <input id="email" name="email" type="email" maxlength="254" autocomplete="email" value="<?= escape($email) ?>" required>
          </div>
          <div class="account-field">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
          </div>
          <button class="account-submit" type="submit">Sign in <span aria-hidden="true">→</span></button>
        </form>
        <p class="account-login-note">New to Sixth Side? <a href="register.php">Create an account</a></p>
      <?php endif; ?>
    </section>
  </main>
  <footer class="account-footer">Good football, close to home. · Presint 4, Putrajaya</footer>
</body>
</html>
