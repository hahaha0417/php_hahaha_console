---
name: mysql
description: Use PHP PDO to inspect and work with a specified MySQL database, including schema inspection, parameterized queries, and authorized data changes.
---

# MySQL with PHP

Use PHP CLI 7.4+ with `pdo_mysql` and this skill's `scripts/mysql.php`. Run `php <skill-path>/scripts/mysql.php help` for commands and connection settings. Set connection environment variables in the execution environment; do not put passwords in arguments, source files, chat, or logs. Never print the environment or credentials. Ask for missing host, database, or access details only when they cannot be inferred. Do not assume the current project uses the desired database. Confirm the target host and database before writes.

Use `databases`, `tables`, and `describe TABLE` to inspect accessible databases and schemas. Use `query SQL` for reads and `execute SQL` for authorized changes. The SQL is passed directly to MySQL: these command names do not enforce read-only behavior or authorize writes. For untrusted or variable values, use positional `?` placeholders and pass a JSON array via standard input using `--params-stdin`; do not interpolate values into SQL. Identifiers cannot be bound: verify them against schema metadata and quote correctly. Do not expose private data unnecessarily.

Before mutations inspect the target schema and relevant rows, preserve unrelated data, and restrict updates or deletes to the user's scope. Do not perform destructive, broad, or irreversible changes without explicit authorization. Report affected row counts and errors accurately. Use database permissions and established secure connection configuration appropriate to the environment; never disable TLS verification. If network, credentials, permissions, or PDO support are unavailable, explain the blocker. SQL and any parameter values may appear in process inputs or logs; do not pass secrets as SQL or print sensitive parameter data.
