---
name: redmine
description: Use PHP and the Redmine REST API to inspect projects, issues, users and time entries, and create or update issues when authorized.
---

# Redmine with PHP

Use PHP CLI 7.4+ with cURL and `scripts/redmine.php`. Run `php <skill-path>/scripts/redmine.php help` for supported commands. Set `REDMINE_URL` and `REDMINE_API_KEY` in the environment; the Redmine instance must have its REST API enabled. HTTPS is required except for loopback testing. Keep the API key out of command arguments, URLs, files, chat, and logs. Never disable TLS verification.

Identify the intended Redmine instance, project and issue from the user's request or available context. Ask if the target is ambiguous. Use `projects`, `project ID`, `issues`, `issue ID`, `statuses`, `trackers`, `me`, and `time-entries` to inspect accessible data. Issue listing defaults to open issues; use `status_id=*` to include all statuses when requested. Lists are paginated: inspect `total_count`, `offset`, and `limit`, and request further pages when needed. Project identifiers work for project lookup; issue filters may require a numeric project ID.

Only create or update an issue when the user authorizes the particular change. Inspect the target and existing state, use `create-issue` or `update-issue ID`, and supply a Redmine JSON object such as `{"issue":{"subject":"..."}}` via standard input. Issue updates with `notes` post a message visible to others; only send notes when explicitly instructed. Preserve unrelated fields, verify the result, and report the issue URL or ID. Do not log or disclose unnecessary private data. Explain authentication, permission, network, and API errors; never claim a write succeeded when the HTTP request failed.
