<?php

declare(strict_types=1);

/*
* Projet : Okovision - Supervision chaudiere OeKofen
* Fonctions utilitaires globales (échappement, sécurité)
*/

/**
 * URL d'une ressource locale avec sa date de modification : le navigateur recharge
 * le fichier dès qu'il change (pas de JS périmé après une mise à jour).
 */
function asset(string $path): string
{
    $file = dirname(__DIR__).'/'.$path;

    return $path.(is_file($file) ? '?v='.filemtime($file) : '');
}

/**
 * Échappe une valeur pour affichage HTML sécurisé.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
