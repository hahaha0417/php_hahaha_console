<?php
declare(strict_types=1);

$args = array_slice($argv, 1);
$command = strtolower(array_shift($args) ?? 'help');
if (in_array($command, ['help', '-h', '--help'], true)) {
    fwrite(STDOUT, "Usage: php memcached.php COMMAND [arguments...]\n"
        . "       php memcached.php COMMAND --stdin  (read JSON argument array)\n"
        . "Commands: version, stats, get KEY, set/add/replace KEY VALUE EXPIRY [FLAGS],\n"
        . "          delete KEY, touch KEY EXPIRY, incr/decr KEY AMOUNT\n"
        . "Environment: MEMCACHED_HOST (127.0.0.1), MEMCACHED_PORT (11211),\n"
        . "MEMCACHED_TLS (1 enables TLS), MEMCACHED_TLS_CA (optional CA file).\n"
        . "Remote hosts require TLS and certificate validation. No SASL or client serialization.\n");
    exit(0);
}
$counts = ['version' => [0, 0], 'stats' => [0, 0], 'get' => [1, 1], 'set' => [3, 4],
    'add' => [3, 4], 'replace' => [3, 4], 'delete' => [1, 1], 'touch' => [2, 2], 'incr' => [2, 2], 'decr' => [2, 2]];
if (!isset($counts[$command])) { fwrite(STDERR, "Unsupported command. Run php memcached.php help.\n"); exit(2); }
if ($args === ['--stdin']) {
    $args = json_decode(stream_get_contents(STDIN));
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($args)) { fwrite(STDERR, "Provide a JSON argument array on stdin.\n"); exit(2); }
    foreach ($args as $i => $value) {
        if (!is_string($value) && !is_int($value)) { fwrite(STDERR, "Arguments must be strings or integers.\n"); exit(2); }
        $args[$i] = (string) $value;
    }
}
if (count($args) < $counts[$command][0] || count($args) > $counts[$command][1]) { fwrite(STDERR, "Wrong number of arguments.\n"); exit(2); }
if ($args && ($args[0] === '' || strlen($args[0]) > 250 || preg_match('/[\x00-\x20\x7f]/', $args[0]))) {
    fwrite(STDERR, "Invalid Memcached key.\n"); exit(2);
}
if (in_array($command, ['set', 'add', 'replace'], true)) {
    if (!ctype_digit($args[2]) || (isset($args[3]) && !ctype_digit($args[3]))) { fwrite(STDERR, "Expiry and flags must be nonnegative integers.\n"); exit(2); }
    $request = $command . ' ' . $args[0] . ' ' . ($args[3] ?? '0') . ' ' . $args[2] . ' ' . strlen($args[1]) . "\r\n" . $args[1] . "\r\n";
} else {
    if (in_array($command, ['touch', 'incr', 'decr'], true) && !ctype_digit($args[1])) { fwrite(STDERR, "Expiry or amount must be a nonnegative integer.\n"); exit(2); }
    $request = $command . ($args ? ' ' . implode(' ', $args) : '') . "\r\n";
}
$host = getenv('MEMCACHED_HOST') ?: '127.0.0.1';
$port = getenv('MEMCACHED_PORT') ?: '11211';
$tls = getenv('MEMCACHED_TLS') ?: '0';
if (!preg_match('/^[A-Za-z0-9.:-]+$/', $host) || !ctype_digit($port) || (int) $port < 1 || (int) $port > 65535 || !in_array($tls, ['0', '1'], true)) {
    fwrite(STDERR, "Invalid host, port or TLS setting.\n"); exit(2);
}
if ($tls !== '1' && !in_array(strtolower($host), ['127.0.0.1', '::1', 'localhost'], true)) { fwrite(STDERR, "Set MEMCACHED_TLS=1 for non-loopback hosts.\n"); exit(2); }
$ssl = ['verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $host];
$ca = getenv('MEMCACHED_TLS_CA');
if ($ca !== false && $ca !== '') { $ssl['cafile'] = $ca; }
$context = stream_context_create(['ssl' => $ssl]);
$socketHost = strpos($host, ':') !== false ? '[' . $host . ']' : $host;
$stream = @stream_socket_client(($tls === '1' ? 'tls://' : 'tcp://') . $socketHost . ':' . $port, $errno, $errstr, 5, STREAM_CLIENT_CONNECT, $context);
if (!$stream) { fwrite(STDERR, "Memcached connection failed: $errstr\n"); exit(1); }
stream_set_timeout($stream, 10);
try {
    $offset = 0;
    while ($offset < strlen($request)) {
        $sent = fwrite($stream, substr($request, $offset));
        if ($sent === false || $sent === 0) { throw new RuntimeException('Could not send request.'); }
        $offset += $sent;
    }
    $readLine = function () use ($stream) {
        $line = fgets($stream);
        if ($line === false || substr($line, -2) !== "\r\n") { throw new RuntimeException('Incomplete server response.'); }
        $line = substr($line, 0, -2);
        if (preg_match('/^(ERROR|CLIENT_ERROR|SERVER_ERROR)(?: |$)/', $line)) { throw new RuntimeException($line); }
        return $line;
    };
    $line = $readLine();
    if ($command === 'get') {
        if ($line === 'END') { $result = ['found' => false]; }
        else {
            if (!preg_match('/^VALUE ([^ ]+) ([0-9]+) ([0-9]+)$/', $line, $match) || $match[1] !== $args[0]) { throw new RuntimeException('Invalid value response.'); }
            $length = (int) $match[3]; $value = '';
            while (strlen($value) < $length) {
                $chunk = fread($stream, min(8192, $length - strlen($value)));
                if ($chunk === false || $chunk === '') { throw new RuntimeException('Incomplete value response.'); }
                $value .= $chunk;
            }
            $terminator = '';
            while (strlen($terminator) < 2) {
                $chunk = fread($stream, 2 - strlen($terminator));
                if ($chunk === false || $chunk === '') { throw new RuntimeException('Incomplete value terminator.'); }
                $terminator .= $chunk;
            }
            if ($terminator !== "\r\n" || $readLine() !== 'END') { throw new RuntimeException('Invalid value terminator.'); }
            $result = ['found' => true, 'flags' => (int) $match[2]];
            if (preg_match('//u', $value)) { $result['value'] = $value; }
            else { $result['value_base64'] = base64_encode($value); }
        }
    } elseif ($command === 'stats') {
        $result = [];
        while ($line !== 'END') {
            if (!preg_match('/^STAT ([^ ]+) (.*)$/', $line, $match)) { throw new RuntimeException('Invalid statistics response.'); }
            $result[$match[1]] = $match[2]; $line = $readLine();
        }
    } else { $result = ['response' => $line]; }
    $json = json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if ($json === false) { throw new RuntimeException('Could not encode result as JSON.'); }
    fwrite(STDOUT, $json . PHP_EOL);
    fclose($stream);
} catch (Throwable $error) {
    fclose($stream); fwrite(STDERR, "Memcached operation failed: " . $error->getMessage() . PHP_EOL); exit(1);
}
