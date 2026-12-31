---
name: memcached
description: Use PHP to inspect and operate a specified Memcached server, including raw key reads, cache statistics, expiration, and authorized writes.
---

# Memcached with PHP

Use PHP CLI 7.4+ and `scripts/memcached.php`, which implements the Memcached basic text protocol using PHP streams. Run `php <skill-path>/scripts/memcached.php help` for supported commands and connection settings. It connects to one server and does not implement SASL, server discovery, multi-server routing, or client-specific serializers. Values and flags are raw; do not assume data written by another client is plain text. Remote servers require TLS and certificate verification. Never expose credentials or sensitive values in logs or command arguments.

Identify the intended host, port and key from user instructions or available context. Use `version`, `stats` and `get KEY` to inspect accessible data; do not assume a cache value is authoritative or stable. Memcached has no reliable standard operation to list all keys. Some PHP clients serialize, compress, and flag values; preserve their format and flags and avoid overwriting such entries without understanding their encoding.

Use `set`, `add`, `replace`, `delete`, `touch`, `incr`, or `decr` only when authorized for the specific key. Inspect current values and consider expiration and concurrent changes before modifying. `set` overwrites the value and expiration; an expiration of 0 means no explicit expiry, while values over 30 days are Unix timestamps. Report `NOT_FOUND`, `NOT_STORED`, `EXISTS` and errors accurately. Use `--stdin` JSON arguments for values that should not appear in the process command line, and avoid printing private data unnecessarily. Do not flush the cache or enumerate production data without explicit authorization. On network, TLS, protocol, or permission errors, explain the blocker.
