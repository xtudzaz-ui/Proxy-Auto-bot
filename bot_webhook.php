<?php

$cfg = include __DIR__ . '/config.php';
$BOT_TOKEN = $cfg['BOT_TOKEN'];

function tg_sendMessage($chat_id, $text) {
    global $BOT_TOKEN;
    $url = "https://api.telegram.org/bot{$BOT_TOKEN}/sendMessage";
    $post = ['chat_id'=>$chat_id,'text'=>$text,'parse_mode'=>'HTML'];
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_POST=>true, CURLOPT_RETURNTRANSFER=>true, CURLOPT_POSTFIELDS=>$post]);
    curl_exec($ch);
    curl_close($ch);
}

function tg_sendDocument($chat_id, $filePath, $caption='') {
    global $BOT_TOKEN;
    if (!file_exists($filePath)) return false;
    $url = "https://api.telegram.org/bot{$BOT_TOKEN}/sendDocument";
    $post = ['chat_id'=>$chat_id, 'caption'=>$caption, 'document'=>new CURLFile($filePath)];
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_POST=>true, CURLOPT_RETURNTRANSFER=>true, CURLOPT_POSTFIELDS=>$post]);
    $res = curl_exec($ch);
    curl_close($ch);
    return $res;
}

function is_admin($user_id) {
    global $cfg;
    if (!isset($cfg['ADMINS']) || !is_array($cfg['ADMINS'])) return false;
    return in_array((int)$user_id, array_map('intval', $cfg['ADMINS']), true);
}

$update = json_decode(file_get_contents('php://input'), true);
if (!$update) { echo 'ok'; exit; }

$message = $update['message'] ?? null;
if (!$message) { echo 'ok'; exit; }

$chat_id = $message['chat']['id'] ?? null;
$user_id = $message['from']['id'] ?? null;
$text = trim($message['text'] ?? '');

if (!$chat_id || !$user_id || $text === '') { echo 'ok'; exit; }

if (!is_admin($user_id)) {
    
    tg_sendMessage($chat_id, 'Bạn không có quyền sử dụng bot này.');
    echo 'ok'; exit;
}

if ($text === '/start') {
    tg_sendMessage($chat_id, 'Kích hoạt daemon...');

    $cmd = 'php ' . escapeshellarg(__DIR__ . '/daemon.php') . ' > /dev/null 2>&1 &';
    exec($cmd, $out, $rc);
    if ($rc === 0) {
        tg_sendMessage($chat_id, 'Daemon đã được khởi động (background). Dùng /khoproxy để lấy file proxy.');
    } else {
        tg_sendMessage($chat_id, 'Không thể khởi động daemon — thử chạy thủ công: php daemon.php');
    }
    echo 'ok'; exit;
}

if ($text === '/khoproxy') {

    @mkdir($cfg['TMP_DIR'], 0777, true);
    $khofile = $cfg['KHOPROXY'];
    $zip = $cfg['KHOPROXY_ZIP'];
    if (!file_exists($khofile) || filesize($khofile) === 0) {
        tg_sendMessage($chat_id, 'Kho proxy hiện đang rỗng.');
        echo 'ok'; exit;
    }

    if (file_exists($zip)) @unlink($zip);
    $za = new ZipArchive();
    if ($za->open($zip, ZipArchive::CREATE) === true) {
        $za->addFile($khofile, basename($khofile));
        $za->close();
        $count = count(file($khofile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES));
        tg_sendDocument($chat_id, $zip, "Kho proxy LIVE: {$count} proxies");
    } else {
        tg_sendMessage($chat_id, 'Không thể tạo file ZIP.');
    }
    echo 'ok'; exit;
}

tg_sendMessage($chat_id, 'Lệnh không nhận dạng. Dùng /start để khởi động daemon hoặc /khoproxy để nhận file proxy.');
echo 'ok';
?>
