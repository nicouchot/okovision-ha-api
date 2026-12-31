<?php

/*
* Projet : Okovision - Supervision chaudiere OeKofen
* Auteur : Stawen Dronek
* Utilisation commerciale interdite sans mon accord.
*
* Dispatcher ajax minimal : valide la requête, résout la route via
* _include/ajax_routes.php, exécute la closure correspondante.
*/

include_once 'config.php';

// Réponses ajax = JSON pur. Les warnings/deprecations PHP affichés dans le
// corps HTTP corrompent la réponse JSON et cassent jQuery .done(). On force
// donc display_errors=0 sur ce dispatcher ; les erreurs restent loguées via
// log_errors=1 et les exceptions sont capturées plus bas.
ini_set('display_errors', '0');

set_exception_handler(function(\Throwable $e): void {
    header('Content-type: text/json; charset=utf-8');
    echo json_encode(['response' => false, 'debug' => $e->getMessage().' in '.$e->getFile().':'.$e->getLine()]);
});


function is_ajax(): bool
{
    return isset($_SERVER['HTTP_X_REQUESTED_WITH'])
        && 'xmlhttprequest' === strtolower($_SERVER['HTTP_X_REQUESTED_WITH']);
}

function is_valid(): bool
{
    return isset($_GET['sid'])
        && 0 === strcmp(session::getInstance()->getVar('sid'), $_GET['sid']);
}

if (!is_ajax()) {
    echo '<pre>xmlhttprequest needed ! </pre>';

    return;
}

if (!is_valid()) {
    header('Content-type: text/json; charset=utf-8');
    echo '{"response": false,"sessionToken": "invalid"}';

    return;
}

if (!isset($_GET['type'], $_GET['action'])) {
    return;
}

$routes = require __DIR__.'/_include/ajax_routes.php';
$type = $_GET['type'];
$action = $_GET['action'];

// Le jeton sid est remis à tout visiteur : hors de cette liste, une session ouverte est exigée.
$publicActions = [
    'admin' => ['login', 'logout', 'getSaisons'],
    'rendu' => [
        'getGraphe', 'getGrapheData', 'getIndicByDay', 'getIndicByMonth', 'getStockStatus',
        'getAshtrayStatus', 'getHistoByMonth', 'getTotalSaison', 'getSyntheseSaison',
        'getSyntheseSaisonTable', 'getAnnotationByDay',
    ],
];

if (!in_array($action, $publicActions[$type] ?? [], true) && !session::getInstance()->getVar('logged')) {
    http_response_code(401);
    header('Content-type: text/json; charset=utf-8');
    echo '{"response": false,"error": "unauthorized"}';

    return;
}

// Mot de passe d'installation encore en place : seul le changement de mot de passe (et la sortie) est permis.
if (session::getInstance()->getVar('mustChangePass') && !in_array($action, ['changePassword', 'logout'], true)) {
    http_response_code(403);
    header('Content-type: text/json; charset=utf-8');
    echo '{"response": false,"error": "password_change_required"}';

    return;
}

if (isset($routes[$type][$action]) && $routes[$type][$action] instanceof Closure) {
    $routes[$type][$action]();
}
