<?php
declare(strict_types=1);

/*
 * Renouvellement des secrets de l'application (v2.7)
 * ──────────────────────────────────────────────────
 * Remplace, dans config/secrets.php, le TOKEN (API Home Assistant), le CRON_TOKEN
 * et le mot de passe de l'utilisateur de la base (changé par la base elle-même :
 * SET PASSWORD, autorisé à tout utilisateur pour son propre compte). Les nouvelles valeurs ne sont affichées que si
 * l'option « show » est demandée.
 *
 *   php rotate_secrets.php [token] [cron] [db] [show]     (par défaut : token cron db)
 *   rotate_secrets.php?what=token,cron,db&show=1           (session ouverte exigée)
 *
 * Pensez aux consommateurs : la tâche planifiée (en-tête X-Cron-Token) et
 * l'intégration Home Assistant (12 premiers caractères du TOKEN).
 */

require_once __DIR__ . '/_include/require_cli_or_login.php';
require_once __DIR__ . '/_include/chemins.php';

header('Content-Type: text/plain; charset=utf-8');

$fail = static function (string $msg): never {
    http_response_code(500);
    echo $msg . PHP_EOL;
    exit(1);
};

$args = PHP_SAPI === 'cli' ? array_slice($_SERVER['argv'] ?? [], 1)
    : array_merge(explode(',', (string) ($_GET['what'] ?? '')), isset($_GET['show']) ? ['show'] : []);
$show = in_array('show', $args, true);
$what = array_values(array_intersect(['token', 'cron', 'db'], $args)) ?: ['token', 'cron', 'db'];

$file = OKO_CONFIG_DIR . '/secrets.php';
if (!is_file($file)) {
    $fail('secrets.php introuvable.');
}

require $file;
$src = (string) file_get_contents($file);
$new = [];

$replace = static function (string $key, string $value) use (&$src, $fail): void {
    $count = 0;
    $src   = preg_replace(
        '/^DEFINE\(\'' . $key . '\',\s*\'[^\']*\'\s*\)/m',
        "DEFINE('" . $key . "','" . $value . "')",
        $src,
        1,
        $count
    ) ?? $src;
    if ($count !== 1) {
        $fail($key . ' introuvable dans secrets.php.');
    }
};

if (in_array('token', $what, true)) {
    $new['TOKEN'] = bin2hex(random_bytes(20));
    $replace('TOKEN', $new['TOKEN']);
}
if (in_array('cron', $what, true)) {
    $new['CRON_TOKEN'] = bin2hex(random_bytes(20));
    $replace('CRON_TOKEN', $new['CRON_TOKEN']);
}

$oldDbPass = null;
if (in_array('db', $what, true)) {
    $oldDbPass      = BDD_PASS;
    // La base impose majuscules, minuscules, chiffres et caractères spéciaux.
    $pick = static fn (string $set): string => $set[random_int(0, strlen($set) - 1)];
    $sets = ['ABCDEFGHJKLMNPQRSTUVWXYZ', 'abcdefghijkmnopqrstuvwxyz', '23456789', '!#%*+-.=@^_'];
    $chars = array_map($pick, $sets);
    for ($i = count($chars); $i < 28; ++$i) {
        $chars[] = $pick(implode('', $sets));
    }
    shuffle($chars);
    $new['BDD_PASS'] = implode('', $chars);
    $replace('BDD_PASS', $new['BDD_PASS']);
}

$tmp = $file . '.tmp';
if (file_put_contents($tmp, $src, LOCK_EX) === false || !chmod($tmp, 0640)) {
    $fail('Écriture impossible dans le dossier config.');
}

if ($oldDbPass !== null) {
    mysqli_report(MYSQLI_REPORT_OFF);
    $db = new mysqli(BDD_IP, BDD_USER, $oldDbPass, BDD_SCHEMA);
    $ok = !$db->connect_errno;
    $why = $ok ? '' : 'connexion : ' . $db->connect_error;
    if ($ok && !$db->query("SET PASSWORD = PASSWORD('" . $db->real_escape_string($new['BDD_PASS']) . "')")) {
        $ok  = false;
        $why = 'requête : ' . $db->error;
    }
    if (!$ok) {
        @unlink($tmp);
        $fail('Changement du mot de passe de la base refusé (' . $why . ') : rien n\'a été modifié.');
    }
    if (!rename($tmp, $file)) {
        $db->query("SET PASSWORD = PASSWORD('" . $db->real_escape_string($oldDbPass) . "')");
        @unlink($tmp);
        $fail('Remplacement de secrets.php impossible : ancien mot de passe de la base rétabli.');
    }
    $check = new mysqli(BDD_IP, BDD_USER, $new['BDD_PASS'], BDD_SCHEMA);
    echo 'Connexion à la base avec le nouveau mot de passe : ' . ($check->connect_errno ? 'ÉCHEC' : 'ok') . PHP_EOL;
} elseif (!rename($tmp, $file)) {
    @unlink($tmp);
    $fail('Remplacement de secrets.php impossible.');
}

foreach ($new as $key => $value) {
    echo $key . ' renouvelé' . ($show ? ' : ' . $value : '') . PHP_EOL;
}
if (isset($new['CRON_TOKEN'])) {
    echo 'À faire : mettre à jour l\'en-tête X-Cron-Token de la tâche planifiée.' . PHP_EOL;
}
if (isset($new['TOKEN'])) {
    echo 'À faire : mettre à jour le jeton de l\'intégration Home Assistant (12 premiers caractères du TOKEN).' . PHP_EOL;
}
