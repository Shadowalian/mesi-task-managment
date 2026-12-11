<?php

/**
 * Free-plan Railway sleeps services after ~5–10 minutes with no outbound traffic.
 * Touching Postgres on an interval keeps both the API and the database awake.
 */
$intervalSeconds = (int) (getenv('KEEPALIVE_INTERVAL_SECONDS') ?: 180);

fwrite(STDERR, "[keepalive] started; interval={$intervalSeconds}s\n");

while (true) {
    sleep(max(60, $intervalSeconds));

    try {
        $url = getenv('DATABASE_URL') ?: getenv('DB_URL') ?: '';
        if ($url === '') {
            fwrite(STDERR, "[keepalive] no DATABASE_URL; skipping\n");
            continue;
        }

        $parts = parse_url($url);
        if ($parts === false || empty($parts['host'])) {
            fwrite(STDERR, "[keepalive] invalid DATABASE_URL\n");
            continue;
        }

        $host = $parts['host'];
        $port = $parts['port'] ?? 5432;
        $db = isset($parts['path']) ? ltrim($parts['path'], '/') : '';
        $user = isset($parts['user']) ? urldecode($parts['user']) : null;
        $pass = isset($parts['pass']) ? urldecode($parts['pass']) : null;
        $query = [];
        if (! empty($parts['query'])) {
            parse_str($parts['query'], $query);
        }
        $sslmode = $query['sslmode'] ?? null;

        $dsn = sprintf('pgsql:host=%s;port=%d;dbname=%s', $host, $port, $db);
        if ($sslmode) {
            $dsn .= ';sslmode='.$sslmode;
        }

        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_TIMEOUT => 8,
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $pdo->query('select 1')->fetchColumn();
        fwrite(STDERR, '[keepalive] ok '.gmdate('c')."\n");
    } catch (Throwable $e) {
        fwrite(STDERR, '[keepalive] fail: '.$e->getMessage()."\n");
    }
}
