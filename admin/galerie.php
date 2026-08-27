<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require_login();

$file = PUBLIC_DATA_DIR . '/realisations.json';
$items = read_json($file);

$categories = [
    'Bâtiment & habitat', 'Infrastructures', 'Industrie & énergie',
    'Aménagements & VRD', 'Formation & conseil', 'Autre',
];

$errors = [];
$editing = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) ($_POST['form_action'] ?? '');

    if ($action === 'delete') {
        $id = (string) ($_POST['id'] ?? '');
        foreach ($items as $it) {
            if (($it['id'] ?? '') === $id) {
                delete_uploaded_image($it['image'] ?? null, SITE_ROOT);
                break;
            }
        }
        $items = array_values(array_filter($items, fn($it) => ($it['id'] ?? '') !== $id));
        write_json($file, $items);
        header('Location: galerie.php?deleted=1');
        exit;
    }

    if ($action === 'save') {
        $id = (string) ($_POST['id'] ?? '');
        $caption = trim((string) ($_POST['caption'] ?? ''));
        $category = trim((string) ($_POST['category'] ?? ''));
        if (!in_array($category, $categories, true)) {
            $category = 'Autre';
        }

        if (mb_strlen($caption) > 150) {
            $errors[] = 'La légende est trop longue (150 caractères maximum).';
        }

        $existing = null;
        foreach ($items as $it) {
            if (($it['id'] ?? '') === $id) {
                $existing = $it;
                break;
            }
        }

        $imageName = null;
        if (!empty($_FILES['image']['name'])) {
            $imageName = process_uploaded_image($_FILES['image'], UPLOADS_DIR . '/galerie');
            if ($imageName === null) {
                $errors[] = 'Image invalide. Formats acceptés : JPG, PNG, WEBP (8 Mo maximum).';
            }
        } elseif ($existing === null) {
            $errors[] = "Une image est requise pour une nouvelle photo.";
        }

        if (!$errors) {
            $now = date('c');
            if ($existing !== null) {
                $imagePath = $existing['image'] ?? null;
                if ($imageName !== null) {
                    delete_uploaded_image($imagePath, SITE_ROOT);
                    $imagePath = 'uploads/galerie/' . $imageName;
                }
                foreach ($items as &$it) {
                    if (($it['id'] ?? '') === $id) {
                        $it['caption'] = $caption;
                        $it['category'] = $category;
                        $it['image'] = $imagePath;
                        $it['updated_at'] = $now;
                        break;
                    }
                }
                unset($it);
                $flashParam = 'updated=1';
            } else {
                array_unshift($items, [
                    'id'         => generate_id(),
                    'caption'    => $caption,
                    'category'   => $category,
                    'image'      => 'uploads/galerie/' . $imageName,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $flashParam = 'created=1';
            }
            write_json($file, $items);
            header('Location: galerie.php?' . $flashParam);
            exit;
        }

        $editing = ['id' => $id, 'caption' => $caption, 'category' => $category];
    }
}

if ($editing === null && isset($_GET['edit'])) {
    if ($_GET['edit'] === 'new') {
        $editing = ['id' => '', 'caption' => '', 'category' => $categories[0]];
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
if (isset($_GET['created'])) $flash = 'Photo ajoutée.';
elseif (isset($_GET['updated'])) $flash = 'Photo mise à jour.';
elseif (isset($_GET['deleted'])) $flash = 'Photo supprimée.';

usort($items, fn($a, $b) => strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? '')));

$pageTitle = 'Galerie photos';
require __DIR__ . '/includes/layout_start.php';
?>

<?php if ($flash): ?><p class="adm-success"><?= htmlspecialchars($flash, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
<?php foreach ($errors as $e): ?><p class="adm-error"><?= htmlspecialchars($e, ENT_QUOTES, 'UTF-8') ?></p><?php endforeach; ?>

<?php if ($editing !== null): ?>
  <div class="adm-card">
    <h2><?= $editing['id'] ? 'Modifier la photo' : 'Ajouter une photo' ?></h2>
    <form method="post" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="form_action" value="save">
      <input type="hidden" name="id" value="<?= htmlspecialchars((string) $editing['id'], ENT_QUOTES, 'UTF-8') ?>">

      <label for="caption">Légende</label>
      <input type="text" id="caption" name="caption" maxlength="150"
             value="<?= htmlspecialchars((string) $editing['caption'], ENT_QUOTES, 'UTF-8') ?>">

      <label for="category">Catégorie</label>
      <select id="category" name="category">
        <?php foreach ($categories as $c): ?>
          <option value="<?= htmlspecialchars($c, ENT_QUOTES, 'UTF-8') ?>" <?= $editing['category'] === $c ? 'selected' : '' ?>><?= htmlspecialchars($c, ENT_QUOTES, 'UTF-8') ?></option>
        <?php endforeach; ?>
      </select>

      <?php if (!empty($editing['image'])): ?>
        <label>Image actuelle</label>
        <img class="adm-thumb" src="../<?= htmlspecialchars((string) $editing['image'], ENT_QUOTES, 'UTF-8') ?>" alt="">
      <?php endif; ?>

      <label for="image"><?= $editing['id'] ? 'Remplacer l\'image (optionnel)' : 'Image *' ?></label>
      <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp" <?= $editing['id'] ? '' : 'required' ?>>
      <p class="adm-hint">JPG, PNG ou WEBP — 8 Mo maximum. L'image sera automatiquement optimisée.</p>

      <div class="adm-form-actions">
        <button type="submit" class="adm-btn">Enregistrer</button>
        <a href="galerie.php" class="adm-btn adm-btn-ghost">Annuler</a>
      </div>
    </form>
  </div>
<?php else: ?>
  <a class="adm-btn" href="galerie.php?edit=new">+ Ajouter une photo</a>
<?php endif; ?>

<div class="adm-card adm-mt">
  <h2>Toutes les photos</h2>
  <?php if (!$items): ?>
    <p class="adm-hint">Aucune photo pour le moment.</p>
  <?php else: ?>
    <div class="adm-photo-grid">
      <?php foreach ($items as $it): ?>
        <div class="adm-photo-card">
          <img src="../<?= htmlspecialchars((string) $it['image'], ENT_QUOTES, 'UTF-8') ?>" alt="">
          <div class="adm-photo-meta">
            <strong><?= htmlspecialchars((string) ($it['caption'] ?: '(sans légende)'), ENT_QUOTES, 'UTF-8') ?></strong>
            <span><?= htmlspecialchars((string) $it['category'], ENT_QUOTES, 'UTF-8') ?></span>
          </div>
          <div class="adm-row-actions">
            <a href="galerie.php?edit=<?= urlencode((string) $it['id']) ?>">Modifier</a>
            <form method="post" class="adm-inline-form" data-confirm="Supprimer définitivement cette photo ?">
              <?= csrf_field() ?>
              <input type="hidden" name="form_action" value="delete">
              <input type="hidden" name="id" value="<?= htmlspecialchars((string) $it['id'], ENT_QUOTES, 'UTF-8') ?>">
              <button type="submit" class="adm-link-btn adm-link-danger">Supprimer</button>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/layout_end.php'; ?>
