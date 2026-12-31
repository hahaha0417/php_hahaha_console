---
name: trello
description: Use PHP and the Trello REST API to inspect boards, lists, and cards, and perform authorized card operations.
---

# Trello with PHP

Use PHP CLI 7.4+ with cURL and this skill's `scripts/trello.php`. Run `php <skill-path>/scripts/trello.php help` for commands. Set `TRELLO_API_KEY` and `TRELLO_TOKEN` in the environment. Obtain a token with the permissions needed for the requested task; keep credentials out of command arguments, chat, files and logs. Never disable TLS verification.

Identify the intended account, board, list and card from user instructions and accessible data; ask if the target is ambiguous. Use `me`, `boards`, `board ID`, `lists BOARD_ID`, `cards LIST_ID`, `card ID`, and `actions CARD_ID` for inspection. These commands return JSON and default API results; use Trello's API documentation if additional filters or pagination are needed.

Only create or update cards when the user authorizes the specific change. Inspect existing card and list details before editing or moving. Supply a JSON object through standard input to `create-card` or `update-card ID`; allowed fields appear in `help`. To move a card set `idList`, and to archive it set `closed` to true. Only use `comment CARD_ID` when the user explicitly instructs sending a message; provide `{"text":"..."}` through stdin. Report resulting card ID or URL and do not claim success if the request failed. Protect unrelated cards and private data. On authentication, scope, rate limit, or network failures, explain the blocker.
