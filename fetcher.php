<?php

$cfg = include __DIR__ . '/config.php';
$url = $cfg['FETCH_URL'];
$rawPath = $cfg['PROXY_NEW'];
$repoPath = $cfg['KHOPROXY'];
$rounds = $cfg['FETCH_ROUNDS'];
@mkdir(dirname($rawPath), 0777, true);

$existing = [];
if (file_exists($rawPath)) {
    $l = file($rawPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($l as $ln) $existing[trim($ln)] = true;
}
if (file_exists($repoPath)) {
    $l = file($repoPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($l as $ln) $existing[trim($ln)] = true;
}

$fh = fopen($rawPath, 'a');
if (!$fh) exit(1);
for ($i=0;$i<$rounds;$i++) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>30]);
    $res = curl_exec($ch);
    curl_close($ch);
    if (!$res) { usleep(200000); continue; }
    $lines = preg_split('/\r\n|\r|\n/', $res);
    foreach ($lines as $ln) {
        $ln = trim($ln);
        if ($ln === '') continue;
        if (isset($existing[$ln])) continue;
        if (fwrite($fh, $ln . PHP_EOL) !== false) {
            $existing[$ln] = true;
        }
        clearstatcache(true, $rawPath);
        if (filesize($rawPath) >= $cfg['MAX_BYTES']) break 2;
    }
    usleep(200000);
}
fclose($fh);
?>