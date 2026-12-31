<?php
declare(strict_types=1);

$commands = ['clone', 'status', 'diff', 'log', 'history', 'show', 'rev-parse', 'remote', 'fetch', 'pull', 'push', 'branch', 'checkout', 'switch', 'restore', 'add', 'commit', 'revert', 'merge'];
$args = array_slice($argv, 1);
if (!$args || in_array($args[0], ['help', '-h', '--help'], true)) {
    fwrite(STDOUT, "Usage: php git.php [--repo PATH] <command> [native Git arguments...]\n"
        . "Commands: " . implode(', ', $commands) . "\n"
        . "Examples:\n"
        . "  php git.php clone https://example.com/project.git ./project\n"
        . "  php git.php --repo ./project status\n"
        . "  php git.php --repo ./project history --oneline -10\n"
        . "  php git.php --repo ./project checkout feature\n"
        . "  php git.php --repo ./project commit -m \"Describe changes\"\n"
        . "  php git.php --repo ./project push origin feature\n"
        . "Requires PHP 7.4+ and Git on PATH.\n");
    exit(0);
}
$repo = null;
if ($args[0] === '--repo') {
    if (count($args) < 3 || $args[1] === '') {
        fwrite(STDERR, "Provide a repository path and command after --repo.\n");
        exit(2);
    }
    array_shift($args);
    $repo = array_shift($args);
}
$command = array_shift($args);
if (!in_array($command, $commands, true)) {
    fwrite(STDERR, "Unsupported command: $command\nRun php git.php help for usage.\n");
    exit(2);
}
if ($command === 'clone' && $repo !== null) {
    fwrite(STDERR, "Use clone without --repo; specify the destination as a Git argument.\n");
    exit(2);
}
if ($command !== 'clone' && $repo === null) {
    fwrite(STDERR, "Specify the local repository with --repo PATH.\n");
    exit(2);
}
foreach ($args as $arg) {
    if (preg_match('~^[a-z][a-z0-9+.-]*://[^/]*@~i', $arg)) {
        fwrite(STDERR, "Do not provide credentials in repository URLs; use Git's credential facilities.\n");
        exit(2);
    }
}
if (!function_exists('proc_open')) {
    fwrite(STDERR, "PHP proc_open is unavailable. Enable it in PHP CLI.\n");
    exit(1);
}
$gitArgs = ['git'];
if ($repo !== null) {
    array_push($gitArgs, '-C', $repo);
}
$gitArgs = array_merge($gitArgs, [$command === 'history' ? 'log' : $command], $args);
$process = @proc_open($gitArgs, [STDIN, STDOUT, STDERR], $pipes);
if (!is_resource($process)) {
    fwrite(STDERR, "Could not start Git. Install Git and ensure it is on PATH.\n");
    exit(1);
}
exit(proc_close($process));
