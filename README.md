Telegram Proxy Bot (PHP) - FINAL package
=======================================
Behavior implemented (as requested):
- Daemon runs 24/7: fetcher -> processor -> check_kho loop
- fetcher (timproxy): keeps filling proxy_moi.txt until its size >= MAX_BYTES (19.5MB),
  but it will fetch whenever proxy_moi.txt is below MAX_BYTES.
- processor (locproxy): takes a batch of proxies from proxy_moi.txt, checks them,
  removes those processed from proxy_moi.txt, and adds LIVE proxies to khoproxy.txt
  while ensuring khoproxy.txt does not exceed MAX_BYTES. If khoproxy is full, processor
  will still remove processed entries from proxy_moi but will not append beyond the cap.
- check_kho: validates proxies currently in khoproxy.txt and removes any that are bad.
- /start (webhook): start daemon in background
- /khoproxy (webhook): send current khoproxy.zip (zipped khoproxy.txt) and include count
- File locking used to prevent races; curl_multi used for concurrent checks.

Setup:
1. Edit config.php and set BOT_TOKEN and paths if desired.
2. Ensure PHP CLI available and extensions curl & zip enabled.
3. Give writable permissions to tmp directory.
4. Start daemon via systemd or via /start command in Telegram.

NOTE:
- Daemon is intended to run as a CLI background process (systemd recommended).
- Webhook endpoint should be used only to receive commands; long-running tasks are handled by the daemon.
