<?php
declare(strict_types=1);

/**
 * Validation et retraitement des images envoyées par l'admin.
 *
 * Mesures de sécurité :
 * - le type réel du fichier est vérifié par son contenu (getimagesize),
 *   jamais par l'extension ni le Content-Type envoyé par le navigateur ;
 * - l'image est systématiquement RÉ-ENCODÉE (jamais copiée telle quelle) :
 *   toute charge malveillante cachée dans le fichier (polyglotte,
 *   métadonnées piégées) est éliminée, et les métadonnées EXIF
 *   (position GPS, appareil…) sont supprimées au passage ;
 * - le nom de fichier final est généré aléatoirement, jamais dérivé du
 *   nom d'origine (empêche la traversée de répertoire et les collisions) ;
 * - le fichier est déposé dans un dossier où l'exécution de scripts est
 *   bloquée par .htaccess, même s'il ne devrait jamais s'y trouver de
 *   script.
 *
 * Retourne le nom de fichier généré (sans le chemin), ou null si le
 * fichier est absent/invalide.
 */
function process_uploaded_image(array $file, string $destDir, int $maxDim = 1600): ?string
{
    if (!isset($file['tmp_name'], $file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        return null;
    }
    if (($file['size'] ?? 0) <= 0 || $file['size'] > 8 * 1024 * 1024) { // 8 Mo max
        return null;
    }
    if (!extension_loaded('gd')) {
        return null;
    }

    $info = @getimagesize($file['tmp_name']);
    if ($info === false) {
        return null;
    }
    [$width, $height, $type] = $info;
    if ($width < 1 || $height < 1 || $width > 8000 || $height > 8000) {
        return null;
    }

    $loaders = [
        IMAGETYPE_JPEG => 'imagecreatefromjpeg',
        IMAGETYPE_PNG  => 'imagecreatefrompng',
        IMAGETYPE_WEBP => 'imagecreatefromwebp',
    ];
    if (!isset($loaders[$type]) || !function_exists($loaders[$type])) {
        return null;
    }

    $src = @($loaders[$type])($file['tmp_name']);
    if ($src === false) {
        return null;
    }

    $scale = min(1.0, $maxDim / max($width, $height));
    $newW = max(1, (int) round($width * $scale));
    $newH = max(1, (int) round($height * $scale));

    $dst = imagecreatetruecolor($newW, $newH);
    // fond blanc (au cas où l'original a de la transparence, convertie en JPEG)
    $white = imagecolorallocate($dst, 255, 255, 255);
    imagefilledrectangle($dst, 0, 0, $newW, $newH, $white);
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $width, $height);
    imagedestroy($src);

    if (!is_dir($destDir)) {
        mkdir($destDir, 0755, true);
    }

    $name = bin2hex(random_bytes(16)) . '.jpg';
    $path = rtrim($destDir, '/') . '/' . $name;

    $ok = imagejpeg($dst, $path, 82);
    imagedestroy($dst);

    if (!$ok) {
        return null;
    }
    @chmod($path, 0644);
    return $name;
}

/** Supprime un fichier d'upload existant (best-effort, ne lève jamais d'erreur). */
function delete_uploaded_image(?string $relativePath, string $siteRoot): void
{
    if (!$relativePath) {
        return;
    }
    // n'autorise la suppression que dans /uploads/, jamais ailleurs
    if (strpos($relativePath, 'uploads/') !== 0) {
        return;
    }
    $full = $siteRoot . '/' . $relativePath;
    $real = realpath($full);
    $uploadsReal = realpath($siteRoot . '/uploads');
    if ($real !== false && $uploadsReal !== false && strpos($real, $uploadsReal) === 0) {
        @unlink($real);
    }
}
