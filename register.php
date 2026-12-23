<?php
declare(strict_types=1);

require __DIR__ . '/auth.php';

if (!isset($_SESSION['registration_csrf'])) {
    $_SESSION['registration_csrf'] = bin2hex(random_bytes(32));
}

$fullName = '';
$email = '';
$phone = '';
$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim((string) ($_POST['full_name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $passwordConfirmation = (string) ($_POST['password_confirmation'] ?? '');
    $csrfToken = (string) ($_POST['csrf_token'] ?? '');

    if (!hash_equals($_SESSION['registration_csrf'], $csrfToken)) {
        $error = 'Your form session has expired. Please reload the page and try again.';
    } elseif ($fullName === '' || strlen($fullName) > 100) {
        $error = 'Enter your name using no more than 100 characters.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
        $error = 'Enter a valid email address.';
    } elseif (!preg_match('/^[0-9+\s().-]{7,30}$/', $phone)) {
        $error = 'Enter a valid contact number.';
    } elseif (strlen($password) < 8 || strlen($password) > 72) {
        $error = 'Choose a password between 8 and 72 characters.';
    } elseif ($password !== $passwordConfirmation) {
        $error = 'The passwords do not match.';
    } else {
        try {
            require __DIR__ . '/db.php';

            $statement = $pdo->prepare(
                'INSERT INTO users (full_name, email, phone, password_hash)
                 VALUES (:full_name, :email, :phone, :password_hash)'
            );
            $statement->execute([
                'full_name' => $fullName,
                'email' => $email,
                'phone' => $phone,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            ]);

            $success = true;
            $fullName = '';
            $email = '';
            $phone = '';
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $error = 'An account with that email address already exists.';
            } else {
                error_log('Sixth Side registration error: ' . $exception->getMessage());
                $error = 'We could not save your registration. Check the database setup and try again.';
            }
        }
    }
}

?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f5f4ed">
  <title>Create an account — Sixth Side</title>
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
    <section class="account-card" aria-labelledby="register-title">
      <span class="account-eyebrow">Join the local football crowd</span>
      <h1 id="register-title">Create your account.</h1>
      <p class="account-intro">Sign up to get started with Sixth Side at Presint 4, Putrajaya.</p>

      <?php if ($error !== ''): ?>
        <p class="account-notice" role="alert"><?= escape($error) ?></p>
      <?php endif; ?>

      <?php if ($success): ?>
        <div class="account-notice account-notice-success" role="status">
          Your account has been created. <a href="login.php">Sign in</a> to continue.
        </div>
      <?php else: ?>
        <form method="post" action="register.php">
          <input type="hidden" name="csrf_token" value="<?= escape($_SESSION['registration_csrf']) ?>">
          <div class="account-field">
            <label for="full-name">Full name</label>
            <input id="full-name" name="full_name" type="text" maxlength="100" autocomplete="name" value="<?= escape($fullName) ?>" required>
          </div>
          <div class="account-field">
            <label for="email">Email address</label>
            <input id="email" name="email" type="email" maxlength="254" autocomplete="email" value="<?= escape($email) ?>" required>
          </div>
          <div class="account-field">
            <label for="phone">Contact number</label>
            <input id="phone" name="phone" type="tel" maxlength="30" autocomplete="tel" placeholder="+60 12 345 6789" value="<?= escape($phone) ?>" required>
          </div>
          <div class="account-field">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password" required>
          </div>
          <div class="account-field">
            <label for="password-confirmation">Confirm password</label>
            <input id="password-confirmation" name="password_confirmation" type="password" minlength="8" maxlength="72" autocomplete="new-password" required>
          </div>
          <button class="account-submit" type="submit">Create account <span aria-hidden="true">→</span></button>
        </form>
        <p class="account-login-note">Already registered? <a href="login.php">Sign in</a></p>
      <?php endif; ?>
    </section>
  </main>
  <footer class="account-footer">Good football, close to home. · Presint 4, Putrajaya</footer>
</body>
</html>
