<?php
declare(strict_types=1);

$allowed = [
    'auth' => ['status'],
    'repo' => ['view', 'list', 'clone'],
    'issue' => ['list', 'view', 'create', 'close', 'reopen'],
    'pr' => ['list', 'view', 'diff', 'checks', 'create', 'checkout', 'merge', 'close', 'reopen'],
    'release' => ['list', 'view'],
    'workflow' => ['list', 'view', 'run'],
    'run' => ['list', 'view', 'rerun'],
];
$args = array_slice($argv, 1);
if (!$args || in_array($args[0], ['help', '-h', '--help'], true)) {
    fwrite(STDOUT, "Usage: php github.php <group> <command> [GitHub CLI arguments...]\n"
        . "Supported commands:\n");
    foreach ($allowed as $group => $commands) {
        fwrite(STDOUT, "  $group: " . implode(', ', $commands) . "\n");
    }
    fwrite(STDOUT, "Examples:\n"
        . "  php github.php repo view OWNER/REPO\n"
        . "  php github.php issue list --repo OWNER/REPO\n"
        . "  php github.php pr view 123 --repo OWNER/REPO\n"
        . "  php github.php run list --repo OWNER/REPO\n"
        . "Requires PHP 7.4+ and authenticated GitHub CLI (gh) on PATH.\n");
    exit(0);
}
$group = $args[0] ?? '';
$command = $args[1] ?? '';
if (!isset($allowed[$group]) || !in_array($command, $allowed[$group], true)) {
    fwrite(STDERR, "Unsupported GitHub command. Run php github.php help for usage.\n");
    exit(2);
}
foreach (array_slice($args, 2) as $arg) {
    if (preg_match('~^[a-z][a-z0-9+.-]*://[^/]*@~i', $arg)) {
        fwrite(STDERR, "Do not provide credentials in URLs; use GitHub CLI authentication.\n");
        exit(2);
    }
}
if (!function_exists('proc_open')) {
    fwrite(STDERR, "PHP proc_open is unavailable. Enable it in PHP CLI.\n");
    exit(1);
}
$process = @proc_open(array_merge(['gh'], $args), [STDIN, STDOUT, STDERR], $pipes);
if (!is_resource($process)) {
    fwrite(STDERR, "Could not start GitHub CLI. Install gh and ensure it is on PATH.\n");
    exit(1);
}
exit(proc_close($process));
