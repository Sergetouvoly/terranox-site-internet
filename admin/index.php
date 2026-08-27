<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$credentialsFile = ADMIN_DATA_DIR . '/credentials.json';
$attemptsFile = ADMIN_DATA_DIR . '/login_attempts.json';

if (!is_file($credentialsFile)) {
    header('Location: install.php');
    exit;
}

if (is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$ip = client_ip();
$attempt = login_attempts_get($attemptsFile, $ip);
$locked = ($attempt['locked_until'] ?? 0) > time();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$locked) {
    csrf_check();
    $creds = read_json($credentialsFile);
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    $storedUser = (string) ($creds['username'] ?? '');
    $storedHash = (string) ($creds['password_hash'] ?? '');

    $userOk = hash_equals($storedUser, $username);
    $passOk = $storedHash !== '' && password_verify($password, $storedHash);

    if ($userOk && $passOk) {
        session_regenerate_id(true);
        $_SESSION['admin_user'] = $storedUser;
        $_SESSION['admin_login_time'] = time();
        $_SESSION['admin_last_active'] = time();
        login_attempts_save($attemptsFile, $ip, ['count' => 0, 'locked_until' => 0]);
        header('Location: dashboard.php');
        exit;
    }

    $count = (int) ($attempt['count'] ?? 0) + 1;
    $lockedUntil = $count >= 5 ? time() + 300 : 0; // 5 échecs -> 5 minutes de blocage
    login_attempts_save($attemptsFile, $ip, ['count' => $count, 'locked_until' => $lockedUntil]);
    $locked = $lockedUntil > time();
    $error = 'Identifiant ou mot de passe incorrect.';
}

$pageTitle = 'Connexion';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Connexion — Administration TERRANOX</title>
<meta name="robots" content="noindex, nofollow">
<link rel="icon" type="image/png" sizes="32x32" href="../assets/img/favicon-32.png">
<link rel="icon" type="image/png" sizes="16x16" href="../assets/img/favicon-16.png">
<link rel="stylesheet" href="assets/admin.css">
</head>
<body class="adm-auth-body">
<main class="adm-auth-box">
  <div class="adm-brand adm-brand-center">TERRA<b>NOX</b><span>Administration</span></div>
  <h1>Connexion</h1>

  <?php if (isset($_GET['created'])): ?>
    <p class="adm-success">Compte créé. Vous pouvez vous connecter.</p>
  <?php endif; ?>
  <?php if (isset($_GET['expired'])): ?>
    <p class="adm-hint">Votre session a expiré, merci de vous reconnecter.</p>
  <?php endif; ?>

  <?php if ($locked): ?>
    <p class="adm-error">Trop de tentatives échouées. Réessayez dans quelques minutes.</p>
  <?php else: ?>
    <?php if ($error): ?>
      <p class="adm-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>
    <form method="post" autocomplete="off">
      <?= csrf_field() ?>
      <label for="username">Identifiant</label>
      <input type="text" id="username" name="username" required autocomplete="username" autofocus>

      <label for="password">Mot de passe</label>
      <input type="password" id="password" name="password" required autocomplete="current-password">

      <button type="submit" class="adm-btn">Se connecter</button>
    </form>
  <?php endif; ?>
</main>
<script src="assets/admin.js" defer></script>
</body>
</html>
