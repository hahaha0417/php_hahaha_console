<?php
declare(strict_types=1);

$allowed = ['PING', 'SCAN', 'TYPE', 'TTL', 'PTTL', 'EXISTS', 'GET', 'MGET', 'STRLEN',
    'HGET', 'HMGET', 'HSCAN', 'HLEN', 'LRANGE', 'LLEN', 'SSCAN', 'SCARD', 'SISMEMBER',
    'ZSCAN', 'ZRANGE', 'ZCARD', 'ZSCORE', 'SET', 'DEL', 'UNLINK', 'EXPIRE', 'PEXPIRE',
    'PERSIST', 'HSET', 'HDEL', 'LPUSH', 'RPUSH', 'LPOP', 'RPOP', 'SADD', 'SREM', 'ZADD', 'ZREM'];
$args = array_slice($argv, 1);
$command = strtoupper(array_shift($args) ?? 'HELP');
if (in_array($command, ['HELP', '-H', '--HELP'], true)) {
    fwrite(STDOUT, "Usage: php redis.php COMMAND [arguments...]\n"
        . "       php redis.php COMMAND --stdin  (read a JSON array of arguments)\n"
        . "Commands: " . implode(', ', $allowed) . "\n"
        . "Environment: REDIS_HOST (default 127.0.0.1), REDIS_PORT (6379), REDIS_DB (0),\n"
        . "REDIS_USERNAME, REDIS_PASSWORD, REDIS_TLS (1 for TLS), REDIS_TLS_CA (optional CA file).\n"
        . "Remote hosts require TLS with certificate validation. Requires PHP redis extension.\n");
    exit(0);
}
if (!in_array($command, $allowed, true)) { fwrite(STDERR, "Unsupported command. Run php redis.php help.\n"); exit(2); }
if ($args === ['--stdin']) {
    $args = json_decode(stream_get_contents(STDIN));
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($args)) { fwrite(STDERR, "Provide a JSON array on stdin.\n"); exit(2); }
    foreach ($args as $i => $value) {
        if (!is_string($value) && !is_int($value) && !is_float($value)) { fwrite(STDERR, "Arguments must be strings or numbers.\n"); exit(2); }
        $args[$i] = (string) $value;
    }
}
if (!extension_loaded('redis')) { fwrite(STDERR, "PHP redis (phpredis) extension is required.\n"); exit(1); }
$host = getenv('REDIS_HOST') ?: '127.0.0.1';
$port = getenv('REDIS_PORT') ?: '6379';
$db = getenv('REDIS_DB') ?: '0';
$tls = getenv('REDIS_TLS') ?: '0';
if (!preg_match('/^[A-Za-z0-9.:-]+$/', $host) || !ctype_digit($port) || (int) $port < 1 || (int) $port > 65535 || !ctype_digit($db) || !in_array($tls, ['0', '1'], true)) {
    fwrite(STDERR, "Invalid Redis host, port, database, or TLS setting.\n"); exit(2);
}
if ($tls !== '1' && !in_array(strtolower($host), ['127.0.0.1', '::1', 'localhost'], true)) {
    fwrite(STDERR, "Set REDIS_TLS=1 for non-loopback hosts.\n"); exit(2);
}
$username = getenv('REDIS_USERNAME');
$password = getenv('REDIS_PASSWORD');
if ($username !== false && $username !== '' && ($password === false || $password === '')) {
    fwrite(STDERR, "REDIS_PASSWORD is required with REDIS_USERNAME.\n"); exit(2);
}
try {
    $redis = new Redis();
    $context = null;
    if ($tls === '1') {
        $context = ['stream' => ['verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $host]];
        $ca = getenv('REDIS_TLS_CA');
        if ($ca !== false && $ca !== '') { $context['stream']['cafile'] = $ca; }
    }
    if (!$redis->connect(($tls === '1' ? 'tls://' : '') . $host, (int) $port, 5.0, null, 0, 10.0, $context)) {
        throw new RuntimeException('Connection failed.');
    }
    if ($password !== false && $password !== '') {
        $credentials = $username !== false && $username !== '' ? [$username, $password] : $password;
        if (!$redis->auth($credentials)) { throw new RuntimeException('Authentication failed.'); }
    }
    if ((int) $db !== 0 && !$redis->select((int) $db)) { throw new RuntimeException('Could not select database.'); }
    $redis->clearLastError();
    $result = $redis->rawCommand($command, ...$args);
    $error = $redis->getLastError();
    if ($error !== null && $error !== false && $error !== '') { throw new RuntimeException($error); }
    $normalize = function ($value) use (&$normalize) {
        if (is_string($value) && !preg_match('//u', $value)) { return ['base64' => base64_encode($value), 'encoding' => 'base64']; }
        if (is_array($value)) { foreach ($value as $k => $v) { $value[$k] = $normalize($v); } }
        return $value;
    };
    $json = json_encode(['result' => $normalize($result)], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if ($json === false) { throw new RuntimeException('Could not encode result as JSON.'); }
    fwrite(STDOUT, $json . PHP_EOL);
    $redis->close();
} catch (Throwable $error) {
    fwrite(STDERR, "Redis operation failed: " . $error->getMessage() . PHP_EOL); exit(1);
}
