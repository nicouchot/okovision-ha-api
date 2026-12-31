<?php
/*****************************************************
* Projet : Okovision - Supervision chaudiere OeKofen
* Auteur : Stawen Dronek
* Utilisation commerciale interdite sans mon accord
******************************************************/

// Configuration : voir _include/chemins.php. Les secrets (base de données, jetons,
// FTP) sont dans secrets.php, hors du dossier web et hors Git.
require_once __DIR__.'/_include/chemins.php';

if (!oko_installed()) {
   header("Location: setup.php");
   exit;
}

require OKO_CONFIG_DIR.'/secrets.php';
require __DIR__.'/_include/autoloader.class.php';
Autoloader::register();

$config = oko_read_config();

/* You can Touch */

//affiche les lignes de debug dans les logs
//affiches les lignes de debug dans l'html

//ADRESS WEB de la Chaudiere
// exemple : 192.168.0.23
// si hebergement exterieur et que la chaudiere est accessible via l'exterieur => toto.ddns.net ou toto.ddns.net:<port>
DEFINE('CHAUDIERE',$config['chaudiere']);
DEFINE('PORT_JSON',$config['port_json']);
DEFINE('PASSWORD_JSON',$config['password_json']);
//MAILBOX
DEFINE('URL_MAIL',$config['url_mail']);
DEFINE('LOGIN_MAIL',$config['login_mail']);
DEFINE('PASSWORD_MAIL',$config['password_mail']);




//T°c de reference dans la maison, ici 20 °c
DEFINE('TC_REF', $config['tc_ref']); //default -> 20 //json
//apres une mesure, deduire le poids des epplet en gr fourni 
//par la vis sans fin vers le foyer pour 1 minutes de fonctionnement
DEFINE('POIDS_PELLET_PAR_MINUTE', $config['poids_pellet']); //default -> 150  //json
DEFINE('SURFACE_HOUSE', $config['surface_maison']); //default -> 150  //json
/***
* OPTIONNEL -> ceci peut etre laissé avec les valeurs par defaut
*/
//CONNEXION SERVER DISTANT pour consultation exterieur (optionnel) utile si SEND_TO_WEB est à true
// Activation/Desctivation de la recuperation du fichier sur la chaudiere
DEFINE('GET_CHAUDIERE_DATA_BY_IP', (int)($config['get_data_from_chaudiere'] ?? 0)); // 0 = USB, 1 = IP (CSV HTML), 2 = IP via JSON (firmware v4.00b)
// Activation/Desctivation du transfert du fichier de la chaudiere vers une autre serveur en + de celui hebergeant l'application.
DEFINE('SEND_TO_WEB', ($config['send_to_web']==1)?true:false); // default -> false //json
//
// Utilisation d'un silo
DEFINE('HAS_SILO', ($config['has_silo']==1)?true:false); // default -> true //json
DEFINE('SILO_SIZE', (isset($config['silo_size']))?$config['silo_size']:''); // kg
DEFINE('ASHTRAY', (isset($config['ashtray']))?$config['ashtray']:''); // kg
// Calcul énergétique pellet
DEFINE('PCI_PELLET',          !empty($config['pci_pellet']) ? (float)$config['pci_pellet'] : 4.90); // kWh/kg //json
DEFINE('RENDEMENT_CHAUDIERE', !empty($config['rendement'])  ? (float)$config['rendement']  : 89.50); // %       //json
/****
	DONT'T TOUCH
****/
//Parametres globaux
DEFINE('CONTEXT', OKO_ROOT);
date_default_timezone_set((isset($config['timezone']))?$config['timezone']:'Europe/Paris');

//configuration fichier d'echange
DEFINE('URL','/logfiles/pelletronic');
DEFINE('PATH','http://'.CHAUDIERE.URL.'/touch_');
DEFINE('EXTENTION','.csv');
DEFINE('CSVFILE',CONTEXT.'/_tmp/import.csv');
DEFINE('LOGFILE',CONTEXT.'/_logs/okovision.log');

//PARAMETRE BDD
DEFINE('CSV_DECIMAL',',');
DEFINE('CSV_SEPARATEUR',';');
DEFINE('BDD_DECIMAL','.');
//UNIQUE TOKEN ID
//TOKEN du cron : en-tête X-Cron-Token exigé par cron.php en appel web
//NEWPARAMUPDATE
?>