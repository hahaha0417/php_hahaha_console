---
name: opcache
description: Inspect and manage PHP OPcache status, configuration, cached scripts, compilation, invalidation, and reset in the intended PHP runtime.
---

# PHP OPcache

Use PHP with Zend OPcache and `scripts/opcache.php`; run `php <skill-path>/scripts/opcache.php help`. `scripts/opcache_lib.php` also exposes `opcache_skill_run($command, $path = null)` for trusted PHP code running in the target runtime. Check the reported SAPI and configuration: CLI generally has a separate in-memory OPcache from FPM, Apache, or other worker pools. CLI results and reset do not establish the state of a web server's cache. Identify the intended runtime and instance before reporting results or making changes.

Use `status`, `config`, and `scripts` for inspection. In-memory status does not show file-cache entries. OPcache may be disabled, restricted by `opcache.restrict_api`, or configured differently for each SAPI; explain failures and inspect the appropriate runtime configuration without weakening access controls. Treat output, including file paths and configuration, as potentially sensitive.

Only run `invalidate PATH`, `compile PATH`, or `reset` when authorized in the specific runtime. Resolve paths to existing absolute files before invoking OPcache, and never pass untrusted paths. Invalidation can return success even if nothing was cached; compile checks and caches PHP without executing it. Reset affects the whole in-memory cache and does not clear OPcache's file cache. Report the returned outcome without claiming an immediate full reset of every worker or file cache.

To inspect FPM or Apache, use an existing authorized maintenance mechanism that executes the library inside the target runtime. Do not create an unauthenticated public diagnostic endpoint or expose configuration over HTTP. A standalone CLI invocation is not evidence of web-runtime state.
