<?php
declare(strict_types=1);

$args = array_slice($argv, 1);
$command = array_shift($args) ?? 'help';
if (in_array($command, ['help', '-h', '--help'], true)) {
    fwrite(STDOUT, "Usage: php issue.php <issue|comments|changelog> ISSUE_KEY [startAt=N] [maxResults=N]\n"
        . "Example: php issue.php comments PROJECT-123 startAt=0 maxResults=50\n"
        . "Set JIRA_URL, JIRA_EMAIL and JIRA_API_TOKEN in the environment.\n"
        . "Requires PHP cURL and targets Jira Cloud REST API v3.\n");
    exit(0);
}
if (!in_array($command, ['issue', 'comments', 'changelog'], true) || !$args || count($args) > 3 || !preg_match('/^[A-Za-z][A-Za-z0-9_]*-[1-9][0-9]*$/', $args[0])) {
    fwrite(STDERR, "Provide a supported command and valid Jira issue key. Run help for usage.\n"); exit(2);
}
$issue = array_shift($args);
$query = [];
foreach ($args as $arg) {
    if ($command === 'issue' || !preg_match('/^(startAt|maxResults)=([0-9]+)$/', $arg, $match) || isset($query[$match[1]]) || ($match[1] === 'maxResults' && (int) $match[2] === 0)) {
        fwrite(STDERR, "Invalid pagination argument.\n"); exit(2);
    }
    $query[$match[1]] = $match[2];
}
if (!extension_loaded('curl')) { fwrite(STDERR, "PHP cURL extension is required.\n"); exit(1); }
$base = getenv('JIRA_URL');
$email = getenv('JIRA_EMAIL');
$token = getenv('JIRA_API_TOKEN');
if (!$base || !$email || !$token) { fwrite(STDERR, "Set JIRA_URL, JIRA_EMAIL and JIRA_API_TOKEN in the environment.\n"); exit(2); }
$parts = parse_url($base);
if (!$parts || !isset($parts['scheme'], $parts['host']) || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment']) ||
    !($parts['scheme'] === 'https' || ($parts['scheme'] === 'http' && in_array(strtolower($parts['host']), ['localhost', '127.0.0.1', '[::1]'], true)))) {
    fwrite(STDERR, "JIRA_URL must be HTTPS without credentials or query (HTTP allowed for loopback only).\n"); exit(2);
}
$suffix = $command === 'issue' ? '' : ($command === 'comments' ? '/comment' : '/changelog');
$url = rtrim($base, '/') . '/rest/api/3/issue/' . rawurlencode($issue) . $suffix
    . ($query ? '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986) : '');
$curl = curl_init($url);
curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => ['Accept: application/json'],
    CURLOPT_HTTPAUTH => CURLAUTH_BASIC, CURLOPT_USERPWD => $email . ':' . $token,
    CURLOPT_FOLLOWLOCATION => false, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 30]);
$response = curl_exec($curl);
$status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
if ($response === false) { fwrite(STDERR, "Jira request failed: " . curl_error($curl) . "\n"); curl_close($curl); exit(1); }
curl_close($curl);
if ($status < 200 || $status >= 300) { fwrite(STDERR, "Jira request failed (HTTP $status).\n"); exit(1); }
fwrite(STDOUT, ($response !== '' ? $response : json_encode(['http_status' => $status])) . PHP_EOL);
