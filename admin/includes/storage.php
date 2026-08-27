<?php
declare(strict_types=1);

/**
 * Lecture/écriture atomique de fichiers JSON utilisés comme "base de
 * données" (pas de MySQL requis). Verrouillage (flock) pour éviter les
 * écritures concurrentes qui corrompraient le fichier.
 */

function read_json(string $file): array
{
    if (!is_file($file)) {
        return [];
    }
    $fp = fopen($file, 'rb');
    if ($fp === false) {
        return [];
    }
    $data = [];
    if (flock($fp, LOCK_SH)) {
        $content = stream_get_contents($fp);
        flock($fp, LOCK_UN);
        $decoded = json_decode((string) $content, true);
        if (is_array($decoded)) {
            $data = $decoded;
        }
    }
    fclose($fp);
    return $data;
}

function write_json(string $file, array $data): bool
{
    $dir = dirname($file);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
    $fp = fopen($tmp, 'wb');
    if ($fp === false) {
        return false;
    }
    $json = json_encode(
        $data,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    if ($json === false) {
        fclose($fp);
        @unlink($tmp);
        return false;
    }
    flock($fp, LOCK_EX);
    fwrite($fp, $json);
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);

    // rename() est atomique sur un même volume : jamais de fichier à moitié écrit
    if (!rename($tmp, $file)) {
        @unlink($tmp);
        return false;
    }
    @chmod($file, 0644);
    return true;
}

function slugify(string $text): string
{
    $text = trim($text);
    $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT', $text);
    if ($ascii !== false && $ascii !== '') {
        $text = $ascii;
    }
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    $text = trim($text, '-');
    return $text !== '' ? $text : 'article';
}

function unique_slug(array $items, string $base, string $excludeId = ''): string
{
    $existing = [];
    foreach ($items as $it) {
        if (($it['id'] ?? '') !== $excludeId) {
            $existing[] = $it['slug'] ?? '';
        }
    }
    $slug = $base;
    $i = 2;
    while (in_array($slug, $existing, true)) {
        $slug = $base . '-' . $i;
        $i++;
    }
    return $slug;
}

function generate_id(): string
{
    return date('Ymd-His') . '-' . bin2hex(random_bytes(3));
}

/**
 * Les brouillons ne doivent jamais être exposés publiquement : le fichier
 * complet (avec brouillons) reste dans admin/data (bloqué pour le web),
 * et seule la version filtrée (articles publiés) est écrite dans
 * /data/actualites.json, lu par le site public. Sans cela, un visiteur
 * pourrait lire un brouillon en récupérant directement le fichier JSON,
 * même s'il n'apparaît jamais dans l'interface.
 */
function publish_actualites(array $allItems, string $publicFile): void
{
    $public = array_values(array_filter($allItems, fn($it) => !empty($it['published'])));
    // tri du plus récent au plus ancien pour le site public
    usort($public, fn($a, $b) => strcmp((string) ($b['date'] ?? ''), (string) ($a['date'] ?? '')));
    write_json($publicFile, $public);
}

/**
 * Même principe que publish_actualites() : seuls les témoignages publiés
 * sont écrits dans /data/temoignages.json (public). Tant qu'aucun
 * témoignage n'est publié, ce fichier reste un tableau vide et la section
 * correspondante reste masquée sur le site (voir assets/js/temoignages.js).
 */
function publish_temoignages(array $allItems, string $publicFile): void
{
    $public = array_values(array_filter($allItems, fn($it) => !empty($it['published'])));
    usort($public, fn($a, $b) => strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? '')));
    write_json($publicFile, $public);
}

/**
 * Résume le fichier admin/data/analytics.json (écrit par track.php) pour
 * l'affichage dans le tableau de bord : total, aujourd'hui, 7 et 30
 * derniers jours, pages les plus vues sur 30 jours.
 */
function analytics_summary(string $file): array
{
    $data = read_json($file);
    $today = date('Y-m-d');
    $d7 = date('Y-m-d', strtotime('-6 days'));
    $d30 = date('Y-m-d', strtotime('-29 days'));

    $total = 0;
    $todayCount = 0;
    $last7 = 0;
    $last30 = 0;
    $pages30 = [];

    foreach ($data as $day => $pages) {
        if (!is_array($pages)) {
            continue;
        }
        $dayTotal = array_sum($pages);
        $total += $dayTotal;
        if ($day === $today) {
            $todayCount += $dayTotal;
        }
        if ($day >= $d7) {
            $last7 += $dayTotal;
        }
        if ($day >= $d30) {
            $last30 += $dayTotal;
            foreach ($pages as $page => $count) {
                $pages30[$page] = ($pages30[$page] ?? 0) + (int) $count;
            }
        }
    }

    arsort($pages30);

    return [
        'total'   => $total,
        'today'   => $todayCount,
        'last7'   => $last7,
        'last30'  => $last30,
        'topPages' => array_slice($pages30, 0, 5, true),
    ];
}

/** Coupe un texte à une longueur donnée sans casser un mot au milieu. */
function excerpt_of(string $text, int $len = 160): string
{
    $text = trim(preg_replace('/\s+/', ' ', $text) ?? '');
    if (mb_strlen($text) <= $len) {
        return $text;
    }
    $cut = mb_substr($text, 0, $len);
    $lastSpace = mb_strrpos($cut, ' ');
    if ($lastSpace !== false) {
        $cut = mb_substr($cut, 0, $lastSpace);
    }
    return $cut . '…';
}
