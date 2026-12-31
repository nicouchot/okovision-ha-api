<?php
/*
* Projet : Okovision - Supervision chaudiere OeKofen
* Auteur : skydarc
* Utilisation commerciale interdite sans mon accord
*/

declare(strict_types=1);

// Appel web direct : session ouverte exigee
require __DIR__ . '/require_login.php';


require_once __DIR__ . '/../csrf.php';
oko_require_post();

// Mot de passe en corps de requête (jamais dans l'URL ni les journaux d'accès)
$ip   = (string) ($_POST['ip']   ?? '');
$port = (string) ($_POST['port'] ?? '');
$mdp  = (string) ($_POST['mdp']  ?? '');
if ($ip === '' || $port === '' || $mdp === '') {
    echo json_encode(['response' => false, 'error' => 'missing_params']);
    exit;
}

// Ce test ne doit joindre qu'une chaudière du réseau local : adresse IPv4 privée,
// port numérique, mot de passe sans caractère d'URL.
// (NO_PRIV_RANGE n'accepte que les adresses publiques : on exige donc qu'il refuse celle-ci)
if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false
    || filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE) !== false
    || !ctype_digit($port) || (int) $port < 1 || (int) $port > 65535
    || preg_match('/^[A-Za-z0-9_.~-]{1,64}$/D', $mdp) !== 1) {
    echo json_encode(['response' => false, 'error' => 'invalid_params']);
    exit;
}

$errCode = 0;
$errStr  = '';
$fp = @fsockopen($ip, 80, $errCode, $errStr, 1);

if ($fp === false) {
    echo json_encode(['response' => false, 'error' => 'unreachable']);
    exit;
}
fclose($fp);

$resp = ['response' => false];

$ch = curl_init('http://'.$ip.':'.$port.'/'.$mdp.'/');
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type:application/json charset=UTF-8']);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$raw = curl_exec($ch);
curl_close($ch);

if ($raw === false) {
    echo json_encode(['response' => false, 'error' => 'curl_failed']);
    exit;
}

$json = mb_convert_encoding((string) $raw, 'UTF-8', 'ISO-8859-1');
$posV = strpos($json, '  V');

if ($posV === false) {
    echo json_encode(['response' => false, 'error' => 'bad_response']);
    exit;
}

$resp['version']  = substr($json, $posV + 3, 5);
$resp['response'] = true;

sleep(3);

$ch = curl_init('http://'.$ip.':'.$port.'/'.$mdp.'/all');
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type:application/json charset=UTF-8']);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$raw = curl_exec($ch);
curl_close($ch);

$resp['data'] = ($raw === false) ? '' : mb_convert_encoding((string) $raw, 'UTF-8', 'ISO-8859-1');

echo json_encode($resp, JSON_HEX_AMP);
