<?php 
/*
* Projet : Okovision - Supervision chaudiere OeKofen
* Auteur : skydarc
* Utilisation commerciale interdite sans mon accord
*/

// Appel web direct : session ouverte exigee
require __DIR__ . '/require_login.php';


	require_once __DIR__ . '/../chemins.php';
	$config = oko_read_config();
	DEFINE('CHAUDIERE',$config['chaudiere']);
	DEFINE('PORT_JSON',$config['port_json']); 
	DEFINE('PASSWORD_JSON',$config['password_json']);
	
	require_once __DIR__ . '/../csrf.php';
	oko_require_post();

	$id  = (string) ($_POST['id'] ?? '');
	$val = (string) ($_POST['val'] ?? '');

	// Valeurs insérées dans l'URL de la chaudière : formats stricts
	if (!preg_match('/^[A-Za-z0-9_.\[\]-]{1,64}$/D', $id) || !is_numeric($val)) {
		http_response_code(400);
		echo 'invalid';
		exit;
	}
	
	$ch = curl_init('http://'.CHAUDIERE.':'.PORT_JSON.'/'.PASSWORD_JSON.'/'.$id.'='.$val);
	curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type:application/json charset=UTF-8'));

	// Return response instead of outputting
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

	$capt = mb_convert_encoding(curl_exec($ch), 'UTF-8', 'ISO-8859-1');
	echo $capt;
?>