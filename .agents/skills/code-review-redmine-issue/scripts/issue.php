<?php
declare(strict_types=1);

$args = array_slice($argv, 1);
if (!$args || in_array($args[0], ['help', '-h', '--help'], true)) {
    fwrite(STDOUT, "Usage: php issue.php ISSUE_ID\n"
        . "Reads issue details with journals, relations, children, changesets and attachments.\n"
        . "Set REDMINE_URL and REDMINE_API_KEY in the environment.\n"
        . "Requires PHP 7.4+ and cURL; Redmine REST API must be enabled.\n");
    exit(0);
}
if (count($args) !== 1 || !preg_match('/^[1-9][0-9]*$/', $args[0])) {
    fwrite(STDERR, "Provide one numeric Redmine issue ID.\n"); exit(2);
}
if (!extension_loaded('curl')) { fwrite(STDERR, "PHP cURL extension is required.\n"); exit(1); }
$base = getenv('REDMINE_URL');
$key = getenv('REDMINE_API_KEY');
if (!$base || !$key) { fwrite(STDERR, "Set REDMINE_URL and REDMINE_API_KEY in the environment.\n"); exit(2); }
$parts = parse_url($base);
if (!$parts || !isset($parts['scheme'], $parts['host']) || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment']) ||
    !($parts['scheme'] === 'https' || ($parts['scheme'] === 'http' && in_array(strtolower($parts['host']), ['localhost', '127.0.0.1', '[::1]'], true)))) {
    fwrite(STDERR, "REDMINE_URL must be HTTPS without credentials or query (HTTP allowed for loopback only).\n"); exit(2);
}
if (preg_match('/[\r\n]/', $key)) { fwrite(STDERR, "Invalid API key.\n"); exit(2); }
$query = http_build_query(['include' => 'journals,relations,children,changesets,attachments'], '', '&', PHP_QUERY_RFC3986);
$url = rtrim($base, '/') . '/issues/' . $args[0] . '.json?' . $query;
$curl = curl_init($url);
curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => ['Accept: application/json', 'X-Redmine-API-Key: ' . $key],
    CURLOPT_FOLLOWLOCATION => false, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 30]);
$response = curl_exec($curl);
$status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
if ($response === false) { fwrite(STDERR, "Redmine request failed: " . curl_error($curl) . "\n"); curl_close($curl); exit(1); }
curl_close($curl);
if ($status < 200 || $status >= 300) { fwrite(STDERR, "Redmine request failed (HTTP $status).\n"); exit(1); }
fwrite(STDOUT, ($response !== '' ? $response : json_encode(['http_status' => $status])) . PHP_EOL);
