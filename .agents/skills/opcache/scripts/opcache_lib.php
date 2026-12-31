<?php
declare(strict_types=1);

/** Run inside the PHP runtime whose OPcache should be inspected or changed. */
function opcache_skill_run(string $command, ?string $path = null): array
{
    $commands = ['status', 'config', 'scripts', 'invalidate', 'compile', 'reset'];
    if (!in_array($command, $commands, true)) { throw new InvalidArgumentException('Unsupported command.'); }
    if (!extension_loaded('Zend OPcache') || !function_exists('opcache_get_status')) {
        throw new RuntimeException('Zend OPcache is not loaded in this PHP runtime.');
    }
    $needsPath = in_array($command, ['invalidate', 'compile'], true);
    if ($needsPath && ($path === null || $path === '')) { throw new InvalidArgumentException('This command requires a PHP file path.'); }
    if (!$needsPath && $path !== null) { throw new InvalidArgumentException('This command does not accept a file path.'); }
    if ($needsPath) {
        $resolved = realpath($path);
        if ($resolved === false || !is_file($resolved)) { throw new InvalidArgumentException('The target must be an existing file.'); }
        $path = $resolved;
    }
    $context = ['sapi' => PHP_SAPI, 'php_version' => PHP_VERSION, 'pid' => getmypid()];
    if ($command === 'config') {
        $result = opcache_get_configuration();
        if ($result === false) { throw new RuntimeException('OPcache configuration unavailable; check opcache.restrict_api.'); }
    } elseif ($command === 'status' || $command === 'scripts') {
        $status = opcache_get_status($command === 'scripts');
        if ($status === false) { throw new RuntimeException('OPcache status unavailable; it may be disabled or restricted.'); }
        $result = $command === 'scripts' ? ($status['scripts'] ?? []) : $status;
    } else {
        $status = opcache_get_status(false);
        if ($status === false || empty($status['opcache_enabled'])) { throw new RuntimeException('OPcache is disabled or inaccessible in this runtime.'); }
        if ($command === 'invalidate') { $result = opcache_invalidate($path, true); }
        elseif ($command === 'compile') { $result = opcache_compile_file($path); }
        else { $result = opcache_reset(); }
        if ($result !== true) { throw new RuntimeException('OPcache operation returned false.'); }
    }
    return ['runtime' => $context, 'command' => $command, 'result' => $result];
}
