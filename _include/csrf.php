<?php
/*
 * Projet : Okovision - Supervision chaudiere OeKofen
 *
 * Jeton anti-CSRF : le jeton de session (variable sid, remise à la page par header.php)
 * doit revenir dans l'en-tête X-CSRF-Token de chaque requête ajax. Un site tiers ne
 * peut ni lire ce jeton ni ajouter cet en-tête à une requête inter-origines.
 */

function oko_csrf_valid(string $sessionToken): bool
{
    $sent = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');

    return $sessionToken !== '' && $sent !== '' && hash_equals($sessionToken, $sent);
}

/** Refuse (403 JSON) un appel direct sans jeton valide ; $sessionToken = $_SESSION['sid']. */
function oko_csrf_require(string $sessionToken): void
{
    if (!oko_csrf_valid($sessionToken)) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['response' => false, 'success' => false, 'error' => 'csrf']);
        exit;
    }
}

/** Les actions qui modifient quelque chose n'acceptent que POST. */
function oko_require_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['response' => false, 'success' => false, 'error' => 'post_required']);
        exit;
    }
}
