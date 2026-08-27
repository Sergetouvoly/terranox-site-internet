<?php
declare(strict_types=1);

/**
 * Compteur de visites minimaliste et respectueux de la vie privée :
 * - aucun cookie, aucune session, aucun identifiant persistant ;
 * - aucune IP ni user-agent stocké, seulement une page + une date ;
 * - jamais transmis à un tiers (contrairement à Google Analytics) ;
 * - donc aucun bandeau de consentement requis.
 *
 * Appelé une fois par page vue par assets/js/main.js. Les résultats sont
 * consultables dans l'administration (dashboard.php), jamais publiés.
 */

header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo '{}';
    exit;
}

require __DIR__ . '/admin/includes/storage.php';

$dataDir = __DIR__ . '/admin/data';
$file = $dataDir . '/analytics.json';

$raw = file_get_contents('php://input');
$in = json_decode((string) $raw, true);
$page = is_array($in) ? ($in['page'] ?? '') : '';
$page = preg_replace('/[^a-zA-Z0-9_\-\.]/', '', (string) $page);
if ($page === '' || mb_strlen($page) > 60) {
    $page = 'index.html';
}

$today = date('Y-m-d');
$data = read_json($file);
if (!isset($data[$today]) || !is_array($data[$today])) {
    $data[$today] = [];
}
$data[$today][$page] = (int) ($data[$today][$page] ?? 0) + 1;

// Ne conserve que les 90 derniers jours.
$cutoff = date('Y-m-d', strtotime('-90 days'));
foreach (array_keys($data) as $day) {
    if ($day < $cutoff) {
        unset($data[$day]);
    }
}

write_json($file, $data);

http_response_code(204);
