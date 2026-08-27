<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$credentialsFile = ADMIN_DATA_DIR . '/credentials.json';

// Cette page ne fonctionne qu'une seule fois : dès qu'un compte existe,
// elle se désactive elle-même et renvoie vers la page de connexion.
if (is_file($credentialsFile)) {
    header('Location: index.php');
    exit;
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $password2 = (string) ($_POST['password2'] ?? '');

    if (mb_strlen($username) < 3 || mb_strlen($username) > 60) {
        $error = "L'identifiant doit contenir entre 3 et 60 caractères.";
    } elseif (!preg_match('/^[a-zA-Z0-9_.\-]+$/', $username)) {
        $error = "L'identifiant ne peut contenir que des lettres, chiffres, points, tirets et underscores.";
    } elseif (mb_strlen($password) < 12) {
        $error = 'Le mot de passe doit contenir au moins 12 caractères.';
    } elseif ($password !== $password2) {
        $error = 'Les deux mots de passe ne correspondent pas.';
    } else {
        $ok = write_json($credentialsFile, [
            'username'      => $username,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'created_at'    => date('c'),
        ]);
        if (!$ok) {
            $error = "Impossible d'écrire le fichier de configuration. Vérifiez les droits d'écriture du dossier admin/data (voir README.md).";
        } else {
            @chmod($credentialsFile, 0600);
            header('Location: index.php?created=1');
            exit;
        }
    }
}

$pageTitle = 'Créer le compte administrateur';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Créer le compte administrateur — TERRANOX</title>
<meta name="robots" content="noindex, nofollow">
<link rel="icon" type="image/png" sizes="32x32" href="../assets/img/favicon-32.png">
<link rel="icon" type="image/png" sizes="16x16" href="../assets/img/favicon-16.png">
<link rel="stylesheet" href="assets/admin.css">
</head>
<body class="adm-auth-body">
<main class="adm-auth-box">
  <div class="adm-brand adm-brand-center">TERRA<b>NOX</b><span>Administration</span></div>
  <h1>Bienvenue — configuration initiale</h1>
  <p class="adm-hint">
    Cette page ne s'affichera qu'une seule fois. Choisissez l'identifiant et le mot
    de passe qui vous serviront à gérer les actualités et la galerie photos du site.
    Personne d'autre que vous ne connaîtra ce mot de passe.
  </p>
  <?php if ($error): ?>
    <p class="adm-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
  <?php endif; ?>
  <form method="post" autocomplete="off">
    <?= csrf_field() ?>
    <label for="username">Identifiant</label>
    <input type="text" id="username" name="username" required maxlength="60"
           value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>" autocomplete="username">

    <label for="password">Mot de passe (12 caractères minimum)</label>
    <input type="password" id="password" name="password" required minlength="12" autocomplete="new-password">

    <label for="password2">Confirmer le mot de passe</label>
    <input type="password" id="password2" name="password2" required minlength="12" autocomplete="new-password">

    <button type="submit" class="adm-btn">Créer le compte</button>
  </form>
</main>
<script src="assets/admin.js" defer></script>
</body>
</html>
