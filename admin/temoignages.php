<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require_login();

// Stockage complet (avec brouillons) : privé. Seuls les témoignages publiés
// sont projetés vers /data/temoignages.json, lu par le site public — tant
// que ce fichier est vide, la section correspondante reste masquée.
$storeFile = ADMIN_DATA_DIR . '/temoignages_store.json';
$publicFile = PUBLIC_DATA_DIR . '/temoignages.json';
$items = read_json($storeFile);

$errors = [];
$editing = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) ($_POST['form_action'] ?? '');

    if ($action === 'delete') {
        $id = (string) ($_POST['id'] ?? '');
        $items = array_values(array_filter($items, fn($it) => ($it['id'] ?? '') !== $id));
        write_json($storeFile, $items);
        publish_temoignages($items, $publicFile);
        header('Location: temoignages.php?deleted=1');
        exit;
    }

    if ($action === 'save') {
        $id = (string) ($_POST['id'] ?? '');
        $name = trim((string) ($_POST['name'] ?? ''));
        $role = trim((string) ($_POST['role'] ?? ''));
        $quote = trim((string) ($_POST['quote'] ?? ''));
        $published = isset($_POST['published']);

        if ($name === '') {
            $errors[] = 'Le nom est obligatoire.';
        } elseif (mb_strlen($name) > 100) {
            $errors[] = 'Le nom est trop long (100 caractères maximum).';
        }
        if (mb_strlen($role) > 150) {
            $errors[] = 'La fonction / société est trop longue (150 caractères maximum).';
        }
        if ($quote === '') {
            $errors[] = 'Le témoignage est obligatoire.';
        } elseif (mb_strlen($quote) > 600) {
            $errors[] = 'Le témoignage est trop long (600 caractères maximum).';
        }

        if (!$errors) {
            $now = date('c');
            $existing = null;
            foreach ($items as $it) {
                if (($it['id'] ?? '') === $id) {
                    $existing = $it;
                    break;
                }
            }

            if ($existing !== null) {
                foreach ($items as &$it) {
                    if (($it['id'] ?? '') === $id) {
                        $it['name'] = $name;
                        $it['role'] = $role;
                        $it['quote'] = $quote;
                        $it['published'] = $published;
                        $it['updated_at'] = $now;
                        break;
                    }
                }
                unset($it);
                $flashParam = 'updated=1';
            } else {
                array_unshift($items, [
                    'id'         => generate_id(),
                    'name'       => $name,
                    'role'       => $role,
                    'quote'      => $quote,
                    'published'  => $published,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $flashParam = 'created=1';
            }

            write_json($storeFile, $items);
            publish_temoignages($items, $publicFile);
            header('Location: temoignages.php?' . $flashParam);
            exit;
        }

        $editing = ['id' => $id, 'name' => $name, 'role' => $role, 'quote' => $quote, 'published' => $published];
    }
}

if ($editing === null && isset($_GET['edit'])) {
    if ($_GET['edit'] === 'new') {
        $editing = ['id' => '', 'name' => '', 'role' => '', 'quote' => '', 'published' => true];
    } else {
        foreach ($items as $it) {
            if (($it['id'] ?? '') === $_GET['edit']) {
                $editing = $it;
                break;
            }
        }
    }
}

$flash = '';
if (isset($_GET['created'])) $flash = 'Témoignage ajouté.';
elseif (isset($_GET['updated'])) $flash = 'Témoignage mis à jour.';
elseif (isset($_GET['deleted'])) $flash = 'Témoignage supprimé.';

usort($items, fn($a, $b) => strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? '')));

$pageTitle = 'Témoignages';
require __DIR__ . '/includes/layout_start.php';
?>

<?php if ($flash): ?><p class="adm-success"><?= htmlspecialchars($flash, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
<?php foreach ($errors as $e): ?><p class="adm-error"><?= htmlspecialchars($e, ENT_QUOTES, 'UTF-8') ?></p><?php endforeach; ?>

<p class="adm-hint">
  Tant qu'aucun témoignage n'est publié, la section « Ils nous font confiance » reste
  totalement invisible sur le site public — elle apparaît automatiquement dès le premier
  témoignage publié.
</p>

<?php if ($editing !== null): ?>
  <div class="adm-card">
    <h2><?= $editing['id'] ? 'Modifier le témoignage' : 'Nouveau témoignage' ?></h2>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="form_action" value="save">
      <input type="hidden" name="id" value="<?= htmlspecialchars((string) $editing['id'], ENT_QUOTES, 'UTF-8') ?>">

      <label for="name">Nom *</label>
      <input type="text" id="name" name="name" required maxlength="100"
             value="<?= htmlspecialchars((string) $editing['name'], ENT_QUOTES, 'UTF-8') ?>">

      <label for="role">Fonction / société (optionnel)</label>
      <input type="text" id="role" name="role" maxlength="150"
             value="<?= htmlspecialchars((string) $editing['role'], ENT_QUOTES, 'UTF-8') ?>"
             placeholder="Ex. Directeur général, Société XYZ">

      <label for="quote">Témoignage *</label>
      <textarea id="quote" name="quote" rows="5" required maxlength="600"><?= htmlspecialchars((string) $editing['quote'], ENT_QUOTES, 'UTF-8') ?></textarea>

      <label class="adm-check"><input type="checkbox" name="published" value="1" <?= !empty($editing['published']) ? 'checked' : '' ?>> Publié (visible sur le site)</label>

      <div class="adm-form-actions">
        <button type="submit" class="adm-btn">Enregistrer</button>
        <a href="temoignages.php" class="adm-btn adm-btn-ghost">Annuler</a>
      </div>
    </form>
  </div>
<?php else: ?>
  <a class="adm-btn" href="temoignages.php?edit=new">+ Nouveau témoignage</a>
<?php endif; ?>

<div class="adm-card adm-mt">
  <h2>Tous les témoignages</h2>
  <?php if (!$items): ?>
    <p class="adm-hint">Aucun témoignage pour le moment.</p>
  <?php else: ?>
    <table class="adm-table">
      <thead><tr><th>Nom</th><th>Fonction / société</th><th>Statut</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($items as $it): ?>
        <tr>
          <td><?= htmlspecialchars((string) $it['name'], ENT_QUOTES, 'UTF-8') ?></td>
          <td><?= htmlspecialchars((string) $it['role'], ENT_QUOTES, 'UTF-8') ?></td>
          <td><?= !empty($it['published']) ? '<span class="adm-badge adm-badge-ok">Publié</span>' : '<span class="adm-badge">Brouillon</span>' ?></td>
          <td class="adm-row-actions">
            <a href="temoignages.php?edit=<?= urlencode((string) $it['id']) ?>">Modifier</a>
            <form method="post" class="adm-inline-form" data-confirm="Supprimer définitivement ce témoignage ?">
              <?= csrf_field() ?>
              <input type="hidden" name="form_action" value="delete">
              <input type="hidden" name="id" value="<?= htmlspecialchars((string) $it['id'], ENT_QUOTES, 'UTF-8') ?>">
              <button type="submit" class="adm-link-btn adm-link-danger">Supprimer</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/layout_end.php'; ?>
