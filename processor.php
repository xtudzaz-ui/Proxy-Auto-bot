<?php
$cfg = include __DIR__ . '/config.php';

$rawPath  = $cfg['PROXY_NEW'];
$repoPath = $cfg['KHOPROXY'];
$batch    = $cfg['BATCH_SIZE'];
$timeout  = $cfg['HTTP_TIMEOUT'];
$max      = $cfg['MAX_BYTES'];

if (!file_exists($rawPath) || filesize($rawPath) === 0) {
    exit(0);
}

$lines = file($rawPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
if (!$lines) exit(0);

$toProcess = array_slice($lines, 0, $batch);
$remaining = array_slice($lines, $batch);

$tmp = $rawPath . '.tmp';
file_put_contents(
    $tmp,
    implode(PHP_EOL, $remaining) . (count($remaining) ? PHP_EOL : ''),
    LOCK_EX
);
rename($tmp, $rawPath);

$multi = curl_multi_init();
$handles = [];

foreach ($toProcess as $proxy) {
    $ch = curl_init('http://httpbin.org/ip');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_PROXY          => $proxy,
        CURLOPT_PROXYTYPE      => CURLPROXY_HTTP,
        CURLOPT_HEADER         => false,
        CURLOPT_FAILONERROR    => false,
        CURLOPT_CONNECTTIMEOUT => $timeout,
        CURLOPT_TIMEOUT        => $timeout * 2,
    ]);

    curl_multi_add_handle($multi, $ch);
    $handles[(int)$ch] = ['h' => $ch, 'p' => $proxy];
}

$running = null;
do {
    curl_multi_exec($multi, $running);
    curl_multi_select($multi, 0.5);
} while ($running > 0);

@mkdir(dirname($repoPath), 0777, true);
$repoFH = fopen($repoPath, 'a+');
if (!$repoFH) {
    curl_multi_close($multi);
    exit(1);
}

foreach ($handles as $info) {
    $ch    = $info['h'];
    $proxy = $info['p'];

    $content = curl_multi_getcontent($ch);
    $infoCurl = curl_getinfo($ch);
    $errno = curl_errno($ch);

    curl_multi_remove_handle($multi, $ch);
    curl_close($ch);

    $isLive = false;
    if ($errno === 0) {
        $code = $infoCurl['http_code'] ?? 0;
        if (in_array($code, [200, 202, 500, 502, 503, 504], true)) {
            $isLive = true;
        }
    }

    if ($isLive) {
        $ip = explode(':', $proxy)[0];
        $location = 'Unknown/Unknown';

        $loc = curl_init("http://ip-api.com/json/{$ip}?fields=status,country,city");
        curl_setopt_array($loc, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT        => 5,
        ]);
        $locRes = curl_exec($loc);
        curl_close($loc);

        if ($locRes !== false) {
            $json = json_decode($locRes, true);
            if (is_array($json) && ($json['status'] ?? '') === 'success') {
                $location = ($json['country'] ?? 'Unknown') . '/' . ($json['city'] ?? 'Unknown');
            }
        }

        echo " [vL] {$proxy} • {$location} • LIVE\n";

        flock($repoFH, LOCK_EX);
        clearstatcache(true, $repoPath);

        $currentSize = file_exists($repoPath) ? filesize($repoPath) : 0;
        $line = $proxy . PHP_EOL;

        if ($currentSize + strlen($line) <= $max) {
            $exists = false;
            rewind($repoFH);
            while (($l = fgets($repoFH)) !== false) {
                if (trim($l) === $proxy) {
                    $exists = true;
                    break;
                }
            }
            if (!$exists) {
                fwrite($repoFH, $line);
            }
        }

        flock($repoFH, LOCK_UN);
    } else {
        echo " [BAD] {$proxy} • Unknown/Unknown • BAD\n";
    }
}

fclose($repoFH);
curl_multi_close($multi);
