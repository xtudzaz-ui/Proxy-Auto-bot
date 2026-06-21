<?php

$cfg = include __DIR__ . '/config.php';
$repoPath = $cfg['KHOPROXY'];
$pool     = $cfg['POOL_SIZE'];
$timeout  = $cfg['HTTP_TIMEOUT'];
$max      = $cfg['MAX_BYTES'];

if (!file_exists($repoPath) || filesize($repoPath) === 0) exit(0);

$lines = file($repoPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
if (!$lines) exit(0);

$live = [];

$chunks = array_chunk($lines, $pool);

foreach ($chunks as $chunk) {
    $multi = curl_multi_init();
    $handles = [];

    foreach ($chunk as $p) {
        $ch = curl_init('http://httpbin.org/ip');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_PROXY          => $p,
            CURLOPT_PROXYTYPE      => CURLPROXY_HTTP,
            CURLOPT_FAILONERROR    => false,
            CURLOPT_HEADER         => false,

            CURLOPT_CONNECTTIMEOUT => $timeout,
            CURLOPT_TIMEOUT        => $timeout * 2,
        ]);
        curl_multi_add_handle($multi, $ch);
        $handles[(int)$ch] = ['h' => $ch, 'p' => $p];
    }

    $running = null;
    do {
        curl_multi_exec($multi, $running);
        curl_multi_select($multi, 0.5);
    } while ($running && $running > 0);

    foreach ($handles as $info) {
        $ch    = $info['h'];
        $p     = $info['p'];
        $inf   = curl_getinfo($ch);
        $errno = curl_errno($ch);

        curl_multi_remove_handle($multi, $ch);
        curl_close($ch);

        $isLive = false;
        if ($errno === 0) {
            $code = $inf['http_code'] ?? 0;
            if (in_array($code, [200, 202, 500, 502, 503, 504], true)) {
                $isLive = true;
            }
        }

        if ($isLive) {
            $live[] = $p;
            echo " [vL] {$p} • LIVE\n";
        } else {
            echo " [BAD] {$p} • BAD\n";
        }
    }

    curl_multi_close($multi);
}

$out  = [];
$size = 0;

foreach ($live as $p) {
    $line = $p . PHP_EOL;
    if ($size + strlen($line) > $max) break;
    $out[] = $p;
    $size += strlen($line);
}

$temp = $repoPath . '.tmp';
file_put_contents(
    $temp,
    implode(PHP_EOL, $out) . (count($out) ? PHP_EOL : ''),
    LOCK_EX
);
rename($temp, $repoPath);
?>