---
name: jira
description: Use PHP and the Jira Cloud REST API to inspect projects and issues, search with JQL, and perform authorized issue operations.
---

# Jira Cloud with PHP

Use PHP CLI 7.4+ with cURL and `scripts/jira.php`. Run `php <skill-path>/scripts/jira.php help` for commands. Configure `JIRA_URL`, `JIRA_EMAIL`, and `JIRA_API_TOKEN` in the environment. This skill targets Jira Cloud REST API v3; do not assume Jira Server or Data Center uses the same API. Never put credentials in arguments, URLs, chat, files, or logs. Keep TLS verification enabled.

Identify the correct Jira site, project and issue from the user's instructions or available context; ask when ambiguous. Use `me`, `projects`, `project KEY`, `issue KEY`, `transitions KEY`, and `search` for inspection. `search` takes a JSON object on stdin with a `jql` field, and supports Jira's `nextPageToken` and `maxResults`. Paginated project search accepts `startAt=N` and `maxResults=N`; follow pagination when complete results are needed. Limit retrieved fields where appropriate.

Create, update, or transition an issue only when the user authorizes that particular change. Inspect the target and available transitions first; pass the documented Jira JSON object through stdin. Jira v3 descriptions and comments use Atlassian Document Format where required. Only use `comment KEY` when the user explicitly instructs sending a message. Preserve unrelated fields, check the response, and report the resulting issue key or URL. Explain authentication, permissions, validation, rate limits, and network failures without disclosing secrets or unnecessary private data.
