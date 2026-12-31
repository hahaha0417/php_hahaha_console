<?php
declare(strict_types=1);

$args = array_slice($argv, 1);
$command = array_shift($args) ?? 'help';
if (in_array($command, ['help', '-h', '--help'], true)) {
    fwrite(STDOUT, "Usage: php redmine.php <command> [arguments]\n"
        . "  projects [limit=N] [offset=N]\n  project ID_OR_IDENTIFIER\n"
        . "  issues [project_id=N] [status_id=*] [limit=N] [offset=N]\n"
        . "  issue ID [include=journals,relations]\n  statuses\n  trackers\n  me\n"
        . "  time-entries [project_id=N] [issue_id=N] [limit=N] [offset=N]\n"
        . "  create-issue              Read JSON issue object from stdin\n"
        . "  update-issue ID           Read JSON issue object from stdin\n"
        . "Set REDMINE_URL and REDMINE_API_KEY in the environment. PHP cURL is required.\n");
    exit(0);
}
$lists = [
    'projects' => ['projects.json', ['limit', 'offset']],
    'issues' => ['issues.json', ['project_id', 'status_id', 'assigned_to_id', 'limit', 'offset', 'sort', 'tracker_id']],
    'time-entries' => ['time_entries.json', ['project_id', 'issue_id', 'user_id', 'limit', 'offset']],
];
$single = ['statuses' => 'issue_statuses.json', 'trackers' => 'trackers.json', 'me' => 'users/current.json'];
$method = 'GET';
$query = [];
$body = null;
if (isset($lists[$command])) {
    [$path, $fields] = $lists[$command];
    foreach ($args as $arg) {
        $pair = explode('=', $arg, 2);
        if (count($pair) !== 2 || !in_array($pair[0], $fields, true) || isset($query[$pair[0]])) {
            fwrite(STDERR, "Invalid or duplicate list filter. Run help for usage.\n"); exit(2);
        }
        $query[$pair[0]] = $pair[1];
    }
} elseif (isset($single[$command])) {
    if ($args) { fwrite(STDERR, "Unexpected arguments.\n"); exit(2); }
    $path = $single[$command];
} elseif (in_array($command, ['project', 'issue', 'update-issue'], true)) {
    if (!$args || !preg_match($command === 'project' ? '/^[A-Za-z0-9_-]+$/' : '/^[1-9][0-9]*$/', $args[0])) {
        fwrite(STDERR, "Provide a valid project identifier or numeric issue ID.\n"); exit(2);
    }
    $id = array_shift($args);
    $path = ($command === 'project' ? 'projects/' : 'issues/') . rawurlencode($id) . '.json';
    if ($command === 'issue' && count($args) === 1 && preg_match('/^include=[a-z,]+$/', $args[0])) {
        $query['include'] = substr($args[0], 8); $args = [];
    }
    if ($args) { fwrite(STDERR, "Unexpected arguments.\n"); exit(2); }
    if ($command === 'update-issue') { $method = 'PUT'; }
} elseif ($command === 'create-issue') {
    if ($args) { fwrite(STDERR, "Unexpected arguments.\n"); exit(2); }
    $path = 'issues.json'; $method = 'POST';
} else {
    fwrite(STDERR, "Unsupported command. Run php redmine.php help.\n"); exit(2);
}
if ($method !== 'GET') {
    $body = stream_get_contents(STDIN);
    $data = json_decode($body);
    if (json_last_error() !== JSON_ERROR_NONE || !is_object($data) || !isset($data->issue) || !is_object($data->issue)) {
        fwrite(STDERR, "Provide a JSON object containing an issue object on stdin.\n"); exit(2);
    }
}
if (!extension_loaded('curl')) { fwrite(STDERR, "PHP cURL extension is required.\n"); exit(1); }
$base = getenv('REDMINE_URL');
$key = getenv('REDMINE_API_KEY');
if (!$base || !$key) { fwrite(STDERR, "Set REDMINE_URL and REDMINE_API_KEY in the environment.\n"); exit(2); }
$urlParts = parse_url($base);
if ($urlParts === false || !isset($urlParts['scheme'], $urlParts['host']) || isset($urlParts['user']) || isset($urlParts['pass']) || isset($urlParts['query']) || isset($urlParts['fragment']) ||
    !($urlParts['scheme'] === 'https' || ($urlParts['scheme'] === 'http' && in_array(strtolower($urlParts['host']), ['localhost', '127.0.0.1', '[::1]'], true)))) {
    fwrite(STDERR, "REDMINE_URL must be an HTTPS base URL without credentials or query (HTTP allowed for loopback only).\n"); exit(2);
}
if (preg_match('/[\r\n]/', $key)) { fwrite(STDERR, "Invalid API key.\n"); exit(2); }
$url = rtrim($base, '/') . '/' . $path . ($query ? '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986) : '');
$headers = ['Accept: application/json', 'X-Redmine-API-Key: ' . $key];
if ($body !== null) { $headers[] = 'Content-Type: application/json'; }
$curl = curl_init($url);
$options = [CURLOPT_RETURNTRANSFER => true, CURLOPT_CUSTOMREQUEST => $method, CURLOPT_HTTPHEADER => $headers,
    CURLOPT_FOLLOWLOCATION => false, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 30];
if ($body !== null) { $options[CURLOPT_POSTFIELDS] = $body; }
curl_setopt_array($curl, $options);
$response = curl_exec($curl);
$status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
if ($response === false) { fwrite(STDERR, "Redmine request failed: " . curl_error($curl) . "\n"); curl_close($curl); exit(1); }
curl_close($curl);
if ($status < 200 || $status >= 300) {
    fwrite(STDERR, "Redmine request failed (HTTP $status).\n");
    exit(1);
}
if ($response !== '') { fwrite(STDOUT, $response . PHP_EOL); }
else { fwrite(STDOUT, json_encode(['http_status' => $status]) . PHP_EOL); }
