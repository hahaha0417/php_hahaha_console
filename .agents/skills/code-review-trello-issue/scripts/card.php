<?php
declare(strict_types=1);

$args = array_slice($argv, 1);
$command = array_shift($args) ?? 'help';
if (in_array($command, ['help', '-h', '--help'], true)) {
    fwrite(STDOUT, "Usage: php card.php <command> CARD_ID_OR_URL [BEFORE_ACTION_ID]\n"
        . "Commands: card, actions, checklists, attachments\n"
        . "Example: php card.php card https://trello.com/c/abc12345/example\n"
        . "Actions return up to 100 entries; pass the oldest action ID as BEFORE_ACTION_ID for the next page.\n"
        . "Set TRELLO_API_KEY and TRELLO_TOKEN in the environment. PHP cURL is required.\n");
    exit(0);
}
if (!in_array($command, ['card', 'actions', 'checklists', 'attachments'], true) || count($args) < 1 || count($args) > 2 || ($command !== 'actions' && count($args) !== 1)) {
    fwrite(STDERR, "Provide a supported command and card ID or URL. Run help for usage.\n"); exit(2);
}
$target = $args[0];
if (preg_match('~^https://trello\.com/c/([A-Za-z0-9]+)(?:/[^?#]*)?(?:[?#].*)?$~i', $target, $matches)) { $target = $matches[1]; }
if (!preg_match('/^[A-Za-z0-9]+$/', $target)) { fwrite(STDERR, "Invalid Trello card ID or URL.\n"); exit(2); }
if (isset($args[1]) && !preg_match('/^[A-Za-z0-9]+$/', $args[1])) { fwrite(STDERR, "Invalid action cursor.\n"); exit(2); }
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
$url = rtrim($base, '/') . '/cards/' . rawurlencode($target);
if ($command !== 'card') { $url .= '/' . $command; }
if ($command === 'actions') { $url .= '?' . http_build_query(isset($args[1]) ? ['limit' => 100, 'before' => $args[1]] : ['limit' => 100], '', '&', PHP_QUERY_RFC3986); }
$headers = ['Accept: application/json', 'Authorization: OAuth oauth_consumer_key="' . rawurlencode($key) . '", oauth_token="' . rawurlencode($token) . '"'];
$curl = curl_init($url);
curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $headers,
    CURLOPT_FOLLOWLOCATION => false, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 30]);
$response = curl_exec($curl);
$status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
if ($response === false) { fwrite(STDERR, "Trello request failed: " . curl_error($curl) . "\n"); curl_close($curl); exit(1); }
curl_close($curl);
if ($status < 200 || $status >= 300) { fwrite(STDERR, "Trello request failed (HTTP $status).\n"); exit(1); }
fwrite(STDOUT, ($response !== '' ? $response : json_encode(['http_status' => $status])) . PHP_EOL);
