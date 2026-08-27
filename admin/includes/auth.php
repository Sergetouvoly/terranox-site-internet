<?php
declare(strict_types=1);

/**
 * Authentification, session et anti-CSRF.
 * Un seul compte administrateur, créé une fois via install.php (jamais
 * de mot de passe généré ou connu par un tiers : l'utilisateur le choisit
 * lui-même dans le navigateur lors de la première visite de /admin/).
 */

function terranox_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/admin/',
        'domain'   => '',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_name('terranox_admin_sess');
    session_start();
}

function is_logged_in(): bool
{
    return !empty($_SESSION['admin_user']);
}

const ADMIN_IDLE_TIMEOUT = 7200; // 2 heures d'inactivité

function require_login(): void
{
    terranox_session_start();
    $lastActive = $_SESSION['admin_last_active'] ?? 0;
    if (!is_logged_in() || (time() - $lastActive) > ADMIN_IDLE_TIMEOUT) {
        $_SESSION = [];
        session_unset();
        session_destroy();
        header('Location: index.php?expired=1');
        exit;
    }
    $_SESSION['admin_last_active'] = time();
}

function csrf_token(): string
{
    terranox_session_start();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function csrf_check(): void
{
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || $token === '' || !hash_equals($_SESSION['csrf'] ?? '', $token)) {
        http_response_code(403);
        exit('Jeton de sécurité invalide ou expiré. Rechargez la page et réessayez.');
    }
}

/**
 * Limitation des tentatives de connexion par IP : 5 échecs -> blocage 5 min.
 * Stocké dans un fichier JSON privé (admin/data/login_attempts.json),
 * jamais accessible depuis le web (voir admin/.htaccess).
 */
function login_attempts_get(string $file, string $ip): array
{
    $all = read_json($file);
    return $all[$ip] ?? ['count' => 0, 'locked_until' => 0];
}

function login_attempts_save(string $file, string $ip, array $entry): void
{
    $all = read_json($file);
    $all[$ip] = $entry;
    // purge les entrées anciennes (> 24h) pour ne pas laisser grossir le fichier indéfiniment
    $now = time();
    foreach ($all as $k => $v) {
        if (($v['locked_until'] ?? 0) < $now - 86400 && ($v['count'] ?? 0) === 0) {
            unset($all[$k]);
        }
    }
    write_json($file, $all);
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
}
