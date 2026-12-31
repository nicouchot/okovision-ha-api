<?php
declare(strict_types=1);

/*
 * Migration v3 – Table du verrouillage temporaire de connexion (v2.7)
 * ───────────────────────────────────────────────────────────────────
 * Crée oko_login_attempt (échecs de connexion par identifiant et adresse IP).
 *
 * Idempotent : sans effet si la table existe. À lancer une fois après mise à jour,
 * en CLI ou depuis le navigateur avec une session ouverte (401 sinon).
 * Tant que la table n'existe pas, la connexion fonctionne mais sans verrouillage.
 */

require_once __DIR__ . '/_include/require_cli_or_login.php';
include_once __DIR__ . '/config.php';

$db = new mysqli(BDD_IP, BDD_USER, BDD_PASS, BDD_SCHEMA);
$db->set_charset('utf8');

echo '<pre>';
echo '=== Migration v3 – Verrouillage de connexion ===' . PHP_EOL;

$db->query(
    'CREATE TABLE IF NOT EXISTS oko_login_attempt (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        user VARCHAR(64) NOT NULL,
        ip VARCHAR(45) NOT NULL,
        attempted_at INT UNSIGNED NOT NULL,
        PRIMARY KEY (id),
        KEY idx_user_ip_time (user, ip, attempted_at)
    ) ENGINE=MYISAM DEFAULT CHARSET=utf8'
);
echo 'Table oko_login_attempt : OK' . PHP_EOL;

echo 'Terminé.' . PHP_EOL;
echo '</pre>';
