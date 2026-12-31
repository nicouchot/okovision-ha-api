<?php
/*
 * Projet : Okovision - Supervision chaudiere OeKofen
 *
 * Contrôle d'accès des scripts de bin_v4 : un appel web direct exige une session
 * ouverte. Les inclusions depuis cron.php / cron2.php ne sont pas concernées.
 */

$entryScript = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');

if (PHP_SAPI !== 'cli' && ($entryScript === false || dirname($entryScript) === __DIR__)) {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (empty($_SESSION['logged'])) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['response' => false, 'success' => false, 'error' => 'unauthorized']);
        exit;
    }

    require_once __DIR__.'/../csrf.php';
    oko_csrf_require((string) ($_SESSION['sid'] ?? ''));

    session_write_close();
}

unset($entryScript);
