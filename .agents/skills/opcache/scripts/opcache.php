<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once __DIR__ . '/opcache_lib.php';
$args = array_slice($argv, 1);
$command = array_shift($args) ?? 'help';
if (in_array($command, ['help', '-h', '--help'], true)) {
    fwrite(STDOUT, "Usage: php opcache.php <command> [path]\n"
        . "Commands: status, config, scripts, invalidate PATH, compile PATH, reset\n"
        . "CLI reports its own runtime; it does not inspect or reset an FPM or Apache cache.\n"
        . "OPcache must be enabled in the target PHP runtime.\n");
    exit(0);
}
if (count($args) > 1) { fwrite(STDERR, "Too many arguments.\n"); exit(2); }
try {
    $result = opcache_skill_run($command, $args[0] ?? null);
    $json = json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($json === false) { throw new RuntimeException('Could not encode result as JSON.'); }
    fwrite(STDOUT, $json . PHP_EOL);
} catch (Throwable $error) {
    fwrite(STDERR, "OPcache operation failed: " . $error->getMessage() . PHP_EOL); exit(1);
}
