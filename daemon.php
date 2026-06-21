<?php

$cfg = include __DIR__ . '/config.php';
@mkdir($cfg['TMP_DIR'], 0777, true);
$raw = $cfg['PROXY_NEW'];
$max = $cfg['MAX_BYTES'];
$sleep = $cfg['SLEEP_SEC'];

while (true) {
    
    if (!file_exists($raw) || filesize($raw) < $max) {
        
    $cmd = 'php ' . escapeshellarg(__DIR__ . '/fetcher.php');
        exec($cmd);
    }
    
    $cmd = 'php ' . escapeshellarg(__DIR__ . '/processor.php');
    exec($cmd);

    $cmd = 'php ' . escapeshellarg(__DIR__ . '/check_kho.php');
    exec($cmd);

    sleep($sleep);
}
?>