---
name: sqlserver
description: Use PHP PDO SQLSRV to inspect and work with a specified Microsoft SQL Server database, including schema inspection, parameterized queries, and authorized changes.
---

# SQL Server with PHP

Use PHP CLI 7.4+ with `pdo_sqlsrv`, a compatible Microsoft SQL Server PHP driver and ODBC driver, and this skill's `scripts/sqlserver.php`. Run `php <skill-path>/scripts/sqlserver.php help` for commands and settings. Configure the intended server and database using `SQLSERVER_*` environment variables. Never put passwords in command arguments, source files, chat, or logs. Ask for missing connection details when they cannot be inferred. Confirm the server and database before writes.

Use `databases`, `tables`, and `describe TABLE [SCHEMA]` to inspect accessible databases and schema. Use `query SQL` for reads and `execute SQL` for authorized changes. These names do not enforce read-only behavior; either can execute SQL that changes data. For values, use positional `?` placeholders with a JSON array passed via standard input using `--params-stdin`. Identifiers cannot be bound: verify them against schema metadata and quote correctly. Do not expose private data unnecessarily.

Before mutations inspect schema and relevant rows, preserve unrelated data, and restrict modifications to the authorized scope. Do not perform destructive, broad, or irreversible changes without explicit authorization. Report affected row counts and errors accurately. The script requires encryption and certificate validation; troubleshoot certificates without bypassing validation. If connectivity, credentials, permissions, or drivers are unavailable, explain the blocker. Do not include secrets in SQL or print sensitive parameters.
