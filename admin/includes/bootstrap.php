<?php
declare(strict_types=1);

// N'affiche jamais les erreurs PHP brutes (fuite d'information) ; les
// journalise à la place, côté serveur uniquement.
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

define('ADMIN_DIR', dirname(__DIR__));           // .../admin
define('SITE_ROOT', dirname(ADMIN_DIR));         // racine du site
define('ADMIN_DATA_DIR', ADMIN_DIR . '/data');   // privé : identifiants, tentatives de connexion
define('PUBLIC_DATA_DIR', SITE_ROOT . '/data');  // public : actualites.json, realisations.json
define('UPLOADS_DIR', SITE_ROOT . '/uploads');

require_once __DIR__ . '/storage.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/images.php';

// En-têtes de sécurité pour toutes les pages de l'administration
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Cross-Origin-Opener-Policy: same-origin');
header(
    "Content-Security-Policy: default-src 'self'; script-src 'self'; " .
    "style-src 'self'; img-src 'self' data:; base-uri 'self'; " .
    "form-action 'self'; frame-ancestors 'none'; object-src 'none'"
);

terranox_session_start();
