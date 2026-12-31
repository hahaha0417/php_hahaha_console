<?php
declare(strict_types=1);

$args = array_slice($argv, 1);
$command = array_shift($args) ?? 'help';
if (in_array($command, ['help', '-h', '--help'], true)) {
    fwrite(STDOUT, "Usage: php pr.php <command> OWNER/REPO PR_NUMBER\n"
        . "Commands: view, diff, reviews, review-comments, comments, checks\n"
        . "Example: php pr.php view example/project 123\n"
        . "Requires PHP 7.4+ and authenticated GitHub CLI (gh) on PATH.\n");
    exit(0);
}
$commands = ['view', 'diff', 'reviews', 'review-comments', 'comments', 'checks'];
if (!in_array($command, $commands, true) || count($args) !== 2
    || !preg_match('/^[A-Za-z0-9](?:[A-Za-z0-9-]*[A-Za-z0-9])?\/[A-Za-z0-9_.-]+$/', $args[0])
    || !preg_match('/^[1-9][0-9]*$/', $args[1])) {
    fwrite(STDERR, "Provide a supported command, OWNER/REPO, and numeric PR number. Run help for usage.\n");
    exit(2);
}
[$repo, $number] = $args;
if (in_array($command, ['view', 'diff', 'checks'], true)) {
    $gh = ['gh', 'pr', $command, $number, '--repo', $repo];
    if ($command === 'view') {
        array_push($gh, '--json', 'number,title,body,url,state,isDraft,baseRefName,headRefName,headRepositoryOwner,headRepository,headRefOid,files,statusCheckRollup');
    }
} else {
    $endpoint = $command === 'reviews' ? "repos/$repo/pulls/$number/reviews"
        : ($command === 'review-comments' ? "repos/$repo/pulls/$number/comments" : "repos/$repo/issues/$number/comments");
    $gh = ['gh', 'api', '--paginate', $endpoint];
}
if (!function_exists('proc_open')) { fwrite(STDERR, "PHP proc_open is unavailable.\n"); exit(1); }
$process = @proc_open($gh, [STDIN, STDOUT, STDERR], $pipes);
if (!is_resource($process)) { fwrite(STDERR, "Could not start GitHub CLI. Install gh and authenticate securely.\n"); exit(1); }
exit(proc_close($process));
