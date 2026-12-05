<?php
/*
 * Projet : Okovision - Supervision chaudiere OeKofen
 * Auteur : skydarc
 * Utilisation commerciale interdite sans mon accord
 *
 * Relaie la réponse /all? de la chaudière (firmware V4) à la page temps réel.
 */

// Appel web direct : session ouverte exigee
require __DIR__ . '/require_login.php';

$config = json_decode((string) file_get_contents(__DIR__ . '/../../config.json'), true);

$ch = curl_init('http://' . $config['chaudiere'] . ':' . $config['port_json'] . '/' . $config['password_json'] . '/all?');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT        => 10,
]);
$raw  = curl_exec($ch);
$data = ($raw !== false && curl_getinfo($ch, CURLINFO_HTTP_CODE) === 200)
    ? mb_convert_encoding($raw, 'UTF-8', 'ISO-8859-1')
    : '';

if (is_array(json_decode($data, true))) {
    echo json_encode(['response' => true, 'data' => $data], JSON_HEX_AMP);
} else {
    echo json_encode(['response' => false]);
}
