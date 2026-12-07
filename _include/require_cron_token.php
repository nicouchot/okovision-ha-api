<?php
/*
 * Projet : Okovision - Supervision chaudiere OeKofen
 *
 * Garde de cron.php : ligne de commande, ou appel web portant l'en-tête
 * X-Cron-Token égal à la constante CRON_TOKEN de config.php (403 sinon).
 * Sans CRON_TOKEN défini, l'appel web est refusé.
 */

if (PHP_SAPI !== 'cli') {
    $given = (string) ($_SERVER['HTTP_X_CRON_TOKEN'] ?? '');

    if (!defined('CRON_TOKEN') || CRON_TOKEN === '' || !hash_equals((string) CRON_TOKEN, $given)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'forbidden';
        exit;
    }
}
