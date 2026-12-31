<?php
declare(strict_types=1);

/*
 * Migration de la configuration vers le dossier « config » (v2.7)
 * ───────────────────────────────────────────────────────────────
 * Avant : secrets dans www/config.php (hors Git), réglages dans www/config.json.
 * Après : config/secrets.php et config/config.json, au-dessus du dossier web.
 *
 * Avant de mettre à jour le code, renommer l'ancien www/config.php en
 * www/config.php.legacy (le nouveau config.php est versionné et sans secret).
 * À lancer une fois, en CLI ou depuis le navigateur avec une session ouverte.
 * Les anciens fichiers ne sont pas supprimés : le faire après vérification.
 */

require_once __DIR__ . '/_include/require_cli_or_login.php';
require_once __DIR__ . '/_include/chemins.php';

header('Content-Type: text/plain; charset=utf-8');

$moved  = ['DEBUG', 'VIEW_DEBUG', 'BDD_IP', 'BDD_USER', 'BDD_PASS', 'BDD_SCHEMA',
           'FTP_SERVEUR', 'FTP_USER', 'FTP_PASS', 'REP_DEPOT', 'TOKEN', 'CRON_TOKEN'];
$legacy = null;

foreach ([OKO_ROOT . '/config.php.legacy', OKO_ROOT . '/config.php'] as $candidate) {
    if (is_file($candidate) && str_contains((string) file_get_contents($candidate), "DEFINE('BDD_PASS'")) {
        $legacy = $candidate;
        break;
    }
}

$fail = static function (string $msg): never {
    http_response_code(500);
    echo $msg . PHP_EOL;
    exit(1);
};

if ($legacy === null) {
    $fail('Ancienne configuration introuvable (config.php.legacy).');
}
if (!is_file(OKO_ROOT . '/config.json')) {
    $fail('config.json introuvable dans le dossier web.');
}
if (is_file(OKO_CONFIG_DIR . '/secrets.php') || is_file(OKO_CONFIG_DIR . '/config.json')) {
    $fail('Le dossier config contient déjà une configuration : rien n\'est écrasé.');
}
if (!is_dir(OKO_CONFIG_DIR) && !mkdir(OKO_CONFIG_DIR, 0750, true)) {
    $fail('Impossible de créer le dossier config (open_basedir ou droits).');
}

$src  = (string) file_get_contents($legacy);
$out  = "<?php\n/*\n * OkoVision - secrets et réglages d'environnement.\n"
      . " * Fichier hors du dossier web et hors Git : ne jamais le publier.\n */\n\n";
$done = [];

foreach ($moved as $key) {
    if (preg_match('/^DEFINE\(\'' . $key . '\',.*$/m', $src, $m) === 1) {
        $out   .= $m[0] . "\n";
        $done[] = $key;
    }
}

if (file_put_contents(OKO_CONFIG_DIR . '/secrets.php', $out) === false
    || !copy(OKO_ROOT . '/config.json', OKO_CONFIG_DIR . '/config.json')) {
    $fail('Écriture dans le dossier config impossible.');
}
chmod(OKO_CONFIG_DIR . '/secrets.php', 0640);
chmod(OKO_CONFIG_DIR . '/config.json', 0640);

echo 'Configuration copiée vers le dossier config.' . PHP_EOL;
echo 'Constantes reprises : ' . implode(', ', $done) . PHP_EOL;
echo 'Constantes absentes : ' . (implode(', ', array_diff($moved, $done)) ?: 'aucune') . PHP_EOL;
echo 'Anciens fichiers conservés : ' . basename($legacy) . ' et config.json (à supprimer après vérification).' . PHP_EOL;
