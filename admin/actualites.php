<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require_login();

// Stockage complet (avec brouillons) : privé, jamais accessible depuis le web.
// Seule une projection "articles publiés" est écrite dans /data/actualites.json
// (voir publish_actualites()), qui est le fichier lu par le site public.
$storeFile = ADMIN_DATA_DIR . '/actualites_store.json';
$publicFile = PUBLIC_DATA_DIR . '/actualites.json';
$items = read_json($storeFile);

$errors = [];
$editing = null; // tableau des valeurs à pré-remplir dans le formulaire, ou null = pas de formulaire ouvert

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
        write_json($storeFile, $items);
        publish_actualites($items, $publicFile);
        header('Location: actualites.php?deleted=1');
        exit;
    }

    if ($action === 'save') {
        $id = (string) ($_POST['id'] ?? '');
        $title = trim((string) ($_POST['title'] ?? ''));
        $excerpt = trim((string) ($_POST['excerpt'] ?? ''));
        $body = trim((string) ($_POST['body'] ?? ''));
        $date = trim((string) ($_POST['date'] ?? ''));
        $published = isset($_POST['published']);
        $removeImage = isset($_POST['remove_image']);

        if ($title === '') {
            $errors[] = 'Le titre est obligatoire.';
        } elseif (mb_strlen($title) > 150) {
            $errors[] = 'Le titre est trop long (150 caractères maximum).';
        }
        if (mb_strlen($excerpt) > 300) {
            $errors[] = 'Le résumé est trop long (300 caractères maximum).';
        }
        if (mb_strlen($body) > 20000) {
            $errors[] = 'Le contenu est trop long (20 000 caractères maximum).';
        }
        $dateObj = DateTime::createFromFormat('Y-m-d', $date);
        if (!$date || !$dateObj || $dateObj->format('Y-m-d') !== $date) {
            $errors[] = 'La date est invalide.';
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
            $imageName = process_uploaded_image($_FILES['image'], UPLOADS_DIR . '/actualites');
            if ($imageName === null) {
                $errors[] = 'Image invalide. Formats acceptés : JPG, PNG, WEBP (8 Mo maximum).';
            }
        }

        if (!$errors) {
            $now = date('c');
            $imagePath = $existing['image'] ?? null;
            if ($imageName !== null) {
                delete_uploaded_image($imagePath, SITE_ROOT);
                $imagePath = 'uploads/actualites/' . $imageName;
            } elseif ($removeImage) {
                delete_uploaded_image($imagePath, SITE_ROOT);
                $imagePath = null;
            }

            if ($existing !== null) {
                foreach ($items as &$it) {
                    if (($it['id'] ?? '') === $id) {
                        $slug = ($it['title'] ?? '') === $title
                            ? ($it['slug'] ?? unique_slug($items, slugify($title), $id))
                            : unique_slug($items, slugify($title), $id);
                        $it['title'] = $title;
                        $it['slug'] = $slug;
                        $it['excerpt'] = $excerpt !== '' ? $excerpt : excerpt_of($body);
                        $it['body'] = $body;
                        $it['date'] = $date;
                        $it['published'] = $published;
                        $it['image'] = $imagePath;
                        $it['updated_at'] = $now;
                        break;
                    }
                }
                unset($it);
                $flashParam = 'updated=1';
            } else {
                $slug = unique_slug($items, slugify($title));
                array_unshift($items, [
                    'id'         => generate_id(),
                    'slug'       => $slug,
                    'title'      => $title,
                    'excerpt'    => $excerpt !== '' ? $excerpt : excerpt_of($body),
                    'body'       => $body,
                    'image'      => $imagePath,
                    'date'       => $date,
                    'published'  => $published,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $flashParam = 'created=1';
            }

            write_json($storeFile, $items);
            publish_actualites($items, $publicFile);
            header('Location: actualites.php?' . $flashParam);
            exit;
        }

        // en cas d'erreur : on ré-affiche le formulaire avec ce que l'admin avait saisi
        $editing = [
            'id' => $id, 'title' => $title, 'excerpt' => $excerpt, 'body' => $body,
            'date' => $date, 'published' => $published,
        ];
    }
}

if ($editing === null && isset($_GET['edit'])) {
    if ($_GET['edit'] === 'new') {
        $editing = ['id' => '', 'title' => '', 'excerpt' => '', 'body' => '', 'date' => date('Y-m-d'), 'published' => true];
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
if (isset($_GET['created'])) $flash = 'Article publié.';
elseif (isset($_GET['updated'])) $flash = 'Article mis à jour.';
elseif (isset($_GET['deleted'])) $flash = 'Article supprimé.';

usort($items, fn($a, $b) => strcmp((string) ($b['date'] ?? ''), (string) ($a['date'] ?? '')));

$pageTitle = 'Actualités';
require __DIR__ . '/includes/layout_start.php';
?>

<?php if ($flash): ?><p class="adm-success"><?= htmlspecialchars($flash, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
<?php foreach ($errors as $e): ?><p class="adm-error"><?= htmlspecialchars($e, ENT_QUOTES, 'UTF-8') ?></p><?php endforeach; ?>

<?php if ($editing !== null): ?>
  <div class="adm-card">
    <h2><?= $editing['id'] ? 'Modifier l\'article' : 'Nouvel article' ?></h2>
    <form method="post" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="form_action" value="save">
      <input type="hidden" name="id" value="<?= htmlspecialchars((string) $editing['id'], ENT_QUOTES, 'UTF-8') ?>">

      <label for="title">Titre *</label>
      <input type="text" id="title" name="title" required maxlength="150"
             value="<?= htmlspecialchars((string) $editing['title'], ENT_QUOTES, 'UTF-8') ?>">

      <label for="date">Date *</label>
      <input type="date" id="date" name="date" required
             value="<?= htmlspecialchars((string) $editing['date'], ENT_QUOTES, 'UTF-8') ?>">

      <label for="excerpt">Résumé (affiché dans la liste — laissez vide pour le générer automatiquement)</label>
      <input type="text" id="excerpt" name="excerpt" maxlength="300"
             value="<?= htmlspecialchars((string) $editing['excerpt'], ENT_QUOTES, 'UTF-8') ?>">

      <label for="body">Contenu *</label>
      <textarea id="body" name="body" rows="10" required maxlength="20000"><?= htmlspecialchars((string) $editing['body'], ENT_QUOTES, 'UTF-8') ?></textarea>
      <p class="adm-hint">Texte simple. Laissez une ligne vide entre deux paragraphes.</p>

      <?php if (!empty($editing['image'])): ?>
        <label>Image actuelle</label>
        <img class="adm-thumb" src="../<?= htmlspecialchars((string) $editing['image'], ENT_QUOTES, 'UTF-8') ?>" alt="">
        <label class="adm-check"><input type="checkbox" name="remove_image" value="1"> Supprimer l'image actuelle</label>
      <?php endif; ?>

      <label for="image">Nouvelle image (JPG, PNG ou WEBP, 8 Mo maximum)</label>
      <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp">

      <label class="adm-check"><input type="checkbox" name="published" value="1" <?= !empty($editing['published']) ? 'checked' : '' ?>> Publié (visible sur le site)</label>

      <div class="adm-form-actions">
        <button type="submit" class="adm-btn">Enregistrer</button>
        <a href="actualites.php" class="adm-btn adm-btn-ghost">Annuler</a>
      </div>
    </form>
  </div>
<?php else: ?>
  <a class="adm-btn" href="actualites.php?edit=new">+ Nouvel article</a>
<?php endif; ?>

<div class="adm-card adm-mt">
  <h2>Tous les articles</h2>
  <?php if (!$items): ?>
    <p class="adm-hint">Aucun article pour le moment.</p>
  <?php else: ?>
    <table class="adm-table">
      <thead><tr><th></th><th>Titre</th><th>Date</th><th>Statut</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($items as $it): ?>
        <tr>
          <td>
            <?php if (!empty($it['image'])): ?>
              <img class="adm-thumb-sm" src="../<?= htmlspecialchars((string) $it['image'], ENT_QUOTES, 'UTF-8') ?>" alt="">
            <?php endif; ?>
          </td>
          <td><?= htmlspecialchars((string) $it['title'], ENT_QUOTES, 'UTF-8') ?></td>
          <td><?= htmlspecialchars((string) $it['date'], ENT_QUOTES, 'UTF-8') ?></td>
          <td><?= !empty($it['published']) ? '<span class="adm-badge adm-badge-ok">Publié</span>' : '<span class="adm-badge">Brouillon</span>' ?></td>
          <td class="adm-row-actions">
            <a href="actualites.php?edit=<?= urlencode((string) $it['id']) ?>">Modifier</a>
            <form method="post" class="adm-inline-form" data-confirm="Supprimer définitivement cet article ?">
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
