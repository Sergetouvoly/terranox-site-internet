<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require_login();

$credentialsFile = ADMIN_DATA_DIR . '/credentials.json';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $creds = read_json($credentialsFile);
    $current = (string) ($_POST['current_password'] ?? '');
    $new = (string) ($_POST['new_password'] ?? '');
    $new2 = (string) ($_POST['new_password2'] ?? '');

    if (!password_verify($current, (string) ($creds['password_hash'] ?? ''))) {
        $error = 'Mot de passe actuel incorrect.';
    } elseif (mb_strlen($new) < 12) {
        $error = 'Le nouveau mot de passe doit contenir au moins 12 caractères.';
    } elseif ($new !== $new2) {
        $error = 'Les deux mots de passe ne correspondent pas.';
    } else {
        $creds['password_hash'] = password_hash($new, PASSWORD_DEFAULT);
        $creds['updated_at'] = date('c');
        if (write_json($credentialsFile, $creds)) {
            @chmod($credentialsFile, 0600);
            $success = 'Mot de passe mis à jour.';
        } else {
            $error = "Échec de l'enregistrement. Réessayez.";
        }
    }
}

$pageTitle = 'Mon mot de passe';
require __DIR__ . '/includes/layout_start.php';
?>
<div class="adm-card adm-card-narrow">
  <?php if ($success): ?><p class="adm-success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
  <?php if ($error): ?><p class="adm-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
  <form method="post" autocomplete="off">
    <?= csrf_field() ?>
    <label for="current_password">Mot de passe actuel</label>
    <input type="password" id="current_password" name="current_password" required autocomplete="current-password">

    <label for="new_password">Nouveau mot de passe (12 caractères minimum)</label>
    <input type="password" id="new_password" name="new_password" required minlength="12" autocomplete="new-password">

    <label for="new_password2">Confirmer le nouveau mot de passe</label>
    <input type="password" id="new_password2" name="new_password2" required minlength="12" autocomplete="new-password">

    <button type="submit" class="adm-btn">Mettre à jour</button>
  </form>
</div>
<?php require __DIR__ . '/includes/layout_end.php'; ?>
