<?php
declare(strict_types=1);

$args = array_slice($argv, 1);
$command = array_shift($args) ?? 'help';
if (in_array($command, ['help', '-h', '--help'], true)) {
    fwrite(STDOUT, "Usage: php trello.php <command> [ID]\n"
        . "  me | boards | board ID | lists BOARD_ID | cards LIST_ID | card ID | actions CARD_ID\n"
        . "  create-card       Read JSON from stdin: {\"idList\":\"...\",\"name\":\"...\"}\n"
        . "  update-card ID    Read JSON from stdin: name, desc, idList, closed, due, dueComplete, pos\n"
        . "  comment CARD_ID   Read JSON from stdin: {\"text\":\"...\"}\n"
        . "Set TRELLO_API_KEY and TRELLO_TOKEN in the environment. PHP cURL is required.\n");
    exit(0);
}
$simple = ['me' => 'members/me', 'boards' => 'members/me/boards'];
$targets = ['board' => ['boards/', ''], 'lists' => ['boards/', '/lists'],
    'cards' => ['lists/', '/cards'], 'card' => ['cards/', ''], 'actions' => ['cards/', '/actions'],
    'update-card' => ['cards/', ''], 'comment' => ['cards/', '/actions/comments']];
$method = 'GET';
if (isset($simple[$command])) {
    if ($args) { fwrite(STDERR, "Unexpected arguments.\n"); exit(2); }
    $path = $simple[$command];
} elseif (isset($targets[$command])) {
    if (count($args) !== 1 || !preg_match('/^[A-Za-z0-9]+$/', $args[0])) {
        fwrite(STDERR, "Provide one valid Trello ID or short link.\n"); exit(2);
    }
    $path = $targets[$command][0] . rawurlencode($args[0]) . $targets[$command][1];
    if ($command === 'update-card') { $method = 'PUT'; }
    if ($command === 'comment') { $method = 'POST'; }
} elseif ($command === 'create-card') {
    if ($args) { fwrite(STDERR, "Unexpected arguments.\n"); exit(2); }
    $path = 'cards'; $method = 'POST';
} else {
    fwrite(STDERR, "Unsupported command. Run php trello.php help.\n"); exit(2);
}
$body = null;
if ($method !== 'GET') {
    $data = json_decode(stream_get_contents(STDIN));
    $allowed = $command === 'comment' ? ['text'] : ['name', 'desc', 'idList', 'closed', 'due', 'dueComplete', 'pos'];
    if (json_last_error() !== JSON_ERROR_NONE || !is_object($data) || count(get_object_vars($data)) === 0) {
        fwrite(STDERR, "Provide a nonempty JSON object on stdin.\n"); exit(2);
    }
    foreach ($data as $field => $value) {
        if (!in_array($field, $allowed, true) || (!is_scalar($value) && $value !== null)) {
            fwrite(STDERR, "Invalid field or value in JSON input.\n"); exit(2);
        }
    }
    if ($command === 'create-card' && (!isset($data->idList, $data->name) || !is_string($data->idList) || $data->idList === '' || !is_string($data->name) || $data->name === '')) {
        fwrite(STDERR, "Creating a card requires idList and name strings.\n"); exit(2);
    }
    if ($command === 'comment' && (!isset($data->text) || !is_string($data->text) || $data->text === '')) {
        fwrite(STDERR, "A comment requires a nonempty text string.\n"); exit(2);
    }
    foreach ($data as $field => $value) {
        if (is_bool($value)) { $data->$field = $value ? 'true' : 'false'; }
        elseif ($value === null) { $data->$field = ''; }
    }
    $body = http_build_query(get_object_vars($data), '', '&', PHP_QUERY_RFC3986);
}
if (!extension_loaded('curl')) { fwrite(STDERR, "PHP cURL extension is required.\n"); exit(1); }
$key = getenv('TRELLO_API_KEY');
$token = getenv('TRELLO_TOKEN');
if (!$key || !$token) { fwrite(STDERR, "Set TRELLO_API_KEY and TRELLO_TOKEN in the environment.\n"); exit(2); }
$base = getenv('TRELLO_API_BASE') ?: 'https://api.trello.com/1';
$parts = parse_url($base);
if (!$parts || !isset($parts['scheme'], $parts['host']) || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment']) ||
    !(($parts['scheme'] === 'https' && strtolower($parts['host']) === 'api.trello.com' && !isset($parts['port'])) ||
      ($parts['scheme'] === 'http' && in_array(strtolower($parts['host']), ['localhost', '127.0.0.1', '[::1]'], true)))) {
    fwrite(STDERR, "API base must use api.trello.com HTTPS or loopback HTTP for testing.\n"); exit(2);
}
$url = rtrim($base, '/') . '/' . $path;
$headers = ['Accept: application/json', 'Authorization: OAuth oauth_consumer_key="' . rawurlencode($key) . '", oauth_token="' . rawurlencode($token) . '"'];
if ($body !== null) { $headers[] = 'Content-Type: application/x-www-form-urlencoded'; }
$curl = curl_init($url);
$options = [CURLOPT_RETURNTRANSFER => true, CURLOPT_CUSTOMREQUEST => $method, CURLOPT_HTTPHEADER => $headers,
    CURLOPT_FOLLOWLOCATION => false, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 30];
if ($body !== null) { $options[CURLOPT_POSTFIELDS] = $body; }
curl_setopt_array($curl, $options);
$response = curl_exec($curl);
$status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
if ($response === false) { fwrite(STDERR, "Trello request failed: " . curl_error($curl) . "\n"); curl_close($curl); exit(1); }
curl_close($curl);
if ($status < 200 || $status >= 300) { fwrite(STDERR, "Trello request failed (HTTP $status).\n"); exit(1); }
fwrite(STDOUT, ($response !== '' ? $response : json_encode(['http_status' => $status])) . PHP_EOL);
