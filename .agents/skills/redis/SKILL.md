---
name: redis
description: Use PHP and the phpredis extension to inspect and operate a specified Redis instance and database, including key scans, common data types, and authorized writes.
---

# Redis with PHP

Use PHP CLI 7.4+ with the `redis` extension and `scripts/redis.php`. Run `php <skill-path>/scripts/redis.php help` for connection settings and supported commands. Configure `REDIS_HOST`, `REDIS_PORT`, `REDIS_DB`, and authentication via environment variables. Remote connections require TLS (`REDIS_TLS=1`) with certificate verification. Never put passwords in command arguments, source files, chat, or logs. Confirm the intended host and database; ask if ambiguous. This script connects to one standalone Redis endpoint, not a Redis Cluster client.

Use `SCAN` rather than `KEYS` to explore keys. Start with cursor `0` and use the returned cursor until it returns `0`; scans can return duplicates and are not snapshots. For potentially large hashes, sets and sorted sets use `HSCAN`, `SSCAN`, and `ZSCAN` instead of retrieving whole collections. Use `TYPE`, `TTL`, `GET`, `HGET`, `LRANGE`, and related commands as appropriate, and limit returned data.

Use `SET`, `DEL`, `EXPIRE`, `HSET`, and other mutations only when the user authorizes the particular change. Inspect the targeted keys and TTL first, preserve unrelated keys, and report results accurately. `SET` can replace values and remove existing TTLs unless appropriate options are supplied; avoid unintended expiry changes. Do not use destructive broad operations such as FLUSHDB. Command names are passed to Redis and values in command arguments can be visible in process listings: use `--stdin` with a JSON array for sensitive key or value arguments and avoid exposing private data in output. On errors explain the blocker; do not claim a failed operation succeeded.
