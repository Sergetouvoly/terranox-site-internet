<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require_login();

$actualites = read_json(ADMIN_DATA_DIR . '/actualites_store.json');
$galerie = read_json(PUBLIC_DATA_DIR . '/realisations.json');
$temoignages = read_json(ADMIN_DATA_DIR . '/temoignages_store.json');
$stats = analytics_summary(ADMIN_DATA_DIR . '/analytics.json');

$publishedCount = count(array_filter($actualites, fn($a) => !empty($a['published'])));
$draftCount = count($actualites) - $publishedCount;
$temoignagesPublished = count(array_filter($temoignages, fn($t) => !empty($t['published'])));

$pageTitle = 'Tableau de bord';
require __DIR__ . '/includes/layout_start.php';
?>
<div class="adm-grid-cards">
  <div class="adm-card">
    <div class="adm-card-num"><?= count($actualites) ?></div>
    <div class="adm-card-lab">Article(s) au total</div>
    <div class="adm-card-sub"><?= $publishedCount ?> publié(s) · <?= $draftCount ?> brouillon(s)</div>
    <a class="adm-btn adm-btn-sm" href="actualites.php?edit=new">+ Nouvel article</a>
  </div>
  <div class="adm-card">
    <div class="adm-card-num"><?= count($galerie) ?></div>
    <div class="adm-card-lab">Photo(s) en galerie</div>
    <a class="adm-btn adm-btn-sm" href="galerie.php">+ Ajouter une photo</a>
  </div>
  <div class="adm-card">
    <div class="adm-card-num"><?= count($temoignages) ?></div>
    <div class="adm-card-lab">Témoignage(s) au total</div>
    <div class="adm-card-sub">
      <?= $temoignagesPublished ?> publié(s)
      <?= $temoignagesPublished === 0 ? '— section masquée sur le site' : '— section visible sur le site' ?>
    </div>
    <a class="adm-btn adm-btn-sm" href="temoignages.php?edit=new">+ Nouveau témoignage</a>
  </div>
</div>

<div class="adm-card adm-mt">
  <h2>Visites du site</h2>
  <p class="adm-hint">
    Compteur interne, sans cookie ni donnée personnelle — aucune donnée n'est transmise à
    un service tiers.
  </p>
  <div class="adm-grid-cards">
    <div class="adm-card">
      <div class="adm-card-num"><?= $stats['today'] ?></div>
      <div class="adm-card-lab">Aujourd'hui</div>
    </div>
    <div class="adm-card">
      <div class="adm-card-num"><?= $stats['last7'] ?></div>
      <div class="adm-card-lab">7 derniers jours</div>
    </div>
    <div class="adm-card">
      <div class="adm-card-num"><?= $stats['last30'] ?></div>
      <div class="adm-card-lab">30 derniers jours</div>
    </div>
  </div>
  <?php if ($stats['topPages']): ?>
    <h2 class="adm-mt">Pages les plus vues (30 jours)</h2>
    <table class="adm-table">
      <thead><tr><th>Page</th><th>Vues</th></tr></thead>
      <tbody>
      <?php foreach ($stats['topPages'] as $page => $count): ?>
        <tr>
          <td><?= htmlspecialchars((string) $page, ENT_QUOTES, 'UTF-8') ?></td>
          <td><?= (int) $count ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php else: ?>
    <p class="adm-hint">Pas encore assez de données.</p>
  <?php endif; ?>
</div>

<div class="adm-card adm-mt">
  <h2>Pense-bête</h2>
  <ul class="adm-hintlist">
    <li>Les articles, photos et témoignages publiés apparaissent immédiatement sur le site public.</li>
    <li>Un contenu en « brouillon » n'est visible que dans cette administration, jamais sur le site public.</li>
    <li>Les sections « Actualités » et « Ils nous font confiance » de l'accueil restent masquées tant qu'elles sont vides — inutile de les préparer à l'avance.</li>
    <li>Les images sont automatiquement optimisées et leurs métadonnées supprimées à l'envoi.</li>
  </ul>
</div>
<?php require __DIR__ . '/includes/layout_end.php'; ?>
