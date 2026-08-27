<?php
declare(strict_types=1);
/** @var string $pageTitle défini par la page appelante avant l'include */
$pageTitle = $pageTitle ?? 'Administration';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> — Administration TERRANOX</title>
<meta name="robots" content="noindex, nofollow">
<link rel="icon" type="image/png" sizes="32x32" href="../assets/img/favicon-32.png">
<link rel="icon" type="image/png" sizes="16x16" href="../assets/img/favicon-16.png">
<link rel="stylesheet" href="assets/admin.css">
</head>
<body>
<div class="adm-shell">
  <aside class="adm-side">
    <div class="adm-brand">TERRA<b>NOX</b><span>Administration</span></div>
    <nav>
      <a href="dashboard.php" class="<?= basename($_SERVER['SCRIPT_NAME']) === 'dashboard.php' ? 'on' : '' ?>">Tableau de bord</a>
      <a href="actualites.php" class="<?= basename($_SERVER['SCRIPT_NAME']) === 'actualites.php' ? 'on' : '' ?>">Actualités</a>
      <a href="galerie.php" class="<?= basename($_SERVER['SCRIPT_NAME']) === 'galerie.php' ? 'on' : '' ?>">Galerie photos</a>
      <a href="temoignages.php" class="<?= basename($_SERVER['SCRIPT_NAME']) === 'temoignages.php' ? 'on' : '' ?>">Témoignages</a>
      <a href="password.php" class="<?= basename($_SERVER['SCRIPT_NAME']) === 'password.php' ? 'on' : '' ?>">Mon mot de passe</a>
    </nav>
    <div class="adm-side-foot">
      <a href="../index.html" target="_blank" rel="noopener noreferrer">↗ Voir le site</a>
      <form method="post" action="logout.php">
        <?= csrf_field() ?>
        <button type="submit" class="adm-link-btn">Déconnexion</button>
      </form>
    </div>
  </aside>
  <main class="adm-main">
    <header class="adm-topbar">
      <h1><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></h1>
      <span class="adm-user"><?= htmlspecialchars($_SESSION['admin_user'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
    </header>
    <div class="adm-content">
