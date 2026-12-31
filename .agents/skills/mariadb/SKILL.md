---
name: mariadb
description: Use PHP PDO to inspect and work with a specified MariaDB database, including schema inspection, parameterized queries, and authorized data changes.
---

# MariaDB with PHP

Use PHP CLI 7.4+ with `pdo_mysql` and this skill's `scripts/mariadb.php`. Run `php <skill-path>/scripts/mariadb.php help` for commands and connection settings. Set `MARIADB_*` connection environment variables in the execution environment; do not put passwords in arguments, source files, chat, or logs. Never print credentials. Ask for missing host, database, or access details only when they cannot be inferred. Do not assume the current project uses the intended database. Verify the host and database before writes.

Use `databases`, `tables`, and `describe TABLE` to inspect accessible databases and schema. Use `query SQL` for reads and `execute SQL` for authorized data changes. SQL is passed directly to MariaDB: neither command enforces read-only behavior or authorizes writes. For variable values, use positional `?` placeholders and pass a JSON array on standard input with `--params-stdin`; do not interpolate values into SQL. Identifiers cannot be bound: verify them against schema metadata and quote correctly. Avoid exposing private data unnecessarily.

Before mutations inspect the schema and relevant rows, preserve unrelated data, and limit changes to the user's scope. Do not perform destructive, broad, or irreversible changes without explicit authorization. Report affected row counts and errors accurately. Use appropriate database permissions and secure connection configuration; never disable TLS verification. When an authenticated TLS connection is required, set `MARIADB_SSL_CA` to a trusted CA file and configure the server accordingly. If connectivity, credentials, permissions, or PDO support are unavailable, explain the blocker. SQL and parameters may appear in process inputs or logs; do not put secrets in SQL or print sensitive parameter data.
