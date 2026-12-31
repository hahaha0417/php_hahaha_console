<?php
declare(strict_types=1);

$allowed = [
    'auth' => ['status'],
    'repo' => ['view', 'list', 'clone'],
    'issue' => ['list', 'view', 'create', 'close', 'reopen'],
    'mr' => ['list', 'view', 'diff', 'create', 'checkout', 'merge', 'close', 'reopen'],
    'release' => ['list', 'view'],
    'ci' => ['list', 'status', 'get', 'view', 'run', 'retry'],
];
$args = array_slice($argv, 1);
if (!$args || in_array($args[0], ['help', '-h', '--help'], true)) {
    fwrite(STDOUT, "Usage: php gitlab.php <group> <command> [GitLab CLI arguments...]\nSupported commands:\n");
    foreach ($allowed as $group => $commands) {
        fwrite(STDOUT, "  $group: " . implode(', ', $commands) . "\n");
    }
    fwrite(STDOUT, "Examples:\n"
        . "  php gitlab.php repo view GROUP/PROJECT\n"
        . "  php gitlab.php issue list --repo GROUP/PROJECT\n"
        . "  php gitlab.php mr view 123 --repo GROUP/PROJECT\n"
        . "  php gitlab.php ci list --repo GROUP/PROJECT\n"
        . "Requires PHP 7.4+ and authenticated GitLab CLI (glab) on PATH.\n");
    exit(0);
}
$group = $args[0] ?? '';
$command = $args[1] ?? '';
if (!isset($allowed[$group]) || !in_array($command, $allowed[$group], true)) {
    fwrite(STDERR, "Unsupported GitLab command. Run php gitlab.php help for usage.\n");
    exit(2);
}
foreach (array_slice($args, 2) as $arg) {
    if (preg_match('~^[a-z][a-z0-9+.-]*://[^/]*@~i', $arg)) {
        fwrite(STDERR, "Do not provide credentials in URLs; use GitLab CLI authentication.\n");
        exit(2);
    }
}
if (!function_exists('proc_open')) {
    fwrite(STDERR, "PHP proc_open is unavailable. Enable it in PHP CLI.\n");
    exit(1);
}
$process = @proc_open(array_merge(['glab'], $args), [STDIN, STDOUT, STDERR], $pipes);
if (!is_resource($process)) {
    fwrite(STDERR, "Could not start GitLab CLI. Install glab and ensure it is on PATH.\n");
    exit(1);
}
exit(proc_close($process));
