<?php
/*
 * Projet : Okovision - Supervision chaudiere OeKofen
 *
 * Emplacements de l'application. La configuration (secrets.php et config.json)
 * vit dans le dossier « config », frère du dossier web : elle n'est jamais servie.
 *
 *   <hôte>/config/   secrets.php, config.json   (hors web, hors Git)
 *   <hôte>/www/      dépôt Git, racine web
 *
 * La variable d'environnement OKO_CONFIG_DIR remplace l'emplacement par défaut
 * (tests, installations atypiques).
 */

if (!defined('OKO_ROOT')) {
    define('OKO_ROOT', dirname(__DIR__));
    define('OKO_CONFIG_DIR', rtrim((string) (getenv('OKO_CONFIG_DIR') ?: dirname(OKO_ROOT).'/config'), '/'));
}

if (!function_exists('oko_installed')) {
    /** L'application est installée quand secrets.php existe. */
    function oko_installed(): bool
    {
        return is_file(OKO_CONFIG_DIR.'/secrets.php');
    }

    /** Contenu de config.json (tableau vide si absent ou illisible). */
    function oko_read_config(): array
    {
        $raw = @file_get_contents(OKO_CONFIG_DIR.'/config.json');
        $cf  = is_string($raw) ? json_decode($raw, true) : null;

        return is_array($cf) ? $cf : [];
    }
}

/*
 * HSTS : en HTTPS, le navigateur n'utilisera plus que HTTPS pour ce site (6 mois).
 * Ni sous-domaines ni preload : le domaine héberge d'autres sites.
 */
if (PHP_SAPI !== 'cli' && !headers_sent()
    && ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')) {
    header('Strict-Transport-Security: max-age=15552000');
}
