<?php
// Developed By necogangteam.tech
return [
    'BOT_TOKEN' => '8889125103:AAE-o8sjdhcxZ0rPBdK3npQyCoLa4S3yuKM',
    'TMP_DIR' => __DIR__ . '/tmp',
    'PROXY_NEW' => __DIR__ . '/tmp/proxy_moi.txt',    // proxies freshly fetched (timproxy)
    'KHOPROXY' => __DIR__ . '/tmp/khoproxy.txt',     // repository of live proxies (kho)
    'KHOPROXY_ZIP' => __DIR__ . '/tmp/khoproxy.zip',
    'MAX_BYTES' => 20447232, // 19.5 MB limit
    'POOL_SIZE' => 120,      // concurrent checks
    'FETCH_ROUNDS' => 3,     // rounds per fetch loop
    'BATCH_SIZE' => 200,     // how many proxies to process per cycle
    'HTTP_TIMEOUT' => 10,    // seconds per proxy check
    'SLEEP_SEC' => 6,        // sleep between iterations
    'FETCH_URL' => 'https://api.proxyscrape.com/v2/?request=displayproxies&protocol=http&timeout=10000&country=all&ssl=all&anonymity=all',

    // --- ADMIN CONFIG ---
    // Thay số bên dưới bằng Telegram user id (số) của admin.
    // Bạn có thể để nhiều admin: [111111111,222222222]
    'ADMINS' => [8513151854],
];
?>
