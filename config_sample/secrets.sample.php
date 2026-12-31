<?php
/*
 * OkoVision - secrets et réglages d'environnement.
 * Modèle : copié par setup.php dans le dossier « config » (hors web, hors Git),
 * les ### sont remplacés à l'installation.
 */

DEFINE('DEBUG', false); //default -> false 
DEFINE('VIEW_DEBUG', false); //default -> false
DEFINE('BDD_IP','###_BDD_IP_###'); //default -> localhost
DEFINE('BDD_USER','###_BDD_USER_###');
DEFINE('BDD_PASS','###_BDD_PASS_###');
DEFINE('BDD_SCHEMA','###_BDD_SCHEMA_###'); //default -> okovision
DEFINE('FTP_SERVEUR', '###_FTP_SERVEUR_###'); 
DEFINE('FTP_USER', '###_FTP_USER_###'); 
DEFINE('FTP_PASS', '###_FTP_PASS_###');
DEFINE('REP_DEPOT', '###_FTP_DEPOT_###');
DEFINE('TOKEN','###_TOKEN_###');
DEFINE('CRON_TOKEN','###_CRON_TOKEN_###');
