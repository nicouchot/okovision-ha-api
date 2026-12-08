<?php
/*
 * Projet : Okovision - Supervision chaudiere OeKofen
 *
 * Garde des scripts de maintenance (migration, mise à jour) : lancement en ligne
 * de commande, ou appel web avec une session ouverte (401 sinon).
 */

if (PHP_SAPI !== 'cli') {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (empty($_SESSION['logged'])) {
        http_response_code(401);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'unauthorized';
        exit;
    }

    session_write_close();
}
