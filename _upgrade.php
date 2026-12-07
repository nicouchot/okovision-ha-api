<?php

// Script inclus par AutoUpdate / simu_upgrade : jamais appelé directement.
if (!isset($this)) {
    http_response_code(403);
    exit;
}

ini_set('max_execution_time', 600);

$this->log->info("UPGRADE | {$version} | begin");
$t = new timeExec();

// BEGIN code upgrade

// END code upgrade

$this->log->info("UPGRADE | {$version} | end :".$t->getTime());

?> 