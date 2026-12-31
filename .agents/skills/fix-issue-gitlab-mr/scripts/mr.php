<?php
declare(strict_types=1);

$args = array_slice($argv, 1);
$command = array_shift($args) ?? 'help';
if (in_array($command, ['help', '-h', '--help'], true)) {
    fwrite(STDOUT, "Usage: php mr.php <command> GROUP/PROJECT MR_IID [HOSTNAME]\n"
        . "Commands: view, diff, discussions, notes, pipelines\n"
        . "Example: php mr.php discussions group/subgroup/project 123 gitlab.example.com\n"
        . "HOSTNAME defaults to gitlab.com. Requires PHP 7.4+ and authenticated GitLab CLI (glab).\n");
    exit(0);
}
$allowed = ['view', 'diff', 'discussions', 'notes', 'pipelines'];
if (!in_array($command, $allowed, true) || count($args) < 2 || count($args) > 3
    || !preg_match('~^[A-Za-z0-9_][A-Za-z0-9_.-]*(?:/[A-Za-z0-9_][A-Za-z0-9_.-]*)+$~', $args[0])
    || !preg_match('/^[1-9][0-9]*$/', $args[1])) {
    fwrite(STDERR, "Provide a supported command, GROUP/PROJECT and numeric MR IID. Run help for usage.\n"); exit(2);
}
$project = $args[0];
$iid = $args[1];
$host = $args[2] ?? 'gitlab.com';
if (!preg_match('/^[A-Za-z0-9](?:[A-Za-z0-9.-]*[A-Za-z0-9])?(?::[0-9]{1,5})?$/', $host)) {
    fwrite(STDERR, "Invalid GitLab hostname.\n"); exit(2);
}
$suffix = ['view' => '', 'diff' => '/diffs', 'discussions' => '/discussions', 'notes' => '/notes', 'pipelines' => '/pipelines'][$command];
$endpoint = 'projects/' . rawurlencode($project) . '/merge_requests/' . $iid . $suffix;
$glab = ['glab', 'api', $endpoint, '--hostname', $host];
if ($command !== 'view') { $glab[] = '--paginate'; }
if (!function_exists('proc_open')) { fwrite(STDERR, "PHP proc_open is unavailable.\n"); exit(1); }
$process = @proc_open($glab, [STDIN, STDOUT, STDERR], $pipes);
if (!is_resource($process)) { fwrite(STDERR, "Could not start GitLab CLI. Install glab and authenticate securely.\n"); exit(1); }
exit(proc_close($process));
