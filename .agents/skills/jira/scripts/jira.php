<?php
declare(strict_types=1);

$args = array_slice($argv, 1);
$command = array_shift($args) ?? 'help';
if (in_array($command, ['help', '-h', '--help'], true)) {
    fwrite(STDOUT, "Usage: php jira.php <command> [arguments]\n"
        . "  me | projects [startAt=N] [maxResults=N] | project KEY\n"
        . "  issue KEY | transitions KEY | search\n"
        . "  create-issue | update-issue KEY | transition KEY | comment KEY\n"
        . "Search and write commands read a Jira JSON object from stdin.\n"
        . "Set JIRA_URL, JIRA_EMAIL and JIRA_API_TOKEN. Requires PHP cURL.\n"
        . "Targets Jira Cloud REST API v3; TLS is required except for loopback tests.\n");
    exit(0);
}
$method = 'GET';
$query = [];
$body = null;
$input = false;
$single = ['me' => 'myself', 'projects' => 'project/search', 'search' => 'search/jql', 'create-issue' => 'issue'];
$targeted = ['project' => ['project/', ''], 'issue' => ['issue/', ''],
    'transitions' => ['issue/', '/transitions'], 'update-issue' => ['issue/', ''],
    'transition' => ['issue/', '/transitions'], 'comment' => ['issue/', '/comment']];
if (isset($single[$command])) {
    $path = $single[$command];
    if ($command === 'projects') {
        foreach ($args as $arg) {
            if (!preg_match('/^(startAt|maxResults)=([0-9]+)$/', $arg, $match) || isset($query[$match[1]])) {
                fwrite(STDERR, "Invalid project pagination argument.\n"); exit(2);
            }
            $query[$match[1]] = $match[2];
        }
    } elseif ($args) { fwrite(STDERR, "Unexpected arguments.\n"); exit(2); }
    if (in_array($command, ['search', 'create-issue'], true)) { $method = 'POST'; $input = true; }
} elseif (isset($targeted[$command])) {
    if (count($args) !== 1 || !preg_match('/^[A-Za-z0-9_-]+$/', $args[0])) {
        fwrite(STDERR, "Provide one valid project or issue key.\n"); exit(2);
    }
    $path = $targeted[$command][0] . rawurlencode($args[0]) . $targeted[$command][1];
    if ($command === 'update-issue') { $method = 'PUT'; $input = true; }
    if (in_array($command, ['transition', 'comment'], true)) { $method = 'POST'; $input = true; }
} else { fwrite(STDERR, "Unsupported command. Run php jira.php help.\n"); exit(2); }
if ($input) {
    $body = stream_get_contents(STDIN);
    $data = json_decode($body);
    if (json_last_error() !== JSON_ERROR_NONE || !is_object($data)) {
        fwrite(STDERR, "Provide a Jira JSON object on stdin.\n"); exit(2);
    }
    if ($command === 'search' && (!isset($data->jql) || !is_string($data->jql) || trim($data->jql) === '')) {
        fwrite(STDERR, "Search requires a nonempty jql string.\n"); exit(2);
    }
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
$url = rtrim($base, '/') . '/rest/api/3/' . $path . ($query ? '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986) : '');
$headers = ['Accept: application/json'];
if ($input) { $headers[] = 'Content-Type: application/json'; }
$curl = curl_init($url);
$options = [CURLOPT_RETURNTRANSFER => true, CURLOPT_CUSTOMREQUEST => $method, CURLOPT_HTTPHEADER => $headers,
    CURLOPT_HTTPAUTH => CURLAUTH_BASIC, CURLOPT_USERPWD => $email . ':' . $token,
    CURLOPT_FOLLOWLOCATION => false, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 30];
if ($input) { $options[CURLOPT_POSTFIELDS] = $body; }
curl_setopt_array($curl, $options);
$response = curl_exec($curl);
$status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
if ($response === false) { fwrite(STDERR, "Jira request failed: " . curl_error($curl) . "\n"); curl_close($curl); exit(1); }
curl_close($curl);
if ($status < 200 || $status >= 300) { fwrite(STDERR, "Jira request failed (HTTP $status).\n"); exit(1); }
fwrite(STDOUT, ($response !== '' ? $response : json_encode(['http_status' => $status])) . PHP_EOL);
