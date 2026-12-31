<?php
declare(strict_types=1);

// PHP CLI adapter for the Apache Subversion client.
$commands = ['checkout', 'info', 'status', 'diff', 'log', 'list', 'cat', 'update', 'revert', 'commit', 'add', 'delete'];
$command = $argv[1] ?? 'help';
if (in_array($command, ['help', '--help', '-h'], true)) {
    fwrite(STDOUT, "Usage: php svn.php <command> [native SVN arguments...]\n"
        . "Commands: " . implode(', ', $commands) . "\n"
        . "Examples:\n"
        . "  php svn.php checkout https://example.com/svn/project ./working-copy\n"
        . "  php svn.php status ./working-copy\n"
        . "  php svn.php update ./working-copy\n"
        . "  php svn.php revert -- ./working-copy/file.txt\n"
        . "  php svn.php commit -m \"Describe changes\" -- ./working-copy/file.txt\n"
        . "Requires PHP 7.4+ and an SVN client available on PATH.\n");
    exit(0);
}
if (!in_array($command, $commands, true)) {
    fwrite(STDERR, "Unsupported command: $command\nRun php svn.php help for usage.\n");
    exit(2);
}
$arguments = array_slice($argv, 2);
foreach ($arguments as $argument) {
    if (preg_match('/^--password(?:=|$)|^--password-from-stdin$/i', $argument)
        || preg_match('~^[a-z][a-z0-9+.-]*://[^/]*@~i', $argument)) {
        fwrite(STDERR, "Do not provide credentials in command arguments or URLs; use SVN's secure authentication facilities.\n");
        exit(2);
    }
}
if (!function_exists('proc_open')) {
    fwrite(STDERR, "PHP proc_open is unavailable. Enable it in the PHP CLI configuration.\n");
    exit(1);
}
$process = @proc_open(array_merge(['svn', $command], $arguments), [STDIN, STDOUT, STDERR], $pipes);
if (!is_resource($process)) {
    fwrite(STDERR, "Could not start SVN. Install the SVN command-line client and ensure it is on PATH.\n");
    exit(1);
}
exit(proc_close($process));
